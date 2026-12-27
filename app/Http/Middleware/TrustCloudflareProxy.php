<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrustCloudflareProxy
{
    /**
     * Resolve the real client IP from Cloudflare's CF-Connecting-IP header when enabled.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('terabox.trust_cloudflare_proxy', false)) {
            $cfIp = $request->header('CF-Connecting-IP');
            if (is_string($cfIp) && filter_var(trim($cfIp), FILTER_VALIDATE_IP)) {
                $request->server->set('REMOTE_ADDR', trim($cfIp));
            }
        }

        return $next($request);
    }
}
