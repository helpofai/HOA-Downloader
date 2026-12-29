<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

class RelaySyncService
{
    /**
     * Built-in CDN & media upstream suffixes required for streaming/proxying across TB, YT, FB, IG, X, XH, and XNXX.
     *
     * @var list<string>
     */
    private const CDN_SUFFIXES = [
        'teraboxcdn.com',
        'teraboxcdn.net',
        'terabox.fun',
        '1024terabox.app',
        'baidupcs.com',
        'duboxcdn.com',
        'googlevideo.com',
        'youtube-nocookie.com',
        'ytimg.com',
        'fbcdn.net',
        'fbsbx.com',
        'cdninstagram.com',
        'twimg.com',
        'xhmediacdn.com',
        'xhcdn.com',
        'ahcdn.com',
        'xnxx-cdn.com',
        'xvideos-cdn.com',
    ];

    /**
     * Collect all unique normalized domain & subdomain suffixes across all 7 platforms.
     *
     * @return list<string>
     */
    public function collectAllRelaySuffixes(): array
    {
        $rawHosts = [];

        // 1. TeraBox (TB) domains + mirrors
        foreach ((array) config('terabox.supported_domains', []) as $host) {
            $rawHosts[] = (string) $host;
        }
        foreach ((array) config('terabox.mirror_origins', []) as $origin) {
            $rawHosts[] = (string) $origin;
        }

        // 2. YouTube (YT), Instagram (IG), X/Twitter (X)
        $platformDomains = config('terabox.platform_domains', []);
        if (is_array($platformDomains)) {
            foreach (['youtube', 'instagram', 'twitter'] as $plat) {
                foreach ((array) ($platformDomains[$plat] ?? []) as $host) {
                    $rawHosts[] = (string) $host;
                }
            }
        }

        // 2b. YouTube, Instagram & X/Twitter dedicated allowed hosts
        foreach (['youtube', 'instagram', 'twitter'] as $plat) {
            foreach ((array) config("terabox.{$plat}.allowed_hosts", []) as $host) {
                $rawHosts[] = (string) $host;
            }
        }

        // 3. Facebook (FB)
        foreach ((array) config('terabox.facebook.allowed_hosts', []) as $host) {
            $rawHosts[] = (string) $host;
        }

        // 4. xHamster (XH) domains + mirrors
        foreach ((array) config('terabox.xhamster.allowed_hosts', []) as $host) {
            $rawHosts[] = (string) $host;
        }
        foreach ((array) config('terabox.xhamster.mirror_origins', []) as $origin) {
            $rawHosts[] = (string) $origin;
        }

        // 4b. XNXX multi-domain hosts + mirrors
        foreach ((array) config('terabox.xnxx.allowed_hosts', []) as $host) {
            $rawHosts[] = (string) $host;
        }
        foreach ((array) config('terabox.xnxx.mirror_origins', []) as $origin) {
            $rawHosts[] = (string) $origin;
        }

        // 5. Required CDN media suffixes
        foreach (self::CDN_SUFFIXES as $cdn) {
            $rawHosts[] = $cdn;
        }

        $normalized = [];
        foreach ($rawHosts as $item) {
            $host = $this->normalizeHost($item);
            if ($host !== '' && ! in_array($host, $normalized, true)) {
                $normalized[] = $host;
            }
        }

        return $normalized;
    }

    /**
     * Rewrite ALLOWED_TARGET_SUFFIXES in cloudflare-worker/relay.js, relay-nodes/server.mjs,
     * and relay-nodes/relay.php to match active platform domains.
     *
     * When $overridePath is provided, only that file is rewritten (used by isolated tests).
     *
     * @return array{synced: bool, path: string, count: int, suffixes: list<string>, synced_files: list<string>}
     */
    public function syncRelayScript(?string $overridePath = null): array
    {
        $suffixes = $this->collectAllRelaySuffixes();
        $path = $overridePath ?: (string) config('terabox.relay_script_path', base_path('cloudflare-worker/relay.js'));
        $templatePath = base_path('cloudflare-worker/relay.js');

        if (! is_file($path)) {
            $dir = dirname($path);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_file($templatePath)) {
                @copy($templatePath, $path);
            }
        }

        $syncedFiles = [];
        $primarySynced = $this->writeSuffixAllowlist($path, $suffixes, true);
        if ($primarySynced) {
            $syncedFiles[] = $path;
        }

        // Also keep standalone Node.js & PHP multi-region relay allowlists in sync automatically
        if ($overridePath === null && config('terabox.sync_relay_nodes', true)) {
            $extraTargets = [
                base_path('relay-nodes/server.mjs'),
                base_path('relay-nodes/relay.php'),
            ];
            foreach ($extraTargets as $targetPath) {
                if (is_file($targetPath) && $this->writeSuffixAllowlist($targetPath, $suffixes, false)) {
                    $syncedFiles[] = $targetPath;
                }
            }
        }

        return [
            'synced' => $primarySynced,
            'path' => $path,
            'count' => count($suffixes),
            'suffixes' => $suffixes,
            'synced_files' => $syncedFiles,
        ];
    }

    /**
     * Rewrite `const ALLOWED_TARGET_SUFFIXES = [...]` in a single JS or PHP relay script.
     *
     * @param  list<string>  $suffixes
     */
    public function writeSuffixAllowlist(string $path, array $suffixes, bool $updateBrandMessage = false): bool
    {
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return false;
        }

        $escaped = array_map(
            static fn (string $s): string => "    '".str_replace("'", "\\'", $s)."',",
            $suffixes
        );
        $replacement = "const ALLOWED_TARGET_SUFFIXES = [\n".implode("\n", $escaped)."\n];";

        $updated = preg_replace('/const\s+ALLOWED_TARGET_SUFFIXES\s*=\s*\[[\s\S]*?\];/', $replacement, $content, 1, $count);
        if (! is_string($updated) || $count === 0) {
            return false;
        }

        if ($updateBrandMessage) {
            $updated = str_replace(
                'Target host is not in TeraBox allowlist',
                'Target host is not in HOA Downloader allowlist',
                $updated
            );
        }

        return file_put_contents($path, $updated, LOCK_EX) !== false;
    }

    public function normalizeHost(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);

        return is_string($host) ? strtolower(trim($host)) : '';
    }
}
