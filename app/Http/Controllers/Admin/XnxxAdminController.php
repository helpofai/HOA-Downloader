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
use App\Services\Xnxx\XnxxUrlParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ============================================================================
 * HOA Downloader — Dedicated XNXX Admin Controller
 * ============================================================================
 * Purpose:
 *   Handles all `/admin/xnxx/*` controls separately from `AdminController`
 *   so it stays well below the 1,000-line limit. Includes full multi-domain
 *   `allowed_hosts` & `mirror_origins` CRUD with automatic relay syncing.
 *
 * Security / Key Invariants:
 *   - Protected by `terabox.admin` middleware in `routes/web.php`.
 *   - Never exposes raw cookie values in redirects or audit logs.
 *   - Validates mirror origins as strict HTTP(S) origins before saving.
 *
 * Related Files:
 *   - resources/views/admin/dashboard.xnxx.blade.php
 *   - app/Services/Xnxx/XnxxUrlParser.php
 *   - app/Services/RelaySyncService.php
 * ============================================================================
 */
class XnxxAdminController extends Controller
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
            'mirror_origins' => ['nullable', 'string', 'max:4096'],
        ]);

        $current = $this->settings->getXnxxSettings();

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

        $mirrorOrigins = $this->parseOrigins((string) ($validated['mirror_origins'] ?? ''));
        if ($mirrorOrigins === []) {
            $mirrorOrigins = $current['mirror_origins'];
        }

        $this->settings->saveXnxxSettings([
            'enabled' => $request->boolean('enabled'),
            'enable_hls' => $request->boolean('enable_hls'),
            'enable_embed_fallback' => $request->boolean('enable_embed_fallback'),
            'enable_mirror_fallback' => $request->boolean('enable_mirror_fallback'),
            'prefer_hd' => $request->boolean('prefer_hd'),
            'require_api_key' => $request->boolean('require_api_key'),
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'cookie' => $cookie,
            'user_agent' => isset($validated['user_agent']) && trim($validated['user_agent']) !== ''
                ? trim($validated['user_agent'])
                : null,
            'allowed_hosts' => $allowedHosts,
            'mirror_origins' => $mirrorOrigins,
        ]);

        AuthAuditLog::record('xnxx_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#xnxx')->with('status', 'XNXX Multi-Domain API settings saved & relay allowlist synced.');
    }

    public function resetSettings(): RedirectResponse
    {
        $defaults = (require config_path('terabox.php'))['xnxx'] ?? [];
        $this->settings->saveXnxxSettings($defaults);

        return redirect()->to(route('admin.dashboard').'#xnxx')->with('status', 'XNXX API settings reset to defaults.');
    }

    public function addDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:1024'],
        ]);

        $hosts = $this->domainManager->parseHostList($validated['domain']);
        if ($hosts === []) {
            return redirect()->to(route('admin.dashboard').'#xnxx')->with('error', 'No valid hostname found.');
        }

        $result = $this->domainManager->addPlatformHosts('xnxx', $hosts);
        AuthAuditLog::record('xnxx_domain_added', Auth::id(), Auth::id(), $request, ['added' => $result['added']]);

        $syncNote = $result['synced'] ? " Relay allowlist synced ({$result['count']} suffixes)." : '';

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', "Added {$result['added']} XNXX domain(s).{$syncNote}");
    }

    public function deleteDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
        ]);

        $target = strtolower(trim($validated['domain']));
        $sync = $this->domainManager->removePlatformHost('xnxx', $target);
        AuthAuditLog::record('xnxx_domain_deleted', Auth::id(), Auth::id(), $request, ['domain' => $target]);

        $syncNote = $sync['synced'] ? " Relay allowlist synced ({$sync['count']} suffixes)." : '';

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', "Removed XNXX domain {$target}.{$syncNote}");
    }

    public function resetDomains(): RedirectResponse
    {
        $current = $this->settings->getXnxxSettings();
        $current['allowed_hosts'] = XnxxUrlParser::DEFAULT_ALLOWED_HOSTS;
        $this->settings->saveXnxxSettings($current);

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', 'XNXX allowed domains reset to defaults & relay allowlist synced.');
    }

    public function addMirror(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin' => ['required', 'string', 'max:255'],
        ]);

        $parsedOrigins = $this->parseOrigins($validated['origin']);
        if ($parsedOrigins === []) {
            return redirect()->to(route('admin.dashboard').'#xnxx')->with('error', 'Please enter a valid HTTPS origin (e.g. https://www.xnxx2.com).');
        }

        $current = $this->settings->getXnxxSettings();
        $mirrors = is_array($current['mirror_origins'] ?? null) ? $current['mirror_origins'] : [];
        $added = 0;
        foreach ($parsedOrigins as $origin) {
            if (! in_array($origin, $mirrors, true)) {
                $mirrors[] = $origin;
                $added++;
            }
        }
        $current['mirror_origins'] = array_values($mirrors);

        // Also whitelist mirror host automatically so mirror failover never gets blocked by parser
        $hosts = is_array($current['allowed_hosts'] ?? null) ? $current['allowed_hosts'] : [];
        foreach ($parsedOrigins as $origin) {
            $h = $this->domainManager->extractHostname($origin);
            if ($h !== '' && ! in_array($h, $hosts, true)) {
                $hosts[] = $h;
            }
        }
        $current['allowed_hosts'] = array_values($hosts);

        $this->settings->saveXnxxSettings($current);
        AuthAuditLog::record('xnxx_mirror_added', Auth::id(), Auth::id(), $request, ['added' => $added]);

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', "Added {$added} XNXX mirror origin(s) & synced relay allowlist.");
    }

    public function deleteMirror(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin' => ['required', 'string', 'max:255'],
        ]);

        $target = rtrim(trim($validated['origin']), '/');
        $current = $this->settings->getXnxxSettings();
        $current['mirror_origins'] = array_values(array_filter(
            (array) ($current['mirror_origins'] ?? []),
            static fn (string $m): bool => rtrim(trim($m), '/') !== $target
        ));
        $this->settings->saveXnxxSettings($current);
        AuthAuditLog::record('xnxx_mirror_deleted', Auth::id(), Auth::id(), $request, ['origin' => $target]);

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', "Removed XNXX mirror origin {$target}.");
    }

    public function resetMirrors(): RedirectResponse
    {
        $current = $this->settings->getXnxxSettings();
        $current['mirror_origins'] = XnxxUrlParser::DEFAULT_MIRROR_ORIGINS;
        $this->settings->saveXnxxSettings($current);

        return redirect()->to(route('admin.dashboard').'#xnxx')
            ->with('status', 'XNXX mirror origins reset to defaults.');
    }

    public function testUrl(Request $request, MediaExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'xnxx_test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $res = $extractor->resolveXnxx($validated['xnxx_test_url']);
            $qCount = count($res['video_qualities'] ?? []);
            $type = $res['content_type'] ?? 'video';
            $strategy = $res['strategy'] ?? 'unknown';

            return redirect()->to(route('admin.dashboard').'#xnxx')
                ->with('status', "XNXX test succeeded ({$type} via {$strategy}): found {$qCount} stream(s) for '{$res['metadata']['title']}'.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.dashboard').'#xnxx')
                ->with('error', 'XNXX test failed: '.$e->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    private function parseOrigins(string $raw): array
    {
        $chunks = preg_split('/[\s,]+/', trim($raw)) ?: [];
        $origins = [];
        foreach ($chunks as $chunk) {
            $item = trim($chunk);
            if ($item === '') {
                continue;
            }
            if (! preg_match('#^https?://#i', $item)) {
                $item = 'https://'.$item;
            }
            $parts = parse_url($item);
            if (! is_array($parts) || empty($parts['host'])) {
                continue;
            }
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            if (! in_array($scheme, ['http', 'https'], true)) {
                continue;
            }
            $origin = "{$scheme}://".strtolower((string) $parts['host']);
            if (! in_array($origin, $origins, true)) {
                $origins[] = $origin;
            }
        }

        return $origins;
    }
}
