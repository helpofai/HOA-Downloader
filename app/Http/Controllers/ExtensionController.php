<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use ZipArchive;

/**
 * Serves the HOA Downloader browser extension promotional landing page (/extension)
 * and dynamically packages fresh Chromium or Firefox .zip bundles from hoa-extension/.
 */
class ExtensionController extends Controller
{
    public function index(): View
    {
        $extDir = base_path('hoa-extension');
        $manifestPath = $extDir.'/manifest.json';
        $manifest = is_file($manifestPath) ? (json_decode((string) file_get_contents($manifestPath), true) ?: []) : [];
        $version = (string) ($manifest['version'] ?? '2.0.0');

        $fileCount = 0;
        $totalBytes = 0;
        if (is_dir($extDir)) {
            $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extDir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iter as $file) {
                if ($file->isFile()) {
                    $fileCount++;
                    $totalBytes += $file->getSize();
                }
            }
        }

        return view('extension.index', [
            'version' => $version,
            'fileCount' => $fileCount,
            'sizeFormatted' => $this->formatBytes($totalBytes),
            'chromiumUrl' => route('extension.download'),
            'firefoxUrl' => route('extension.download', ['browser' => 'firefox']),
            'appUrl' => rtrim(url('/'), '/'),
            'available' => is_dir($extDir) && is_file($manifestPath),
        ]);
    }

    public function version(): JsonResponse
    {
        $extDir = base_path('hoa-extension');
        $manifestPath = $extDir.'/manifest.json';
        $manifest = is_file($manifestPath) ? (json_decode((string) file_get_contents($manifestPath), true) ?: []) : [];
        $version = (string) ($manifest['version'] ?? '2.0.0');

        return response()->json([
            'success' => true,
            'version' => $version,
            'chromium_url' => route('extension.download'),
            'firefox_url' => route('extension.download', ['browser' => 'firefox']),
            'page_url' => route('extension.index'),
            'notes' => 'Moveable popup window, 8K-240p quality ladder, MP4/MKV/WEBM/AVI/MOV formats, MP3 128-320 kbps options & live update checks.',
            'supported_hosts' => [
                'terabox' => array_values((array) config('terabox.supported_domains', [])),
                'xhamster' => array_values((array) config('terabox.xhamster.allowed_hosts', [])),
                'youtube' => array_values((array) config('terabox.youtube.allowed_hosts', [])),
                'facebook' => array_values((array) config('terabox.facebook.allowed_hosts', [])),
            ],
            'checked_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'public, max-age=300');
    }

    public function download(Request $request): BinaryFileResponse|JsonResponse
    {
        $browser = strtolower((string) $request->query('browser', 'chromium')) === 'firefox'
            ? 'firefox'
            : 'chromium';

        $extDir = base_path('hoa-extension');
        if (! is_dir($extDir) || ! is_file($extDir.'/manifest.json')) {
            return response()->json(['success' => false, 'error' => 'Extension files are not available on this server.'], 404);
        }

        if (! class_exists(ZipArchive::class)) {
            return response()->json(['success' => false, 'error' => 'PHP ZipArchive extension is required to bundle the download.'], 503);
        }

        $manifest = json_decode((string) file_get_contents($extDir.'/manifest.json'), true) ?: [];
        $version = preg_replace('/[^0-9A-Za-z._-]+/', '', (string) ($manifest['version'] ?? '2.0.0')) ?: '2.0.0';
        $downloadName = "hoa-downloader-extension-v{$version}-{$browser}.zip";

        $tmpZip = tempnam(sys_get_temp_dir(), 'hoa_ext_');
        if ($tmpZip === false) {
            return response()->json(['success' => false, 'error' => 'Could not allocate temporary archive.'], 500);
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);

            return response()->json(['success' => false, 'error' => 'Failed to create extension archive.'], 500);
        }

        $folderPrefix = 'hoa-extension/';
        $baseLen = strlen(rtrim($extDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extDir, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iter as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $fullPath = $file->getPathname();
            $relPath = str_replace('\\', '/', substr($fullPath, $baseLen));

            // For Firefox packages, promote manifest.firefox.json -> manifest.json cleanly
            if ($browser === 'firefox') {
                if ($relPath === 'manifest.json') {
                    continue;
                }
                if ($relPath === 'manifest.firefox.json') {
                    $zip->addFile($fullPath, $folderPrefix.'manifest.json');

                    continue;
                }
            }

            $zip->addFile($fullPath, $folderPrefix.$relPath);
        }

        $zip->close();

        return response()->download($tmpZip, $downloadName, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return number_format($bytes / (1024 ** $i), $i === 0 ? 0 : 1).' '.$units[$i];
    }
}
