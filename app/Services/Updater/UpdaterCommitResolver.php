<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Updater;

/**
 * Pure-PHP Git commit metadata resolver (shared-hosting safe).
 *
 * Purpose:
 * - Reads the currently installed commit SHA, date, author, and message without
 *   requiring `git` CLI or `proc_open()` (both are often disabled on cPanel).
 * - Compares the installed commit against the latest GitHub commit returned by
 *   `SystemUpdaterService::checkForUpdates()`.
 *
 * Priority & Freshness:
 * 1. `updater_state` (`storage/app/updater/settings.json` -> `installed_commit`)
 *    written after a 1-click GitHub ZIP upgrade (essential on hosts without `.git/`).
 * 2. Local `.git/HEAD` + `.git/logs/HEAD` (or `.git/packed-refs`).
 *    When both exist, the one with the newer timestamp wins.
 * 3. `version.json` (`commit` / `commit_sha`, `commit_date`, `commit_message`).
 */
class UpdaterCommitResolver
{
    public function __construct(
        private string $basePath,
    ) {}

    /**
     * Resolve the currently installed commit metadata, or null if unavailable.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $version
     * @return array{sha: string, full_sha: string, message: string, date: string, author: string, source: string}|null
     */
    public function currentCommit(array $settings = [], array $version = []): ?array
    {
        $gitCommit = $this->readGitHeadCommit();
        $stateCommit = $this->normalizeCommit($settings['installed_commit'] ?? null, 'updater_state');

        if ($gitCommit !== null && $stateCommit !== null) {
            $stateTs = $this->parseTimestamp((string) ($settings['installed_commit']['applied_at'] ?? $stateCommit['date']));
            $gitTs = $this->parseTimestamp($gitCommit['date']);

            return $stateTs > $gitTs ? $stateCommit : $gitCommit;
        }

        if ($gitCommit !== null) {
            return $gitCommit;
        }

        if ($stateCommit !== null) {
            return $stateCommit;
        }

        return $this->readVersionCommit($version);
    }

    /**
     * Determine whether the remote commit differs from (is newer than) the installed commit.
     *
     * @param  array<string, mixed>|null  $current
     * @param  array<string, mixed>|null  $latest
     */
    public function isNewerCommit(?array $current, ?array $latest): bool
    {
        $latestSha = strtolower(trim((string) ($latest['full_sha'] ?? $latest['sha'] ?? '')));
        if ($latestSha === '') {
            return false;
        }

        $currentSha = strtolower(trim((string) ($current['full_sha'] ?? $current['sha'] ?? '')));
        if ($currentSha === '') {
            return true;
        }

        $minLen = min(strlen($currentSha), strlen($latestSha), 40);
        if ($minLen < 7) {
            return $currentSha !== $latestSha;
        }

        return substr($currentSha, 0, $minLen) !== substr($latestSha, 0, $minLen);
    }

