<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xhamster;

use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XhamsterHttpClient
{
    public function __construct(
        private ?XhamsterHtmlParser $htmlParser = null,
    ) {
        $this->htmlParser ??= new XhamsterHtmlParser;
    }

    /**
     * Execute an HTTP GET safely (routing through Cloudflare Worker relay when enabled),
     * converting cURL / DNS / SSL timeouts into structured results so fallbacks can continue.
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    public function safeFetchPage(string $url, ?string $referer = null, bool $skipRelay = false): array
    {
        $resolvedReferer = $referer ?? $this->originFromUrl($url);
        if (! $skipRelay) {
            $pool = app(ProxyPoolService::class)->sendWithFailover(
                'xhamster',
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

            if ($this->shouldUseRelayForUrl($url)) {
                $relayResult = $this->fetchViaCloudflareRelay($url, $resolvedReferer);
                if ($relayResult['response'] !== null) {
                    return $relayResult;
                }
                Log::warning('xHamster Cloudflare relay fetch failed, falling back to direct request', [
                    'url' => $url,
                    'error' => $relayResult['error'],
                ]);
            }
        }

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

    private function extractStickyKey(string $url): string
    {
        if (preg_match('/(xh[a-zA-Z0-9]{4,10})\b/', $url, $m)) {
            return $m[1];
        }
        $path = (string) parse_url($url, PHP_URL_PATH);

        return $path !== '' ? $path : $url;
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
            (array) config('terabox.xhamster.allowed_hosts', []),
            ['xhamster.com', 'xhamster19.com', 'xhamster18.com', 'xhamster42.com', 'xhamster43.com', 'xhamster.desi', 'xhmediacdn.com', 'xhcdn.com', 'ahcdn.com']
        );

        foreach (array_unique($suffixes) as $suffix) {
            $s = strtolower(trim((string) $suffix));
            if ($s !== '' && ($host === $s || str_ends_with($host, '.'.$s))) {
                return true;
            }
        }

        return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host);
    }

    /**
     * Fetch a target URL through the Cloudflare Worker relay using simple POST JSON.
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
     * Log zero-secret xHamster diagnostic details (visible in /admin#diagnostics) and detect soft-blocks.
     *
     * @param  array{response: ?Response, status: int, error: ?string, via_relay?: bool}  $fetch
     */
    public function logPageDiagnostic(string $stage, string $url, array $fetch, string $html): ?string
    {
        $softBlock = $html !== '' ? $this->htmlParser->detectSoftBlock($html) : null;
        $title = $html !== '' ? $this->htmlParser->extractHtmlTitle($html) : null;
        $initials = $html !== '' ? $this->htmlParser->extractJsonVariable($html, 'window.initials') : null;
        $standaloneXp = $html !== '' ? $this->htmlParser->extractJsonVariable($html, 'xplayerSettings') : null;
        $xp = is_array($initials['xplayerSettings'] ?? null) ? $initials['xplayerSettings'] : $standaloneXp;
        $sources = $initials['videoModel']['sources'] ?? $xp['sources'] ?? $initials['sources'] ?? null;

        Log::warning('xHamster page fetch diagnostic', [
            'stage' => $stage,
            'url' => $url,
            'http_status' => $fetch['status'],
            'via_relay' => (bool) ($fetch['via_relay'] ?? false),
            'body_len' => strlen($html),
            'title' => $title !== null ? mb_substr($title, 0, 120) : null,
            'has_initials' => $html !== '' && str_contains($html, 'window.initials'),
            'initials_parsed' => is_array($initials),
            'has_xplayer' => $html !== '' && str_contains($html, 'xplayerSettings'),
            'xplayer_parsed' => is_array($xp),
            'sources_keys' => is_array($sources) ? array_keys($sources) : null,
            'has_m3u8' => $html !== '' && stripos($html, '.m3u8') !== false,
            'has_mp4' => $html !== '' && stripos($html, '.mp4') !== false,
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

        return 'https://xhamster.com/';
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
        $defaultCookie = 'age_verified=1; lang=en';
        $xhCookie = config('terabox.xhamster.cookie');
        if (is_string($xhCookie) && trim($xhCookie) !== '') {
            $custom = trim($xhCookie);
            $headers['Cookie'] = stripos($custom, 'age_verified=') !== false
                ? $custom
                : $defaultCookie.'; '.$custom;
        } else {
            $headers['Cookie'] = $defaultCookie;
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

        return Http::withHeaders($this->buildPageHeaders($referer))->timeout(max(5, (int) config('terabox.timeout', 25)))->withOptions($options);
    }

    public function pickUserAgent(): string
    {
        $xhUa = config('terabox.xhamster.user_agent');
        if (is_string($xhUa) && trim($xhUa) !== '') {
            return trim($xhUa);
        }

        return (string) config('terabox.user_agent');
    }
}
