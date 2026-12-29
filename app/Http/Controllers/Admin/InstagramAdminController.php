<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\Admin\AdminDomainManager;
use App\Services\Instagram\InstagramUrlParser;
use App\Services\MediaExtractorService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ============================================================================
 * HOA Downloader — Dedicated Instagram Admin Controller
 * ============================================================================
 * Purpose:
 *   Handles `/admin/instagram/*` controls (settings, reset, allowed_hosts CRUD,
 *   and live URL tester) separately from `AdminController`.
 *
 * Security / Key Invariants:
 *   - Protected by `terabox.admin` middleware in `routes/web.php`.
 *   - Never exposes raw cookie values in redirects or audit logs.
 *
 * Related Files:
 *   - resources/views/admin/dashboard.instagram.blade.php
 *   - app/Services/Instagram/InstagramUrlParser.php
 * ============================================================================
 */
class InstagramAdminController extends Controller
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

        $current = $this->settings->getInstagramSettings();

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

        $this->settings->saveInstagramSettings([
            'enabled' => $request->boolean('enabled'),
            'enable_reels' => $request->boolean('enable_reels'),
            'enable_embed_fallback' => $request->boolean('enable_embed_fallback'),
            'enable_hls' => $request->boolean('enable_hls'),
            'prefer_hd' => $request->boolean('prefer_hd'),
            'require_api_key' => $request->boolean('require_api_key'),
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'cookie' => $cookie,
            'user_agent' => isset($validated['user_agent']) && trim($validated['user_agent']) !== ''
                ? trim($validated['user_agent'])
                : null,
            'allowed_hosts' => $allowedHosts,
        ]);

        AuthAuditLog::record('instagram_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#instagram')
            ->with('status', 'Instagram API settings saved & relay allowlist synced.');
    }

    public function resetSettings(): RedirectResponse
    {
        $defaults = (require config_path('terabox.php'))['instagram'] ?? [];
        $this->settings->saveInstagramSettings($defaults);

        return redirect()->to(route('admin.dashboard').'#instagram')
            ->with('status', 'Instagram API settings reset to defaults.');
    }

    public function addDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:1024'],
        ]);

        $hosts = $this->domainManager->parseHostList($validated['domain']);
        if ($hosts === []) {
            return redirect()->to(route('admin.dashboard').'#instagram')->with('error', 'No valid hostname found.');
        }

        $result = $this->domainManager->addPlatformHosts('instagram', $hosts);
        AuthAuditLog::record('instagram_domain_added', Auth::id(), Auth::id(), $request, ['added' => $result['added']]);

        $syncNote = $result['synced'] ? " Relay allowlist synced ({$result['count']} suffixes)." : '';

        return redirect()->to(route('admin.dashboard').'#instagram')
            ->with('status', "Added {$result['added']} Instagram domain(s).{$syncNote}");
    }

    public function deleteDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
        ]);

        $target = strtolower(trim($validated['domain']));
        $sync = $this->domainManager->removePlatformHost('instagram', $target);
        AuthAuditLog::record('instagram_domain_deleted', Auth::id(), Auth::id(), $request, ['domain' => $target]);

        $syncNote = $sync['synced'] ? " Relay allowlist synced ({$sync['count']} suffixes)." : '';

        return redirect()->to(route('admin.dashboard').'#instagram')
            ->with('status', "Removed Instagram domain {$target}.{$syncNote}");
    }

    public function resetDomains(): RedirectResponse
    {
        $current = $this->settings->getInstagramSettings();
        $current['allowed_hosts'] = InstagramUrlParser::DEFAULT_ALLOWED_HOSTS;
        $this->settings->saveInstagramSettings($current);

        return redirect()->to(route('admin.dashboard').'#instagram')
            ->with('status', 'Instagram allowed domains reset to defaults & relay allowlist synced.');
    }

    public function testUrl(Request $request, MediaExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'instagram_test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $res = $extractor->resolveInstagram($validated['instagram_test_url']);
            $qCount = count($res['video_qualities'] ?? []);
            $type = $res['content_type'] ?? 'post';
            $strategy = $res['strategy'] ?? 'unknown';

            return redirect()->to(route('admin.dashboard').'#instagram')
                ->with('status', "Instagram test succeeded ({$type} via {$strategy}): found {$qCount} stream(s) for '{$res['metadata']['title']}'.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.dashboard').'#instagram')
                ->with('error', 'Instagram test failed: '.$e->getMessage());
        }
    }
}
