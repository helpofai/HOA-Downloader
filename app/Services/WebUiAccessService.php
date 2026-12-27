<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class WebUiAccessService
{
    public const HEADER = 'X-HOA-Web-Token';

    public const QUERY_PARAM = 'ui_tok';

    private const SESSION_KEY = 'hoa_web_ui_secret';

    private const LINK_CACHE_PREFIX = 'terabox:webui:tok:';

    private const LINK_TTL_SECONDS = 7200;

    private const TOKEN_TTL_SECONDS = 7200;

    /**
     * Issue a session-bound HMAC token for the built-in web UI pages.
     */
    public function issueToken(Request $request): string
    {
        if (! $request->hasSession()) {
            return '';
        }

        $session = $request->session();
        $secret = $session->get(self::SESSION_KEY);
        if (! is_string($secret) || strlen($secret) < 16) {
            $secret = Str::random(32);
            $session->put(self::SESSION_KEY, $secret);
        }

        $exp = time() + self::TOKEN_TTL_SECONDS;
        $sig = hash_hmac('sha256', $session->getId().'|'.$secret.'|'.$exp, (string) config('app.key'));

        return "{$exp}.{$sig}";
    }

    /**
     * Verify the X-HOA-Web-Token header against the caller's encrypted Laravel session.
     */
    public function isValidHeaderToken(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $provided = $request->header(self::HEADER);
        if (! is_string($provided) || ! str_contains($provided, '.')) {
            return false;
        }

        $session = $request->session();
        $secret = $session->get(self::SESSION_KEY);
        if (! is_string($secret) || strlen($secret) < 16) {
            return false;
        }

        [$expRaw, $sig] = explode('.', trim($provided), 2);
        if (! ctype_digit($expRaw)) {
            return false;
        }

        $exp = (int) $expRaw;
        if ($exp < time()) {
            return false;
        }

        $expected = hash_hmac('sha256', $session->getId().'|'.$secret.'|'.$exp, (string) config('app.key'));

        return hash_equals($expected, $sig);
    }

    /**
     * Mint a short-lived signed query token for stream/download/HLS links returned to the web UI.
     */
    public function mintLinkToken(): string
    {
        $id = Str::random(24);
        Cache::put(self::LINK_CACHE_PREFIX.$id, true, self::LINK_TTL_SECONDS);
        $sig = hash_hmac('sha256', 'link|'.$id, (string) config('app.key'));

        return "{$id}.{$sig}";
    }

    /**
     * Verify a signed ui_tok query token on stream/download/HLS/transcode endpoints.
     */
    public function isValidLinkToken(Request $request): bool
    {
        $token = $request->query(self::QUERY_PARAM);
        if (! is_string($token) || ! str_contains($token, '.')) {
            return false;
        }

        [$id, $sig] = explode('.', trim($token), 2);
        if ($id === '' || $sig === '') {
            return false;
        }

        $expected = hash_hmac('sha256', 'link|'.$id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return false;
        }

        return Cache::has(self::LINK_CACHE_PREFIX.$id);
    }

    public function isTrustedWebUiRequest(Request $request): bool
    {
        return $this->isValidHeaderToken($request) || $this->isValidLinkToken($request);
    }

    /**
     * Append ui_tok to internal /api/ playback and download URLs in a JSON resolve response
     * so browser <video>, hls.js, and fetch() downloads keep working when API keys are required.
     */
    public function appendLinkTokenToResponse(JsonResponse $response, string $uiTok): void
    {
        $data = $response->getData(true);
        if (! is_array($data)) {
            return;
        }

        $updated = $this->appendTokenRecursively($data, $uiTok);
        $response->setData($updated);
    }

    /**
     * @param  array<mixed>  $node
     * @return array<mixed>
     */
    private function appendTokenRecursively(array $node, string $uiTok): array
    {
        $urlKeys = ['stream_url', 'download_url', 'hls_url', 'source_download_url'];

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->appendTokenRecursively($value, $uiTok);

                continue;
            }

            if (! is_string($value) || $value === '' || ! in_array($key, $urlKeys, true)) {
                continue;
            }

            if (! str_contains($value, '/api/') || str_contains($value, self::QUERY_PARAM.'=')) {
                continue;
            }

            $sep = str_contains($value, '?') ? '&' : '?';
            $node[$key] = $value.$sep.self::QUERY_PARAM.'='.rawurlencode($uiTok);
        }

        return $node;
    }
}
