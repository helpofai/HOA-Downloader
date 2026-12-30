<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\SettingsService;
use App\Services\YtDlp\YtDlpLogService;
use App\Services\YtDlp\YtDlpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * ============================================================================
 * HOA Downloader — Admin Controller for Self-Hosted yt-dlp Engine
 * ============================================================================
 * Purpose:
 *   Handles /admin#ytdlp controls: settings, reset, binary probe, live URL
 *   extraction test, safe self-update (`yt-dlp -U`), and redacted log clearing.
 *
 * Related Files:
 *   - app/Services/YtDlp/YtDlpService.php
 *   - app/Services/YtDlp/YtDlpLogService.php
 *   - resources/views/admin/dashboard.ytdlp.blade.php
 * ============================================================================
 */
class YtDlpAdminController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private YtDlpService $ytDlp,
        private YtDlpLogService $logs,
    ) {}

    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in(YtDlpService::SUPPORTED_MODES)],
            'binary_path' => ['nullable', 'string', 'max:300'],
            'timeout' => ['required', 'integer', 'min:10', 'max:180'],
            'platforms' => ['nullable', 'array'],
            'platforms.*' => ['string', Rule::in(YtDlpService::SUPPORTED_PLATFORMS)],
            'js_runtime' => ['nullable', 'string', 'max:64'],
            'impersonate' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_.:-]+$/i'],
            'pot_provider_url' => ['nullable', 'url', 'max:300'],
            'player_clients' => ['nullable', 'string', 'max:120'],
            'max_log_entries' => ['required', 'integer', 'min:20', 'max:500'],
        ]);

        $platforms = array_values(array_unique(array_filter(
            array_map('strtolower', (array) ($validated['platforms'] ?? []))
        )));

        $potUrl = isset($validated['pot_provider_url']) && trim($validated['pot_provider_url']) !== ''
            ? rtrim(trim($validated['pot_provider_url']), '/')
            : null;

        if ($potUrl !== null) {
            $scheme = strtolower((string) parse_url($potUrl, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true)) {
                return redirect()->to(route('admin.dashboard').'#ytdlp')
                    ->with('error', 'PO-Token provider URL must start with http:// or https://.');
            }
        }

        $this->settings->saveYtDlpSettings([
            'enabled' => $request->boolean('enabled'),
            'mode' => strtolower($validated['mode']),
            'binary_path' => isset($validated['binary_path']) && trim($validated['binary_path']) !== '' ? trim($validated['binary_path']) : null,
            'timeout' => (int) $validated['timeout'],
            'platforms' => $platforms,
            'use_proxy_pool' => $request->boolean('use_proxy_pool'),
            'use_platform_cookies' => $request->boolean('use_platform_cookies'),
            'auto_geo_bypass' => $request->boolean('auto_geo_bypass'),
            'use_impersonate' => $request->boolean('use_impersonate'),
            'impersonate' => isset($validated['impersonate']) && trim($validated['impersonate']) !== '' ? trim($validated['impersonate']) : null,
            'js_runtime' => isset($validated['js_runtime']) && trim($validated['js_runtime']) !== '' ? trim($validated['js_runtime']) : null,
            'pot_provider_url' => $potUrl,
            'player_clients' => isset($validated['player_clients']) && trim($validated['player_clients']) !== '' ? trim($validated['player_clients']) : null,
            'log_enabled' => $request->boolean('log_enabled'),
            'max_log_entries' => (int) $validated['max_log_entries'],
        ]);

        $this->logs->record('INFO', 'system', 'settings_saved', 'Updated yt-dlp engine settings from Admin dashboard.', [
            'enabled' => $request->boolean('enabled'),
            'mode' => strtolower($validated['mode']),
            'platforms' => $platforms,
        ]);

        AuthAuditLog::record('ytdlp_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#ytdlp')
            ->with('status', 'Saved yt-dlp engine settings.');
    }

    public function resetSettings(Request $request): RedirectResponse
    {
        $this->settings->resetYtDlpSettings();
        $this->logs->record('INFO', 'system', 'settings_reset', 'Reset yt-dlp engine settings to defaults.');
        AuthAuditLog::record('ytdlp_settings_reset', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#ytdlp')
            ->with('status', 'Reset yt-dlp engine settings to defaults.');
    }

    public function probe(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'status' => $this->ytDlp->status(true),
        ]);
    }

    public function testUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'platform' => ['nullable', 'string', Rule::in(YtDlpService::SUPPORTED_PLATFORMS)],
        ]);

        $platform = strtolower((string) ($validated['platform'] ?? 'youtube'));
        $res = $this->ytDlp->dumpJson($validated['url'], $platform);

        if (! $res['ok'] || ! is_array($res['json'])) {
            return response()->json([
                'success' => false,
                'duration_ms' => $res['duration_ms'],
                'error' => $res['error'] ?? 'yt-dlp test failed.',
                'stderr' => $res['stderr'],
                'exit_code' => $res['exit_code'],
            ], 422);
        }

        $formats = is_array($res['json']['formats'] ?? null) ? $res['json']['formats'] : [];
        $sample = [];
        foreach (array_slice($formats, -10) as $f) {
            if (! is_array($f)) {
                continue;
            }
            $sample[] = [
                'format_id' => $f['format_id'] ?? null,
                'ext' => $f['ext'] ?? null,
                'resolution' => $f['resolution'] ?? (($f['height'] ?? null) ? $f['height'].'p' : 'audio'),
                'vcodec' => $f['vcodec'] ?? 'none',
                'acodec' => $f['acodec'] ?? 'none',
                'protocol' => $f['protocol'] ?? null,
                'has_url' => ! empty($f['url']),
            ];
        }

        return response()->json([
            'success' => true,
            'duration_ms' => $res['duration_ms'],
            'title' => (string) ($res['json']['title'] ?? ''),
            'uploader' => (string) ($res['json']['uploader'] ?? ''),
            'duration' => $res['json']['duration'] ?? null,
            'format_count' => count($formats),
            'sample_formats' => $sample,
            'stderr' => $res['stderr'],
        ]);
    }

    public function installBinary(Request $request): JsonResponse
    {
        $res = $this->ytDlp->installOfficialBinary();
        AuthAuditLog::record('ytdlp_binary_installed', Auth::id(), Auth::id(), $request, [
            'ok' => $res['ok'],
            'asset' => $res['asset'],
            'version' => $res['version'],
        ]);

        return response()->json([
            'success' => $res['ok'],
            'asset' => $res['asset'],
            'path' => $res['path'],
            'version' => $res['version'],
            'bytes' => $res['bytes'],
            'duration_ms' => $res['duration_ms'],
            'message' => $res['message'],
        ], $res['ok'] ? 200 : 422);
    }

    public function updateBinary(Request $request): JsonResponse
    {
        $res = $this->ytDlp->selfUpdate();
        AuthAuditLog::record('ytdlp_binary_update', Auth::id(), Auth::id(), $request, ['ok' => $res['ok']]);

        return response()->json([
            'success' => $res['ok'],
            'version' => $res['version'],
            'duration_ms' => $res['duration_ms'],
            'output' => $res['output'],
        ], $res['ok'] ? 200 : 422);
    }

    public function clearLogs(Request $request): RedirectResponse
    {
        $this->logs->clear();
        AuthAuditLog::record('ytdlp_logs_cleared', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#ytdlp')
            ->with('status', 'Cleared yt-dlp diagnostic logs.');
    }
}
