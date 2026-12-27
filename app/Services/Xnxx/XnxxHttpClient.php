<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xnxx;

use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ============================================================================
 * HOA Downloader — XNXX Dual-Stack HTTP Client (Proxy Pool + Relay Failover)
 * ============================================================================
 * Purpose:
 *   Fetches XNXX watch/embed/playlist pages through ProxyPoolService first,
 *   then legacy Cloudflare Worker relay, then dual-stack direct HTTP.
 *
 * Security / Key Invariants:
 *   - Never forces IPv4-only (`force_ip_resolve` stays dual-stack).
 *   - Never logs raw cookies or relay secrets in diagnostics.
 *   - Uses video ID as sticky key so resolve/embed calls share one healthy IP.
 *
 * Related Files:
 *   - app/Services/Proxy/ProxyPoolService.php
 *   - app/Services/Xnxx/XnxxMediaExtractor.php
 *   - app/Services/Xnxx/XnxxUrlParser.php
 * ============================================================================
 */
class XnxxHttpClient
{
    public function __construct(
        private ?XnxxHtmlParser $htmlParser = null,
    ) {
        $this->htmlParser ??= new XnxxHtmlParser;
    }

    /**
     * Execute an HTTP GET safely across Proxy Pool -> Cloudflare Relay -> direct HTTP.
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    public function safeFetchPage(string $url, ?string $referer = null, bool $skipRelay = false): array
    {
        $resolvedReferer = $referer ?? $this->originFromUrl($url);

        if (! $skipRelay) {
            // 1. Control-plane Proxy & Multi-Region Relay Pool
            $pool = app(ProxyPoolService::class)->sendWithFailover(
                'xnxx',
                'GET',
                $url,
                $this->buildPageHeaders($resolvedReferer),
                null,
                $this->extractStickyKey($url),
            );
            if ($pool !== null && $pool['response'] !== null) {
                return [
                    'response' => $pool['response'],
                    'status' => $pool['status'],
                    'error' => $pool['error'],
                    'via_relay' => str_starts_with((string) ($pool['via'] ?? ''), 'relay:'),
                ];
            }

            // 2. Legacy single Cloudflare Worker relay fallback
            if ($this->shouldUseRelayForUrl($url)) {
                $relayResult = $this->fetchViaCloudflareRelay($url, $resolvedReferer);
                if ($relayResult['response'] !== null) {
                    return $relayResult;
                }
                Log::warning('XNXX Cloudflare relay fetch failed, falling back to direct request', [
                    'url' => $url,
                    'error' => $relayResult['error'],
                ]);
            }
        }

        // 3. Direct dual-stack HTTP request
        try {
            $resp = $this->browserHttp($resolvedReferer)->get($url);

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => null,
                'via_relay' => false,
            ];
        } catch (ConnectionException $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => false,
            ];
        } catch (\Throwable $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => false,
            ];
        }
    }

    public function shouldUseRelayForUrl(string $url): bool
    {
        if (! config('terabox.use_cloudflare_relay', false)) {
            return false;
        }
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        if ($relayUrl === '') {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        $suffixes = array_merge(
            (array) config('terabox.xnxx.allowed_hosts', XnxxUrlParser::DEFAULT_ALLOWED_HOSTS),
            ['xnxx.com', 'xnxx2.com', 'xnxx3.com', 'xnxx.tv', 'xnxx-cdn.com', 'xvideos-cdn.com']
        );

        foreach (array_unique($suffixes) as $suffix) {
            $s = strtolower(trim((string) $suffix));
            if ($s !== '' && ($host === $s || str_ends_with($host, '.'.$s))) {
                return true;
            }
        }

        return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i', $host);
    }

    /**
     * Fetch a target URL through the Cloudflare Worker relay using JSON POST contract.
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    public function fetchViaCloudflareRelay(string $url, string $referer): array
    {
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        $secret = trim((string) config('terabox.cloudflare_relay_secret', ''));

        $relayHeaders = ['Accept' => 'application/json'];
        if ($secret !== '') {
            $relayHeaders['X-Relay-Secret'] = $secret;
        }

        try {
            $relayResp = Http::withHeaders($relayHeaders)
                ->timeout(max(10, (int) config('terabox.timeout', 25)))
                ->withOptions([
                    'verify' => config('terabox.verify_ssl', true)
                        ? CaBundle::getSystemCaRootBundlePath()
                        : false,
                    'connect_timeout' => max(5, min(15, (int) config('terabox.connect_timeout', 5) + 3)),
                ])
                ->post($relayUrl, [
                    'method' => 'GET',
                    'url' => $url,
                    'headers' => $this->buildPageHeaders($referer),
                    'stream' => false,
                ]);

            $payload = $relayResp->json();
            if (is_array($payload) && isset($payload['status'])) {
                $psr = new Psr7Response(
                    status: (int) $payload['status'],
                    headers: is_array($payload['headers'] ?? null) ? $payload['headers'] : [],
                    body: (string) ($payload['body'] ?? ''),
                );

                return [
                    'response' => new Response($psr),
                    'status' => (int) $payload['status'],
                    'error' => null,
                    'via_relay' => true,
                ];
            }

            return [
                'response' => null,
                'status' => $relayResp->status(),
                'error' => "Relay returned invalid JSON (HTTP {$relayResp->status()}).",
                'via_relay' => true,
            ];
        } catch (\Throwable $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => true,
            ];
        }
    }

    /**
     * Log zero-secret XNXX diagnostic details (visible in /admin#diagnostics) and detect soft-blocks.
     *
     * @param  array{response: ?Response, status: int, error: ?string, via_relay?: bool}  $fetch
     */
    public function logPageDiagnostic(string $stage, string $url, array $fetch, string $html): ?string
    {
        $softBlock = $html !== '' ? $this->htmlParser->detectSoftBlock($html) : null;
        $title = $html !== '' ? $this->htmlParser->extractHtmlTitle($html) : null;

        Log::warning('XNXX page fetch diagnostic', [
            'stage' => $stage,
            'url' => $url,
            'http_status' => $fetch['status'],
            'via_relay' => (bool) ($fetch['via_relay'] ?? false),
            'body_len' => strlen($html),
            'title' => $title !== null ? mb_substr($title, 0, 120) : null,
            'has_html5player' => $html !== '' && str_contains($html, 'html5player'),
            'has_mp4' => $html !== '' && stripos($html, '.mp4') !== false,
            'has_m3u8' => $html !== '' && stripos($html, '.m3u8') !== false,
            'soft_block' => $softBlock,
            'error' => $fetch['error'],
        ]);

        return $softBlock;
    }

