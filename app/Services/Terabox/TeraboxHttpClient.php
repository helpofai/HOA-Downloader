<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Terabox;

use App\Exceptions\TeraboxException;
use App\Services\CookiePoolService;
use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Http;

class TeraboxHttpClient
{
    public function __construct(
        private CookiePoolService $cookiePool,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     */
    public function upstreamGet(string $url, array $query, string $cookie, string $referer, bool $mobile = false, bool $bypassRelay = false): HttpResponse
    {
        if (! $bypassRelay) {
            $fullUrl = $query === [] ? $url : $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query);
            $headers = $this->buildRequestHeaders($cookie, $referer, $mobile);
            $stickyKey = $this->extractStickyKey($query, $url);
            $pool = app(ProxyPoolService::class)->sendWithFailover('terabox', 'GET', $fullUrl, $headers, null, $stickyKey);
            if ($pool !== null && $pool['response'] !== null) {
                return $pool['response'];
            }

            if ($this->shouldUseCloudflareRelay()) {
                return $this->sendViaCloudflareRelay('GET', $fullUrl, $headers);
            }
        }

        return $this->httpClient($cookie, $referer, $mobile)->get($url, $query);
    }

    /**
     * @param  array<string, mixed>  $form
     */
    public function upstreamPostForm(string $url, array $form, string $cookie, string $referer, bool $bypassRelay = false): HttpResponse
    {
        if (! $bypassRelay) {
            $headers = $this->buildRequestHeaders($cookie, $referer);
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $body = http_build_query($form);
            $stickyKey = $this->extractStickyKey($form, $url);
            $pool = app(ProxyPoolService::class)->sendWithFailover('terabox', 'POST', $url, $headers, $body, $stickyKey);
            if ($pool !== null && $pool['response'] !== null) {
                return $pool['response'];
            }

            if ($this->shouldUseCloudflareRelay()) {
                return $this->sendViaCloudflareRelay('POST', $url, $headers, $body);
            }
        }

        return $this->httpClient($cookie, $referer)->asForm()->post($url, $form);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function extractStickyKey(array $params, string $url): string
    {
        foreach (['shorturl', 'surl', 'shareid'] as $key) {
            if (! empty($params[$key]) && is_scalar($params[$key])) {
                return (string) $params[$key];
            }
        }
        $query = (string) parse_url($url, PHP_URL_QUERY);
        parse_str($query, $parsed);
        foreach (['shorturl', 'surl', 'shareid'] as $key) {
            if (! empty($parsed[$key]) && is_string($parsed[$key])) {
                return $parsed[$key];
            }
        }

        return (string) (parse_url($url, PHP_URL_PATH) ?: $url);
    }

    public function shouldUseCloudflareRelay(): bool
    {
        if (! config('terabox.use_cloudflare_relay', false)) {
            return false;
        }

        $relayUrl = config('terabox.cloudflare_relay_url');

        return is_string($relayUrl) && trim($relayUrl) !== '';
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function sendViaCloudflareRelay(string $method, string $targetUrl, array $headers, ?string $body = null): HttpResponse
    {
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url'));
        $secret = trim((string) config('terabox.cloudflare_relay_secret', ''));

        $relayHeaders = ['Accept' => 'application/json'];
        if ($secret !== '') {
            $relayHeaders['X-Relay-Secret'] = $secret;
        }

        $relayResponse = Http::withHeaders($relayHeaders)
            ->timeout(max(10, (int) config('terabox.timeout', 25)))
            ->retry(1, 200, static fn (\Throwable $e): bool => $e instanceof ConnectionException, throw: false)
            ->withOptions([
                'verify' => $this->resolveSslVerifyOption(),
                'connect_timeout' => max(8, min(15, (int) config('terabox.connect_timeout', 5) + 4)),
            ])
            ->post($relayUrl, [
                'method' => $method,
                'url' => $targetUrl,
                'headers' => $headers,
                'body' => $body,
            ]);

        $payload = $relayResponse->json();
        if (is_array($payload) && isset($payload['status'])) {
            $psr = new Psr7Response(
                status: (int) $payload['status'],
                headers: is_array($payload['headers'] ?? null) ? $payload['headers'] : [],
                body: (string) ($payload['body'] ?? ''),
            );

            return new HttpResponse($psr);
        }

        return $relayResponse;
    }

    /**
     * @return array<string, string>
     */
    public function buildRequestHeaders(string $cookie, string $referer, bool $mobile = false): array
    {
        $headers = [
            'User-Agent' => $mobile ? (string) config('terabox.mobile_user_agent') : $this->pickUserAgent(),
            'Referer' => $referer,
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'en-US,en;q=0.9',
        ];

        if ($cookie !== '') {
            $headers['Cookie'] = $cookie;
        }

        return $headers;
    }

    /**
     * Build headers required by TeraBox CDN when streaming or downloading.
     *
     * @return array<string, string>
     */
    public function buildStreamHeaders(?string $cookie = null, ?string $origin = null): array
    {
        $baseUrl = rtrim($origin !== null && trim($origin) !== ''
            ? trim($origin)
            : (string) config('terabox.api_base_url', 'https://www.terabox.com'), '/');
        $headers = [
            'User-Agent' => $this->pickUserAgent(),
            'Referer' => "{$baseUrl}/",
            'Origin' => $baseUrl,
            'Accept' => '*/*',
            'Accept-Language' => 'en-US,en;q=0.9',
        ];

        if ($cookie !== null && trim($cookie) !== '') {
            $headers['Cookie'] = $this->cookiePool->normalizeCookie($cookie);
        }

        return $headers;
    }

    public function httpClient(string $cookie, string $referer, bool $mobile = false): PendingRequest
    {
        $headers = $this->buildRequestHeaders($cookie, $referer, $mobile);

        $options = [
            'verify' => $this->resolveSslVerifyOption(),
            'connect_timeout' => max(2, min(15, (int) config('terabox.connect_timeout', 5))),
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        return Http::withHeaders($headers)
            ->timeout(max(5, (int) config('terabox.timeout', 25)))
            ->withOptions($options);
    }

    public function resolveSslVerifyOption(): bool|string
    {
        if (! config('terabox.verify_ssl', true)) {
            return false;
        }

        $customCa = config('terabox.ca_bundle');
        if (is_string($customCa) && trim($customCa) !== '' && is_file(trim($customCa))) {
            return trim($customCa);
        }

        return CaBundle::getSystemCaRootBundlePath();
    }

    public function mergeResponseCookies(string $existingCookie, HttpResponse $response): string
    {
        $setCookies = $response->headers()['Set-Cookie'] ?? $response->headers()['set-cookie'] ?? [];
        if (! is_array($setCookies) || $setCookies === []) {
            return $existingCookie;
        }

        $pairs = [];
        foreach (explode(';', $existingCookie) as $part) {
            $part = trim($part);
            if ($part !== '' && str_contains($part, '=')) {
                [$k, $v] = explode('=', $part, 2);
                $pairs[trim($k)] = trim($v);
            }
        }

        foreach ($setCookies as $headerLine) {
            $firstSegment = explode(';', (string) $headerLine, 2)[0];
            if (str_contains($firstSegment, '=')) {
                [$k, $v] = explode('=', $firstSegment, 2);
                $pairs[trim($k)] = trim($v);
            }
        }

        $merged = [];
        foreach ($pairs as $k => $v) {
            $merged[] = "{$k}={$v}";
        }

        return implode('; ', $merged);
    }

    public function withUnlockCookie(string $cookie, string $randsk): string
    {
        if ($randsk === '' || str_contains($cookie, 'BOXCLND=')) {
            return $cookie;
        }

        return $cookie === '' ? "BOXCLND={$randsk}" : "{$cookie}; BOXCLND={$randsk}";
    }

    public function pickUserAgent(): string
    {
        if (config('terabox.randomize_user_agent', false)) {
            /** @var list<string> $pool */
            $pool = config('terabox.user_agents', []);
            if ($pool !== []) {
                return $pool[array_rand($pool)];
            }
        }

        return (string) config('terabox.user_agent');
    }

    public function originFromUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));

        return "{$scheme}://".strtolower((string) $parts['host']);
    }

