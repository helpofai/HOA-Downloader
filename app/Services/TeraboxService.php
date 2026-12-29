<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Exceptions\TeraboxException;
use App\Services\Terabox\TeraboxDlinkResolver;
use App\Services\Terabox\TeraboxHlsStreamer;
use App\Services\Terabox\TeraboxHtmlParser;
use App\Services\Terabox\TeraboxHttpClient;
use App\Services\Terabox\TeraboxShareClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeraboxService
{
    private const MAX_SUBREQUEST_BUDGET = 60;

    private const SEGMENT_CACHE_PREFIX = 'terabox:hls:seg:';

    private const RESOLVED_COOKIE_CACHE_PREFIX = 'terabox:resolve_cookie:';

    private TeraboxHttpClient $http;

    private TeraboxHtmlParser $parser;

    private TeraboxDlinkResolver $dlinkResolver;

    private TeraboxShareClient $shareClient;

    public function __construct(
        private CookiePoolService $cookiePool,
        ?TeraboxHttpClient $http = null,
        ?TeraboxHtmlParser $parser = null,
        ?TeraboxDlinkResolver $dlinkResolver = null,
        ?TeraboxShareClient $shareClient = null,
    ) {
        $this->http = $http ?? new TeraboxHttpClient($this->cookiePool);
        $this->parser = $parser ?? new TeraboxHtmlParser;
        $this->dlinkResolver = $dlinkResolver ?? new TeraboxDlinkResolver($this->http, $this->parser);
        $this->shareClient = $shareClient ?? new TeraboxShareClient($this->http, $this->parser);
    }

    /**
     * Parse and validate a TeraBox share URL (or bare surl) into its shorturl identifier.
     *
     * @return array{surl: string, normalized_url: string, host: string, origin: string}
     */
    public function parseShareUrl(string $input): array
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            throw new TeraboxException('Please provide a TeraBox share URL.', 400, null, 'missing_parameter');
        }

        if (preg_match('/^[A-Za-z0-9_-]{6,64}$/', $trimmed) === 1) {
            $base = (string) config('terabox.api_base_url', 'https://www.terabox.com');
            $host = (string) (parse_url($base, PHP_URL_HOST) ?: 'www.terabox.com');

            return [
                'surl' => $trimmed,
                'normalized_url' => "{$base}/sharing/link?surl={$trimmed}",
                'host' => $host,
                'origin' => $base,
            ];
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host'])) {
            throw new TeraboxException('Invalid TeraBox URL format.', 400, null, 'invalid_parameter');
        }

        $host = strtolower($parts['host']);
        /** @var list<string> $supportedDomains */
        $supportedDomains = config('terabox.supported_domains', []);

        $isSupported = false;
        foreach ($supportedDomains as $domain) {
            $domain = strtolower($domain);
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                $isSupported = true;
                break;
            }
        }

        if (! $isSupported) {
            throw new TeraboxException("Unsupported TeraBox domain: {$host}", 400, null, 'unsupported_host');
        }

        $surl = null;
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
            if (! empty($query['surl']) && is_string($query['surl'])) {
                $surl = trim($query['surl']);
            } elseif (! empty($query['shorturl']) && is_string($query['shorturl'])) {
                $surl = trim($query['shorturl']);
            }
        }

        if ($surl === null && ! empty($parts['path'])) {
            if (preg_match('#/(?:s|sharing/link)/([A-Za-z0-9_-]+)#', $parts['path'], $matches)) {
                $surl = $matches[1];
            }
        }

        if ($surl === null || $surl === '') {
            throw new TeraboxException('Could not extract share identifier (surl) from the URL.', 400, null, 'invalid_parameter');
        }

        $base = (string) config('terabox.api_base_url', 'https://www.terabox.com');
        $incomingOrigin = "https://{$host}";
        $preferredOrigin = config('terabox.try_incoming_origin_first', true) ? $incomingOrigin : $base;

        return [
            'surl' => $surl,
            'normalized_url' => "{$preferredOrigin}/sharing/link?surl={$surl}",
            'host' => $host,
            'origin' => $incomingOrigin,
        ];
    }

    /**
     * Resolve a TeraBox share URL using signed -> anonymous -> wap strategies.
     *
     * @param array{
     *     dir?: string,
     *     pwd?: string|null,
     *     page?: int,
     *     limit?: int,
     *     cookie?: string|null,
     *     bypass_cache?: bool,
     *     fs_id?: string|null
     * } $options
     * @return array{
     *     surl: string,
     *     resolved_url: string,
     *     dir: string,
     *     page: int,
     *     cached: bool,
     *     strategy: string,
     *     truncated: bool,
     *     password_protected: bool,
     *     file_count: int,
     *     share: array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string},
     *     files: list<array<string, mixed>>,
     *     has_more: bool,
     *     cookie_used: bool
     * }
     */
    public function resolve(string $url, array $options = []): array
    {
        $parsed = $this->parseShareUrl($url);
        $surl = $parsed['surl'];
        $dir = trim(str_replace('\\', '/', (string) ($options['dir'] ?? '/')));
        $dir = $dir === '' || $dir === '/' ? '/' : rtrim((string) preg_replace('#/+#', '/', '/'.ltrim($dir, '/')), '/');
        if ($dir === '') {
            $dir = '/';
        }

        $pwd = isset($options['pwd']) && is_string($options['pwd']) && trim($options['pwd']) !== ''
            ? trim($options['pwd'])
            : null;
        $page = max(1, (int) ($options['page'] ?? 1));
        $limit = max(1, min(200, (int) ($options['limit'] ?? 100)));
        $customCookie = isset($options['cookie']) && is_string($options['cookie']) && trim($options['cookie']) !== ''
            ? trim($options['cookie'])
            : null;
        $bypassCache = (bool) ($options['bypass_cache'] ?? false);

        $cacheTtl = (int) config('terabox.cache_ttl', 300);
        $cacheKey = $this->shareCacheKey($surl, $dir, $page, $limit, $pwd);

        if (! $bypassCache && $cacheTtl > 0 && $customCookie === null) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $cached['cached'] = true;

                return $cached;
            }
        }

        $cookiesToTry = $this->cookiePool->orderedCookies($customCookie);
        $usingPool = $customCookie === null;

        if ($cookiesToTry === []) {
            $cookiesToTry = [''];
            $usingPool = false;
        }

        $lastException = null;

        foreach ($cookiesToTry as $cookie) {
            try {
                $result = $this->resolveWithCookie(
                    surl: $surl,
                    normalizedUrl: $parsed['normalized_url'],
                    incomingOrigin: $parsed['origin'],
                    dir: $dir,
                    pwd: $pwd,
                    page: $page,
                    limit: $limit,
                    cookie: $cookie,
                );

                if ($usingPool && $cookie !== '') {
                    $this->cookiePool->markSuccess($cookie);
                }

                if ($cacheTtl > 0 && $usingPool && $this->hasDownloadableLink($result['files'])) {
                    Cache::put($cacheKey, $result, $cacheTtl);
                    if ($cookie !== '') {
                        Cache::put(self::RESOLVED_COOKIE_CACHE_PREFIX.$cacheKey, $cookie, $cacheTtl);
                    }
                } elseif ($usingPool && $cookie !== '') {
                    Cache::put(self::RESOLVED_COOKIE_CACHE_PREFIX.$cacheKey, $cookie, max(60, $cacheTtl));
                }

                return $result;
            } catch (TeraboxException $e) {
                $lastException = $this->shareClient->pickMoreInformativeError($lastException, $e);

                $shouldRotate = $usingPool
                    && $cookie !== ''
                    && ($e->errorCode === 'cookie_invalid'
                        || $e->errorCode === 'verification_required'
                        || $e->statusCode === 401
                        || $e->statusCode === 403
                        || $e->statusCode === 429
                        || ($e->teraboxErrno !== null && in_array($e->teraboxErrno, TeraboxShareClient::COOKIE_RETRY_ERRNOS, true)));

                if ($shouldRotate && $e->errorCode !== 'password_required') {
                    $this->cookiePool->markFailed($cookie, $e->getMessage());

                    continue;
                }

                if ($usingPool && $pwd === null && ! $this->shareClient->isTerminalError($e)) {
                    continue;
                }

                throw $e;
            }
        }

        if ($usingPool && $pwd === null && ($lastException === null || ! $this->shareClient->isTerminalError($lastException))) {
            try {
                $result = $this->resolveWithCookie(
                    surl: $surl,
                    normalizedUrl: $parsed['normalized_url'],
                    incomingOrigin: $parsed['origin'],
                    dir: $dir,
                    pwd: null,
                    page: $page,
                    limit: $limit,
                    cookie: '',
                );

                if ($cacheTtl > 0 && $this->hasDownloadableLink($result['files'])) {
                    Cache::put($cacheKey, $result, $cacheTtl);
                }

                return $result;
            } catch (TeraboxException $e) {
                $lastException = $this->shareClient->pickMoreInformativeError($lastException, $e);
            }
        }

        throw $lastException ?? new TeraboxException('All configured TeraBox cookies failed or are rate-limited.', 502, null, 'cookie_invalid');
    }

    /**
     * Drop cached share metadata (used by stream self-healing when CDN returns 403/410).
     */
    public function forgetShareCache(string $url, ?string $pwd = null, string $dir = '/', int $page = 1, int $limit = 100): void
    {
        try {
            $parsed = $this->parseShareUrl($url);
            $cacheKey = $this->shareCacheKey($parsed['surl'], $dir, $page, $limit, $pwd);
            Cache::forget($cacheKey);
            Cache::forget(self::RESOLVED_COOKIE_CACHE_PREFIX.$cacheKey);
        } catch (\Throwable) {
            // Ignore malformed URLs when invalidating cache.
        }
    }

    /**
     * Find a single file inside a resolved share and return a ready-to-stream direct URL.
     *
     * @return array<string, mixed>
     */
    public function resolveFileForDownload(
        string $url,
        ?string $fsId = null,
        ?string $cookie = null,
        string $dir = '/',
        ?string $pwd = null,
        bool $bypassCache = false,
    ): array {
        $resolved = $this->resolve($url, [
            'dir' => $dir,
            'pwd' => $pwd,
            'cookie' => $cookie,
            'bypass_cache' => $bypassCache,
        ]);

        /** @var list<array<string, mixed>> $candidates */
        $candidates = array_values(array_filter(
            $resolved['files'],
            static fn (array $file): bool => empty($file['is_dir'])
        ));

        if ($candidates === []) {
            throw new TeraboxException('No downloadable files found in this TeraBox share.', 404, null, 'empty_share');
        }

        $target = null;
        if ($fsId !== null && $fsId !== '') {
            foreach ($candidates as $file) {
                if ((string) ($file['fs_id'] ?? '') === $fsId) {
                    $target = $file;
                    break;
                }
            }

            if ($target === null) {
                throw new TeraboxException("File with fs_id {$fsId} was not found in this share.", 404, null, 'not_found');
            }
        } else {
            foreach ($candidates as $file) {
                if (! empty($file['is_video'])) {
                    $target = $file;
                    break;
                }
            }
            $target ??= $candidates[0];
        }

        $resolvedOrigin = $this->http->originFromUrl((string) ($resolved['resolved_url'] ?? ''));
        $activeCookie = $this->resolveActiveCookieForShare($url, $dir, $pwd, $cookie);

        if (empty($target['direct_url']) && ! empty($target['dlink'])) {
            $redirectBudget = 1;
            $target['direct_url'] = $this->dlinkResolver->resolveDirectRedirect((string) $target['dlink'], $activeCookie, $redirectBudget, $resolvedOrigin);
        }

        if (empty($target['direct_url']) && empty($target['dlink']) && ! $bypassCache && ! empty($resolved['cached'])) {
            return $this->resolveFileForDownload($url, $fsId, $cookie, $dir, $pwd, true);
        }

        if (empty($target['direct_url']) && empty($target['dlink'])) {
            throw new TeraboxException(
                'TeraBox did not return a download link for this file. Ensure a valid ndus cookie is configured.',
                502,
                null,
                'upstream_unexpected'
            );
        }

        $candidateUrl = (string) ($target['direct_url'] ?? $target['dlink']);
        if (! $this->isAllowedDownloadUrl($candidateUrl)) {
            throw new TeraboxException('Resolved download host is not in the trusted TeraBox CDN allowlist.', 502, null, 'upstream_unexpected');
        }

        $target['stream_headers'] = $this->buildStreamHeaders($activeCookie, $resolvedOrigin);
        $target['share'] = $resolved['share'];

        return $target;
    }

    /**
     * Fetch TeraBox HLS playlist for a video file and rewrite segments/keys to signed proxy URLs.
     */
    public function fetchHlsPlaylist(
        string $url,
        ?string $fsId = null,
        string $quality = '720',
        ?string $pwd = null,
        ?string $cookie = null,
        string $dir = '/',
        ?string $segmentBaseUrl = null,
        ?string $apiKey = null,
    ): string {
        $source = $this->resolveHlsManifest(
            url: $url,
            fsId: $fsId,
            quality: $quality,
            pwd: $pwd,
            cookie: $cookie,
            dir: $dir,
        );

        $segmentEndpoint = $segmentBaseUrl ?? url('/api/segment');

        return $this->rewriteM3u8Playlist(
            $source['body'],
            $source['manifest_url'],
            $source['headers'],
            $segmentEndpoint,
            $apiKey
        );
    }

    /**
     * Resolve upstream TeraBox HLS manifest body, URL, headers, and filename.
     *
     * @return array{body: string, manifest_url: string, origin: string, headers: array<string, string>, filename: string}
     */
    public function resolveHlsManifest(
        string $url,
        ?string $fsId = null,
        string $quality = '720',
        ?string $pwd = null,
        ?string $cookie = null,
        string $dir = '/',
    ): array {
        $resolved = $this->resolve($url, [
            'dir' => $dir,
            'pwd' => $pwd,
            'cookie' => $cookie,
        ]);

        /** @var list<array<string, mixed>> $candidates */
        $candidates = array_values(array_filter(
            $resolved['files'],
            static fn (array $file): bool => empty($file['is_dir'])
        ));

        if ($candidates === []) {
            throw new TeraboxException('No files found in this TeraBox share.', 404, null, 'empty_share');
        }

        $target = null;
        if ($fsId !== null && $fsId !== '') {
            foreach ($candidates as $file) {
                if ((string) ($file['fs_id'] ?? '') === $fsId) {
                    $target = $file;
                    break;
                }
            }
            if ($target === null) {
                throw new TeraboxException("File with fs_id {$fsId} was not found.", 404, null, 'not_found');
            }
        } else {
            $target = $candidates[0];
        }

        if (empty($target['is_video'])) {
            throw new TeraboxException('HLS streaming is only supported for video files.', 400, null, 'invalid_parameter');
        }

        $share = $resolved['share'];
        if (! $this->hasHlsSignature($share)) {
            throw new TeraboxException(
                'TeraBox did not expose the signature required for HLS (1080p/720p/480p). Download the Original MP4 instead, or refresh the TeraBox ndus cookie / switch relay IP in Admin.',
                502,
                null,
                'upstream_unexpected'
            );
        }

        $streamType = match ($quality) {
            '480' => 'M3U8_AUTO_480',
            '1080' => 'M3U8_AUTO_1080',
            default => 'M3U8_AUTO_720',
        };

        $activeCookie = $this->resolveActiveCookieForShare($url, $dir, $pwd, $cookie);
        $baseUrl = (string) config('terabox.api_base_url', 'https://www.terabox.com');
        $query = array_filter([
            'app_id' => '250528',
            'web' => '1',
            'channel' => 'dubox',
            'clienttype' => '0',
            'type' => $streamType,
            'shareid' => $share['shareid'],
            'uk' => $share['uk'],
            'sign' => $share['sign'],
            'timestamp' => (string) $share['timestamp'],
            'fid' => (string) $target['fs_id'],
            'isplayer' => '1',
            'check_blue' => '1',
        ]);

        $body = '';
        $succeededOrigin = $baseUrl;
        $ok = false;

        foreach ($this->http->candidateOrigins($baseUrl, $resolved['resolved_url']) as $origin) {
            try {
                $response = $this->http->upstreamGet("{$origin}/share/streaming", $query, $activeCookie, $resolved['resolved_url']);
                $candidateBody = $response->body();
                if ($response->successful() && str_contains($candidateBody, '#EXTM3U')) {
                    $body = $candidateBody;
                    $succeededOrigin = $origin;
                    $ok = true;
                    break;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if (! $ok) {
            throw new TeraboxException(
                'TeraBox did not return a playable HLS manifest for this video.',
                502,
                null,
                'upstream_unexpected'
            );
        }

        $baseName = pathinfo((string) ($target['filename'] ?? 'terabox_video'), PATHINFO_FILENAME) ?: 'terabox_video';

        return [
            'body' => $body,
            'manifest_url' => "{$succeededOrigin}/share/streaming",
            'origin' => $succeededOrigin,
            'headers' => $this->buildStreamHeaders($activeCookie, $succeededOrigin),
            'filename' => "{$baseName}_{$quality}p.mp4",
        ];
    }

    /**
     * Check whether a resolved TeraBox share record includes the full signature
     * fields required to request `/share/streaming` HLS playlists (480p/720p/1080p).
     *
     * @param  array<string, mixed>  $share
     */
    public function hasHlsSignature(array $share): bool
    {
        return ! empty($share['shareid'])
            && ! empty($share['uk'])
            && ! empty($share['sign'])
            && ! empty($share['timestamp']);
    }

    /**
     * Stream a full playable MP4 download from a resolved TeraBox HLS manifest via FFmpeg `pipe:1`
     * (zero /tmp buffering, `@set_time_limit(0)`), with pure-PHP fallback to MPEG-TS.
     *
     * @param  array{body: string, manifest_url: string, origin: string, headers: array<string, string>, filename: string}  $source
     */
    public function streamHlsDownloadResponse(array $source, ?FfmpegService $ffmpeg = null, bool $headOnly = false): StreamedResponse
    {
        return (new TeraboxHlsStreamer($this->parser))->streamDownloadResponse($source, $ffmpeg, $headOnly);
    }

    /**
     * Verify a signed segment token and return its upstream URL + headers.
     *
     * @return array{url: string, headers: array<string, string>}
     */
    public function resolveSignedSegment(string $token): array
    {
        if (! str_contains($token, '.')) {
            throw new TeraboxException('Invalid segment token.', 403, null, 'unauthorized');
        }

        [$id, $sig] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));

        if (! hash_equals($expected, $sig)) {
            throw new TeraboxException('Invalid segment signature.', 403, null, 'unauthorized');
        }

        $payload = Cache::get(self::SEGMENT_CACHE_PREFIX.$id);
        if (! is_array($payload) || empty($payload['url'])) {
            throw new TeraboxException('Segment token expired.', 403, null, 'unauthorized');
        }

        return [
            'url' => (string) $payload['url'],
            'headers' => is_array($payload['headers'] ?? null) ? $payload['headers'] : [],
        ];
    }

    /**
     * Build headers required by TeraBox CDN when streaming or downloading.
     *
     * @return array<string, string>
     */
    public function buildStreamHeaders(?string $cookie = null, ?string $origin = null): array
    {
        return $this->http->buildStreamHeaders($cookie, $origin);
    }

    /**
     * Extract jsToken, dp-logid, bdstoken, and yunData fields from TeraBox share HTML.
     *
     * @return array{js_token: ?string, dp_logid: ?string, bdstoken: ?string, shareid: ?string, uk: ?string, sign: ?string, timestamp: ?int, title: ?string, randsk: ?string}
     */
    public function extractTokensFromHtml(string $html): array
    {
        return $this->parser->extractTokensFromHtml($html);
    }

    public function cleanupExpiredTempFolders(int &$budget): void
    {
        $this->dlinkResolver->cleanupExpiredTempFolders($budget);
    }

    /**
     * Verify resolved download URL belongs to a trusted TeraBox/Baidu CDN domain (SSRF guard).
     */
    public function isAllowedDownloadUrl(string $url): bool
    {
        return $this->http->isAllowedDownloadUrl($url);
    }

    /**
     * Execute three-strategy resolution (signed -> anonymous -> wap) for a given cookie.
     *
     * @return array{
     *     surl: string,
     *     resolved_url: string,
     *     dir: string,
     *     page: int,
     *     cached: bool,
     *     strategy: string,
     *     truncated: bool,
     *     password_protected: bool,
     *     file_count: int,
     *     share: array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string},
     *     files: list<array<string, mixed>>,
     *     has_more: bool,
     *     cookie_used: bool
     * }
     */
    private function resolveWithCookie(
        string $surl,
        string $normalizedUrl,
        string $incomingOrigin,
        string $dir,
        ?string $pwd,
        int $page,
        int $limit,
        string $cookie,
    ): array {
        $budget = self::MAX_SUBREQUEST_BUDGET;
        $baseUrl = (string) config('terabox.api_base_url', 'https://www.terabox.com');

        // 1. Open share page & detect password gate
        $pageState = $this->shareClient->openSharePage($surl, $normalizedUrl, $incomingOrigin, $cookie, $budget);
        $tokens = $pageState['tokens'];
        $activeCookie = $pageState['cookie'];
        $activeOrigin = $pageState['origin'];

        if ($pwd !== null) {
            $activeCookie = $this->shareClient->verifySharePassword($activeOrigin, $surl, $pwd, $tokens, $activeCookie, $normalizedUrl, $budget);
        }

        $strategyUsed = 'signed';
        $listData = null;
        $bestError = null;

        // Strategy 1: Signed (/share/list with jsToken)
        if (! empty($tokens['js_token'])) {
            try {
                $listData = $this->shareClient->callShareList($activeOrigin, $incomingOrigin, $surl, $dir, $page, $limit, $tokens, $activeCookie, $normalizedUrl, true, $budget);
                $strategyUsed = 'signed';
            } catch (TeraboxException $e) {
                Log::warning('TeraBox signed share/list failed', [
                    'surl' => $surl,
                    'origin' => $activeOrigin,
                    'error_code' => $e->errorCode,
                    'errno' => $e->teraboxErrno,
                    'message' => $e->getMessage(),
                ]);
                if ($this->shareClient->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->shareClient->pickMoreInformativeError($bestError, $e);
            }
        } else {
            Log::warning('TeraBox share page missing js_token', [
                'surl' => $surl,
                'origin' => $activeOrigin,
                'cookie_present' => $activeCookie !== '',
                'relay' => $this->http->shouldUseCloudflareRelay(),
            ]);
        }

        // Fast path: if signed /share/list hit a verification wall and SSR __INITIAL_STATE__ already
        // yielded root files + share signature, avoid spending 30s sweeping blocked fallback mirrors.
        if ($listData === null && $bestError?->errorCode === 'verification_required' && $dir === '/' && $page === 1) {
            $stateList = $this->parser->listFromInitialState($pageState['initial_state'] ?? null, $tokens);
            if ($stateList !== null) {
                $listData = $stateList;
                $strategyUsed = 'initial_state';
            }
        }

        // Strategy 2: Anonymous (/share/list without jsToken/signature)
        if ($listData === null) {
            try {
                $listData = $this->shareClient->callShareList($activeOrigin, $incomingOrigin, $surl, $dir, $page, $limit, $tokens, $activeCookie, $normalizedUrl, false, $budget);
                $strategyUsed = 'anonymous';
            } catch (TeraboxException $e) {
                if ($this->shareClient->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->shareClient->pickMoreInformativeError($bestError, $e);
            }
        }

        // Strategy 3: WAP (/wap/share/filelist with mobile User-Agent)
        if ($listData === null) {
            try {
                $listData = $this->shareClient->fetchWapShareList($activeOrigin, $incomingOrigin, $surl, $activeCookie, $budget, $dir);
                $strategyUsed = 'wap';
            } catch (TeraboxException $e) {
                if ($this->shareClient->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->shareClient->pickMoreInformativeError($bestError, $e);
            }
        }

        // Strategy 4: SSR __INITIAL_STATE__ graph extracted directly from share HTML
        if ($listData === null && $dir === '/' && $page === 1) {
            $stateList = $this->parser->listFromInitialState($pageState['initial_state'] ?? null, $tokens);
            if ($stateList !== null) {
                $listData = $stateList;
                $strategyUsed = 'initial_state';
            }
        }

        if ($listData === null) {
            throw $bestError ?? new TeraboxException('Failed to resolve TeraBox share across all strategies.', 502, null, 'upstream_unexpected');
        }

        $rawUk = (string) ($listData['uk'] ?? '');
        $tokenUk = (string) ($tokens['uk'] ?? '');
        $shareRecord = [
            'shareid' => (string) ($listData['share_id'] ?? $listData['shareid'] ?? $tokens['shareid'] ?? ''),
            'uk' => ($rawUk !== '' && $rawUk !== '0') ? $rawUk : (($tokenUk !== '' && $tokenUk !== '0') ? $tokenUk : ''),
            'sign' => (string) ($listData['sign'] ?? $tokens['sign'] ?? ''),
            'timestamp' => (int) ($listData['timestamp'] ?? $tokens['timestamp'] ?? 0),
            'title' => isset($listData['title']) && is_string($listData['title']) ? $listData['title'] : ($tokens['title'] ?? null),
        ];

        // Hydrate missing sign/timestamp via /share/tplconfig -> /api/shorturlinfo -> wap
        if ($shareRecord['sign'] === '' || $shareRecord['timestamp'] === 0) {
            $shareRecord = $this->shareClient->hydrateShareSignature($shareRecord, $activeOrigin, $incomingOrigin, $surl, $dir, $tokens, $activeCookie, $normalizedUrl, $budget);
        }

        /** @var list<array<string, mixed>> $rawList */
        $rawList = is_array($listData['list'] ?? null) ? $listData['list'] : [];

        // Fetch missing dlinks when signature is available
        $missingDlinkIds = [];
        foreach ($rawList as $item) {
            if (is_array($item) && empty($item['isdir']) && empty($item['dlink']) && ! empty($item['fs_id'])) {
                $missingDlinkIds[] = (string) $item['fs_id'];
            }
        }

        $dlinkMap = [];
        if ($missingDlinkIds !== [] && $shareRecord['shareid'] !== '' && $shareRecord['uk'] !== '' && $shareRecord['sign'] !== '' && $shareRecord['timestamp'] > 0 && $budget > 0) {
            $dlinkMap = $this->dlinkResolver->fetchDlinksBatch(
                origin: $activeOrigin ?: $baseUrl,
                incomingOrigin: $incomingOrigin,
                cookie: $activeCookie,
                referer: $normalizedUrl,
                shareId: $shareRecord['shareid'],
                uk: $shareRecord['uk'],
                sign: $shareRecord['sign'],
                timestamp: $shareRecord['timestamp'],
                fsIds: $missingDlinkIds,
                tokens: $tokens,
                budget: $budget,
            );
        }

        $remainingIds = array_values(array_filter(
            $missingDlinkIds,
            static fn (string $id): bool => empty($dlinkMap[$id])
        ));

        if ($remainingIds !== [] && $cookie !== '' && $shareRecord['shareid'] !== '' && $shareRecord['uk'] !== '' && $budget > 3) {
            $transferDlinks = $this->dlinkResolver->fetchDlinksViaTransferFallback(
                incomingOrigin: $incomingOrigin,
                cookie: $cookie,
                referer: $normalizedUrl,
                shareId: $shareRecord['shareid'],
                uk: $shareRecord['uk'],
                rawList: $rawList,
                fsIds: $remainingIds,
                tokens: $tokens,
                budget: $budget,
            );
            $dlinkMap = array_replace($dlinkMap, $transferDlinks);
        }

        $files = [];
        foreach ($rawList as $item) {
            if (! is_array($item)) {
                continue;
            }

            $fsId = (string) ($item['fs_id'] ?? '');
            $dlink = (string) ($item['dlink'] ?? ($dlinkMap[$fsId] ?? ''));
            $directUrl = $dlink !== '' ? $this->dlinkResolver->resolveDirectRedirect($dlink, $activeCookie, $budget) : null;

            $files[] = $this->parser->normalizeFileEntry($item, $dlink, $directUrl);
        }

        return [
            'surl' => $surl,
            'resolved_url' => $normalizedUrl,
            'dir' => $dir,
            'page' => $page,
            'cached' => false,
            'strategy' => $strategyUsed,
            'truncated' => (bool) ($listData['truncated'] ?? false),
            'password_protected' => $pwd !== null,
            'file_count' => count($files),
            'share' => $shareRecord,
            'files' => $files,
            'has_more' => (bool) ($listData['has_more'] ?? false),
            'cookie_used' => $activeCookie !== '',
        ];
    }

    private function resolveActiveCookieForShare(string $url, string $dir, ?string $pwd, ?string $customCookie): string
    {
        if ($customCookie !== null && trim($customCookie) !== '') {
            return $this->cookiePool->normalizeCookie($customCookie);
        }

        try {
            $parsed = $this->parseShareUrl($url);
            $cacheKey = $this->shareCacheKey($parsed['surl'], $dir, 1, 100, $pwd);
            $cachedCookie = Cache::get(self::RESOLVED_COOKIE_CACHE_PREFIX.$cacheKey);
            if (is_string($cachedCookie) && $cachedCookie !== '') {
                return $cachedCookie;
            }
        } catch (\Throwable) {
            // Fall through to pool selection.
        }

        return $this->cookiePool->nextCookie(null) ?? '';
    }

    /**
     * @param  list<array<string, mixed>>  $files
     */
    private function hasDownloadableLink(array $files): bool
    {
        $hasFile = false;
        foreach ($files as $file) {
            if (! is_array($file) || ! empty($file['is_dir'])) {
                continue;
            }
            $hasFile = true;
            if (! empty($file['direct_url']) || ! empty($file['dlink'])) {
                return true;
            }
        }

        return ! $hasFile;
    }

    /**
     * Rewrite an M3U8 playlist so all segment URLs and URI="..." attributes point through /api/segment.
     *
     * @param  array<string, string>  $headers
     */
    private function rewriteM3u8Playlist(
        string $playlist,
        string $manifestUrl,
        array $headers,
        string $segmentEndpoint,
        ?string $apiKey,
    ): string {
        $lines = preg_split('/\r\n|\r|\n/', $playlist) ?: [];
        $rewritten = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $rewritten[] = $line;

                continue;
            }

            if (str_starts_with($trimmed, '#')) {
                if (str_contains($trimmed, 'URI="')) {
                    $line = (string) preg_replace_callback('/URI="([^"]+)"/', function (array $matches) use ($manifestUrl, $headers, $segmentEndpoint, $apiKey): string {
                        $abs = $this->parser->resolveRelativeUrl($manifestUrl, $matches[1]);

                        return 'URI="'.$this->mintSegmentProxyUrl($abs, $headers, $segmentEndpoint, $apiKey).'"';
                    }, $line);
                }
                $rewritten[] = $line;

                continue;
            }

            $abs = $this->parser->resolveRelativeUrl($manifestUrl, $trimmed);
            $rewritten[] = $this->mintSegmentProxyUrl($abs, $headers, $segmentEndpoint, $apiKey);
        }

        return implode("\n", $rewritten);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function mintSegmentProxyUrl(string $upstreamUrl, array $headers, string $segmentEndpoint, ?string $apiKey): string
    {
        $id = Str::random(24);
        Cache::put(self::SEGMENT_CACHE_PREFIX.$id, [
            'url' => $upstreamUrl,
            'headers' => $headers,
        ], 3600);

        $sig = hash_hmac('sha256', $id, (string) config('app.key'));
        $params = array_filter([
            'token' => "{$id}.{$sig}",
            'api_key' => $apiKey,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return $segmentEndpoint.'?'.http_build_query($params);
    }

    private function shareCacheKey(string $surl, string $dir, int $page, int $limit, ?string $pwd): string
    {
        return 'terabox:resolve:'.sha1(json_encode([
            'surl' => $surl,
            'dir' => $dir,
            'page' => $page,
            'limit' => $limit,
            'pwd_hash' => $pwd !== null ? sha1($pwd) : 'public',
        ]));
    }
}
