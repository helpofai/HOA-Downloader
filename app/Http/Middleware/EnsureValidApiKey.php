<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Services\WebUiAccessService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidApiKey
{
    /**
     * Enforce optional global API keys and scoped per-app developer API tokens.
     */
    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $requireApiKey = (bool) config('terabox.require_api_key', false)
            || ($request->is('api/facebook/*') && (bool) config('terabox.facebook.require_api_key', false))
            || ($request->is('api/xhamster/*') && (bool) config('terabox.xhamster.require_api_key', false))
            || ($request->is('api/xnxx/*') && (bool) config('terabox.xnxx.require_api_key', false))
            || ($request->is('api/youtube/*') && (bool) config('terabox.youtube.require_api_key', false));
        $provided = $this->extractApiKey($request);

        if ($provided === null || $provided === '') {
            if (! $requireApiKey) {
                return $next($request);
            }

            /** @var WebUiAccessService $webUi */
            $webUi = app(WebUiAccessService::class);
            if ($webUi->isTrustedWebUiRequest($request)) {
                $response = $next($request);

                if ($webUi->isValidHeaderToken($request) && $response instanceof JsonResponse) {
                    $webUi->appendLinkTokenToResponse($response, $webUi->mintLinkToken());
                }

                return $response;
            }

            return response()->json([
                'success' => false,
                'error_code' => 'unauthorized',
                'error' => 'API key required. Pass it via X-API-Key header, Authorization: Bearer <key>, or api_key/key query parameter.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 1. Check global admin/env keys (full access).
        /** @var list<string> $allowedKeys */
        $allowedKeys = config('terabox.api_keys', []);
        foreach ($allowedKeys as $validKey) {
            if (hash_equals($validKey, $provided)) {
                return $next($request);
            }
        }

        // 2. Check hashed per-app developer token in database.
        $token = $this->findToken($provided);
        if ($token === null) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid API key.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($token->isRevoked()) {
            return response()->json([
                'success' => false,
                'error' => 'API token has been revoked.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($token->isExpired()) {
            return response()->json([
                'success' => false,
                'error' => 'API token has expired.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $app = $token->app;
        $owner = $app->user;

        if (! $owner->isActive()) {
            return response()->json([
                'success' => false,
                'error' => 'Developer account is not active.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $app->isApproved()) {
            return response()->json([
                'success' => false,
                'error' => "App '{$app->name}' is {$app->status}. Admin approval is required before API access.",
            ], Response::HTTP_FORBIDDEN);
        }

        if ($requiredScope !== null && ! $token->hasScope($requiredScope)) {
            return response()->json([
                'success' => false,
                'error' => "API token lacks required scope: {$requiredScope}.",
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $app->allowsIp($request->ip())) {
            return response()->json([
                'success' => false,
                'error' => 'Request IP is not in this app allowlist.',
            ], Response::HTTP_FORBIDDEN);
        }

        $origin = $this->extractOrigin($request);
        if (! $app->allowsOrigin($origin)) {
            return response()->json([
                'success' => false,
                'error' => 'Request origin is not in this app allowlist.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Per-app rate limiting
        $rateKey = 'terabox:app-rate:'.$app->id;
        $maxPerMinute = max(1, (int) $app->rate_limit_per_minute);
        if (RateLimiter::tooManyAttempts($rateKey, $maxPerMinute)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            return response()->json([
                'success' => false,
                'error' => 'App rate limit exceeded.',
            ], Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) $retryAfter]);
        }
        RateLimiter::hit($rateKey, 60);

        // Daily quota check
        if (! $app->consumeQuota()) {
            return response()->json([
                'success' => false,
                'error' => 'App daily API quota exceeded.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $token->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $request->ip(),
            'request_count' => $token->request_count + 1,
        ])->save();

        $request->attributes->set('api_app', $app);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }

    private function findToken(string $rawKey): ?ApiToken
    {
        try {
            return ApiToken::query()
                ->with(['app.user'])
                ->where('key_hash', ApiToken::hashToken($rawKey))
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractApiKey(Request $request): ?string
    {
        $headerKey = $request->header('X-API-Key');
        if (is_string($headerKey) && trim($headerKey) !== '') {
            return trim($headerKey);
        }

        $bearer = $request->bearerToken();
        if (is_string($bearer) && trim($bearer) !== '') {
            return trim($bearer);
        }

        $queryKey = $request->query('api_key') ?? $request->query('key');
        if (is_string($queryKey) && trim($queryKey) !== '') {
            return trim($queryKey);
        }

        return null;
    }

    private function extractOrigin(Request $request): ?string
    {
        $origin = $request->header('Origin');
        if (is_string($origin) && trim($origin) !== '') {
            return trim($origin);
        }

        $referer = $request->header('Referer');
        if (is_string($referer) && trim($referer) !== '') {
            $parts = parse_url($referer);
            if (is_array($parts) && ! empty($parts['scheme']) && ! empty($parts['host'])) {
                $port = ! empty($parts['port']) ? ':'.$parts['port'] : '';

                return "{$parts['scheme']}://{$parts['host']}{$port}";
            }
        }

        return null;
    }
}
