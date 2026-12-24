<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class SystemUpdaterService
{
    private const PROTECTED_PREFIXES = [
        '.env',
        '.git/',
        'storage/',
        'bootstrap/cache/',
        'node_modules/',
        'public/uploads/',
        'public/vendor/ffmpeg/',
    ];

    private const MAX_BACKUP_KEEP = 10;

    private string $basePath;

    private string $storageDir;

    private string $backupsDir;

    private string $tmpDir;

    private string $settingsFile;

    private string $historyFile;

    public function __construct(?string $basePath = null, ?string $storageDir = null)
    {
        $this->basePath = rtrim($basePath ?? base_path(), DIRECTORY_SEPARATOR);
        $this->storageDir = rtrim($storageDir ?? storage_path('app/updater'), DIRECTORY_SEPARATOR);
        $this->backupsDir = $this->storageDir.DIRECTORY_SEPARATOR.'backups';
        $this->tmpDir = $this->storageDir.DIRECTORY_SEPARATOR.'tmp';
        $this->settingsFile = $this->storageDir.DIRECTORY_SEPARATOR.'settings.json';
        $this->historyFile = $this->storageDir.DIRECTORY_SEPARATOR.'history.json';
    }

    /**
     * Ensure updater directories exist (shared-hosting safe).
     */
    public function ensureDirectories(): void
    {
        foreach ([$this->storageDir, $this->backupsDir, $this->tmpDir] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
    }

    /**
     * Read current installed version metadata from version.json.
     *
     * @return array<string, mixed>
     */
    public function currentVersion(): array
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.'version.json';
        $defaults = [
            'version' => '2.1.0',
            'channel' => 'stable',
            'released_at' => null,
            'repo' => 'helpofai/HOA-Downloader',
            'branch' => 'main',
            'min_php' => '8.3',
            'notes' => '',
        ];

        if (! is_file($path)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $version = $this->currentVersion();
        $defaults = [
            'repo' => (string) ($version['repo'] ?? 'helpofai/HOA-Downloader'),
            'branch' => (string) ($version['branch'] ?? 'main'),
            'channel' => (string) ($version['channel'] ?? 'stable'),
            'auto_backup_files' => true,
            'auto_backup_db' => true,
            'auto_migrate' => true,
            'auto_clear_cache' => true,
            'preserve_ffmpeg_wasm' => true,
            'keep_backups' => self::MAX_BACKUP_KEEP,
            'github_token' => '',
            'last_checked_at' => null,
            'last_check_result' => null,
        ];

        if (! is_file($this->settingsFile)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->settingsFile), true);

        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function saveSettings(array $overrides): array
    {
        $this->ensureDirectories();
        $current = $this->getSettings();
        $merged = array_merge($current, $overrides);
        $merged['keep_backups'] = max(2, min(30, (int) ($merged['keep_backups'] ?? self::MAX_BACKUP_KEEP)));
        file_put_contents($this->settingsFile, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $merged;
    }

    /**
     * Public-safe settings view (masks GitHub token).
     *
     * @return array<string, mixed>
     */
    public function getPublicSettings(): array
    {
        $settings = $this->getSettings();
        $settings['has_github_token'] = trim((string) ($settings['github_token'] ?? '')) !== '';
        unset($settings['github_token']);

        return $settings;
    }

    /**
     * Run shared-hosting compatibility & health preflight checks.
     *
     * @return array{ready: bool, checks: list<array{label: string, status: string, detail: string}>, environment: array<string, mixed>}
     */
    public function preflight(): array
    {
        $minPhp = (string) ($this->currentVersion()['min_php'] ?? '8.3');
        $phpOk = version_compare(PHP_VERSION, $minPhp, '>=');
        $zipOk = class_exists(ZipArchive::class);
        $curlOk = extension_loaded('curl');
        $opensslOk = extension_loaded('openssl');
        $pdoOk = extension_loaded('pdo');
        $jsonOk = extension_loaded('json');
        $mbstringOk = extension_loaded('mbstring');

        $this->ensureDirectories();
        $rootWritable = is_writable($this->basePath);
        $appWritable = is_writable($this->basePath.DIRECTORY_SEPARATOR.'app');
        $updaterWritable = is_writable($this->storageDir);
        $cacheWritable = is_writable($this->basePath.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache');

        $freeBytes = @disk_free_space($this->basePath);
        $freeMb = is_numeric($freeBytes) ? round($freeBytes / 1048576, 1) : null;
        $diskOk = $freeMb === null || $freeMb >= 100.0;

        $procOpen = function_exists('proc_open')
            && ! in_array('proc_open', array_map('trim', explode(',', strtolower((string) ini_get('disable_functions')))), true);

        $checks = [
            ['label' => "PHP Version (>= {$minPhp})", 'status' => $phpOk ? 'ok' : 'fail', 'detail' => 'Current: PHP '.PHP_VERSION],
            ['label' => 'ZipArchive Extension', 'status' => $zipOk ? 'ok' : 'fail', 'detail' => $zipOk ? 'Enabled (ZIP backup & extract ready)' : 'Missing php-zip extension'],
            ['label' => 'cURL / OpenSSL / PDO', 'status' => ($curlOk && $opensslOk && $pdoOk) ? 'ok' : 'fail', 'detail' => 'curl='.($curlOk ? 'yes' : 'no').', openssl='.($opensslOk ? 'yes' : 'no').', pdo='.($pdoOk ? 'yes' : 'no')],
            ['label' => 'mbstring / JSON', 'status' => ($mbstringOk && $jsonOk) ? 'ok' : 'fail', 'detail' => ($mbstringOk && $jsonOk) ? 'Enabled' : 'Required PHP extensions missing'],
            ['label' => 'Project Root Writable', 'status' => ($rootWritable && $appWritable) ? 'ok' : 'warn', 'detail' => ($rootWritable && $appWritable) ? 'Writable for file updates' : 'Check chmod 755 permissions on app/ and root'],
            ['label' => 'Updater Backup Storage', 'status' => ($updaterWritable && $cacheWritable) ? 'ok' : 'fail', 'detail' => ($updaterWritable && $cacheWritable) ? 'storage/app/updater writable' : 'Make storage/ and bootstrap/cache writable'],
            ['label' => 'Free Disk Space', 'status' => $diskOk ? 'ok' : 'warn', 'detail' => $freeMb !== null ? "{$freeMb} MB free (recommended >= 100 MB)" : 'Unavailable on this host'],
            ['label' => 'Shared Hosting Mode', 'status' => 'ok', 'detail' => $procOpen ? 'Pure PHP ready (proc_open also available)' : 'Pure PHP active (works without proc_open/SSH/git!)'],
        ];

        $ready = ! collect($checks)->contains(static fn (array $c): bool => $c['status'] === 'fail');

        return [
            'ready' => $ready,
            'checks' => $checks,
            'environment' => [
                'php_version' => PHP_VERSION,
                'db_driver' => (string) config('database.default'),
                'memory_limit' => (string) ini_get('memory_limit'),
                'max_execution_time' => (string) ini_get('max_execution_time'),
                'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
                'post_max_size' => (string) ini_get('post_max_size'),
                'free_disk_mb' => $freeMb,
                'proc_open' => $procOpen,
                'git_cli' => false,
            ],
        ];
    }

    /**
     * Inspect database migrations (applied vs pending) without spawning CLI processes.
     *
     * @return array{
     *     total: int,
     *     applied_count: int,
     *     pending_count: int,
     *     last_batch: int,
     *     items: list<array{name: string, status: string, batch: ?int}>
     * }
     */
    public function migrationStatus(): array
    {
        $migrationsDir = $this->basePath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
        $files = is_dir($migrationsDir) ? (glob($migrationsDir.DIRECTORY_SEPARATOR.'*.php') ?: []) : [];
        sort($files);

        $appliedMap = [];
        $lastBatch = 0;

        try {
            if (Schema::hasTable('migrations')) {
                $rows = DB::table('migrations')->orderBy('batch')->orderBy('migration')->get();
                foreach ($rows as $row) {
                    $batch = (int) $row->batch;
                    $appliedMap[(string) $row->migration] = $batch;
                    $lastBatch = max($lastBatch, $batch);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Updater migrationStatus could not query migrations table', ['error' => $e->getMessage()]);
        }

        $items = [];
        $appliedCount = 0;
        $pendingCount = 0;
        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $isApplied = array_key_exists($name, $appliedMap);
            if ($isApplied) {
                $appliedCount++;
            } else {
                $pendingCount++;
            }
            $items[] = [
                'name' => $name,
                'status' => $isApplied ? 'applied' : 'pending',
                'batch' => $isApplied ? $appliedMap[$name] : null,
            ];
        }

        return [
            'total' => count($items),
            'applied_count' => $appliedCount,
            'pending_count' => $pendingCount,
            'last_batch' => $lastBatch,
            'items' => $items,
        ];
    }

    /**
     * Check GitHub for newer release / latest commit on configured repo & branch.
     *
     * @return array<string, mixed>
     */
    public function checkForUpdates(): array
    {
        $settings = $this->getSettings();
        $current = $this->currentVersion();
        $repo = trim((string) $settings['repo']);
        $branch = trim((string) $settings['branch']) ?: 'main';
        $token = trim((string) ($settings['github_token'] ?? ''));

        if (! preg_match('#^[A-Za-z0-9._-]+/[A-Za-z0-9._-]+$#', $repo)) {
            throw new \RuntimeException("Invalid GitHub repository format: {$repo}. Use owner/repo.");
        }

        $headers = [
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'HOA-Downloader-Updater/'.$current['version'],
        ];
        if ($token !== '') {
            $headers['Authorization'] = "Bearer {$token}";
        }

        $latestRelease = null;
        $latestCommit = null;
        $remoteVersion = null;
        $downloadUrl = $token !== ''
            ? "https://api.github.com/repos/{$repo}/zipball/{$branch}"
            : "https://github.com/{$repo}/archive/refs/heads/{$branch}.zip";
        $notes = '';
        $source = 'github_api';

        // 1. Check latest GitHub Release (if any)
        $releaseResp = Http::withHeaders($headers)->timeout(15)->get("https://api.github.com/repos/{$repo}/releases/latest");
        if ($releaseResp->successful()) {
            $rel = $releaseResp->json();
            if (is_array($rel) && ! empty($rel['tag_name'])) {
                $latestRelease = [
                    'tag' => (string) $rel['tag_name'],
                    'name' => (string) ($rel['name'] ?? $rel['tag_name']),
                    'published_at' => (string) ($rel['published_at'] ?? ''),
                    'body' => mb_substr((string) ($rel['body'] ?? ''), 0, 2000),
                    'html_url' => (string) ($rel['html_url'] ?? ''),
                    'zipball_url' => (string) ($rel['zipball_url'] ?? ''),
                ];
                $remoteVersion = ltrim($latestRelease['tag'], 'vV');
                if ($latestRelease['zipball_url'] !== '') {
                    $downloadUrl = $latestRelease['zipball_url'];
                }
                $notes = $latestRelease['body'];
            }
        }

        // 2. Check latest branch commit
        $commitResp = Http::withHeaders($headers)->timeout(15)->get("https://api.github.com/repos/{$repo}/commits/{$branch}");
        if ($commitResp->successful()) {
            $commit = $commitResp->json();
            if (is_array($commit) && ! empty($commit['sha'])) {
                $latestCommit = [
                    'sha' => substr((string) $commit['sha'], 0, 7),
                    'full_sha' => (string) $commit['sha'],
                    'message' => strtok((string) ($commit['commit']['message'] ?? ''), "\r\n") ?: '',
                    'date' => (string) ($commit['commit']['committer']['date'] ?? ''),
                    'author' => (string) ($commit['commit']['author']['name'] ?? ''),
                ];
            }
        }

        // 3. Shared-hosting fallback: if api.github.com hits the 60 req/hr IP rate limit (HTTP 403),
        // fall back to the public Atom commit feed (not subject to API rate limits).
        if ($latestRelease === null && $latestCommit === null && in_array($commitResp->status(), [403, 429], true)) {
            $atomResp = Http::withHeaders([
                'User-Agent' => $headers['User-Agent'],
                'Accept' => 'application/atom+xml, application/xml, text/xml, */*',
            ])->timeout(15)->get("https://github.com/{$repo}/commits/{$branch}.atom");

            if ($atomResp->successful()) {
                $latestCommit = $this->parseGithubAtomLatestCommit($atomResp->body());
                if ($latestCommit !== null) {
                    $source = 'github_atom_fallback';
                    $downloadUrl = "https://github.com/{$repo}/archive/refs/heads/{$branch}.zip";
                }
            }
        }

        if ($latestRelease === null && $latestCommit === null) {
            $status = $commitResp->status();
            $isRateLimit = $status === 429
                || $commitResp->header('X-RateLimit-Remaining') === '0'
                || stripos($commitResp->body(), 'rate limit') !== false;
            $hint = $isRateLimit
                ? 'GitHub API rate limit reached on this shared hosting IP. Add an optional GitHub token in Settings or use Upload ZIP.'
                : 'Check repository name, branch, or add a GitHub token for private repos.';
            throw new \RuntimeException("Could not reach GitHub API for {$repo} (HTTP {$status}). {$hint}");
        }

        $hasNewRelease = $remoteVersion !== null && version_compare($remoteVersion, (string) $current['version'], '>');
        $result = [
            'ok' => true,
            'source' => $source,
            'checked_at' => now()->toIso8601String(),
            'repo' => $repo,
            'branch' => $branch,
            'current_version' => (string) $current['version'],
            'remote_version' => $remoteVersion,
            'update_available' => $hasNewRelease || ($latestRelease === null && $latestCommit !== null),
            'has_new_release' => $hasNewRelease,
            'latest_release' => $latestRelease,
            'latest_commit' => $latestCommit,
            'download_url' => $downloadUrl,
            'notes' => $notes !== '' ? $notes : ($latestCommit['message'] ?? ''),
        ];

        $this->saveSettings([
            'last_checked_at' => $result['checked_at'],
            'last_check_result' => $result,
        ]);

        return $result;
    }

    /**
     * Parse the newest commit entry from GitHub's public commits/{branch}.atom feed.
     *
     * @return array{sha: string, full_sha: string, message: string, date: string, author: string}|null
     */
    private function parseGithubAtomLatestCommit(string $xml): ?array
    {
        if (trim($xml) === '') {
            return null;
        }

        $prev = libxml_use_internal_errors(true);
        try {
            $feed = simplexml_load_string($xml);
            if ($feed === false || empty($feed->entry)) {
                return null;
            }
            $entry = $feed->entry[0];
            $id = (string) ($entry->id ?? '');
            $fullSha = '';
            if (preg_match('/([0-9a-f]{40})/i', $id, $m)) {
                $fullSha = strtolower($m[1]);
            }
            if ($fullSha === '') {
                return null;
            }

            return [
                'sha' => substr($fullSha, 0, 7),
                'full_sha' => $fullSha,
                'message' => trim((string) ($entry->title ?? '')),
                'date' => trim((string) ($entry->updated ?? '')),
                'author' => trim((string) ($entry->author->name ?? '')),
            ];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    /**
     * List saved backup snapshots (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        $this->ensureDirectories();
        $dirs = glob($this->backupsDir.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [];
        $list = [];

        foreach ($dirs as $dir) {
            $id = basename($dir);
            $metaPath = $dir.DIRECTORY_SEPARATOR.'meta.json';
            if (! is_file($metaPath)) {
                continue;
            }
            $meta = json_decode((string) file_get_contents($metaPath), true);
            if (! is_array($meta)) {
                continue;
            }
            $meta['id'] = $id;
            $meta['has_files_zip'] = is_file($dir.DIRECTORY_SEPARATOR.'files.zip');
            $meta['has_db_backup'] = ! empty($meta['db_file']) && is_file($dir.DIRECTORY_SEPARATOR.(string) $meta['db_file']);
            $meta['total_bytes'] = ($meta['has_files_zip'] ? (int) filesize($dir.DIRECTORY_SEPARATOR.'files.zip') : 0)
                + ($meta['has_db_backup'] ? (int) filesize($dir.DIRECTORY_SEPARATOR.(string) $meta['db_file']) : 0);
            $list[] = $meta;
        }

        usort($list, static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return $list;
    }

    /**
     * Validate a backup ID strictly (no traversal).
     */
    public function isValidBackupId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{8,80}$/', $id) === 1;
    }

    /**
     * Create a safe ZIP snapshot of application files and optionally the database.
     *
     * @param  list<string>|null  $onlyPaths  If provided, only backs up these relative paths (for fast pre-update snapshots).
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     * @return array<string, mixed>
     */
    public function createBackup(string $reason = 'manual', bool $includeDb = true, ?array $onlyPaths = null, ?callable $log = null): array
    {
        $this->ensureDirectories();
        $emit = $log ?? static function (): void {};

        $version = (string) ($this->currentVersion()['version'] ?? 'unknown');
        $id = 'bk_'.date('Ymd_His').'_'.substr(bin2hex(random_bytes(3)), 0, 6);
        $dir = $this->backupsDir.DIRECTORY_SEPARATOR.$id;
        if (! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("Unable to create backup directory: {$id}");
        }

        $zipPath = $dir.DIRECTORY_SEPARATOR.'files.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create backup ZIP archive.');
        }

        $fileCount = 0;
        $backedUpPaths = [];

        if ($onlyPaths !== null) {
            foreach ($onlyPaths as $rel) {
                $rel = $this->normalizeRelPath($rel);
                if ($rel === null || $this->isProtectedPath($rel, true)) {
                    continue;
                }
                $abs = $this->basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (is_file($abs)) {
                    $zip->addFile($abs, $rel);
                    $backedUpPaths[] = $rel;
                    $fileCount++;
                }
            }
        } else {
            $emit('info', 'Scanning application files for backup (skipping .env, storage, vendor, uploads)...', 12);
            $roots = ['app', 'bootstrap', 'config', 'database/migrations', 'public', 'resources', 'routes', 'tests'];
            foreach ($roots as $root) {
                $fullRoot = $this->basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $root);
                if (! is_dir($fullRoot)) {
                    continue;
                }
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($fullRoot, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $fileInfo) {
                    if (! $fileInfo->isFile()) {
                        continue;
                    }
                    $rel = $this->relativePath($fileInfo->getPathname());
                    if ($rel === null || $this->isProtectedPath($rel, true)) {
                        continue;
                    }
                    $zip->addFile($fileInfo->getPathname(), $rel);
                    $backedUpPaths[] = $rel;
                    $fileCount++;
                }
            }
            foreach (['composer.json', 'composer.lock', 'version.json', '.htaccess', 'artisan'] as $single) {
                $abs = $this->basePath.DIRECTORY_SEPARATOR.$single;
                if (is_file($abs)) {
                    $zip->addFile($abs, $single);
                    $backedUpPaths[] = $single;
                    $fileCount++;
                }
            }
        }

        $zip->close();
        $emit('ok', "Files backup saved ({$fileCount} files).", 28);

        $dbFile = null;
        if ($includeDb) {
            $emit('info', 'Creating database snapshot...', 32);
            $dbFile = $this->backupDatabase($dir, $emit);
        }

        $mig = $this->migrationStatus();
        $meta = [
            'id' => $id,
            'version' => $version,
            'reason' => $reason,
            'created_at' => now()->toIso8601String(),
            'file_count' => $fileCount,
            'db_driver' => (string) config('database.default'),
            'db_file' => $dbFile,
            'migration_batch' => $mig['last_batch'],
            'applied_migrations' => $mig['applied_count'],
            'partial' => $onlyPaths !== null,
            'files' => array_slice($backedUpPaths, 0, 500),
        ];
        file_put_contents($dir.DIRECTORY_SEPARATOR.'meta.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->pruneOldBackups((int) ($this->getSettings()['keep_backups'] ?? self::MAX_BACKUP_KEEP));
        $this->appendHistory('backup', 'ok', "Created backup {$id} ({$reason}, {$fileCount} files".($dbFile ? ' + DB' : '').')');

        return $meta;
    }

    /**
     * Get absolute path to a backup's files.zip (null if invalid/missing).
     */
    public function getBackupZipPath(string $id): ?string
    {
        if (! $this->isValidBackupId($id)) {
            return null;
        }
        $path = $this->backupsDir.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.'files.zip';

        return is_file($path) ? $path : null;
    }

    /**
     * Delete a backup snapshot safely.
     */
    public function deleteBackup(string $id): bool
    {
        if (! $this->isValidBackupId($id)) {
            return false;
        }
        $dir = $this->backupsDir.DIRECTORY_SEPARATOR.$id;
        if (! is_dir($dir)) {
            return false;
        }
        $this->deleteDirectory($dir);
        $this->appendHistory('backup_delete', 'ok', "Deleted backup {$id}");

        return true;
    }

    /**
     * Inspect an update ZIP package and list files (validating against Zip Slip traversal).
     *
     * @return array{root_prefix: string, entries: list<array{zip_path: string, target_path: string}>, skipped: int, version: ?string}
     */
    public function inspectUpdateZip(string $zipPath, bool $preserveFfmpeg = true): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is required to inspect update packages.');
        }

        $zip = new ZipArchive;
        $open = $zip->open($zipPath);
        if ($open !== true) {
            throw new \RuntimeException('Invalid or corrupted ZIP archive.');
        }

        try {
            $rawNames = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat) || empty($stat['name'])) {
                    continue;
                }
                $name = str_replace('\\', '/', (string) $stat['name']);
                if (str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                    throw new \RuntimeException("Unsafe path detected inside ZIP archive: {$name}");
                }
                if (str_ends_with($name, '/')) {
                    continue;
                }
                $rawNames[] = $name;
            }

            if ($rawNames === []) {
                throw new \RuntimeException('ZIP archive is empty.');
            }

            // Detect single top-level wrapper folder (e.g. "helpofai-HOA-Downloader-abc1234/")
            $firstSegments = array_unique(array_map(
                static fn (string $n): string => explode('/', $n, 2)[0],
                $rawNames
            ));
            $allHaveSlash = ! collect($rawNames)->contains(static fn (string $n): bool => ! str_contains($n, '/'));
            $rootPrefix = (count($firstSegments) === 1 && $allHaveSlash) ? reset($firstSegments).'/' : '';

            $entries = [];
            $skipped = 0;
            $detectedVersion = null;

            foreach ($rawNames as $name) {
                $rel = $rootPrefix !== '' && str_starts_with($name, $rootPrefix)
                    ? substr($name, strlen($rootPrefix))
                    : $name;
                $rel = $this->normalizeRelPath($rel);
                if ($rel === null || $this->isProtectedPath($rel, $preserveFfmpeg)) {
                    $skipped++;

                    continue;
                }
                $entries[] = [
                    'zip_path' => $name,
                    'target_path' => $rel,
                ];
                if ($rel === 'version.json') {
                    $vContent = $zip->getFromName($name);
                    if (is_string($vContent)) {
                        $decoded = json_decode($vContent, true);
                        if (is_array($decoded) && ! empty($decoded['version'])) {
                            $detectedVersion = (string) $decoded['version'];
                        }
                    }
                }
            }

            if ($entries === []) {
                throw new \RuntimeException('ZIP package contains no updatable application files.');
            }

            return [
                'root_prefix' => $rootPrefix,
                'entries' => $entries,
                'skipped' => $skipped,
                'version' => $detectedVersion,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Download a remote update ZIP (GitHub or HTTPS URL) into updater tmp directory.
     *
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     */
    public function downloadUpdateZip(string $url, ?string $bearerToken = null, ?callable $log = null): string
    {
        $this->ensureDirectories();
        $emit = $log ?? static function (): void {};

        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
            throw new \RuntimeException('Update package URL must use HTTPS.');
        }

        $targetFile = $this->tmpDir.DIRECTORY_SEPARATOR.'update_'.date('Ymd_His').'_'.bin2hex(random_bytes(3)).'.zip';
        $headers = [
            'User-Agent' => 'HOA-Downloader-Updater/'.($this->currentVersion()['version'] ?? '2.1.0'),
            'Accept' => 'application/vnd.github+json, application/zip, */*',
        ];
        if ($bearerToken !== null && trim($bearerToken) !== '') {
            $headers['Authorization'] = 'Bearer '.trim($bearerToken);
        }

        $emit('info', "Downloading package from {$parts['host']}...", 15);
        $resp = Http::withHeaders($headers)
            ->timeout(180)
            ->withOptions(['sink' => $targetFile, 'allow_redirects' => true])
            ->get($url);

        if (! $resp->successful() || ! is_file($targetFile) || filesize($targetFile) < 100) {
            @unlink($targetFile);
            throw new \RuntimeException("Failed to download update package (HTTP {$resp->status()}).");
        }

        $sizeMb = round(((int) filesize($targetFile)) / 1048576, 2);
        $emit('ok', "Downloaded update package ({$sizeMb} MB).", 25);

        return $targetFile;
    }

    /**
     * Safely apply an update ZIP with auto-backup, maintenance guard, migrations, and cache clearing.
     *
     * @param  array{backup_files?: bool, backup_db?: bool, run_migrations?: bool, clear_cache?: bool, preserve_ffmpeg?: bool, source?: string}  $options
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     * @return array<string, mixed>
     */
    public function applyZipUpdate(string $zipPath, array $options = [], ?callable $log = null): array
    {
        $emit = $log ?? static function (): void {};
        $startedAt = microtime(true);

        $backupFiles = (bool) ($options['backup_files'] ?? true);
        $backupDb = (bool) ($options['backup_db'] ?? true);
        $runMigrations = (bool) ($options['run_migrations'] ?? true);
        $clearCache = (bool) ($options['clear_cache'] ?? true);
        $preserveFfmpeg = (bool) ($options['preserve_ffmpeg'] ?? true);
        $source = (string) ($options['source'] ?? 'zip');

        $emit('step', 'Validating update ZIP archive & checking protected paths...', 30);
        $plan = $this->inspectUpdateZip($zipPath, $preserveFfmpeg);
        $entryCount = count($plan['entries']);
        $emit('ok', "Package valid: {$entryCount} file(s) to update, {$plan['skipped']} protected file(s) preserved"
            .($plan['version'] ? " (v{$plan['version']})" : '').'.', 36);

        $backupMeta = null;
        if ($backupFiles || $backupDb) {
            $emit('step', 'Creating automatic safety backup before applying update...', 40);
            $pathsToBackup = $backupFiles ? array_column($plan['entries'], 'target_path') : [];
            $backupMeta = $this->createBackup(
                reason: "pre-update-{$source}".($plan['version'] ? "-v{$plan['version']}" : ''),
                includeDb: $backupDb,
                onlyPaths: $backupFiles ? $pathsToBackup : [],
                log: $emit
            );
            $emit('ok', "Safety backup created: {$backupMeta['id']}", 50);
        }

        $enteredMaintenance = false;
        $updated = 0;

        try {
            if (is_file($this->basePath.DIRECTORY_SEPARATOR.'artisan') && ! app()->runningUnitTests()) {
                $emit('info', 'Enabling brief maintenance mode during file swap...', 54);
                try {
                    Artisan::call('down', ['--retry' => 15]);
                    $enteredMaintenance = true;
                } catch (\Throwable) {
                    // Continue safely if down fails on restricted hosts.
                }
            }

            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('Could not reopen update ZIP archive.');
            }

            $emit('step', "Applying {$entryCount} file(s) safely (keeping .env, DB & uploads untouched)...", 58);
            try {
                foreach ($plan['entries'] as $idx => $entry) {
                    $target = $this->basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $entry['target_path']);
                    $parent = dirname($target);
                    if (! is_dir($parent) && ! @mkdir($parent, 0755, true) && ! is_dir($parent)) {
                        throw new \RuntimeException("Unable to create directory: {$parent}");
                    }
                    $contents = $zip->getFromName($entry['zip_path']);
                    if ($contents === false) {
                        throw new \RuntimeException("Failed to read {$entry['zip_path']} from archive.");
                    }
                    $tmpTarget = $target.'.hoa_tmp';
                    if (@file_put_contents($tmpTarget, $contents) === false) {
                        throw new \RuntimeException("Permission denied writing: {$entry['target_path']}");
                    }
                    if (! @rename($tmpTarget, $target)) {
                        @unlink($tmpTarget);
                        if (@file_put_contents($target, $contents) === false) {
                            throw new \RuntimeException("Failed to replace file: {$entry['target_path']}");
                        }
                    }
                    $updated++;

                    if ($updated % 50 === 0 || $updated === $entryCount) {
                        $pct = 58 + (int) round(($idx + 1) / max(1, $entryCount) * 24);
                        $emit('info', "Updated {$updated}/{$entryCount} files...", $pct);
                    }
                }
            } finally {
                $zip->close();
            }

            $emit('ok', "All {$updated} file(s) updated cleanly.", 84);

            $migrationOutput = '';
            if ($runMigrations) {
                $emit('step', 'Checking & running pending database migrations...', 88);
                $migrationOutput = $this->runPendingMigrations($emit);
            }

            if ($clearCache) {
                $emit('step', 'Clearing application, config, route & view caches...', 94);
                $this->clearAllCaches();
                $emit('ok', 'Caches cleared.', 97);
            }

            $elapsed = round(microtime(true) - $startedAt, 2);
            $newVersion = (string) ($this->currentVersion()['version'] ?? 'unknown');
            $this->appendHistory('upgrade', 'ok', "Updated via {$source} ({$updated} files, now v{$newVersion}, {$elapsed}s)".($backupMeta ? " [backup: {$backupMeta['id']}]" : ''));
            $emit('ok', "Upgrade complete in {$elapsed}s! Installed version: v{$newVersion}", 100);

            return [
                'ok' => true,
                'source' => $source,
                'updated_files' => $updated,
                'skipped_files' => $plan['skipped'],
                'backup_id' => $backupMeta['id'] ?? null,
                'version' => $newVersion,
                'migration_output' => $migrationOutput,
                'elapsed_seconds' => $elapsed,
            ];
        } catch (\Throwable $e) {
            $emit('error', 'Upgrade failed: '.$e->getMessage(), 100);
            $this->appendHistory('upgrade', 'error', "Upgrade via {$source} failed: ".$e->getMessage());
            throw $e;
        } finally {
            if ($enteredMaintenance) {
                try {
                    Artisan::call('up');
                    $emit('info', 'Maintenance mode disabled — site is live.', 100);
                } catch (\Throwable) {
                    // Leave notice for operator.
                }
            }
        }
    }

    /**
     * Safely downgrade / rollback from a saved backup snapshot (files + optional database).
     *
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     * @return array<string, mixed>
     */
    public function rollbackFromBackup(string $backupId, bool $restoreDb = false, ?callable $log = null): array
    {
        $emit = $log ?? static function (): void {};
        if (! $this->isValidBackupId($backupId)) {
            throw new \RuntimeException('Invalid backup ID.');
        }

        $dir = $this->backupsDir.DIRECTORY_SEPARATOR.$backupId;
        $metaPath = $dir.DIRECTORY_SEPARATOR.'meta.json';
        $zipPath = $dir.DIRECTORY_SEPARATOR.'files.zip';

        if (! is_file($metaPath) || ! is_file($zipPath)) {
            throw new \RuntimeException("Backup {$backupId} is missing or incomplete.");
        }

        $meta = json_decode((string) file_get_contents($metaPath), true) ?: [];
        $emit('step', "Creating safety snapshot before downgrading to {$backupId}...", 15);
        $preRollback = $this->createBackup('pre-rollback', includeDb: $restoreDb, onlyPaths: null, log: null);
        $emit('ok', "Safety snapshot saved: {$preRollback['id']}", 30);

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException("Failed to open backup archive {$backupId}.");
        }

        $restored = 0;
        try {
            $emit('step', 'Restoring application files from snapshot...', 45);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (! is_string($name) || str_ends_with($name, '/')) {
                    continue;
                }
                $rel = $this->normalizeRelPath($name);
                if ($rel === null || $this->isProtectedPath($rel, true)) {
                    continue;
                }
                $contents = $zip->getFromIndex($i);
                if ($contents === false) {
                    continue;
                }
                $target = $this->basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                $parent = dirname($target);
                if (! is_dir($parent)) {
                    @mkdir($parent, 0755, true);
                }
                if (@file_put_contents($target, $contents) !== false) {
                    $restored++;
                }
            }
        } finally {
            $zip->close();
        }
        $emit('ok', "Restored {$restored} file(s) from {$backupId}.", 72);

        $dbRestored = false;
        if ($restoreDb && ! empty($meta['db_file'])) {
            $dbBackupPath = $dir.DIRECTORY_SEPARATOR.(string) $meta['db_file'];
            if (is_file($dbBackupPath)) {
                $emit('step', 'Restoring database from snapshot...', 82);
                $this->restoreDatabase($dbBackupPath, $emit);
                $dbRestored = true;
            } else {
                $emit('warn', 'Selected backup does not contain a database file — files restored only.', 82);
            }
        }

        $emit('step', 'Clearing caches...', 92);
        $this->clearAllCaches();
        $emit('ok', "Rollback to {$backupId} complete (v".($meta['version'] ?? '?').').', 100);
        $this->appendHistory('rollback', 'ok', "Rolled back to {$backupId} ({$restored} files".($dbRestored ? ' + DB' : '').", safety: {$preRollback['id']})");

        return [
            'ok' => true,
            'backup_id' => $backupId,
            'safety_backup_id' => $preRollback['id'],
            'restored_files' => $restored,
            'db_restored' => $dbRestored,
            'version' => (string) ($this->currentVersion()['version'] ?? 'unknown'),
        ];
    }

    /**
     * Run pending Laravel migrations safely (in-process, no SSH/proc_open required).
     *
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     */
    public function runPendingMigrations(?callable $log = null): string
    {
        $emit = $log ?? static function (): void {};
        $before = $this->migrationStatus();
        if ($before['pending_count'] === 0) {
            $emit('ok', 'Database is already up to date (0 pending migrations).', 92);

            return 'Nothing to migrate.';
        }

        $emit('info', "Running {$before['pending_count']} pending migration(s)...", 89);
        Artisan::call('migrate', ['--force' => true]);
        $output = trim(Artisan::output());
        foreach (preg_split('/\r\n|\r|\n/', $output) ?: [] as $line) {
            if (trim($line) !== '') {
                $emit('info', '  '.$line, 92);
            }
        }
        $emit('ok', 'Database migrations completed.', 93);
        $this->appendHistory('migrate', 'ok', "Ran {$before['pending_count']} pending migration(s).");

        return $output;
    }

    /**
     * Roll back the last migration batch safely.
     *
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     */
    public function rollbackLastMigrationBatch(?callable $log = null): string
    {
        $emit = $log ?? static function (): void {};
        $emit('step', 'Backing up database before rolling back last migration batch...', 25);
        $bk = $this->createBackup('pre-migration-rollback', includeDb: true, onlyPaths: [], log: $emit);

        $emit('info', 'Running migrate:rollback --step=1 --force...', 65);
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        $output = trim(Artisan::output());
        foreach (preg_split('/\r\n|\r|\n/', $output) ?: [] as $line) {
            if (trim($line) !== '') {
                $emit('info', '  '.$line, 85);
            }
        }
        $this->clearAllCaches();
        $emit('ok', "Migration rollback complete (safety DB backup: {$bk['id']}).", 100);
        $this->appendHistory('migrate_rollback', 'ok', "Rolled back 1 migration batch (backup: {$bk['id']}).");

        return $output;
    }

    public function clearAllCaches(): void
    {
        foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable) {
                // Keep going on shared hosts with partial cache drivers.
            }
        }
    }

    /**
     * @return list<array<string, string>>
     */
    public function getHistory(): array
    {
        if (! is_file($this->historyFile)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($this->historyFile), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function appendHistory(string $action, string $status, string $message): void
    {
        $this->ensureDirectories();
        $items = $this->getHistory();
        array_unshift($items, [
            'timestamp' => now()->toIso8601String(),
            'action' => $action,
            'status' => $status,
            'message' => $message,
        ]);
        $items = array_slice($items, 0, 50);
        @file_put_contents($this->historyFile, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Pure-PHP database backup supporting SQLite copy and MySQL SQL dump.
     *
     * @param  callable(string $level, string $msg, int $pct): void  $emit
     */
    private function backupDatabase(string $backupDir, callable $emit): ?string
    {
        $driver = (string) config('database.default');

        if ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            if ($dbPath === ':memory:' || ! is_file($dbPath)) {
                $emit('warn', 'SQLite database is in-memory or missing — skipping DB file copy.', 35);

                return null;
            }
            $filename = 'database.sqlite';
            if (@copy($dbPath, $backupDir.DIRECTORY_SEPARATOR.$filename)) {
                $emit('ok', 'SQLite database backed up cleanly.', 38);

                return $filename;
            }
            $emit('warn', 'Could not copy SQLite database file.', 38);

            return null;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            try {
                $filename = 'database.sql';
                $path = $backupDir.DIRECTORY_SEPARATOR.$filename;
                $fh = @fopen($path, 'wb');
                if ($fh === false) {
                    $emit('warn', 'Could not open SQL dump file for writing.', 38);

                    return null;
                }
                fwrite($fh, "-- HOA Downloader pure-PHP SQL backup\n-- Generated: ".now()->toIso8601String()."\nSET FOREIGN_KEY_CHECKS=0;\n\n");
                $tables = DB::select('SHOW TABLES');
                foreach ($tables as $row) {
                    $arr = (array) $row;
                    $table = (string) reset($arr);
                    $create = (array) (DB::selectOne("SHOW CREATE TABLE `{$table}`") ?? []);
                    $createSql = (string) ($create['Create Table'] ?? '');
                    if ($createSql !== '') {
                        fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");
                    }
                    $pdo = DB::connection()->getPdo();
                    foreach (DB::table($table)->cursor() as $record) {
                        $recArr = (array) $record;
                        $cols = implode('`, `', array_keys($recArr));
                        $vals = implode(', ', array_map(static function (mixed $v) use ($pdo): string {
                            if ($v === null) {
                                return 'NULL';
                            }

                            return $pdo->quote((string) $v);
                        }, array_values($recArr)));
                        fwrite($fh, "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$vals});\n");
                    }
                    fwrite($fh, "\n");
                }
                fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
                fclose($fh);
                $emit('ok', 'MySQL/MariaDB SQL dump saved (pure PHP, no mysqldump needed).', 38);

                return $filename;
            } catch (\Throwable $e) {
                $emit('warn', 'Database dump skipped: '.$e->getMessage(), 38);

                return null;
            }
        }

        $emit('warn', "Automatic DB backup not configured for driver '{$driver}'.", 38);

        return null;
    }

    /**
     * @param  callable(string $level, string $msg, int $pct): void  $emit
     */
    private function restoreDatabase(string $dbBackupPath, callable $emit): void
    {
        $driver = (string) config('database.default');
        if ($driver === 'sqlite' && str_ends_with($dbBackupPath, '.sqlite')) {
            $dbPath = (string) config('database.connections.sqlite.database');
            if ($dbPath !== ':memory:' && $dbPath !== '') {
                DB::disconnect();
                if (! @copy($dbBackupPath, $dbPath)) {
                    throw new \RuntimeException('Failed to restore SQLite database file.');
                }
                $emit('ok', 'SQLite database restored.', 88);
            }

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true) && str_ends_with($dbBackupPath, '.sql')) {
            $sql = (string) file_get_contents($dbBackupPath);
            DB::unprepared($sql);
            $emit('ok', 'MySQL/MariaDB database restored.', 88);

            return;
        }

        $emit('warn', 'Database restore skipped: driver/backup format mismatch.', 88);
    }

    private function isProtectedPath(string $relPath, bool $preserveFfmpeg): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $relPath), '/');
        if ($normalized === '' || $normalized === '.env') {
            return true;
        }
        if (str_starts_with($normalized, '.env.')) {
            return true;
        }
        if (preg_match('#^database/.*\.sqlite#i', $normalized) === 1) {
            return true;
        }
        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if ($prefix === 'public/vendor/ffmpeg/' && ! $preserveFfmpeg) {
                continue;
            }
            if ($normalized === rtrim($prefix, '/') || str_starts_with($normalized, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeRelPath(string $path): ?string
    {
        $clean = str_replace('\\', '/', trim($path));
        $clean = ltrim($clean, '/');
        if ($clean === '' || str_contains($clean, "\0") || preg_match('#(^|/)\.\.(/|$)#', $clean)) {
            return null;
        }

        return $clean;
    }

    private function relativePath(string $absPath): ?string
    {
        $base = rtrim(str_replace('\\', '/', $this->basePath), '/').'/';
        $norm = str_replace('\\', '/', $absPath);
        if (! str_starts_with($norm, $base)) {
            return null;
        }

        return substr($norm, strlen($base));
    }

    private function pruneOldBackups(int $keep): void
    {
        $backups = $this->listBackups();
        if (count($backups) <= $keep) {
            return;
        }
        foreach (array_slice($backups, $keep) as $old) {
            if (! empty($old['id']) && $this->isValidBackupId((string) $old['id'])) {
                $this->deleteDirectory($this->backupsDir.DIRECTORY_SEPARATOR.$old['id']);
            }
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