    /**
     * Pure-PHP `.git/HEAD` and `.git/logs/HEAD` reader.
     *
     * @return array{sha: string, full_sha: string, message: string, date: string, author: string, source: string}|null
     */
    public function readGitHeadCommit(): ?array
    {
        $gitDir = rtrim($this->basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'.git';
        $headFile = $gitDir.DIRECTORY_SEPARATOR.'HEAD';
        if (! is_file($headFile) || ! is_readable($headFile)) {
            return null;
        }

        $headRaw = trim((string) @file_get_contents($headFile));
        if ($headRaw === '') {
            return null;
        }

        $fullSha = '';
        $dateFallback = '';

        if (str_starts_with($headRaw, 'ref:')) {
            $ref = ltrim(trim(substr($headRaw, 4)), '/');
            if ($ref === '' || str_contains($ref, '..')) {
                return null;
            }
            $refFile = $gitDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $ref);
            if (is_file($refFile) && is_readable($refFile)) {
                $candidate = trim((string) @file_get_contents($refFile));
                if (preg_match('/^[0-9a-f]{40}$/i', $candidate) === 1) {
                    $fullSha = strtolower($candidate);
                    $mtime = @filemtime($refFile);
                    if ($mtime !== false) {
                        $dateFallback = gmdate('c', $mtime);
                    }
                }
            }
            if ($fullSha === '') {
                $fullSha = $this->readPackedRef($gitDir, $ref) ?? '';
            }
        } elseif (preg_match('/^[0-9a-f]{40}$/i', $headRaw) === 1) {
            $fullSha = strtolower($headRaw);
            $mtime = @filemtime($headFile);
            if ($mtime !== false) {
                $dateFallback = gmdate('c', $mtime);
            }
        }

        if ($fullSha === '') {
            return null;
        }

        $logEntry = $this->readReflogEntry($gitDir.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'HEAD', $fullSha);
        $objEntry = $this->readLooseCommitObject($gitDir, $fullSha);

        $message = $objEntry['message'] ?? ($logEntry['message'] ?? '');
        if (strcasecmp(trim($message), 'Fast-forward') === 0) {
            $message = '';
        }

        return [
            'sha' => substr($fullSha, 0, 7),
            'full_sha' => $fullSha,
            'message' => $message,
            'date' => $objEntry['date'] ?? ($logEntry['date'] ?? $dateFallback),
            'author' => $objEntry['author'] ?? ($logEntry['author'] ?? ''),
            'source' => 'git_head',
        ];
    }

    /**
     * Read commit message, author, and date straight from a loose `.git/objects/` commit file.
     *
     * Avoids misleading reflog entries like `pull: Fast-forward` while staying 100% pure PHP.
     *
     * @return array{message: string, date: string, author: string}|null
     */
    private function readLooseCommitObject(string $gitDir, string $fullSha): ?array
    {
        if (! function_exists('zlib_decode') || strlen($fullSha) !== 40) {
            return null;
        }

        $objPath = $gitDir.DIRECTORY_SEPARATOR.'objects'
            .DIRECTORY_SEPARATOR.substr($fullSha, 0, 2)
            .DIRECTORY_SEPARATOR.substr($fullSha, 2);
        if (! is_file($objPath) || ! is_readable($objPath)) {
            return null;
        }

        $compressed = @file_get_contents($objPath);
        if (! is_string($compressed) || $compressed === '') {
            return null;
        }

        $raw = @zlib_decode($compressed);
        if (! is_string($raw) || ! str_starts_with($raw, 'commit ')) {
            return null;
        }

        $nulPos = strpos($raw, "\0");
        if ($nulPos === false) {
            return null;
        }

        $body = substr($raw, $nulPos + 1);
        $parts = explode("\n\n", $body, 2);
        $headerLines = explode("\n", $parts[0]);
        $message = strtok(trim($parts[1] ?? ''), "\r\n") ?: '';

        $author = '';
        $dateIso = '';
        foreach ($headerLines as $line) {
            if (str_starts_with($line, 'committer ') && preg_match('/^committer\s+(.+?)\s+<[^>]*>\s+(\d+)\s+[+-]\d{4}$/', $line, $m)) {
                $ts = (int) $m[2];
                if ($ts > 0) {
                    $dateIso = gmdate('c', $ts);
                }
            } elseif (str_starts_with($line, 'author ') && preg_match('/^author\s+(.+?)\s+<[^>]*>\s+(\d+)\s+[+-]\d{4}$/', $line, $m)) {
                $author = trim($m[1]);
                if ($dateIso === '' && (int) $m[2] > 0) {
                    $dateIso = gmdate('c', (int) $m[2]);
                }
            }
        }

        return [
            'message' => $message,
            'date' => $dateIso,
            'author' => $author,
        ];
    }

