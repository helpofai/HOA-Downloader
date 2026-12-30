<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YtDlp;

use App\Services\FfmpegService;
use App\Services\Proxy\ProxyPoolService;
use App\Services\SettingsService;
use Composer\CaBundle\CaBundle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * ============================================================================
 * HOA Downloader — Optional Self-Hosted yt-dlp Engine Service
 * ============================================================================
 * Purpose:
 *   Provides a 100% self-hosted (zero third-party APIs, zero fees, zero quotas)
 *   yt-dlp helper binary wrapper — mirroring how FfmpegService detects bin/ffmpeg.
 *   Pure-PHP extractors stay primary by default; yt-dlp runs only when enabled
 *   and a usable binary + proc_open() are available.
 *
 * Security / Key Invariants:
 *   - Uses strict array-argv proc_open() (never shell string interpolation).
 *   - Writes temporary Netscape cookie jars with chmod 0600 and deletes them
 *     unconditionally inside finally {}.
 *   - Logs all activity & errors strictly redacted via YtDlpLogService.
 *   - Validates URLs to http:// or https:// only (blocks file://, ftp://, etc.).
 *
 * Related Files:
 *   - app/Services/YtDlp/YtDlpFormatMapper.php
 *   - app/Services/YtDlp/YtDlpLogService.php
 *   - app/Http/Controllers/Admin/YtDlpAdminController.php
 *   - app/Services/YouTube/YouTubeMediaExtractor.php
 *   - app/Services/Xhamster/XhamsterMediaExtractor.php
 * ============================================================================
 */
class YtDlpService
{
    public const SUPPORTED_PLATFORMS = ['youtube', 'xhamster', 'xnxx', 'facebook', 'instagram', 'twitter'];

    public const SUPPORTED_MODES = ['fallback', 'always', 'off'];

    private const PY39_COMPAT_ZIPAPP_URL = 'https://github.com/yt-dlp/yt-dlp/releases/download/2025.10.14/yt-dlp';

    private const LATEST_ZIPAPP_URL = 'https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp';

    private const VERSION_CACHE_KEY = 'terabox:ytdlp:version';

    private const SPAWN_CACHE_KEY = 'terabox:ytdlp:proc_spawn_ok';

    public function __construct(
        private ?YtDlpLogService $logger = null,
        private ?YtDlpFormatMapper $mapper = null,
    ) {
        $this->logger ??= new YtDlpLogService;
        $this->mapper ??= new YtDlpFormatMapper;
    }