    /**
     * @return list<string>
     */
    public function mirrorOrigins(?string $incomingOrigin = null): array
    {
        $base = (string) config('terabox.api_base_url', 'https://www.terabox.com');
        /** @var list<string> $mirrors */
        $mirrors = config('terabox.mirror_origins', [$base]);

        $ordered = [];
        if ($incomingOrigin !== null && $incomingOrigin !== '' && config('terabox.try_incoming_origin_first', true)) {
            $ordered[] = rtrim($incomingOrigin, '/');
        }
        $ordered[] = rtrim($base, '/');
        foreach ($mirrors as $mirror) {
            $ordered[] = rtrim((string) $mirror, '/');
        }

        return array_values(array_unique(array_filter($ordered)));
    }

    /**
     * @return list<string>
     */
    public function candidateOrigins(string $preferredOrigin, ?string $incomingOrigin = null): array
    {
        $candidates = [];
        if ($preferredOrigin !== '') {
            $candidates[] = rtrim($preferredOrigin, '/');
        }
        foreach ($this->mirrorOrigins($incomingOrigin) as $mirror) {
            $candidates[] = $mirror;
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Verify resolved download URL belongs to a trusted TeraBox/Baidu CDN domain (SSRF guard).
     */
    public function isAllowedDownloadUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        if (! in_array(strtolower($parts['scheme']), ['https', 'http'], true)) {
            return false;
        }

        $host = strtolower($parts['host']);
        $trustedSuffixes = [
            'terabox.com',
            'teraboxcdn.com',
            'teraboxcdn.net',
            'terabox.fun',
            '1024terabox.com',
            '1024tera.com',
            'teraboxapp.com',
            'terabox.app',
            'dubox.com',
            'duboxcdn.com',
            'baidupcs.com',
            'nephobox.com',
            'mirrobox.com',
            'freeterabox.com',
            'terasharelink.com',
            'terasharefile.com',
            'terafileshare.com',
            '4funbox.com',
            'gibibox.com',
            ...array_map('strtolower', (array) config('terabox.supported_domains', [])),
        ];

        foreach (array_unique($trustedSuffixes) as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return true;
            }
        }

        return false;
    }

    public function consumeBudget(int &$budget): void
    {
        if ($budget <= 0) {
            throw new TeraboxException('Subrequest budget exhausted while resolving this share.', 503, null, 'budget_exhausted');
        }

        $budget--;
    }
}
