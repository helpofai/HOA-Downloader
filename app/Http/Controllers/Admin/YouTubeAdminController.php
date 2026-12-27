<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\Admin\AdminDomainManager;
use App\Services\MediaExtractorService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class YouTubeAdminController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private AdminDomainManager $domainManager,
    ) {}

    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'cookie' => ['nullable', 'string', 'max:4096'],
            'user_agent' => ['nullable', 'string', 'max:512'],
            'allowed_hosts' => ['nullable', 'string', 'max:4096'],
        ]);

        $current = $this->settings->getYouTubeSettings();

        $cookie = $current['cookie'] ?? null;
        if ($request->boolean('clear_cookie')) {
            $cookie = null;
        } elseif (isset($validated['cookie']) && trim($validated['cookie']) !== '') {
            $cookie = trim($validated['cookie']);
        }

        $allowedHosts = $this->domainManager->parseHostList((string) ($validated['allowed_hosts'] ?? ''));
        if ($allowedHosts === []) {
            $allowedHosts = $current['allowed_hosts'];
        }

        $this->settings->saveYouTubeSettings([
            'enabled' => $request->boolean('enabled'),
            'enable_shorts' => $request->boolean('enable_shorts'),
            'enable_innertube_android' => $request->boolean('enable_innertube_android'),
            'enable_innertube_ios' => $request->boolean('enable_innertube_ios'),
            'enable_tv_embed_fallback' => $request->boolean('enable_tv_embed_fallback'),
            'prefer_hd' => $request->boolean('prefer_hd'),
            'require_api_key' => $request->boolean('require_api_key'),
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'cookie' => $cookie,
            'user_agent' => isset($validated['user_agent']) && trim($validated['user_agent']) !== ''
                ? trim($validated['user_agent'])
                : null,
            'allowed_hosts' => $allowedHosts,
        ]);

        AuthAuditLog::record('youtube_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#youtube')->with('status', 'YouTube Video, Shorts & Music API settings saved.');
    }

    public function resetSettings(): RedirectResponse
    {
        $defaults = (require config_path('terabox.php'))['youtube'] ?? [];
        $this->settings->saveYouTubeSettings($defaults);

        return redirect()->to(route('admin.dashboard').'#youtube')->with('status', 'YouTube API settings reset to defaults.');
    }

    public function testUrl(Request $request, MediaExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'yt_test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $res = $extractor->resolveYouTube($validated['yt_test_url']);
            $qCount = count($res['video_qualities'] ?? []);
            $type = $res['content_type'] ?? 'video';
            $strategy = $res['strategy'] ?? 'unknown';

            return redirect()->to(route('admin.dashboard').'#youtube')
                ->with('status', "YouTube test succeeded ({$type} via {$strategy}): found {$qCount} stream(s) for '{$res['metadata']['title']}'.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.dashboard').'#youtube')
                ->with('error', 'YouTube test failed: '.$e->getMessage());
        }
    }
}
