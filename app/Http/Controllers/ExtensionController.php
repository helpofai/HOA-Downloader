<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Services\ExtensionUpdaterScriptService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use ZipArchive;

/**
 * Serves the HOA Downloader browser extension promotional landing page (/extension),
 * live website-only version checks, Mozilla Firefox self-hosted update manifests,
 * and dynamically packages fresh Chromium or Firefox .zip bundles with 1-click updaters.
 */
class ExtensionController extends Controller
{
    public function __construct(
        private readonly ?ExtensionUpdaterScriptService $updaterScripts = null,
    ) {}

    private function updater(): ExtensionUpdaterScriptService
    {
        return $this->updaterScripts ?? app(ExtensionUpdaterScriptService::class);
    }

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
        $appUrl = rtrim(url('/'), '/');
        $updater = $this->updater();
        $notes = trim((string) (config('terabox.extension.notes') ?: 'A+V streams sorted first with NO AUDIO warnings, 1-click updater scripts (update-hoa.bat / update-hoa.sh), Firefox update manifest & inline progress bars.'));

        return response()->json([
            'success' => true,
            'version' => $version,
            'chromium_url' => route('extension.download'),
            'firefox_url' => route('extension.download', ['browser' => 'firefox']),
            'firefox_updates_url' => route('api.extension.firefox_updates'),
            'page_url' => route('extension.index'),
            'notes' => $notes,
            'updater_scripts' => [
                'windows' => 'update-hoa.bat',
                'unix' => 'update-hoa.sh',
            ],
            'update_commands' => [
                'windows' => $updater->buildPowerShellOneLiner($appUrl),
                'unix' => $updater->buildUnixOneLiner($appUrl),
            ],
            'supported_hosts' => [
                'terabox' => array_values((array) config('terabox.supported_domains', [])),
                'xhamster' => array_values((array) config('terabox.xhamster.allowed_hosts', [])),
                'xnxx' => array_values((array) config('terabox.xnxx.allowed_hosts', [])),
                'youtube' => array_values((array) config('terabox.youtube.allowed_hosts', [])),
                'facebook' => array_values((array) config('terabox.facebook.allowed_hosts', [])),
                'instagram' => array_values((array) config('terabox.instagram.allowed_hosts', [])),
                'twitter' => array_values((array) config('terabox.twitter.allowed_hosts', [])),
            ],
            'checked_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * Self-hosted Mozilla WebExtensions update_url JSON feed for Firefox.
     * Set EXTENSION_FIREFOX_XPI_URL in .env once a signed unlisted .xpi is hosted.
     */
    public function firefoxUpdates(): JsonResponse
    {
        $extDir = base_path('hoa-extension');
        $ffManifestPath = $extDir.'/manifest.firefox.json';
        $manifest = is_file($ffManifestPath) ? (json_decode((string) file_get_contents($ffManifestPath), true) ?: []) : [];
        $version = (string) ($manifest['version'] ?? '2.0.0');
        $minVersion = (string) ($manifest['browser_specific_settings']['gecko']['strict_min_version'] ?? '121.0');
        $signedXpiUrl = config('terabox.extension.firefox_xpi_url');
        $hasSignedXpi = is_string($signedXpiUrl) && trim($signedXpiUrl) !== '' && filter_var(trim($signedXpiUrl), FILTER_VALIDATE_URL) !== false;

        $payload = $this->updater()->buildFirefoxUpdateManifest(
            version: $version,
            fallbackDownloadUrl: route('extension.download', ['browser' => 'firefox']),
            signedXpiUrl: $hasSignedXpi ? trim($signedXpiUrl) : null,
            minVersion: $minVersion,
        );

        return response()->json($payload)
            ->header('Cache-Control', 'public, max-age=300')
            ->header('X-HOA-Firefox-Signed', $hasSignedXpi ? 'true' : 'false');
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

        // Bundle 1-click in-place updater scripts pointing back to this HOA server origin
        $appUrl = rtrim(url('/'), '/');
        $updater = $this->updater();
        $zip->addFromString($folderPrefix.'update-hoa.bat', $updater->buildWindowsBatchScript($appUrl, $version));
        $zip->addFromString($folderPrefix.'update-hoa.sh', $updater->buildUnixShellScript($appUrl, $version));
        if (method_exists($zip, 'setExternalAttributesName')) {
            $zip->setExternalAttributesName($folderPrefix.'update-hoa.sh', ZipArchive::OPSYS_UNIX, 0100755 << 16);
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
