<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\Admin\PlatformToggleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles master ON/OFF platform switches for all 8 supported platforms.
 */
class PlatformToggleAdminController extends Controller
{
    public function __construct(
        private PlatformToggleService $toggles,
    ) {}

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'in:'.implode(',', array_keys(PlatformToggleService::CATALOG))],
            'enabled' => ['nullable', 'boolean'],
            'return_tab' => ['nullable', 'string', 'max:32'],
        ]);

        $platform = $validated['platform'];
        $current = $this->toggles->getEnabledMap()[$platform] ?? true;
        $next = array_key_exists('enabled', $validated) ? (bool) $validated['enabled'] : ! $current;
        $this->toggles->setEnabled($platform, $next);

        $label = PlatformToggleService::CATALOG[$platform]['label'];
        $tab = preg_replace('/[^a-z0-9_-]/i', '', (string) ($validated['return_tab'] ?? 'overview')) ?: 'overview';

        AuthAuditLog::record('platform_toggled', Auth::id(), Auth::id(), $request, [
            'platform' => $platform,
            'enabled' => $next,
        ]);

        return redirect()->to(route('admin.dashboard').'#'.$tab)
            ->with('status', "{$label} downloader has been ".($next ? 'ENABLED' : 'DISABLED').'.');
    }

    public function saveAll(Request $request): RedirectResponse
    {
        $map = [];
        foreach (array_keys(PlatformToggleService::CATALOG) as $key) {
            $map[$key] = $request->boolean("platforms.{$key}");
        }
        $this->toggles->saveEnabledMap($map);

        AuthAuditLog::record('platforms_bulk_updated', Auth::id(), Auth::id(), $request, $map);

        return redirect()->to(route('admin.dashboard').'#overview')
            ->with('status', 'All platform availability switches saved.');
    }
}
