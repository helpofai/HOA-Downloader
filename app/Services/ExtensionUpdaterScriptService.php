<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

/**
 * Generates self-hosted 1-click in-place extension updater scripts (Windows .bat,
 * macOS/Linux .sh, copy-paste one-liners) and Mozilla Firefox WebExtensions
 * self-hosted auto-update manifests.
 *
 * Security / Key Invariants:
 *  - Only http:// or https:// server URLs are permitted (strictly validated).
 *  - Scripts verify `hoa-extension/manifest.json` exists inside the downloaded archive
 *    before overwriting any files in the target extension folder.
 *  - Paths containing spaces or special characters are passed via env vars on Windows
 *    and properly quoted on POSIX shells.
 *  - Zero GitHub calls; pulls exclusively from the owner's configured HOA server.
 *
 * Related Files:
 *  - app/Http/Controllers/ExtensionController.php
 *  - hoa-extension/manifest.firefox.json
 *  - hoa-extension/background.js
 */
class ExtensionUpdaterScriptService
{
    public const FIREFOX_ADDON_ID = 'hoa-downloader@helpofai.com';

    public const DEFAULT_SERVER_URL = 'https://downloader.helpofai.com';

    public function sanitizeServerUrl(?string $url): string
    {
        $trimmed = rtrim(trim((string) $url), '/');
        if ($trimmed === '' || ! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return self::DEFAULT_SERVER_URL;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return self::DEFAULT_SERVER_URL;
        }

        return $trimmed;
    }