    private function readPackedRef(string $gitDir, string $ref): ?string
    {
        $packed = $gitDir.DIRECTORY_SEPARATOR.'packed-refs';
        if (! is_file($packed) || ! is_readable($packed)) {
            return null;
        }

        $lines = @file($packed, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return null;
        }

        foreach ($lines as $line) {
            if (str_starts_with($line, '#') || str_starts_with($line, '^')) {
                continue;
            }
            $parts = preg_split('/\s+/', trim($line), 2);
            if (is_array($parts) && count($parts) === 2 && $parts[1] === $ref && preg_match('/^[0-9a-f]{40}$/i', $parts[0]) === 1) {
                return strtolower($parts[0]);
            }
        }

        return null;
    }

    /**
     * Read the tail of `.git/logs/HEAD` matching the given SHA.
     *
     * @return array{message: string, date: string, author: string}|null
     */
    private function readReflogEntry(string $reflogFile, string $targetSha): ?array
    {
        if (! is_file($reflogFile) || ! is_readable($reflogFile)) {
            return null;
        }

        $lines = @file($reflogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || $lines === []) {
            return null;
        }

        for ($i = count($lines) - 1; $i >= max(0, count($lines) - 10); $i--) {
            $line = $lines[$i];
            $tabParts = explode("\t", $line, 2);
            $meta = $tabParts[0];
            $rawMsg = trim($tabParts[1] ?? '');

            if (! preg_match('/^[0-9a-f]{40}\s+([0-9a-f]{40})\s+(.+?)\s+<[^>]*>\s+(\d+)\s+([+-]\d{4})$/i', $meta, $m)) {
                continue;
            }

            if (strtolower($m[1]) !== $targetSha) {
                continue;
            }

            $message = preg_replace('/^(?:commit(?:\s+\([^)]*\))?|pull[^:]*|merge[^:]*|reset:\s*moving to|checkout:\s*moving from):\s*/i', '', $rawMsg) ?? $rawMsg;
            $message = trim($message);
            if (strcasecmp($message, 'Fast-forward') === 0) {
                $message = '';
            }
            $ts = (int) $m[3];
            $dateIso = $ts > 0 ? gmdate('c', $ts) : '';

            return [
                'message' => $message,
                'date' => $dateIso,
                'author' => trim($m[2]),
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $version
     * @return array{sha: string, full_sha: string, message: string, date: string, author: string, source: string}|null
     */
    private function readVersionCommit(array $version): ?array
    {
        $rawSha = trim((string) ($version['commit_sha'] ?? $version['commit'] ?? ''));
        if ($rawSha === '' || ! preg_match('/^[0-9a-f]{7,40}$/i', $rawSha)) {
            return null;
        }

        $sha = strtolower($rawSha);

        return [
            'sha' => substr($sha, 0, 7),
            'full_sha' => $sha,
            'message' => trim((string) ($version['commit_message'] ?? '')),
            'date' => trim((string) ($version['commit_date'] ?? $version['released_at'] ?? '')),
            'author' => trim((string) ($version['commit_author'] ?? '')),
            'source' => 'version_json',
        ];
    }

    /**
     * @return array{sha: string, full_sha: string, message: string, date: string, author: string, source: string}|null
     */
    private function normalizeCommit(mixed $raw, string $source): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $fullSha = strtolower(trim((string) ($raw['full_sha'] ?? $raw['sha'] ?? '')));
        if ($fullSha === '' || ! preg_match('/^[0-9a-f]{7,40}$/', $fullSha)) {
            return null;
        }

        return [
            'sha' => substr($fullSha, 0, 7),
            'full_sha' => $fullSha,
            'message' => trim((string) ($raw['message'] ?? '')),
            'date' => trim((string) ($raw['date'] ?? '')),
            'author' => trim((string) ($raw['author'] ?? '')),
            'source' => $source,
        ];
    }

    private function parseTimestamp(string $value): int
    {
        if (trim($value) === '') {
            return 0;
        }

        $ts = strtotime($value);

        return $ts === false ? 0 : $ts;
    }
}