    public function originFromUrl(string $url): string
    {
        $parts = parse_url($url);
        if (is_array($parts) && ! empty($parts['host'])) {
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));

            return "{$scheme}://".strtolower((string) $parts['host']).'/';
        }

        return 'https://www.xnxx.com/';
    }

    /**
     * @return array<string, string>
     */
    public function buildPageHeaders(string $referer): array
    {
        $headers = [
            'User-Agent' => $this->pickUserAgent(),
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Upgrade-Insecure-Requests' => '1',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'same-origin',
            'Cache-Control' => 'no-cache',
        ];

        $cookie = config('terabox.xnxx.cookie');
        if (is_string($cookie) && trim($cookie) !== '') {
            $headers['Cookie'] = trim($cookie);
        }

        return $headers;
    }

    public function browserHttp(string $referer): PendingRequest
    {
        $verify = config('terabox.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;

        $options = [
            'verify' => $verify,
            'connect_timeout' => max(2, min(15, (int) config('terabox.connect_timeout', 5))),
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        return Http::withHeaders($this->buildPageHeaders($referer))
            ->timeout(max(5, (int) config('terabox.timeout', 25)))
            ->withOptions($options);
    }

    public function pickUserAgent(): string
    {
        $ua = config('terabox.xnxx.user_agent');
        if (is_string($ua) && trim($ua) !== '') {
            return trim($ua);
        }

        return (string) config('terabox.user_agent');
    }

    private function extractStickyKey(string $url): string
    {
        if (preg_match('#/(?:video-|embedframe/)([A-Za-z0-9]+)#i', $url, $m)) {
            return $m[1];
        }
        $path = (string) parse_url($url, PHP_URL_PATH);

        return $path !== '' ? $path : $url;
    }
}
