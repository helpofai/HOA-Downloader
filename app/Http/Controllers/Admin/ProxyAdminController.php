<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\Proxy\ProxyPoolService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProxyAdminController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private ProxyPoolService $pool,
    ) {}

    public function add(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'type' => ['required', 'string', Rule::in(ProxyPoolService::SUPPORTED_TYPES)],
            'endpoint' => ['required', 'string', 'max:500'],
            'secret' => ['nullable', 'string', 'max:256'],
            'region' => ['nullable', 'string', 'max:12'],
            'priority' => ['required', 'integer', 'min:1', 'max:3'],
            'platforms' => ['nullable', 'array'],
            'platforms.*' => ['string', Rule::in(ProxyPoolService::SUPPORTED_PLATFORMS)],
        ]);

        $type = strtolower($validated['type']);
        $endpoint = trim($validated['endpoint']);
        $scheme = strtolower((string) parse_url($endpoint, PHP_URL_SCHEME));
        $host = (string) parse_url($endpoint, PHP_URL_HOST);

        $allowedSchemes = $type === 'relay'
            ? ['http', 'https']
            : ['http', 'https', 'socks5', 'socks5h'];

        if ($host === '' || ! in_array($scheme, $allowedSchemes, true)) {
            return redirect()->to(route('admin.dashboard').'#proxies')
                ->with('error', 'Endpoint must be a valid URL starting with '.implode('://, ', $allowedSchemes).'://');
        }

        if ($type === 'relay') {
            $endpoint = rtrim($endpoint, '/');
        }

        $platforms = array_values(array_unique(array_filter(
            array_map('strtolower', (array) ($validated['platforms'] ?? ['all'])),
        )));
        if ($platforms === [] || in_array('all', $platforms, true)) {
            $platforms = ['all'];
        }

        $region = strtoupper(trim((string) ($validated['region'] ?? '')));
        if ($region === '') {
            $region = 'AUTO';
        }

        $entries = $this->settings->getProxies();
        $entries[] = [
            'id' => $this->pool->generateId(),
            'label' => trim($validated['label']),
            'type' => $type,
            'endpoint' => $endpoint,
            'secret' => $type === 'relay' && isset($validated['secret']) && trim($validated['secret']) !== ''
                ? trim($validated['secret'])
                : null,
            'region' => $region,
            'priority' => (int) $validated['priority'],
            'platforms' => $platforms,
            'enabled' => true,
        ];

        $this->settings->saveProxies($entries);
        AuthAuditLog::record('proxy_node_added', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#proxies')
            ->with('status', "Added {$type} node '".trim($validated['label'])."' ({$region}, Tier {$validated['priority']}).");
    }

    public function toggle(Request $request, string $id): RedirectResponse
    {
        $entries = $this->settings->getProxies();
        $found = false;
        $label = $id;
        $nowEnabled = false;

        foreach ($entries as $idx => $entry) {
            if (($entry['id'] ?? '') === $id) {
                $nowEnabled = empty($entry['enabled']);
                $entries[$idx]['enabled'] = $nowEnabled;
                $label = (string) ($entry['label'] ?? $id);
                $found = true;
                break;
            }
        }

        if (! $found) {
            return redirect()->to(route('admin.dashboard').'#proxies')->with('error', 'Proxy/relay node not found.');
        }

        $this->settings->saveProxies($entries);
        AuthAuditLog::record('proxy_node_toggled', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#proxies')
            ->with('status', ($nowEnabled ? 'Enabled' : 'Disabled')." node '{$label}'.");
    }

    public function delete(Request $request, string $id): RedirectResponse
    {
        $entries = $this->settings->getProxies();
        $remaining = array_values(array_filter($entries, static fn (array $e): bool => ($e['id'] ?? '') !== $id));

        if (count($remaining) === count($entries)) {
            return redirect()->to(route('admin.dashboard').'#proxies')->with('error', 'Proxy/relay node not found.');
        }

        $this->settings->saveProxies($remaining);
        AuthAuditLog::record('proxy_node_deleted', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#proxies')->with('status', 'Deleted proxy/relay node.');
    }

    public function test(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $result = $this->pool->testEntry($id);

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        return redirect()->to(route('admin.dashboard').'#proxies')
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'strategy' => ['required', 'string', Rule::in(ProxyPoolService::SUPPORTED_STRATEGIES)],
            'cooldown_seconds' => ['required', 'integer', 'min:15', 'max:86400'],
            'max_failover_attempts' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $this->settings->saveProxySettings([
            'enabled' => $request->boolean('enabled'),
            'strategy' => $validated['strategy'],
            'cooldown_seconds' => (int) $validated['cooldown_seconds'],
            'max_failover_attempts' => (int) $validated['max_failover_attempts'],
            'sticky_per_target' => $request->boolean('sticky_per_target'),
            'fallback_to_direct' => $request->boolean('fallback_to_direct'),
        ]);

        AuthAuditLog::record('proxy_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#proxies')
            ->with('status', 'Smart Proxy & Multi-Region Relay Pool settings saved.');
    }

    public function resetCooldowns(Request $request): RedirectResponse
    {
        $this->pool->resetAll();
        AuthAuditLog::record('proxy_cooldowns_reset', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#proxies')
            ->with('status', 'All proxy/relay cooldowns, latency metrics, and hit counters reset.');
    }
}
