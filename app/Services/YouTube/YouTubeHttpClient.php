<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YouTube;

use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeHttpClient
{
    public function browserHttp(string $referer = 'https://www.youtube.com/'): PendingRequest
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

        return Http::withHeaders($this->buildHeaders($referer))
            ->timeout(max(5, (int) config('terabox.timeout', 25)))
            ->withOptions($options);
    }

    /**
     * Execute a GET request safely (trying Cloudflare Worker relay when enabled for YouTube hosts).
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    public function safeGet(string $url, string $referer = 'https://www.youtube.com/', bool $skipRelay = false): array
    {
        $headers = $this->buildHeaders($referer);
        if (! $skipRelay) {
            $pool = app(ProxyPoolService::class)->sendWithFailover(
                'youtube',
                'GET',
                $url,
                $headers,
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

            if ($this->shouldUseRelay($url)) {
                $relay = $this->sendViaRelay('GET', $url, $headers);
                if ($relay['response'] !== null) {
                    return $relay;
                }
                Log::warning('YouTube Cloudflare relay GET failed, falling back to direct request', [
                    'url' => $url,
                    'error' => $relay['error'],
                ]);
            }
        }

        try {
            $resp = $this->browserHttp($referer)->get($url);

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => null,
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

    /**
     * Execute a JSON POST request safely against YouTube InnerTube API endpoints.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $extraHeaders
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    public function safePostJson(string $url, array $payload, array $extraHeaders = [], bool $skipRelay = false): array
    {
        $headers = array_merge($this->buildHeaders('https://www.youtube.com/'), [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Origin' => 'https://www.youtube.com',
        ], $extraHeaders);

        $encodedBody = (string) json_encode($payload);
        if (! $skipRelay) {
            $stickyKey = isset($payload['videoId']) && is_string($payload['videoId'])
                ? $payload['videoId']
                : $this->extractStickyKey($url);
            $pool = app(ProxyPoolService::class)->sendWithFailover(
                'youtube',
                'POST',
                $url,
                $headers,
                $encodedBody,
                $stickyKey,
            );
            if ($pool !== null && $pool['response'] !== null) {
                return [
                    'response' => $pool['response'],
                    'status' => $pool['status'],
                    'error' => $pool['error'],
                    'via_relay' => str_starts_with((string) ($pool['via'] ?? ''), 'relay:'),
                ];
            }

            if ($this->shouldUseRelay($url)) {
                $relay = $this->sendViaRelay('POST', $url, $headers, $encodedBody);
                if ($relay['response'] !== null) {
                    return $relay;
                }
            }
        }

        try {
            $resp = $this->browserHttp('https://www.youtube.com/')
                ->withHeaders($headers)
                ->post($url, $payload);

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => null,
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

    /**
     * @return array<string, string>
     */
    public function buildHeaders(string $referer = 'https://www.youtube.com/'): array
    {
        $ua = config('terabox.youtube.user_agent');
        $headers = [
            'User-Agent' => is_string($ua) && trim($ua) !== '' ? trim($ua) : (string) config('terabox.user_agent'),
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Upgrade-Insecure-Requests' => '1',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'same-origin',
            'Cache-Control' => 'no-cache',
        ];

        $defaultCookie = 'CONSENT=YES+cb.20210328-17-p0.en+FX+917; SOCS=CAI';
        $cookie = config('terabox.youtube.cookie');
        if (is_string($cookie) && trim($cookie) !== '') {
            $custom = trim($cookie);
            $headers['Cookie'] = stripos($custom, 'CONSENT=') !== false ? $custom : $defaultCookie.'; '.$custom;
        } else {
            $headers['Cookie'] = $defaultCookie;
        }

        return $headers;
    }

    private function extractStickyKey(string $url): string
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);
        parse_str($query, $params);
        if (! empty($params['v']) && is_string($params['v'])) {
            return $params['v'];
        }
        $path = (string) parse_url($url, PHP_URL_PATH);

        return $path !== '' ? $path : $url;
    }

    private function shouldUseRelay(string $url): bool
    {
        if (! config('terabox.use_cloudflare_relay', false)) {
            return false;
        }
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        if ($relayUrl === '') {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host !== '' && (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be'));
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    private function sendViaRelay(string $method, string $url, array $headers, ?string $body = null): array
    {
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        $secret = trim((string) config('terabox.cloudflare_relay_secret', ''));
        $relayHeaders = ['Accept' => 'application/json'];
        if ($secret !== '') {
            $relayHeaders['X-Relay-Secret'] = $secret;
        }

        try {
            $req = [
                'method' => $method,
                'url' => $url,
                'headers' => $headers,
                'stream' => false,
            ];
            if ($body !== null) {
                $req['body'] = $body;
            }

            $relayResp = Http::withHeaders($relayHeaders)
                ->timeout(max(10, (int) config('terabox.timeout', 25)))
                ->withOptions([
                    'verify' => config('terabox.verify_ssl', true)
                        ? CaBundle::getSystemCaRootBundlePath()
                        : false,
                    'connect_timeout' => max(5, min(15, (int) config('terabox.connect_timeout', 5) + 3)),
                ])
                ->post($relayUrl, $req);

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
}