    // ------------------------------------------------------------------------
    // 1. Environment, Binary & Preflight Detection
    // ------------------------------------------------------------------------
    public function canExecuteProcesses(): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }
        $disabled = (string) ini_get('disable_functions');
        if ($disabled !== '') {
            $list = array_map('trim', explode(',', strtolower($disabled)));
            if (in_array('proc_open', $list, true)) {
                return false;
            }
        }

        return true;
    }

    public function resolveBinaryPath(): ?string
    {
        $candidates = [];
        $configured = config('terabox.ytdlp.binary_path');
        if (is_string($configured) && trim($configured) !== '') {
            $candidates[] = trim($configured);
        }

        $candidates[] = base_path('bin/yt-dlp');
        $candidates[] = base_path('bin/yt-dlp.exe');
        $candidates[] = storage_path('bin/yt-dlp');
        $candidates[] = storage_path('bin/yt-dlp.exe');
        $candidates[] = '/usr/local/bin/yt-dlp';
        $candidates[] = '/usr/bin/yt-dlp';
        $candidates[] = '/opt/homebrew/bin/yt-dlp';

        foreach (array_unique($candidates) as $candidate) {
            if (! is_file($candidate)) {
                continue;
            }
            if (DIRECTORY_SEPARATOR === '/' && ! is_executable($candidate) && ! $this->isRunnableZipapp($candidate)) {
                continue;
            }

            return $candidate;
        }

        // Check system PATH safely when proc_open is available
        if ($this->canExecuteProcesses()) {
            $probe = $this->runCommand(DIRECTORY_SEPARATOR === '\\' ? ['where', 'yt-dlp'] : ['which', 'yt-dlp'], 4);
            if ($probe['exit_code'] === 0 && trim($probe['stdout']) !== '') {
                $first = trim((string) strtok($probe['stdout'], "\r\n"));
                if ($first !== '' && is_file($first)) {
                    return $first;
                }
            }
        }

        return null;
    }

    public function detectJsRuntime(): ?string
    {
        $configured = config('terabox.ytdlp.js_runtime');
        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }
        if (! $this->canExecuteProcesses()) {
            return null;
        }
        foreach (['deno', 'node', 'bun'] as $rt) {
            $res = $this->runCommand(DIRECTORY_SEPARATOR === '\\' ? ['where', $rt] : ['which', $rt], 3);
            if ($res['exit_code'] === 0 && trim($res['stdout']) !== '') {
                return $rt;
            }
        }

        return null;
    }

    /**
     * Detect whether yt-dlp has curl_cffi TLS-fingerprint impersonation targets installed.
     */
    public function detectImpersonateSupport(bool $forceRefresh = false): bool
    {
        $bin = $this->resolveBinaryPath();
        if ($bin === null || ! $this->canExecuteProcesses()) {
            return false;
        }
        $cacheKey = 'terabox:ytdlp:impersonate_ready:'.md5($bin);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return (bool) Cache::remember($cacheKey, 600, function () use ($bin): bool {
            $res = $this->runCommand([...$this->buildInvocation($bin), '--list-impersonate-targets'], 8);
            if ($res['exit_code'] !== 0) {
                return false;
            }
            $out = strtolower($res['stdout']);

            return str_contains($out, 'chrome') && ! str_contains($out, 'unavailable');
        });
    }

    public function version(bool $forceRefresh = false): ?string
    {
        $bin = $this->resolveBinaryPath();
        if ($bin === null || ! $this->canExecuteProcesses()) {
            return null;
        }
        if ($forceRefresh) {
            Cache::forget(self::VERSION_CACHE_KEY);
        }

        $cached = Cache::remember(self::VERSION_CACHE_KEY, 600, function () use ($bin): string {
            $res = $this->runCommand([...$this->buildInvocation($bin), '--version'], 12);

            return $res['exit_code'] === 0 ? trim($res['stdout']) : '';
        });

        return $cached !== '' ? $cached : null;
    }

    public function isAvailableFor(string $platform): bool
    {
        $settings = $this->settings();
        if (empty($settings['enabled']) || ($settings['mode'] ?? 'off') === 'off') {
            return false;
        }
        if (! in_array(strtolower($platform), $settings['platforms'] ?? [], true)) {
            return false;
        }

        return $this->canExecuteProcesses() && $this->resolveBinaryPath() !== null;
    }

    public function getMode(): string
    {
        $settings = $this->settings();

        return ! empty($settings['enabled']) ? (string) ($settings['mode'] ?? 'fallback') : 'off';
    }

    /**
     * Full health & preflight snapshot rendered inside /admin#ytdlp.
     *
     * @return array<string, mixed>
     */
    /**
     * Actually test spawning a harmless command via proc_open() to detect OS/StackCP
     * sandboxes where function_exists('proc_open') is true yet spawning returns false.
     */
    public function probeProcOpenSpawn(bool $forceRefresh = false): bool
    {
        if (! $this->canExecuteProcesses()) {
            return false;
        }
        if ($forceRefresh) {
            Cache::forget(self::SPAWN_CACHE_KEY);
        }

        return (bool) Cache::remember(self::SPAWN_CACHE_KEY, 300, function (): bool {
            // Test an external OS binary (not PHP_BINARY) because some shared hosts
            // allow spawning PHP itself while blocking python3/yt-dlp/ffmpeg.
            $cmd = DIRECTORY_SEPARATOR === '\\'
                ? ['where', 'where']
                : (is_file('/bin/echo') ? ['/bin/echo', 'ok'] : ['/usr/bin/python3', '--version']);
            $res = $this->runCommand($cmd, 4);

            return $res['exit_code'] === 0;
        });
    }

    public function status(bool $forceRefresh = false): array
    {
        $settings = $this->settings();
        $procOpen = $this->canExecuteProcesses();
        $procSpawn = $procOpen ? $this->probeProcOpenSpawn($forceRefresh) : false;
        $bin = $this->resolveBinaryPath();
        $ver = $forceRefresh ? $this->version(true) : ($bin !== null && $procSpawn ? $this->version(false) : null);
        $jsRuntime = $procSpawn ? $this->detectJsRuntime() : null;
        $ffmpeg = app(FfmpegService::class)->status();
        $tmpDir = storage_path('app/ytdlp-tmp');
        $tmpWritable = is_dir($tmpDir) ? is_writable($tmpDir) : is_writable(storage_path('app'));

        $ready = $procOpen && $procSpawn && $bin !== null && ! empty($settings['enabled']) && $settings['mode'] !== 'off';
        $unexecFile = null;
        if ($bin === null) {
            foreach ([base_path('bin/yt-dlp'), base_path('bin/yt-dlp.exe')] as $cand) {
                if (is_file($cand)) {
                    $unexecFile = $cand;
                    break;
                }
            }
        }

        return [
            'ready' => $ready,
            'enabled' => (bool) $settings['enabled'],
            'mode' => (string) $settings['mode'],
            'proc_open' => $procOpen,
            'proc_open_spawn' => $procSpawn,
            'binary_path' => $bin,
            'binary_not_executable' => $unexecFile,
            'version' => $ver,
            'js_runtime' => $jsRuntime,
            'impersonate_ready' => $procSpawn && $bin !== null ? $this->detectImpersonateSupport($forceRefresh) : false,
            'python_binary' => $procSpawn ? $this->detectPythonBinary() : null,
            'ffmpeg_ready' => ! empty($ffmpeg['server_ready']),
            'ffmpeg_path' => $ffmpeg['binary_path'] ?? null,
            'pot_provider_url' => $settings['pot_provider_url'],
            'tmp_writable' => $tmpWritable,
            'platforms' => $settings['platforms'],
            'log_enabled' => (bool) $settings['log_enabled'],
        ];
    }

    // ------------------------------------------------------------------------
    // 2. Extraction & Live Tester
    // ------------------------------------------------------------------------
    /**
     * Extract media JSON via yt-dlp and map into platform extractor format.
     *
     * @return array<string, mixed>|null
     */
    public function extract(string $url, string $platform): ?array
    {
        $raw = $this->dumpJson($url, $platform);
        if (! $raw['ok'] || ! is_array($raw['json'])) {
            return null;
        }

        return match (strtolower($platform)) {
            'youtube' => $this->mapper->mapYouTube($raw['json'], $url),
            'xhamster' => $this->mapper->mapXhamster($raw['json'], $url),
            'xnxx' => $this->mapper->mapXnxx($raw['json'], $url),
            'instagram' => $this->mapper->mapInstagram($raw['json'], $url),
            'twitter' => $this->mapper->mapTwitter($raw['json'], $url),
            default => $raw['json'],
        };
    }

    /**
     * Execute `yt-dlp --dump-json` safely and return structured diagnostics.
     *
     * @return array{ok: bool, duration_ms: int, json: array<string, mixed>|null, error: ?string, stderr: string, exit_code: int}
     */
    public function dumpJson(string $url, string $platform = 'youtube'): array
    {
        $started = microtime(true);
        if (! $this->isValidHttpUrl($url)) {
            return ['ok' => false, 'duration_ms' => 0, 'json' => null, 'error' => 'Only http:// or https:// URLs are allowed.', 'stderr' => '', 'exit_code' => -1];
        }
        if (! $this->canExecuteProcesses()) {
            return ['ok' => false, 'duration_ms' => 0, 'json' => null, 'error' => 'PHP proc_open() is disabled on this hosting.', 'stderr' => '', 'exit_code' => -1];
        }
        $bin = $this->resolveBinaryPath();
        if ($bin === null) {
            return ['ok' => false, 'duration_ms' => 0, 'json' => null, 'error' => 'yt-dlp binary not found. Place it in bin/yt-dlp or configure YTDLP_PATH.', 'stderr' => '', 'exit_code' => -1];
        }

        $settings = $this->settings();
        $cookieFile = null;

        try {
            $args = [
                ...$this->buildInvocation($bin),
                '--dump-json',
                '--no-playlist',
                '--no-warnings',
                '--skip-download',
                '--no-progress',
                '--socket-timeout', (string) min(30, max(5, (int) ($settings['timeout'] ?? 45))),
            ];

            if (! empty($settings['auto_geo_bypass'])) {
                $args[] = '--geo-bypass';
            }

            if (! empty($settings['use_impersonate']) && $this->detectImpersonateSupport()) {
                $impTarget = preg_replace('/[^a-z0-9_.:-]/i', '', (string) ($settings['impersonate'] ?? 'chrome')) ?: 'chrome';
                $args[] = '--impersonate';
                $args[] = $impTarget;
            }

            $jsRt = $this->detectJsRuntime();
            if ($jsRt !== null) {
                $args[] = '--js-runtimes';
                $args[] = $jsRt;
            }

            if (! empty($settings['pot_provider_url']) && strtolower($platform) === 'youtube') {
                $args[] = '--extractor-args';
                $args[] = 'youtubepot-bgutilhttp:base_url='.$settings['pot_provider_url'];
            }

            if (! empty($settings['player_clients']) && strtolower($platform) === 'youtube') {
                $clients = preg_replace('/[^a-z0-9_,.-]/i', '', (string) $settings['player_clients']);
                if ($clients !== '') {
                    $args[] = '--extractor-args';
                    $args[] = 'youtube:player_client='.$clients;
                }
            }

            if (! empty($settings['use_proxy_pool'])) {
                $proxyUrl = $this->resolveProxyForPlatform($platform);
                if ($proxyUrl !== null) {
                    $args[] = '--proxy';
                    $args[] = $proxyUrl;
                }
            }

            if (! empty($settings['use_platform_cookies'])) {
                $cookieHeader = $this->resolveCookieForPlatform($platform);
                if ($cookieHeader !== null) {
                    $cookieFile = $this->writeTempCookieFile($cookieHeader, $url);
                    if ($cookieFile !== null) {
                        $args[] = '--cookies';
                        $args[] = $cookieFile;
                    }
                }
            }

            $args[] = '--';
            $args[] = $url;

            $res = $this->runCommand($args, max(10, min(180, (int) ($settings['timeout'] ?? 45))));
            $durationMs = (int) round((microtime(true) - $started) * 1000);

            if ($res['exit_code'] !== 0) {
                $err = $this->logger->redact(trim($res['stderr']) ?: "yt-dlp exited with code {$res['exit_code']}.");
                $this->logger->record('WARNING', $platform, 'dump_json', $err, ['url' => $url, 'exit_code' => $res['exit_code']], $durationMs);

                return ['ok' => false, 'duration_ms' => $durationMs, 'json' => null, 'error' => $err, 'stderr' => $err, 'exit_code' => $res['exit_code']];
            }

            $json = json_decode(trim($res['stdout']), true);
            if (! is_array($json)) {
                $msg = 'yt-dlp returned invalid JSON output.';
                $this->logger->record('ERROR', $platform, 'dump_json', $msg, ['url' => $url], $durationMs);

                return ['ok' => false, 'duration_ms' => $durationMs, 'json' => null, 'error' => $msg, 'stderr' => $this->logger->redact($res['stderr']), 'exit_code' => $res['exit_code']];
            }

            $fmtCount = is_array($json['formats'] ?? null) ? count($json['formats']) : 0;
            $this->logger->record('INFO', $platform, 'dump_json', "Extracted {$fmtCount} format(s) cleanly.", [
                'url' => $url,
                'title' => mb_substr((string) ($json['title'] ?? ''), 0, 80),
                'formats' => $fmtCount,
            ], $durationMs);

            return ['ok' => true, 'duration_ms' => $durationMs, 'json' => $json, 'error' => null, 'stderr' => $this->logger->redact($res['stderr']), 'exit_code' => 0];
        } finally {
            if ($cookieFile !== null && is_file($cookieFile)) {
                @unlink($cookieFile);
            }
        }
    }

    /**
     * Run `yt-dlp -U` safely from /admin#ytdlp to update the local binary.
     *
     * @return array{ok: bool, output: string, version: ?string, duration_ms: int}
     */
    public function selfUpdate(): array
    {
        $started = microtime(true);
        $bin = $this->resolveBinaryPath();
        if ($bin === null || ! $this->canExecuteProcesses()) {
            return ['ok' => false, 'output' => 'yt-dlp binary is missing or proc_open() is disabled.', 'version' => null, 'duration_ms' => 0];
        }

        // Prevent `yt-dlp -U` from self-bricking on Python 3.9/3.10 shared hosting
        if ($this->isRunnableZipapp($bin)) {
            $pyVer = $this->detectPythonVersion();
            if ($pyVer !== null && version_compare($pyVer, '3.11.0', '<')) {
                return [
                    'ok' => false,
                    'output' => "Skipped self-update: server Python is {$pyVer}, so yt-dlp must stay pinned at 2025.10.14 (latest yt-dlp requires Python 3.11+).",
                    'version' => $this->version(false),
                    'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                ];
            }
        }

        $res = $this->runCommand([...$this->buildInvocation($bin), '-U'], 60);
        $durationMs = (int) round((microtime(true) - $started) * 1000);
        $combined = $this->logger->redact(trim($res['stdout']."\n".$res['stderr']));
        $ver = $this->version(true);

        $this->logger->record($res['exit_code'] === 0 ? 'INFO' : 'WARNING', 'system', 'self_update', $combined ?: 'Update finished.', ['version' => $ver], $durationMs);

        return [
            'ok' => $res['exit_code'] === 0,
            'output' => $combined ?: 'Done.',
            'version' => $ver,
            'duration_ms' => $durationMs,
        ];
    }

    /**
     * Download the official standalone yt-dlp binary matching this server's OS/arch
     * directly into bin/ (yt-dlp on Linux/macOS, yt-dlp.exe on Windows).
     *
     * @return array{ok: bool, asset: string, path: string, version: ?string, bytes: int, duration_ms: int, message: string}
     */
    public function installOfficialBinary(): array
    {
        $started = microtime(true);
        $asset = $this->detectOfficialAssetName();
        $isWin = PHP_OS_FAMILY === 'Windows';
        $binDir = base_path('bin');
        $destPath = $binDir.DIRECTORY_SEPARATOR.($isWin ? 'yt-dlp.exe' : 'yt-dlp');
        $tmpPath = $destPath.'.download.'.Str::random(8);
        $downloadUrl = "https://github.com/yt-dlp/yt-dlp/releases/latest/download/{$asset}";

        if (! is_dir($binDir) && ! @mkdir($binDir, 0755, true) && ! is_dir($binDir)) {
            return [
                'ok' => false,
                'asset' => $asset,
                'path' => $destPath,
                'version' => null,
                'bytes' => 0,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'message' => 'Could not create bin/ directory (check folder write permissions).',
            ];
        }

        if (! is_writable($binDir)) {
            return [
                'ok' => false,
                'asset' => $asset,
                'path' => $destPath,
                'version' => null,
                'bytes' => 0,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'message' => 'The bin/ directory is not writable by PHP.',
            ];
        }

        try {
            $verify = config('terabox.verify_ssl', true)
                ? CaBundle::getSystemCaRootBundlePath()
                : false;

            $resp = Http::withHeaders([
                'User-Agent' => 'HOA-Downloader-YtDlp-Installer/1.0',
                'Accept' => 'application/octet-stream',
            ])->timeout(120)->withOptions([
                'verify' => $verify,
                'connect_timeout' => 15,
                'allow_redirects' => true,
                'sink' => $tmpPath,
            ])->get($downloadUrl);

            $durationMs = (int) round((microtime(true) - $started) * 1000);
            $bytes = is_file($tmpPath) ? (int) filesize($tmpPath) : 0;

            // Reject HTTP failures or tiny HTML/error bodies so we never corrupt an existing binary
            if (! $resp->successful() || $bytes < 1024 * 1024) {
                $err = ! $resp->successful()
                    ? "GitHub release download failed (HTTP {$resp->status()})."
                    : "Downloaded file was unexpectedly small ({$bytes} bytes) — aborted safely.";
                $this->logger->record('ERROR', 'system', 'install_binary', $err, ['asset' => $asset, 'bytes' => $bytes], $durationMs);

                return [
                    'ok' => false,
                    'asset' => $asset,
                    'path' => $destPath,
                    'version' => null,
                    'bytes' => $bytes,
                    'duration_ms' => $durationMs,
                    'message' => $err,
                ];
            }

            if (! @rename($tmpPath, $destPath)) {
                return [
                    'ok' => false,
                    'asset' => $asset,
                    'path' => $destPath,
                    'version' => null,
                    'bytes' => $bytes,
                    'duration_ms' => $durationMs,
                    'message' => 'Failed to move downloaded binary into bin/.',
                ];
            }

            if (! $isWin) {
                @chmod($destPath, 0755);
            }
            clearstatcache(true, $destPath);

            // Probe the freshly installed binary directly and log real stderr/exit code
            $probe = $this->canExecuteProcesses()
                ? $this->runCommand([...$this->buildInvocation($destPath), '--version'], 12)
                : ['exit_code' => -1, 'stdout' => '', 'stderr' => 'PHP proc_open() is disabled.'];
            $ver = ($probe['exit_code'] === 0 && trim($probe['stdout']) !== '') ? trim($probe['stdout']) : null;
            $pythonBin = $this->detectPythonBinary();

            // Shared-hosting fallback (CloudLinux/noexec/old glibc): install pure-Python zipapp `yt-dlp`
            // Automatically pins 2025.10.14 when server only has Python 3.9/3.10 (latest requires 3.11+)
            $pythonVer = $pythonBin !== null ? $this->detectPythonVersion($pythonBin) : null;
            if ($ver === null && ! $isWin && $this->canExecuteProcesses() && $pythonBin !== null) {
                $usePinned = $pythonVer !== null && version_compare($pythonVer, '3.11.0', '<');
                $zipUrl = $usePinned ? self::PY39_COMPAT_ZIPAPP_URL : self::LATEST_ZIPAPP_URL;
                $zipLabel = $usePinned ? 'yt-dlp 2025.10.14 (Python 3.9 zipapp)' : 'yt-dlp (Python zipapp)';
                $zipTmp = $destPath.'.zipapp.'.Str::random(8);
                try {
                    $zipResp = Http::withHeaders([
                        'User-Agent' => 'HOA-Downloader-YtDlp-Installer/1.0',
                        'Accept' => 'application/octet-stream',
                    ])->timeout(120)->withOptions([
                        'verify' => $verify,
                        'connect_timeout' => 15,
                        'allow_redirects' => true,
                        'sink' => $zipTmp,
                    ])->get($zipUrl);

                    $zipBytes = is_file($zipTmp) ? (int) filesize($zipTmp) : 0;
                    if ($zipResp->successful() && $zipBytes > 512 * 1024 && @rename($zipTmp, $destPath)) {
                        @chmod($destPath, 0755);
                        clearstatcache(true, $destPath);
                        $zipProbe = $this->runCommand([$pythonBin, $destPath, '--version'], 12);
                        if ($zipProbe['exit_code'] === 0 && trim($zipProbe['stdout']) !== '') {
                            $asset = $zipLabel;
                            $bytes = $zipBytes;
                            $ver = trim($zipProbe['stdout']);
                            $probe = $zipProbe;
                        } else {
                            $probe = $zipProbe;
                        }
                    }
                } catch (\Throwable) {
                    // Keep original probe details for logging below
                } finally {
                    if (is_file($zipTmp)) {
                        @unlink($zipTmp);
                    }
                }
            }

            Cache::forget(self::VERSION_CACHE_KEY);
            if ($ver !== null) {
                Cache::put(self::VERSION_CACHE_KEY, $ver, 600);
            }

            $perms = is_file($destPath) ? substr(sprintf('%o', (int) fileperms($destPath)), -4) : null;
            $note = $ver !== null
                ? "Installed {$asset} v{$ver} into bin/."
                : ($this->canExecuteProcesses()
                    ? "Downloaded {$asset} into bin/, but --version probe failed (exit {$probe['exit_code']})."
                    : "Downloaded {$asset} into bin/, but PHP proc_open() is disabled.");

            $this->logger->record($ver !== null ? 'INFO' : 'WARNING', 'system', 'install_binary', $note, [
                'asset' => $asset,
                'bytes' => $bytes,
                'version' => $ver,
                'perms' => $perms,
                'is_executable' => is_executable($destPath),
                'python3' => $pythonBin,
                'python_version' => $pythonVer,
                'exit_code' => $probe['exit_code'],
                'stderr' => mb_substr(trim($probe['stderr']), 0, 400),
            ], $durationMs);

            return [
                'ok' => $ver !== null || ! $this->canExecuteProcesses(),
                'asset' => $asset,
                'path' => $destPath,
                'version' => $ver,
                'bytes' => $bytes,
                'duration_ms' => $durationMs,
                'message' => $note.($ver === null && trim($probe['stderr']) !== '' ? ' '.mb_substr(trim($probe['stderr']), 0, 200) : ''),
            ];
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $started) * 1000);
            $msg = $this->logger->redact('Binary download failed: '.$e->getMessage());
            $this->logger->record('ERROR', 'system', 'install_binary', $msg, ['asset' => $asset], $durationMs);

            return [
                'ok' => false,
                'asset' => $asset,
                'path' => $destPath,
                'version' => null,
                'bytes' => 0,
                'duration_ms' => $durationMs,
                'message' => $msg,
            ];
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    public function detectOfficialAssetName(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'yt-dlp.exe';
        }
        if (PHP_OS_FAMILY === 'Darwin') {
            return 'yt-dlp_macos';
        }
        $machine = strtolower(php_uname('m'));
        if (str_contains($machine, 'aarch64') || str_contains($machine, 'arm64')) {
            return 'yt-dlp_linux_aarch64';
        }

        return 'yt-dlp_linux';
    }

    // ------------------------------------------------------------------------
    // 3. Internal Helpers (Process, Proxy, Temp Netscape Cookie Jar)
    // ------------------------------------------------------------------------
    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        return app(SettingsService::class)->getYtDlpSettings();
    }

    private function isValidHttpUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host !== '' && in_array($scheme, ['http', 'https'], true);
    }

    private function resolveProxyForPlatform(string $platform): ?string
    {
        $pool = app(ProxyPoolService::class);
        if (! empty($pool->getPoolSettings()['enabled'])) {
            foreach (app(SettingsService::class)->getProxies() as $entry) {
                if (empty($entry['enabled']) || ($entry['type'] ?? '') === 'relay') {
                    continue;
                }
                $plats = (array) ($entry['platforms'] ?? ['all']);
                if (in_array('all', $plats, true) || in_array(strtolower($platform), $plats, true)) {
                    $endpoint = trim((string) ($entry['endpoint'] ?? ''));
                    if ($endpoint !== '') {
                        return $endpoint;
                    }
                }
            }
        }

        $legacy = config('terabox.http_proxy');

        return is_string($legacy) && trim($legacy) !== '' ? trim($legacy) : null;
    }

    private function resolveCookieForPlatform(string $platform): ?string
    {
        $raw = match (strtolower($platform)) {
            'youtube' => config('terabox.youtube.cookie'),
            'xhamster' => config('terabox.xhamster.cookie'),
            'xnxx' => config('terabox.xnxx.cookie'),
            'facebook' => config('terabox.facebook.cookie'),
            'instagram' => config('terabox.instagram.cookie'),
            'twitter' => config('terabox.twitter.cookie'),
            default => null,
        };

        return is_string($raw) && trim($raw) !== '' ? trim($raw) : null;
    }

    private function writeTempCookieFile(string $cookieHeader, string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return null;
        }
        $domain = '.'.ltrim((string) preg_replace('/^(?:www|m|music|mbasic)\./i', '', $host), '.');
        $dir = storage_path('app/ytdlp-tmp');
        if (! is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $file = $dir.'/ck_'.Str::random(16).'.txt';

        $lines = ['# Netscape HTTP Cookie File'];
        $exp = time() + 86400;
        foreach (explode(';', $cookieHeader) as $pair) {
            $eq = strpos($pair, '=');
            if ($eq === false) {
                continue;
            }
            $name = trim(substr($pair, 0, $eq));
            $val = trim(substr($pair, $eq + 1));
            if ($name === '' || $val === '') {
                continue;
            }
            $lines[] = implode("\t", [$domain, 'TRUE', '/', 'TRUE', (string) $exp, $name, $val]);
        }
        if (count($lines) <= 1) {
            return null;
        }

        if (@file_put_contents($file, implode("\n", $lines)."\n") === false) {
            return null;
        }
        @chmod($file, 0600);

        return $file;
    }

    public function detectPythonBinary(): ?string
    {
        if (! $this->canExecuteProcesses()) {
            return null;
        }
        foreach (['python3.13', 'python3.12', 'python3.11', 'python3.10', 'python3', 'python'] as $bin) {
            $res = $this->runCommand(DIRECTORY_SEPARATOR === '\\' ? ['where', $bin] : ['which', $bin], 3);
            if ($res['exit_code'] === 0 && trim($res['stdout']) !== '') {
                $first = trim((string) strtok($res['stdout'], "\r\n"));
                if ($first !== '') {
                    return $first;
                }
            }
        }
        foreach (['/usr/bin/python3.12', '/usr/bin/python3.11', '/usr/bin/python3', '/bin/python3'] as $abs) {
            if (is_file($abs)) {
                return $abs;
            }
        }

        return null;
    }

    public function detectPythonVersion(?string $pythonBin = null): ?string
    {
        $bin = $pythonBin ?? $this->detectPythonBinary();
        if ($bin === null || ! $this->canExecuteProcesses()) {
            return null;
        }
        $res = $this->runCommand([$bin, '--version'], 5);
        $out = trim($res['stdout'].' '.$res['stderr']);
        if (preg_match('/Python\s+(\d+\.\d+(?:\.\d+)?)/i', $out, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * Pure-Python yt-dlp zipapps start with a shebang (#!) and run via `python3 bin/yt-dlp`
     * even when shared hosting mounts bin/ or /tmp with noexec or has older glibc.
     */
    public function isRunnableZipapp(string $path): bool
    {
        if (! is_file($path) || ! is_readable($path)) {
            return false;
        }
        $head = (string) @file_get_contents($path, false, null, 0, 64);

        return str_starts_with($head, '#!') && str_contains(strtolower($head), 'python') && $this->detectPythonBinary() !== null;
    }

    /**
     * Build safe argv prefix for executing either a native binary or a Python zipapp.
     *
     * @return list<string>
     */
    public function buildInvocation(string $bin): array
    {
        if (DIRECTORY_SEPARATOR === '/' && $this->isRunnableZipapp($bin)) {
            $py = $this->detectPythonBinary();
            if ($py !== null) {
                return [$py, $bin];
            }
        }

        return [$bin];
    }

    /**
     * Execute a binary with strict array-argv and hard wall-clock timeout.
     *
     * @param  list<string>  $command
     * @return array{exit_code: int, stdout: string, stderr: string}
     */
    protected function runCommand(array $command, int $timeoutSeconds): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        // Pass a writable TMPDIR so PyInstaller yt-dlp_linux works even when /tmp is mounted noexec
        $env = null;
        if (DIRECTORY_SEPARATOR === '/') {
            $tmpDir = storage_path('app/ytdlp-tmp');
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0755, true);
            }
            if (is_dir($tmpDir) && is_writable($tmpDir)) {
                $env = array_merge($_ENV ?: [], [
                    'PATH' => (string) (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin'),
                    'HOME' => (string) (getenv('HOME') ?: $tmpDir),
                    'TMPDIR' => $tmpDir,
                ]);
            }
        }
        error_clear_last();
        $proc = @proc_open($command, $descriptors, $pipes, null, $env);
        if (! is_resource($proc)) {
            $lastErr = error_get_last();
            $detail = is_array($lastErr) && ! empty($lastErr['message'])
                ? ' ('.$this->logger->redact((string) $lastErr['message']).')'
                : '';

            return ['exit_code' => -1, 'stdout' => '', 'stderr' => 'Failed to spawn process via proc_open().'.$detail];
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + max(2, $timeoutSeconds);

        while (true) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($proc);
            if (! $status['running']) {
                break;
            }
            if (microtime(true) >= $deadline) {
                @proc_terminate($proc);
                $stderr .= "\nProcess timed out after {$timeoutSeconds}s.";
                break;
            }
            usleep(25000);
        }

        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        return ['exit_code' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr];
    }
}
