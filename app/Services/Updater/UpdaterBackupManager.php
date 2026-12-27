<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Updater;

use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * Manages pure-PHP file & database backup snapshots, safe rollback/downgrade,
 * and backup archive retention for shared hosting environments.
 */
class UpdaterBackupManager
{
    public const MAX_BACKUP_KEEP = 10;

    /**
     * @param  callable(string $relPath, bool $preserveFfmpeg): bool  $isProtected
     * @param  callable(string $path): ?string  $normalizeRelPath
     * @param  callable(string $absPath): ?string  $relativePath
     * @param  callable(): array<string, mixed>  $getVersion
     * @param  callable(): array<string, mixed>  $getMigrationStatus
     * @param  callable(): int  $getKeepCount
     * @param  callable(string $action, string $status, string $message): void  $appendHistory
     * @param  callable(): void  $clearCaches
     */
    public function __construct(
        private string $basePath,
        private string $backupsDir,
        private \Closure $isProtected,
        private \Closure $normalizeRelPath,
        private \Closure $relativePath,
        private \Closure $getVersion,
        private \Closure $getMigrationStatus,
        private \Closure $getKeepCount,
        private \Closure $appendHistory,
        private \Closure $clearCaches,
    ) {}

    public function ensureBackupDirectory(): void
    {
        if (! is_dir($this->backupsDir)) {
            @mkdir($this->backupsDir, 0755, true);
        }
    }

    public function isValidBackupId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{8,80}$/', $id) === 1;
    }

    /**
     * List saved backup snapshots (newest first).
     *
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        $this->ensureBackupDirectory();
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
     * Create a safe ZIP snapshot of application files and optionally the database.
     *
     * @param  list<string>|null  $onlyPaths
     * @param  callable(string $level, string $msg, int $pct): void|null  $log
     * @return array<string, mixed>
     */
    public function createBackup(string $reason = 'manual', bool $includeDb = true, ?array $onlyPaths = null, ?callable $log = null): array
    {
        $this->ensureBackupDirectory();
        $emit = $log ?? static function (): void {};

        $version = (string) (($this->getVersion)()['version'] ?? 'unknown');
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
                $rel = ($this->normalizeRelPath)($rel);
                if ($rel === null || ($this->isProtected)($rel, true)) {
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
                    $rel = ($this->relativePath)($fileInfo->getPathname());
                    if ($rel === null || ($this->isProtected)($rel, true)) {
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

        $mig = ($this->getMigrationStatus)();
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

        $this->pruneOldBackups((int) ($this->getKeepCount)());
        ($this->appendHistory)('backup', 'ok', "Created backup {$id} ({$reason}, {$fileCount} files".($dbFile ? ' + DB' : '').')');

        return $meta;
    }

    public function getBackupZipPath(string $id): ?string
    {
        if (! $this->isValidBackupId($id)) {
            return null;
        }
        $path = $this->backupsDir.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.'files.zip';

        return is_file($path) ? $path : null;
    }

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
        ($this->appendHistory)('backup_delete', 'ok', "Deleted backup {$id}");

        return true;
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
                $rel = ($this->normalizeRelPath)($name);
                if ($rel === null || ($this->isProtected)($rel, true)) {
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
        ($this->clearCaches)();
        $emit('ok', "Rollback to {$backupId} complete (v".($meta['version'] ?? '?').').', 100);
        ($this->appendHistory)('rollback', 'ok', "Rolled back to {$backupId} ({$restored} files".($dbRestored ? ' + DB' : '').", safety: {$preRollback['id']})");

        return [
            'ok' => true,
            'backup_id' => $backupId,
            'safety_backup_id' => $preRollback['id'],
            'restored_files' => $restored,
            'db_restored' => $dbRestored,
            'version' => (string) (($this->getVersion)()['version'] ?? 'unknown'),
        ];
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
