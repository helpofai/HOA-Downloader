<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'error' => 'Authentication required.'], 401)
                : redirect()->route('auth.login');
        }

        if (! $user->isActive()) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'error' => 'Account is awaiting admin approval or suspended.'], 403)
                : redirect()->route('auth.pending');
        }

        return $next($request);
    }
}
