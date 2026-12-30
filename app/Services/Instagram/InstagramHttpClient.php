<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Instagram;

use App\Services\Admin\DiagnosticsLogService;
use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * ============================================================================
 * HOA Downloader — Instagram HTTP Client (Proxy Pool + Direct Dual-Stack)
 * ============================================================================
 * Purpose:
 *   Fetches Instagram post/reel/embed pages through ProxyPoolService first
 *   (when enabled), then falls back to direct dual-stack HTTP (never IPv4-only).
 *
 * Security / Key Invariants:
 *   - Sends ONLY `terabox.instagram.cookie` (never leaks another platform's cookie).
 *   - Logs strictly redacted status/diagnostics via DiagnosticsLogService.
 *
 * Related Files:
 *   - app/Services/Instagram/InstagramMediaExtractor.php
 *   - app/Services/Proxy/ProxyPoolService.php
 * ============================================================================
 */
class InstagramHttpClient
{
    /**
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool, user_agent: string}
     */
    public function safeFetchPage(string $url, ?string $referer = 'https://www.instagram.com/', bool $skipProxyPool = false): array
    {
        $headers = $this->buildHeaders($referer ?? 'https://www.instagram.com/');
        $ua = $headers['User-Agent'];

        if (! $skipProxyPool) {
            try {
                $stickyKey = (string) (parse_url($url, PHP_URL_PATH) ?: $url);
                $pool = app(ProxyPoolService::class)->sendWithFailover(
                    'instagram',
                    'GET',
                    $url,
                    $headers,
                    null,
                    $stickyKey,
                );
                if ($pool !== null && $pool['response'] !== null) {
                    $status = $pool['response']->status();
                    if ($status >= 400) {
                        $this->logDiagnostic('proxy_pool', $url, $status, 'upstream HTTP error (via_relay='.((($pool['via'] ?? '') === 'relay') ? '1' : '0').')');
                    }

                    return [
                        'response' => $pool['response'],
                        'status' => $status,
                        'error' => $status >= 400 ? "HTTP {$status}" : null,
                        'via_relay' => ($pool['via'] ?? '') === 'relay',
                        'user_agent' => $ua,
                    ];
                }
            } catch (\Throwable $e) {
                $this->logDiagnostic('proxy_pool', $url, 0, $e->getMessage());
            }
        }

        try {
            $verify = config('terabox.verify_ssl', true)
                ? CaBundle::getSystemCaRootBundlePath()
                : false;

            $options = [
                'verify' => $verify,
                'connect_timeout' => max(2, min(15, (int) config('terabox.connect_timeout', 5))),
                'allow_redirects' => ['max' => 5, 'strict' => false, 'track_redirects' => true],
            ];
            $proxy = config('terabox.http_proxy');
            if (is_string($proxy) && trim($proxy) !== '') {
                $options['proxy'] = trim($proxy);
            }

            $resp = Http::withHeaders($headers)
                ->timeout(max(5, (int) config('terabox.timeout', 25)))
                ->withOptions($options)
                ->get($url);

            if ($resp->status() >= 400) {
                $this->logDiagnostic('direct_fetch', $url, $resp->status(), 'upstream HTTP error');
            }

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => $resp->successful() ? null : "HTTP {$resp->status()}",
                'via_relay' => false,
                'user_agent' => $ua,
            ];
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 220);
            $this->logDiagnostic('direct_fetch', $url, 0, $msg);

            return [
                'response' => null,
                'status' => 0,
                'error' => $msg,
                'via_relay' => false,
                'user_agent' => $ua,
            ];
        }
    }

    /**
     * @return array<string, string>
     */
    public function buildHeaders(string $referer = 'https://www.instagram.com/'): array
    {
        $customUa = config('terabox.instagram.user_agent');
        $ua = is_string($customUa) && trim($customUa) !== ''
            ? trim($customUa)
            : (string) config('terabox.user_agent');

        $headers = [
            'User-Agent' => $ua,
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Upgrade-Insecure-Requests' => '1',
        ];

        $igCookie = config('terabox.instagram.cookie');
        if (is_string($igCookie) && trim($igCookie) !== '') {
            $headers['Cookie'] = trim($igCookie);
        }

        return $headers;
    }

    public function logDiagnostic(string $stage, string $url, int $status, string $note): void
    {
        try {
            app(DiagnosticsLogService::class)->record(
                $status >= 400 || $status === 0 ? 'WARNING' : 'INFO',
                'instagram',
                "{$stage} HTTP {$status}: {$note}",
                ['url' => $url]
            );
        } catch (\Throwable) {
            // Diagnostics must never interrupt extraction
        }
    }
}
