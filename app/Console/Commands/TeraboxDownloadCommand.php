<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Console\Commands;

use App\Exceptions\TeraboxException;
use App\Services\StreamProxyService;
use App\Services\TeraboxService;
use Illuminate\Console\Command;

class TeraboxDownloadCommand extends Command
{
    protected $signature = 'terabox:download
        {url : TeraBox share URL or bare surl}
        {--output= : Destination directory or file path}
        {--fs-id= : Specific file fs_id to download}
        {--dir=/ : Folder path inside the share}
        {--pwd= : Optional share passcode}
        {--all : Download all files in the current folder}
        {--list : List resolved files without downloading}
        {--cookie= : Override with a custom TeraBox cookie or ndus token}';

    protected $description = 'Resolve and download videos or files from a TeraBox share URL';

    public function handle(TeraboxService $terabox, StreamProxyService $streamProxy): int
    {
        $url = (string) $this->argument('url');
        $dir = (string) $this->option('dir');
        $pwd = $this->option('pwd');
        $fsId = $this->option('fs-id');
        $cookie = $this->option('cookie');

        try {
            $resolved = $terabox->resolve($url, [
                'dir' => $dir,
                'pwd' => is_string($pwd) ? $pwd : null,
                'cookie' => is_string($cookie) ? $cookie : null,
            ]);
        } catch (TeraboxException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $files = $resolved['files'];
        if ($files === []) {
            $this->warn('No files found in this TeraBox share.');

            return self::SUCCESS;
        }

        $this->table(
            ['fs_id', 'Type', 'Name', 'Size'],
            array_map(static fn (array $file): array => [
                $file['fs_id'],
                ! empty($file['is_dir']) ? 'DIR' : (! empty($file['is_video']) ? 'VIDEO' : 'FILE'),
                $file['filename'],
                $file['size_formatted'],
            ], $files)
        );

        if ((bool) $this->option('list')) {
            return self::SUCCESS;
        }

        $downloadable = array_values(array_filter(
            $files,
            static fn (array $file): bool => empty($file['is_dir'])
        ));

        if ($downloadable === []) {
            $this->warn('No downloadable files in this folder. Pass --dir=/FolderName to browse subfolders.');

            return self::SUCCESS;
        }

        if (is_string($fsId) && $fsId !== '') {
            $targets = array_values(array_filter(
                $downloadable,
                static fn (array $file): bool => (string) $file['fs_id'] === $fsId
            ));

            if ($targets === []) {
                $this->error("No file matching fs_id={$fsId} found.");

                return self::FAILURE;
            }
        } elseif ((bool) $this->option('all')) {
            $targets = $downloadable;
        } else {
            // Default: first video or first file
            $firstVideo = null;
            foreach ($downloadable as $candidate) {
                if (! empty($candidate['is_video'])) {
                    $firstVideo = $candidate;
                    break;
                }
            }
            $targets = [$firstVideo ?? $downloadable[0]];
        }

        $outputOption = $this->option('output');
        $defaultDir = (string) config('terabox.download_dir', storage_path('app/terabox-downloads'));
        $headers = $terabox->buildStreamHeaders(is_string($cookie) ? $cookie : null);

        foreach ($targets as $file) {
            $sourceUrl = (string) ($file['direct_url'] ?? $file['dlink'] ?? '');
            if ($sourceUrl === '') {
                $this->error("Missing download link for {$file['filename']}.");

                return self::FAILURE;
            }

            $destination = $this->resolveDestinationPath(
                outputOption: is_string($outputOption) ? $outputOption : null,
                defaultDir: $defaultDir,
                filename: (string) $file['filename'],
                multiple: count($targets) > 1,
            );

            $this->info("Downloading {$file['filename']} -> {$destination}");
            $totalBytes = max(1, (int) ($file['size'] ?? 0));
            $bar = $this->output->createProgressBar($totalBytes);
            $bar->start();

            try {
                $written = $streamProxy->downloadToFile(
                    sourceUrl: $sourceUrl,
                    destinationPath: $destination,
                    headers: $headers,
                    onProgress: static function (int $downloaded, int $total) use ($bar): void {
                        if ($total > 0 && $bar->getMaxSteps() !== $total) {
                            $bar->setMaxSteps($total);
                        }
                        $bar->setProgress(min($downloaded, $bar->getMaxSteps()));
                    }
                );
                $bar->finish();
                $this->newLine();
                $this->info("Saved ({$written} bytes): {$destination}");
            } catch (TeraboxException $e) {
                $bar->finish();
                $this->newLine();
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    private function resolveDestinationPath(
        ?string $outputOption,
        string $defaultDir,
        string $filename,
        bool $multiple,
    ): string {
        $safeName = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '_', $filename);

        if ($outputOption === null || trim($outputOption) === '') {
            return rtrim($defaultDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$safeName;
        }

        $trimmed = trim($outputOption);
        if ($multiple || is_dir($trimmed) || str_ends_with($trimmed, '/') || str_ends_with($trimmed, '\\')) {
            return rtrim($trimmed, '/\\').DIRECTORY_SEPARATOR.$safeName;
        }

        return $trimmed;
    }
}
