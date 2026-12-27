<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Models\AuthAuditLog;
use App\Services\SystemUpdaterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemUpdaterController extends Controller
{
    public function __construct(
        private SystemUpdaterService $updater,
    ) {}

    public function status(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'version' => $this->updater->currentVersion(),
            'current_commit' => $this->updater->currentCommit(),
            'settings' => $this->updater->getPublicSettings(),
            'preflight' => $this->updater->preflight(),
            'migrations' => $this->updater->migrationStatus(),
            'backups' => $this->updater->listBackups(),
            'history' => $this->updater->getHistory(),
        ]);
    }

    public function checkUpdate(Request $request): JsonResponse
    {
        try {
            $result = $this->updater->checkForUpdates();
            $this->updater->appendHistory('check', 'ok', 'Checked GitHub updates: '.($result['remote_version'] ? 'v'.$result['remote_version'] : ($result['latest_commit']['sha'] ?? 'ok')));
            AuthAuditLog::record('updater_checked', Auth::id(), Auth::id(), $request);

            return response()->json($result);
        } catch (\Throwable $e) {
            $this->updater->appendHistory('check', 'error', $e->getMessage());

            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 502);
        }
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'repo' => ['required', 'string', 'max:160', 'regex:#^[A-Za-z0-9._-]+/[A-Za-z0-9._-]+$#'],
            'branch' => ['required', 'string', 'max:80', 'regex:#^[A-Za-z0-9._/-]+$#'],
            'channel' => ['required', 'in:stable,beta'],
            'keep_backups' => ['required', 'integer', 'min:2', 'max:30'],
            'github_token' => ['nullable', 'string', 'max:256'],
        ]);

        $current = $this->updater->getSettings();
        $token = (string) ($current['github_token'] ?? '');
        if ($request->boolean('clear_github_token')) {
            $token = '';
        } elseif (isset($validated['github_token']) && trim($validated['github_token']) !== '') {
            $token = trim($validated['github_token']);
        }

        $this->updater->saveSettings([
            'repo' => trim($validated['repo']),
            'branch' => trim($validated['branch']),
            'channel' => $validated['channel'],
            'keep_backups' => (int) $validated['keep_backups'],
            'auto_backup_files' => $request->boolean('auto_backup_files'),
            'auto_backup_db' => $request->boolean('auto_backup_db'),
            'auto_migrate' => $request->boolean('auto_migrate'),
            'auto_clear_cache' => $request->boolean('auto_clear_cache'),
            'preserve_ffmpeg_wasm' => $request->boolean('preserve_ffmpeg_wasm'),
            'github_token' => $token,
        ]);

        AuthAuditLog::record('updater_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#updater')->with('status', 'Updater settings saved.');
    }

    public function createBackup(Request $request): StreamedResponse
    {
        $includeDb = $request->boolean('include_db', true);
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($includeDb, $actorId, $request): array {
            $emit('step', 'Starting full safety backup (files'.($includeDb ? ' + database' : '').')...', 5);
            $meta = $this->updater->createBackup('manual', $includeDb, null, $emit);
            AuthAuditLog::record('updater_backup_created', $actorId, $actorId, $request, ['backup_id' => $meta['id']]);
            $emit('ok', "Backup complete: {$meta['id']} ({$meta['file_count']} files).", 100);

            return ['backup' => $meta];
        });
    }

    public function downloadBackup(string $id): BinaryFileResponse|RedirectResponse
    {
        $zipPath = $this->updater->getBackupZipPath($id);
        if ($zipPath === null) {
            return redirect()->to(route('admin.dashboard').'#updater')->with('error', 'Backup archive not found or invalid ID.');
        }

        return response()->download($zipPath, "hoa-downloader-{$id}.zip");
    }

    public function deleteBackup(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $deleted = $this->updater->deleteBackup($id);
        if ($deleted) {
            AuthAuditLog::record('updater_backup_deleted', Auth::id(), Auth::id(), $request, ['backup_id' => $id]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $deleted,
                'message' => $deleted ? "Deleted backup {$id}." : 'Backup not found or invalid ID.',
            ], $deleted ? 200 : 404);
        }

        return redirect()->to(route('admin.dashboard').'#updater')
            ->with($deleted ? 'status' : 'error', $deleted ? "Deleted backup {$id}." : 'Backup not found or invalid ID.');
    }

    public function applyGithub(Request $request): StreamedResponse
    {
        $settings = $this->updater->getSettings();
        $repo = trim((string) ($settings['repo'] ?? 'helpofai/HOA-Downloader'));
        $branch = trim((string) ($settings['branch'] ?? 'main')) ?: 'main';
        $token = trim((string) ($settings['github_token'] ?? ''));

        $options = [
            'backup_files' => $request->boolean('backup_files', (bool) $settings['auto_backup_files']),
            'backup_db' => $request->boolean('backup_db', (bool) $settings['auto_backup_db']),
            'run_migrations' => $request->boolean('run_migrations', (bool) $settings['auto_migrate']),
            'clear_cache' => $request->boolean('clear_cache', (bool) $settings['auto_clear_cache']),
            'preserve_ffmpeg' => $request->boolean('preserve_ffmpeg', (bool) $settings['preserve_ffmpeg_wasm']),
            'source' => 'github',
        ];
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($repo, $branch, $token, $options, $actorId, $request): array {
            $emit('step', "Fetching latest update info from GitHub ({$repo}@{$branch})...", 5);
            $check = $this->updater->checkForUpdates();
            $downloadUrl = (string) ($check['download_url'] ?? "https://api.github.com/repos/{$repo}/zipball/{$branch}");
            $emit('ok', 'Resolved download archive: '.($check['remote_version'] ? 'v'.$check['remote_version'] : ($check['latest_commit']['sha'] ?? $branch)), 10);

            $zipPath = $this->updater->downloadUpdateZip($downloadUrl, $token !== '' ? $token : null, $emit);
            try {
                $result = $this->updater->applyZipUpdate($zipPath, $options, $emit);
                if (! empty($check['latest_commit']) && is_array($check['latest_commit'])) {
                    $installedCommit = array_merge($check['latest_commit'], [
                        'source' => 'updater_state',
                        'applied_at' => now()->toIso8601String(),
                    ]);
                    $updatedCheck = array_merge($check, [
                        'current_version' => (string) $result['version'],
                        'current_commit' => $installedCommit,
                        'has_new_commit' => false,
                        'has_new_release' => false,
                        'update_available' => false,
                    ]);
                    $this->updater->saveSettings([
                        'installed_commit' => $installedCommit,
                        'last_check_result' => $updatedCheck,
                    ]);
                }
                AuthAuditLog::record('updater_upgraded_github', $actorId, $actorId, $request, [
                    'version' => $result['version'],
                    'backup_id' => $result['backup_id'],
                    'files' => $result['updated_files'],
                ]);

                return $result;
            } finally {
                @unlink($zipPath);
            }
        });
    }

    public function applyUrl(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $request->validate([
            'package_url' => ['required', 'url', 'max:1024'],
            'bearer_token' => ['nullable', 'string', 'max:256'],
        ]);

        $scheme = strtolower((string) parse_url($validated['package_url'], PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            return response()->json(['ok' => false, 'error' => 'Package URL must use HTTPS.'], 422);
        }

        $settings = $this->updater->getSettings();
        $options = [
            'backup_files' => $request->boolean('backup_files', (bool) $settings['auto_backup_files']),
            'backup_db' => $request->boolean('backup_db', (bool) $settings['auto_backup_db']),
            'run_migrations' => $request->boolean('run_migrations', (bool) $settings['auto_migrate']),
            'clear_cache' => $request->boolean('clear_cache', (bool) $settings['auto_clear_cache']),
            'preserve_ffmpeg' => $request->boolean('preserve_ffmpeg', (bool) $settings['preserve_ffmpeg_wasm']),
            'source' => 'url',
        ];
        $actorId = Auth::id();
        $token = isset($validated['bearer_token']) && trim($validated['bearer_token']) !== ''
            ? trim($validated['bearer_token'])
            : (trim((string) ($settings['github_token'] ?? '')) ?: null);

        return $this->streamNdjson(function (callable $emit) use ($validated, $token, $options, $actorId, $request): array {
            $zipPath = $this->updater->downloadUpdateZip($validated['package_url'], $token, $emit);
            try {
                $result = $this->updater->applyZipUpdate($zipPath, $options, $emit);
                AuthAuditLog::record('updater_upgraded_url', $actorId, $actorId, $request, [
                    'version' => $result['version'],
                    'backup_id' => $result['backup_id'],
                ]);

                return $result;
            } finally {
                @unlink($zipPath);
            }
        });
    }

    public function applyUpload(Request $request): StreamedResponse|JsonResponse
    {
        $request->validate([
            'package' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        $this->updater->ensureDirectories();
        $file = $request->file('package');
        $tempName = 'upload_'.date('Ymd_His').'_'.bin2hex(random_bytes(3)).'.zip';
        $moved = $file->move(storage_path('app/updater/tmp'), $tempName);
        $zipPath = $moved->getPathname();

        $settings = $this->updater->getSettings();
        $options = [
            'backup_files' => $request->boolean('backup_files', (bool) $settings['auto_backup_files']),
            'backup_db' => $request->boolean('backup_db', (bool) $settings['auto_backup_db']),
            'run_migrations' => $request->boolean('run_migrations', (bool) $settings['auto_migrate']),
            'clear_cache' => $request->boolean('clear_cache', (bool) $settings['auto_clear_cache']),
            'preserve_ffmpeg' => $request->boolean('preserve_ffmpeg', (bool) $settings['preserve_ffmpeg_wasm']),
            'source' => 'upload',
        ];
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($zipPath, $options, $actorId, $request): array {
            try {
                $emit('step', 'Processing uploaded ZIP package...', 12);
                $result = $this->updater->applyZipUpdate($zipPath, $options, $emit);
                AuthAuditLog::record('updater_upgraded_upload', $actorId, $actorId, $request, [
                    'version' => $result['version'],
                    'backup_id' => $result['backup_id'],
                    'files' => $result['updated_files'],
                ]);

                return $result;
            } finally {
                @unlink($zipPath);
            }
        });
    }

    public function rollback(Request $request, string $id): StreamedResponse
    {
        $restoreDb = $request->boolean('restore_db', false);
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($id, $restoreDb, $actorId, $request): array {
            $emit('step', "Starting safe downgrade / rollback to {$id}...", 5);
            $result = $this->updater->rollbackFromBackup($id, $restoreDb, $emit);
            AuthAuditLog::record('updater_rollback', $actorId, $actorId, $request, [
                'backup_id' => $id,
                'db_restored' => $restoreDb,
                'safety_backup_id' => $result['safety_backup_id'],
            ]);

            return $result;
        });
    }

    public function runMigrations(Request $request): StreamedResponse
    {
        $backupDb = $request->boolean('backup_db', true);
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($backupDb, $actorId, $request): array {
            $backup = null;
            if ($backupDb) {
                $emit('step', 'Backing up database before running migrations...', 20);
                $backup = $this->updater->createBackup('pre-migration', includeDb: true, onlyPaths: [], log: $emit);
            }
            $emit('step', 'Executing pending database migrations...', 55);
            $output = $this->updater->runPendingMigrations($emit);
            $this->updater->clearAllCaches();
            $emit('ok', 'Caches refreshed.', 100);
            AuthAuditLog::record('updater_migrations_run', $actorId, $actorId, $request, [
                'backup_id' => $backup['id'] ?? null,
            ]);

            return [
                'output' => $output,
                'backup_id' => $backup['id'] ?? null,
                'migrations' => $this->updater->migrationStatus(),
            ];
        });
    }

    public function rollbackMigrations(Request $request): StreamedResponse
    {
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($actorId, $request): array {
            $output = $this->updater->rollbackLastMigrationBatch($emit);
            AuthAuditLog::record('updater_migrations_rollback', $actorId, $actorId, $request);

            return [
                'output' => $output,
                'migrations' => $this->updater->migrationStatus(),
            ];
        });
    }

    public function maintenance(Request $request, string $action): StreamedResponse
    {
        $actorId = Auth::id();

        return $this->streamNdjson(function (callable $emit) use ($action, $actorId, $request): array {
            return match ($action) {
                'clear_cache' => (function () use ($emit, $actorId, $request): array {
                    $emit('step', 'Clearing config, route, view, and application caches...', 30);
                    $this->updater->clearAllCaches();
                    $this->updater->appendHistory('maintenance', 'ok', 'Cleared all Laravel caches.');
                    AuthAuditLog::record('updater_clear_cache', $actorId, $actorId, $request);
                    $emit('ok', 'All caches cleared successfully.', 100);

                    return ['action' => 'clear_cache'];
                })(),
                'optimize' => (function () use ($emit, $actorId, $request): array {
                    $emit('step', 'Rebuilding config & view caches for faster shared hosting performance...', 25);
                    foreach (['config:cache', 'view:cache'] as $cmd) {
                        Artisan::call($cmd);
                        $emit('info', "Ran php artisan {$cmd}", 65);
                    }
                    $this->updater->appendHistory('maintenance', 'ok', 'Optimized config & view caches.');
                    AuthAuditLog::record('updater_optimize', $actorId, $actorId, $request);
                    $emit('ok', 'Optimization complete.', 100);

                    return ['action' => 'optimize'];
                })(),
                'storage_link' => (function () use ($emit, $actorId, $request): array {
                    $emit('step', 'Creating public/storage symlink...', 40);
                    Artisan::call('storage:link');
                    $out = trim(Artisan::output()) ?: 'Link ensured.';
                    $emit('ok', $out, 100);
                    $this->updater->appendHistory('maintenance', 'ok', 'Ran storage:link.');
                    AuthAuditLog::record('updater_storage_link', $actorId, $actorId, $request);

                    return ['action' => 'storage_link', 'output' => $out];
                })(),
                'preflight' => (function () use ($emit): array {
                    $emit('step', 'Running shared-hosting health & compatibility checks...', 30);
                    $pf = $this->updater->preflight();
                    foreach ($pf['checks'] as $check) {
                        $lvl = $check['status'] === 'ok' ? 'ok' : ($check['status'] === 'warn' ? 'warn' : 'error');
                        $emit($lvl, "{$check['label']}: {$check['detail']}", 85);
                    }
                    $emit($pf['ready'] ? 'ok' : 'warn', $pf['ready'] ? 'System is ready for safe updates.' : 'Fix failing checks above before upgrading.', 100);

                    return ['preflight' => $pf];
                })(),
                default => throw new \RuntimeException("Unknown maintenance action: {$action}"),
            };
        });
    }

    /**
     * Stream NDJSON log lines in real time (compatible with Apache, LiteSpeed, Nginx & shared hosting).
     *
     * @param  callable(callable(string $level, string $msg, int $pct): void): array<string, mixed>  $callback
     */
    private function streamNdjson(callable $callback): StreamedResponse
    {
        return new StreamedResponse(function () use ($callback): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            if (! app()->runningUnitTests()) {
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
            }

            $write = static function (array $payload): void {
                echo json_encode($payload, JSON_UNESCAPED_SLASHES)."\n";
                @flush();
            };

            $emit = static function (string $level, string $msg, int $pct = 0) use ($write): void {
                $write([
                    'ts' => date('H:i:s'),
                    'level' => $level,
                    'msg' => $msg,
                    'pct' => max(0, min(100, $pct)),
                ]);
            };

            try {
                $data = $callback($emit);
                $write([
                    'ts' => date('H:i:s'),
                    'level' => 'done',
                    'msg' => 'Task finished successfully.',
                    'pct' => 100,
                    'done' => true,
                    'ok' => true,
                    'data' => $data,
                ]);
            } catch (\Throwable $e) {
                $write([
                    'ts' => date('H:i:s'),
                    'level' => 'error',
                    'msg' => $e->getMessage(),
                    'pct' => 100,
                    'done' => true,
                    'ok' => false,
                ]);
            }
        }, 200, [
            'Content-Type' => 'application/x-ndjson; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
