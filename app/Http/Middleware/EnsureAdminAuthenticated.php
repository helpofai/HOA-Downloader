<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && $user->isAdmin()) {
            return $next($request);
        }

        if ($request->session()->get('terabox_admin_authenticated', false)) {
            return $next($request);
        }

        if (! $this->settings->hasAdminCredentials()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'error' => 'Admin account not configured yet.'], 401);
            }

            return redirect()->route('admin.setup');
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'error' => 'Admin authentication required.'], 401);
        }

        return redirect()->guest(route('auth.login'));
    }
}