    /**
     * Generates a CRLF Windows batch script (`update-hoa.bat`) that downloads the latest
     * Chromium ZIP from the HOA server and extracts it over the script's own folder.
     */
    public function buildWindowsBatchScript(string $defaultServerUrl, string $version): string
    {
        $safeUrl = $this->sanitizeServerUrl($defaultServerUrl);
        $safeVer = preg_replace('/[^0-9A-Za-z._-]+/', '', $version) ?: '2.0.0';

        // Use a nowdoc so PowerShell quotes stay readable with zero double-escaping bugs.
        $template = <<<'BAT'
@echo off
setlocal EnableExtensions
title HOA Downloader Extension — 1-Click Updater

rem Optional first argument overrides the server URL (e.g. update-hoa.bat http://127.0.0.1:8000)
set "HOA_SERVER_URL=__HOA_SERVER_URL__"
if not "%~1"=="" set "HOA_SERVER_URL=%~1"
set "HOA_TARGET_DIR=%~dp0"

echo.
echo ========================================================
echo   HOA Downloader Extension — 1-Click Updater (v__HOA_VERSION__)
echo ========================================================
echo   Server : %HOA_SERVER_URL%
echo   Folder : %HOA_TARGET_DIR%
echo.

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$ErrorActionPreference = 'Stop'; ^
   $srv = ([string]$env:HOA_SERVER_URL).Trim().TrimEnd('/'); ^
   if ($srv -notmatch '^https?://') { throw 'Server URL must start with http:// or https://' }; ^
   $target = ([string]$env:HOA_TARGET_DIR).TrimEnd('\','/'); ^
   if (-not (Test-Path (Join-Path $target 'manifest.json'))) { throw 'manifest.json not found in this folder. Place update-hoa.bat inside your hoa-extension folder.' }; ^
   $localVer = 'unknown'; ^
   try { $localVer = [string](Get-Content (Join-Path $target 'manifest.json') -Raw | ConvertFrom-Json).version } catch {}; ^
   Write-Host ('[1/4] Checking latest version on ' + $srv + ' ...') -ForegroundColor Cyan; ^
   $meta = Invoke-RestMethod -Uri ($srv + '/api/extension/version') -TimeoutSec 20; ^
   $remoteVer = [string]$meta.version; ^
   if (-not $remoteVer) { throw 'Server did not return a valid version.' }; ^
   Write-Host ('      Installed: v' + $localVer + '  |  Latest: v' + $remoteVer); ^
   $dlUrl = if ($meta.chromium_url -and ($meta.chromium_url -match '^https?://')) { [string]$meta.chromium_url } else { $srv + '/extension/download' }; ^
   $tmpId = [guid]::NewGuid().ToString('N'); ^
   $zipPath = Join-Path $env:TEMP ('hoa-ext-' + $tmpId + '.zip'); ^
   $unpackDir = Join-Path $env:TEMP ('hoa-ext-' + $tmpId); ^
   try { ^
     Write-Host '[2/4] Downloading update ZIP...' -ForegroundColor Cyan; ^
     Invoke-WebRequest -Uri $dlUrl -OutFile $zipPath -UseBasicParsing -TimeoutSec 60; ^
     Write-Host '[3/4] Verifying archive...' -ForegroundColor Cyan; ^
     Expand-Archive -LiteralPath $zipPath -DestinationPath $unpackDir -Force; ^
     $src = Join-Path $unpackDir 'hoa-extension'; ^
     if (-not (Test-Path (Join-Path $src 'manifest.json'))) { throw 'Downloaded archive is missing hoa-extension/manifest.json. Aborted safely.' }; ^
     Write-Host '[4/4] Installing files in place (keeps Extension ID and settings)...' -ForegroundColor Cyan; ^
     Copy-Item -Path (Join-Path $src '*') -Destination $target -Recurse -Force; ^
     Write-Host ''; ^
     Write-Host ('SUCCESS! Updated v' + $localVer + ' -> v' + $remoteVer) -ForegroundColor Green; ^
     Write-Host 'Next step: Open chrome://extensions (or edge://extensions / brave://extensions) and click Reload.' -ForegroundColor Yellow; ^
   } finally { ^
     if (Test-Path $zipPath) { Remove-Item -LiteralPath $zipPath -Force -ErrorAction SilentlyContinue }; ^
     if (Test-Path $unpackDir) { Remove-Item -LiteralPath $unpackDir -Recurse -Force -ErrorAction SilentlyContinue }; ^
   }"

if errorlevel 1 (
  echo.
  echo [ERROR] Update failed. No files were deleted.
)
echo.
pause
BAT;

        $script = str_replace(
            ['__HOA_SERVER_URL__', '__HOA_VERSION__'],
            [$safeUrl, $safeVer],
            $template,
        );

        return str_replace(["\r\n", "\n"], "\r\n", $script)."\r\n";
    }

    /**
     * Generates an LF POSIX/Bash script (`update-hoa.sh`) for macOS & Linux users.
     */
    public function buildUnixShellScript(string $defaultServerUrl, string $version): string
    {
        $safeUrl = $this->sanitizeServerUrl($defaultServerUrl);
        $safeVer = preg_replace('/[^0-9A-Za-z._-]+/', '', $version) ?: '2.0.0';

        $lines = [
            '#!/usr/bin/env bash',
            'set -euo pipefail',
            '',
            '# HOA Downloader Extension — 1-Click In-Place Updater (macOS / Linux)',
            '# Optional first argument overrides server URL: bash update-hoa.sh http://127.0.0.1:8000',
            "SERVER_URL=\"\${1:-{$safeUrl}}\"",
            'SERVER_URL="${SERVER_URL%/}"',
            'SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"',
            '',
            'echo ""',
            'echo "========================================================"',
            "echo \"  HOA Downloader Extension — 1-Click Updater (v{$safeVer})\"",
            'echo "========================================================"',
            'echo "  Server : $SERVER_URL"',
            'echo "  Folder : $SCRIPT_DIR"',
            'echo ""',
            '',
            'case "$SERVER_URL" in',
            '  http://*|https://*) ;;',
            '  *) echo "[ERROR] Server URL must start with http:// or https://" >&2; exit 1 ;;',
            'esac',
            '',
            'if ! command -v curl >/dev/null 2>&1; then',
            '  echo "[ERROR] curl is required but not installed." >&2',
            '  exit 1',
            'fi',
            'if ! command -v unzip >/dev/null 2>&1; then',
            '  echo "[ERROR] unzip is required but not installed." >&2',
            '  exit 1',
            'fi',
            'if [ ! -f "$SCRIPT_DIR/manifest.json" ]; then',
            '  echo "[ERROR] manifest.json not found. Run this script inside your hoa-extension folder." >&2',
            '  exit 1',
            'fi',
            '',
            'TMP_DIR="$(mktemp -d)"',
            'trap \'rm -rf "$TMP_DIR"\' EXIT',
            'ZIP_PATH="$TMP_DIR/hoa-extension.zip"',
            '',
            'echo "[1/3] Downloading latest extension ZIP from $SERVER_URL..."',
            'curl -fsSL "$SERVER_URL/extension/download" -o "$ZIP_PATH"',
            '',
            'echo "[2/3] Verifying archive..."',
            'unzip -q -o "$ZIP_PATH" -d "$TMP_DIR/unpacked"',
            'SRC_DIR="$TMP_DIR/unpacked/hoa-extension"',
            'if [ ! -f "$SRC_DIR/manifest.json" ]; then',
            '  echo "[ERROR] Downloaded archive is missing hoa-extension/manifest.json. Aborted safely." >&2',
            '  exit 1',
            'fi',
            '',
            'echo "[3/3] Installing files in place (keeps Extension ID & settings)..."',
            'cp -R "$SRC_DIR"/. "$SCRIPT_DIR"/',
            'chmod +x "$SCRIPT_DIR/update-hoa.sh" 2>/dev/null || true',
            '',
            'echo ""',
            'echo "SUCCESS! Extension files updated."',
            'echo "Next step: Open chrome://extensions (or edge://extensions / brave://extensions) and click Reload."',
            '',
        ];

        return implode("\n", $lines);
    }

    /**
     * Copy-paste 1-line PowerShell command users can run inside their extension folder.
     */
    public function buildPowerShellOneLiner(string $serverUrl): string
    {
        $safeUrl = $this->sanitizeServerUrl($serverUrl);

        return "if (!(Test-Path manifest.json)) { throw 'cd into your hoa-extension folder first' }; "
            .'$z="$env:TEMP\\hoa-ext.zip"; $d="$env:TEMP\\hoa-ext-upd"; '
            ."Invoke-WebRequest '{$safeUrl}/extension/download' -OutFile \$z -UseBasicParsing; "
            .'Expand-Archive -LiteralPath $z -DestinationPath $d -Force; '
            ."if (!(Test-Path \"\$d\\hoa-extension\\manifest.json\")) { throw 'Invalid archive' }; "
            .'Copy-Item "$d\\hoa-extension\\*" . -Recurse -Force; '
            .'Remove-Item $z,$d -Recurse -Force -ErrorAction SilentlyContinue; '
            ."Write-Host 'Updated! Click Reload in chrome://extensions' -ForegroundColor Green";
    }

    /**
     * Copy-paste 1-line bash command users can run inside their extension folder.
     */
    public function buildUnixOneLiner(string $serverUrl): string
    {
        $safeUrl = $this->sanitizeServerUrl($serverUrl);

        return 'test -f manifest.json && t="$(mktemp -d)" && '
            ."curl -fsSL '{$safeUrl}/extension/download' -o \"\$t/ext.zip\" && "
            .'unzip -q -o "$t/ext.zip" -d "$t/u" && test -f "$t/u/hoa-extension/manifest.json" && '
            .'cp -R "$t/u/hoa-extension"/. . && rm -rf "$t" && '
            .'echo "Updated! Click Reload in your extensions page."';
    }

    /**
     * Builds a valid Mozilla WebExtensions `update_url` JSON manifest for Firefox.
     * Note: Firefox requires a signed `.xpi` at `update_link` for silent background updates.
     *
     * @return array<string, mixed>
     */
    public function buildFirefoxUpdateManifest(
        string $version,
        string $fallbackDownloadUrl,
        ?string $signedXpiUrl = null,
        string $minVersion = '121.0',
    ): array {
        $safeVer = preg_replace('/[^0-9A-Za-z._-]+/', '', $version) ?: '2.0.0';
        $updateLink = ($signedXpiUrl !== null && trim($signedXpiUrl) !== '' && filter_var($signedXpiUrl, FILTER_VALIDATE_URL))
            ? trim($signedXpiUrl)
            : $fallbackDownloadUrl;

        return [
            'addons' => [
                self::FIREFOX_ADDON_ID => [
                    'updates' => [
                        [
                            'version' => $safeVer,
                            'update_link' => $updateLink,
                            'browser_specific_settings' => [
                                'gecko' => [
                                    'strict_min_version' => $minVersion,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
