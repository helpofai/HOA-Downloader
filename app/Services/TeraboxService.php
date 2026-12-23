<?php

namespace App\Services;

use App\Exceptions\TeraboxException;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TeraboxService
{
    private const VIDEO_EXTENSIONS = [
        'mp4', 'mkv', 'webm', 'mov', 'avi', 'm4v', 'flv', 'wmv', 'ts', '3gp', 'mpeg', 'mpg',
    ];

    private const AUDIO_EXTENSIONS = ['mp3', 'm4a', 'wav', 'flac', 'aac', 'ogg', 'opus'];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'heic'];

    private const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'md', 'csv'];

    private const ARCHIVE_EXTENSIONS = ['zip', 'rar', '7z', 'tar', 'gz', 'apk', 'exe', 'dmg', 'iso'];

    private const COOKIE_RETRY_ERRNOS = [-1, -6, 2, 112, 9001, 400141, 31023];

    private const TERMINAL_PASSWORD_ERRNOS = [-9, -12, -21];

    private const TERMINAL_NOT_FOUND_ERRNOS = [-3, -7, 105];

    private const CAPTCHA_ERRNOS = [400210, 460020, 460030, 4000020, 400310];

    private const MAX_SUBREQUEST_BUDGET = 60;

    private const SEGMENT_CACHE_PREFIX = 'terabox:hls:seg:';

    private const RESOLVED_COOKIE_CACHE_PREFIX = 'terabox:resolve_cookie:';

    public function __construct(
        private CookiePoolService $cookiePool,
    ) {}

    /**
     * Parse and validate a TeraBox share URL (or bare surl) into its shorturl identifier.
     *
     * @return array{surl: string, normalized_url: string, host: string}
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
        $dir = trim((string) ($options['dir'] ?? '/'));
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
                $lastException = $this->pickMoreInformativeError($lastException, $e);

                $shouldRotate = $usingPool
                    && $cookie !== ''
                    && ($e->errorCode === 'cookie_invalid'
                        || $e->errorCode === 'verification_required'
                        || $e->statusCode === 401
                        || $e->statusCode === 403
                        || $e->statusCode === 429
                        || ($e->teraboxErrno !== null && in_array($e->teraboxErrno, self::COOKIE_RETRY_ERRNOS, true)));

                if ($shouldRotate && $e->errorCode !== 'password_required') {
                    $this->cookiePool->markFailed($cookie, $e->getMessage());

                    continue;
                }

                if ($usingPool && $pwd === null && ! $this->isTerminalError($e)) {
                    continue;
                }

                throw $e;
            }
        }

        if ($usingPool && $pwd === null && ($lastException === null || ! $this->isTerminalError($lastException))) {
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
                $lastException = $this->pickMoreInformativeError($lastException, $e);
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

        $resolvedOrigin = $this->originFromUrl((string) ($resolved['resolved_url'] ?? ''));
        $activeCookie = $this->resolveActiveCookieForShare($url, $dir, $pwd, $cookie);

        if (empty($target['direct_url']) && ! empty($target['dlink'])) {
            $redirectBudget = 1;
            $target['direct_url'] = $this->resolveDirectRedirect((string) $target['dlink'], $activeCookie, $redirectBudget, $resolvedOrigin);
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
        if (empty($share['shareid']) || empty($share['uk']) || empty($share['sign']) || empty($share['timestamp'])) {
            throw new TeraboxException('Share did not expose the signature required for HLS.', 502, null, 'upstream_unexpected');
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

        foreach ($this->candidateOrigins($baseUrl, $resolved['resolved_url']) as $origin) {
            try {
                $response = $this->upstreamGet("{$origin}/share/streaming", $query, $activeCookie, $resolved['resolved_url']);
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

        $segmentEndpoint = $segmentBaseUrl ?? url('/api/segment');
        $headers = $this->buildStreamHeaders($activeCookie, $succeededOrigin);

        return $this->rewriteM3u8Playlist($body, "{$succeededOrigin}/share/streaming", $headers, $segmentEndpoint, $apiKey);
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

    private function originFromUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));

        return "{$scheme}://".strtolower((string) $parts['host']);
    }

    /**
     * Extract jsToken, dp-logid, bdstoken, and yunData fields from TeraBox share HTML.
     *
     * @return array{js_token: ?string, dp_logid: ?string, bdstoken: ?string, shareid: ?string, uk: ?string, sign: ?string, timestamp: ?int, title: ?string}
     */
    public function extractTokensFromHtml(string $html): array
    {
        $jsToken = null;
        if (preg_match('/fn%28%22([A-Fa-f0-9]{20,})%22%29/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/fn\("([A-Fa-f0-9]{20,})"\)/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/"jsToken"\s*:\s*"([^"]+)"/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/jsToken\s*=\s*[\'"]([^\'"]+)[\'"]/', $html, $m)) {
            $jsToken = $m[1];
        }

        $dpLogId = null;
        if (preg_match('/dp-logid=([0-9]+)/', $html, $m)) {
            $dpLogId = $m[1];
        } elseif (preg_match('/"dp_logid"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $dpLogId = $m[1];
        }

        $bdstoken = null;
        if (preg_match('/"bdstoken"\s*:\s*"([^"]*)"/', $html, $m)) {
            $bdstoken = $m[1] !== '' ? $m[1] : null;
        }

        $shareId = null;
        if (preg_match('/"shareid"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $shareId = $m[1];
        } elseif (preg_match('/"share_id"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $shareId = $m[1];
        }

        $uk = null;
        if (preg_match('/"uk"\s*:\s*"?([1-9][0-9]*)"?/', $html, $m)) {
            $uk = $m[1];
        }

        $sign = null;
        if (preg_match('/"sign"\s*:\s*"([^"]+)"/', $html, $m)) {
            $sign = $m[1];
        }

        $timestamp = null;
        if (preg_match('/"timestamp"\s*:\s*([0-9]+)/', $html, $m)) {
            $timestamp = (int) $m[1];
        }

        $title = null;
        if (preg_match('/"title"\s*:\s*"([^"]+)"/', $html, $m)) {
            $title = $m[1];
        }

        $randsk = null;
        $initialState = $this->extractInitialStateJson($html);
        if (is_array($initialState)) {
            $shareInfo = $initialState['pinia']['share']['shareInfo'] ?? $initialState['shareinfo'] ?? null;
            if (is_array($shareInfo)) {
                $shareId = $shareId ?: (! empty($shareInfo['shareid']) ? (string) $shareInfo['shareid'] : null);
                $stateUk = isset($shareInfo['uk']) ? (string) $shareInfo['uk'] : '';
                if ($stateUk !== '' && $stateUk !== '0') {
                    $uk = $stateUk;
                }
                $sign = $sign ?: (! empty($shareInfo['sign']) ? (string) $shareInfo['sign'] : null);
                $timestamp = $timestamp ?: (! empty($shareInfo['timestamp']) ? (int) $shareInfo['timestamp'] : null);
                if (! empty($shareInfo['randsk']) && is_string($shareInfo['randsk'])) {
                    $randsk = urldecode($shareInfo['randsk']);
                }
            }
        }

        return [
            'js_token' => $jsToken,
            'dp_logid' => $dpLogId,
            'bdstoken' => $bdstoken,
            'shareid' => $shareId,
            'uk' => $uk,
            'sign' => $sign,
            'timestamp' => $timestamp,
            'title' => $title,
            'randsk' => $randsk,
        ];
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
        $pageState = $this->openSharePage($surl, $normalizedUrl, $incomingOrigin, $cookie, $budget);
        $tokens = $pageState['tokens'];
        $activeCookie = $pageState['cookie'];
        $activeOrigin = $pageState['origin'];

        if ($pwd !== null) {
            $activeCookie = $this->verifySharePassword($activeOrigin, $surl, $pwd, $tokens, $activeCookie, $normalizedUrl, $budget);
        }

        $strategyUsed = 'signed';
        $listData = null;
        $bestError = null;

        // Strategy 1: Signed (/share/list with jsToken)
        if (! empty($tokens['js_token'])) {
            try {
                $listData = $this->callShareList($activeOrigin, $incomingOrigin, $surl, $dir, $page, $limit, $tokens, $activeCookie, $normalizedUrl, true, $budget);
                $strategyUsed = 'signed';
            } catch (TeraboxException $e) {
                Log::warning('TeraBox signed share/list failed', [
                    'surl' => $surl,
                    'origin' => $activeOrigin,
                    'error_code' => $e->errorCode,
                    'errno' => $e->teraboxErrno,
                    'message' => $e->getMessage(),
                ]);
                if ($this->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->pickMoreInformativeError($bestError, $e);
            }
        } else {
            Log::warning('TeraBox share page missing js_token', [
                'surl' => $surl,
                'origin' => $activeOrigin,
                'cookie_present' => $activeCookie !== '',
                'relay' => $this->shouldUseCloudflareRelay(),
            ]);
        }

        // Fast path: if signed /share/list hit a verification wall and SSR __INITIAL_STATE__ already
        // yielded root files + share signature, avoid spending 30s sweeping blocked fallback mirrors.
        if ($listData === null && $bestError?->errorCode === 'verification_required' && $dir === '/' && $page === 1) {
            $stateList = $this->listFromInitialState($pageState['initial_state'] ?? null, $tokens);
            if ($stateList !== null) {
                $listData = $stateList;
                $strategyUsed = 'initial_state';
            }
        }

        // Strategy 2: Anonymous (/share/list without jsToken/signature)
        if ($listData === null) {
            try {
                $listData = $this->callShareList($activeOrigin, $incomingOrigin, $surl, $dir, $page, $limit, $tokens, $activeCookie, $normalizedUrl, false, $budget);
                $strategyUsed = 'anonymous';
            } catch (TeraboxException $e) {
                if ($this->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->pickMoreInformativeError($bestError, $e);
            }
        }

        // Strategy 3: WAP (/wap/share/filelist with mobile User-Agent)
        if ($listData === null) {
            try {
                $listData = $this->fetchWapShareList($activeOrigin, $incomingOrigin, $surl, $activeCookie, $budget);
                $strategyUsed = 'wap';
            } catch (TeraboxException $e) {
                if ($this->isTerminalError($e)) {
                    throw $e;
                }
                $bestError = $this->pickMoreInformativeError($bestError, $e);
            }
        }

        // Strategy 4: SSR __INITIAL_STATE__ graph extracted directly from share HTML
        if ($listData === null && $dir === '/' && $page === 1) {
            $stateList = $this->listFromInitialState($pageState['initial_state'] ?? null, $tokens);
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
            $shareRecord = $this->hydrateShareSignature($shareRecord, $activeOrigin, $incomingOrigin, $surl, $dir, $tokens, $activeCookie, $normalizedUrl, $budget);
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
            $dlinkMap = $this->fetchDlinksBatch(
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
            $transferDlinks = $this->fetchDlinksViaTransferFallback(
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
            $directUrl = $dlink !== '' ? $this->resolveDirectRedirect($dlink, $activeCookie, $budget) : null;

            $files[] = $this->normalizeFileEntry($item, $dlink, $directUrl);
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

    /**
     * @return array{tokens: array<string, mixed>, cookie: string, origin: string}
     */
    private function openSharePage(string $surl, string $normalizedUrl, string $incomingOrigin, string $cookie, int &$budget): array
    {
        $origins = $this->mirrorOrigins($incomingOrigin);
        $lastHtml = '';
        $activeCookie = $cookie;
        $chosenOrigin = $origins[0];
        $connectionFailures = 0;

        foreach ($origins as $origin) {
            if ($budget <= 0 || $connectionFailures >= 2) {
                break;
            }
            $this->consumeBudget($budget);

            $targetUrl = $origin === $origins[0] ? $normalizedUrl : "{$origin}/sharing/link?surl={$surl}";
            try {
                $resp = $this->upstreamGet($targetUrl, [], $activeCookie, $origin);
            } catch (\Throwable) {
                $connectionFailures++;

                continue;
            }
            $connectionFailures = 0;
            $activeCookie = $this->mergeResponseCookies($activeCookie, $resp);

            if ($resp->status() === 403 || $resp->status() === 429) {
                continue;
            }

            $lastHtml = $resp->body();
            $chosenOrigin = $origin;
            $tokens = $this->extractTokensFromHtml($lastHtml);
            if (! empty($tokens['js_token']) || ! empty($tokens['shareid'])) {
                return [
                    'tokens' => $tokens,
                    'cookie' => $activeCookie,
                    'origin' => $chosenOrigin,
                    'initial_state' => $this->extractInitialStateJson($lastHtml),
                ];
            }

            if ($this->shouldUseCloudflareRelay() && $this->looksLikeVerifyChallenge($lastHtml)) {
                break;
            }
        }

        if (($connectionFailures > 0 || $this->shouldUseCloudflareRelay()) && $budget > 0) {
            $this->consumeBudget($budget);
            $fallbackOrigin = 'https://www.1024tera.com';
            try {
                $resp = $this->upstreamGet("{$fallbackOrigin}/sharing/link?surl={$surl}", [], '', $fallbackOrigin, bypassRelay: true);
                if ($resp->status() < 400) {
                    $activeCookie = $this->mergeResponseCookies($activeCookie, $resp);
                    $lastHtml = $resp->body();
                    $tokens = $this->extractTokensFromHtml($lastHtml);
                    if (! empty($tokens['js_token']) || ! empty($tokens['shareid'])) {
                        return [
                            'tokens' => $tokens,
                            'cookie' => $activeCookie,
                            'origin' => $fallbackOrigin,
                            'initial_state' => $this->extractInitialStateJson($lastHtml),
                        ];
                    }
                }
            } catch (\Throwable) {
                // Keep empty tokens and fall back to /share/list.
            }
        }

        return [
            'tokens' => $this->extractTokensFromHtml($lastHtml),
            'cookie' => $activeCookie,
            'origin' => $chosenOrigin,
            'initial_state' => $this->extractInitialStateJson($lastHtml),
        ];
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
     * @param  array<string, mixed>  $tokens
     */
    private function verifySharePassword(
        string $origin,
        string $surl,
        string $pwd,
        array $tokens,
        string $cookie,
        string $referer,
        int &$budget,
    ): string {
        $this->consumeBudget($budget);

        $verifyResp = $this->upstreamPostForm("{$origin}/share/verify?".http_build_query(array_filter([
            'surl' => ltrim($surl, '1'),
            't' => (string) (microtime(true) * 1000),
            'channel' => 'dubox',
            'web' => '1',
            'app_id' => '250528',
            'bdstoken' => $tokens['bdstoken'] ?? '',
            'logid' => $tokens['dp_logid'] ?? '',
            'clienttype' => '0',
        ])), [
            'pwd' => $pwd,
            'vcode' => '',
            'vcode_str' => '',
        ], $cookie, $referer);

        $verifyJson = $verifyResp->json();
        if (is_array($verifyJson) && isset($verifyJson['errno']) && (int) $verifyJson['errno'] !== 0) {
            throw new TeraboxException(
                'Invalid share passcode or verification failed.',
                401,
                (int) $verifyJson['errno'],
                'password_required'
            );
        }

        $merged = $this->mergeResponseCookies($cookie, $verifyResp);
        $randsk = is_array($verifyJson) && ! empty($verifyJson['randsk']) && is_string($verifyJson['randsk'])
            ? $verifyJson['randsk']
            : '';

        return $randsk !== '' ? $this->withUnlockCookie($merged, $randsk) : $merged;
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>
     */
    private function callShareList(
        string &$origin,
        string $incomingOrigin,
        string $surl,
        string $dir,
        int $page,
        int $limit,
        array $tokens,
        string $cookie,
        string $referer,
        bool $signed,
        int &$budget,
    ): array {
        $shortUrlVariants = $this->shortUrlCandidates($surl);
        $origins = $this->candidateOrigins($origin, $incomingOrigin);
        $lastError = null;

        foreach ($origins as $candidateOrigin) {
            foreach ($shortUrlVariants as $candidateShortUrl) {
                if ($budget <= 0) {
                    break 2;
                }
                $this->consumeBudget($budget);

                $query = array_filter([
                    'app_id' => '250528',
                    'web' => '1',
                    'channel' => 'dubox',
                    'clienttype' => '0',
                    'dp-logid' => $signed ? ($tokens['dp_logid'] ?? '') : '',
                    'jsToken' => $signed ? ($tokens['js_token'] ?? '') : '',
                    'shorturl' => $candidateShortUrl,
                    'root' => $dir === '/' ? '1' : '0',
                    'dir' => $dir === '/' ? null : $dir,
                    'page' => (string) $page,
                    'num' => (string) $limit,
                    'order' => 'name',
                    'desc' => '0',
                    'showempty' => '0',
                ], static fn (mixed $v): bool => $v !== null && $v !== '');

                try {
                    $listResponse = $this->upstreamGet("{$candidateOrigin}/share/list", $query, $cookie, $referer);
                } catch (\Throwable $e) {
                    $lastError = $this->pickMoreInformativeError(
                        $lastError,
                        new TeraboxException('Unable to reach TeraBox /share/list: '.$e->getMessage(), 502, null, 'upstream_unavailable', $e)
                    );

                    break; // Skip remaining shorturl variants on an unreachable mirror; rotate mirror.
                }

                if ($listResponse->status() === 403 || $listResponse->status() === 429) {
                    $lastError = new TeraboxException(
                        "TeraBox /share/list rate-limited or blocked (HTTP {$listResponse->status()}).",
                        $listResponse->status(),
                        null,
                        $listResponse->status() === 429 ? 'rate_limited' : 'cookie_invalid'
                    );

                    break;
                }

                $json = $listResponse->json();
                if (! is_array($json)) {
                    $lastError = new TeraboxException('TeraBox returned non-JSON response on /share/list.', 502, null, 'upstream_unexpected');

                    break;
                }

                $errno = (int) ($json['errno'] ?? -1);
                if ($errno === 0) {
                    $origin = $candidateOrigin;

                    return $json;
                }

                $mapped = $this->fromTeraboxErrno($errno);
                if ($this->isTerminalError($mapped)) {
                    throw $mapped;
                }
                $lastError = $this->pickMoreInformativeError($lastError, $mapped);

                if (in_array($mapped->errorCode, ['verification_required', 'cookie_invalid'], true)) {
                    break 2;
                }
            }
        }

        if ($this->shouldUseCloudflareRelay() && ! $signed && $budget > 0) {
            foreach (['https://www.1024terabox.com', 'https://www.1024tera.com', 'https://dm.terabox.app'] as $directOrigin) {
                foreach ($shortUrlVariants as $candidateShortUrl) {
                    if ($budget <= 0) {
                        break 2;
                    }
                    $this->consumeBudget($budget);
                    try {
                        $directResp = $this->upstreamGet("{$directOrigin}/share/list", [
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'shorturl' => $candidateShortUrl,
                            'root' => $dir === '/' ? '1' : '0',
                            'dir' => $dir === '/' ? null : $dir,
                            'page' => (string) $page,
                            'num' => (string) $limit,
                            'order' => 'name',
                            'desc' => '0',
                            'showempty' => '0',
                        ], '', $referer, bypassRelay: true);
                        $directJson = $directResp->json();
                        if (is_array($directJson) && (int) ($directJson['errno'] ?? -1) === 0) {
                            $origin = $directOrigin;

                            return $directJson;
                        }
                    } catch (\Throwable) {
                        break;
                    }
                }
            }
        }

        throw $lastError ?? new TeraboxException('Failed to resolve /share/list.', 502, null, 'upstream_unexpected');
    }

    /**
     * Strategy 3: Mobile WAP page fallback scraping window.__INITIAL_STATE__.
     *
     * @return array<string, mixed>
     */
    private function fetchWapShareList(string &$origin, string $incomingOrigin, string $surl, string $cookie, int &$budget): array
    {
        $origins = $this->candidateOrigins($origin, $incomingOrigin);
        $lastError = null;
        $connectionFailures = 0;

        foreach ($origins as $candidateOrigin) {
            if ($budget <= 0 || $connectionFailures >= 3) {
                break;
            }
            $this->consumeBudget($budget);

            try {
                $wapResp = $this->upstreamGet("{$candidateOrigin}/wap/share/filelist", ['surl' => $surl], $cookie, "{$candidateOrigin}/", true);
            } catch (\Throwable $e) {
                $connectionFailures++;
                $lastError = $this->pickMoreInformativeError(
                    $lastError,
                    new TeraboxException('Unable to reach TeraBox WAP page: '.$e->getMessage(), 502, null, 'upstream_unavailable', $e)
                );

                continue;
            }

            $connectionFailures = 0;
            if ($wapResp->status() === 403 || $wapResp->status() === 429) {
                $lastError = new TeraboxException("WAP page returned status {$wapResp->status()}.", $wapResp->status(), null, 'upstream_unavailable');

                continue;
            }

            $html = $wapResp->body();
            if ($this->shouldUseCloudflareRelay() && $this->looksLikeVerifyChallenge($html)) {
                $lastError = new TeraboxException('TeraBox requested CAPTCHA verification on WAP.', 503, null, 'verification_required');

                break;
            }
            $state = $this->extractInitialStateJson($html);
            if (! is_array($state)) {
                $lastError = new TeraboxException('WAP share page did not expose __INITIAL_STATE__.', 502, null, 'upstream_unexpected');

                continue;
            }

            $files = $this->collectRawFilesFromGraph($state);
            if ($files === []) {
                throw new TeraboxException('Share contains no downloadable files.', 404, null, 'empty_share');
            }

            $shareRecord = $this->extractShareRecordFromGraph($state);
            $origin = $candidateOrigin;

            return [
                'errno' => 0,
                'share_id' => $shareRecord['shareid'] ?? '',
                'uk' => $shareRecord['uk'] ?? '',
                'sign' => $shareRecord['sign'] ?? '',
                'timestamp' => $shareRecord['timestamp'] ?? 0,
                'list' => $files,
                'has_more' => false,
            ];
        }

        throw $lastError ?? new TeraboxException('Unable to reach TeraBox WAP page.', 502, null, 'upstream_unavailable');
    }

    /**
     * Hydrate missing sign/timestamp via /share/tplconfig -> /api/shorturlinfo -> wap.
     *
     * @param  array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string}  $shareRecord
     * @param  array<string, mixed>  $tokens
     * @return array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string}
     */
    private function hydrateShareSignature(
        array $shareRecord,
        string $activeOrigin,
        string $incomingOrigin,
        string $surl,
        string $dir,
        array $tokens,
        string $cookie,
        string $referer,
        int &$budget,
    ): array {
        $origins = $this->candidateOrigins($activeOrigin, $incomingOrigin);

        // 1. /share/tplconfig?fields=sign,timestamp across dubox and chunlei channels
        if ($shareRecord['shareid'] !== '' && $shareRecord['uk'] !== '' && $budget > 0) {
            $tplFailures = 0;
            foreach ($origins as $origin) {
                foreach (['dubox', 'chunlei'] as $channel) {
                    if ($budget <= 0 || $tplFailures >= 4) {
                        break 2;
                    }
                    $this->consumeBudget($budget);
                    try {
                        $tplResp = $this->upstreamGet("{$origin}/share/tplconfig", [
                            'surl' => ltrim($surl, '1'),
                            'fields' => 'sign,timestamp',
                            'channel' => $channel,
                            'web' => '1',
                            'app_id' => '250528',
                            'clienttype' => '0',
                        ], $cookie, "{$origin}/s/{$surl}");
                        $tplJson = $tplResp->json();
                        if (is_array($tplJson) && (int) ($tplJson['errno'] ?? -1) === 0) {
                            $data = is_array($tplJson['data'] ?? null) ? $tplJson['data'] : $tplJson;
                            if (! empty($data['sign']) && ! empty($data['timestamp'])) {
                                $shareRecord['sign'] = (string) $data['sign'];
                                $shareRecord['timestamp'] = (int) $data['timestamp'];

                                return $shareRecord;
                            }
                        }
                        Log::warning('TeraBox hydrateShareSignature /share/tplconfig failed', [
                            'surl' => $surl,
                            'origin' => $origin,
                            'channel' => $channel,
                            'http_status' => $tplResp->status(),
                            'errno' => is_array($tplJson) ? ($tplJson['errno'] ?? null) : null,
                        ]);
                        $tplFailures++;
                        if ($channel === 'chunlei' && is_array($tplJson) && in_array((int) ($tplJson['errno'] ?? 0), self::CAPTCHA_ERRNOS, true)) {
                            break 2;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('TeraBox hydrateShareSignature /share/tplconfig exception', [
                            'surl' => $surl,
                            'origin' => $origin,
                            'channel' => $channel,
                            'error' => $e->getMessage(),
                        ]);
                        $tplFailures++;

                        continue;
                    }
                }
            }
        }

        // 2. /api/shorturlinfo across mirrors (with jsToken if present, then without)
        $jsTokens = array_values(array_unique([$tokens['js_token'] ?? '', '']));
        $infoFailures = 0;
        foreach ($origins as $origin) {
            foreach ($jsTokens as $jsTok) {
                if ($budget <= 1 || $infoFailures >= 2) {
                    break 2;
                }
                $this->consumeBudget($budget);
                try {
                    $infoResp = $this->upstreamGet("{$origin}/api/shorturlinfo", array_filter([
                        'app_id' => '250528',
                        'web' => '1',
                        'channel' => 'dubox',
                        'clienttype' => '0',
                        'jsToken' => $jsTok !== '' ? $jsTok : null,
                        'shorturl' => $surl,
                        'root' => $dir === '/' ? '1' : '0',
                        'dir' => $dir === '/' ? null : $dir,
                    ]), $cookie, $referer);
                    $infoJson = $infoResp->json();
                    if (is_array($infoJson) && (int) ($infoJson['errno'] ?? -1) === 0 && ! empty($infoJson['sign']) && ! empty($infoJson['timestamp'])) {
                        $shareRecord['shareid'] = (string) ($infoJson['shareid'] ?? $infoJson['share_id'] ?? $shareRecord['shareid']);
                        $shareRecord['uk'] = (string) ($infoJson['uk'] ?? $shareRecord['uk']);
                        $shareRecord['sign'] = (string) $infoJson['sign'];
                        $shareRecord['timestamp'] = (int) $infoJson['timestamp'];

                        return $shareRecord;
                    }
                    Log::warning('TeraBox hydrateShareSignature /api/shorturlinfo failed', [
                        'surl' => $surl,
                        'origin' => $origin,
                        'http_status' => $infoResp->status(),
                        'errno' => is_array($infoJson) ? ($infoJson['errno'] ?? null) : null,
                        'has_js_token' => $jsTok !== '',
                    ]);
                    $infoFailures++;
                    if (is_array($infoJson) && in_array((int) ($infoJson['errno'] ?? 0), self::CAPTCHA_ERRNOS, true)) {
                        break 2;
                    }
                } catch (\Throwable $e) {
                    Log::warning('TeraBox hydrateShareSignature /api/shorturlinfo exception', [
                        'surl' => $surl,
                        'origin' => $origin,
                        'error' => $e->getMessage(),
                    ]);
                    $infoFailures++;

                    continue;
                }
            }
        }

        // 3. Mobile WAP share page fallback for embedded sign/timestamp or jsToken
        if ($budget > 2) {
            $this->consumeBudget($budget);
            try {
                $wapOrigin = $origins[0] ?? $activeOrigin;
                $wapResp = $this->upstreamGet("{$wapOrigin}/wap/share/filelist", ['surl' => ltrim($surl, '1')], $cookie, "{$wapOrigin}/", true);
                if ($wapResp->successful()) {
                    $wapHtml = $wapResp->body();
                    $wapState = $this->extractInitialStateJson($wapHtml);
                    $wapRecord = is_array($wapState) ? $this->extractShareRecordFromGraph($wapState) : [];
                    if (! empty($wapRecord['sign']) && ! empty($wapRecord['timestamp'])) {
                        $shareRecord['shareid'] = (string) ($wapRecord['shareid'] ?? $shareRecord['shareid']);
                        $shareRecord['uk'] = (string) ($wapRecord['uk'] ?? $shareRecord['uk']);
                        $shareRecord['sign'] = (string) $wapRecord['sign'];
                        $shareRecord['timestamp'] = (int) $wapRecord['timestamp'];

                        return $shareRecord;
                    }

                    $wapTokens = $this->extractTokensFromHtml($wapHtml);
                    if (empty($tokens['js_token']) && ! empty($wapTokens['js_token']) && $budget > 2) {
                        $this->consumeBudget($budget);
                        $retryResp = $this->upstreamGet("{$wapOrigin}/api/shorturlinfo", array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'jsToken' => $wapTokens['js_token'],
                            'shorturl' => $surl,
                            'root' => $dir === '/' ? '1' : '0',
                            'dir' => $dir === '/' ? null : $dir,
                        ]), $cookie, $referer);
                        $retryJson = $retryResp->json();
                        if (is_array($retryJson) && (int) ($retryJson['errno'] ?? -1) === 0 && ! empty($retryJson['sign']) && ! empty($retryJson['timestamp'])) {
                            $shareRecord['shareid'] = (string) ($retryJson['shareid'] ?? $retryJson['share_id'] ?? $shareRecord['shareid']);
                            $shareRecord['uk'] = (string) ($retryJson['uk'] ?? $shareRecord['uk']);
                            $shareRecord['sign'] = (string) $retryJson['sign'];
                            $shareRecord['timestamp'] = (int) $retryJson['timestamp'];
                        }
                    }
                }
            } catch (\Throwable) {
                // Keep shareRecord as-is and let transfer fallback run when available.
            }
        }

        return $shareRecord;
    }

    /**
     * Request direct dlinks via /share/download when /share/list omits them.
     *
     * @param  list<string>  $fsIds
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    private function fetchDlinksBatch(
        string $origin,
        string $incomingOrigin,
        string $cookie,
        string $referer,
        string $shareId,
        string $uk,
        string $sign,
        int $timestamp,
        array $fsIds,
        array $tokens,
        int &$budget,
    ): array {
        $effectiveCookie = $this->withUnlockCookie($cookie, (string) ($tokens['randsk'] ?? ''));
        $extraJson = ! empty($tokens['randsk']) ? json_encode(['sekey' => (string) $tokens['randsk']]) : null;
        $fidList = '['.implode(',', $fsIds).']';

        foreach ($this->candidateOrigins($origin, $incomingOrigin) as $candidateOrigin) {
            foreach (['POST', 'GET'] as $method) {
                if ($budget <= 0) {
                    break 2;
                }
                $this->consumeBudget($budget);

                try {
                    if ($method === 'POST') {
                        $query = http_build_query(array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'sign' => $sign,
                            'timestamp' => (string) $timestamp,
                            'jsToken' => $tokens['js_token'] ?? '',
                        ]));
                        $form = array_filter([
                            'encrypt' => '0',
                            'product' => 'share',
                            'uk' => $uk,
                            'primaryid' => $shareId,
                            'fid_list' => $fidList,
                            'type' => 'nolimit',
                            'extra' => $extraJson,
                        ], static fn (mixed $v): bool => $v !== null && $v !== '');
                        $response = $this->upstreamPostForm("{$candidateOrigin}/share/download?{$query}", $form, $effectiveCookie, $referer);
                    } else {
                        $response = $this->upstreamGet("{$candidateOrigin}/share/download", array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'jsToken' => $tokens['js_token'] ?? '',
                            'dp-logid' => $tokens['dp_logid'] ?? '',
                            'shareid' => $shareId,
                            'uk' => $uk,
                            'sign' => $sign,
                            'timestamp' => (string) $timestamp,
                            'primaryid' => $shareId,
                            'fid_list' => $fidList,
                            'nozip' => '0',
                            'encrypt' => '0',
                            'product' => 'share',
                            'extra' => $extraJson,
                        ], static fn (mixed $v): bool => $v !== null && $v !== ''), $effectiveCookie, $referer);
                    }
                } catch (\Throwable) {
                    continue;
                }

                $json = $response->json();
                if (! is_array($json)) {
                    continue;
                }
                $dlErrno = (int) ($json['errno'] ?? -1);
                if ($dlErrno !== 0) {
                    if (in_array($dlErrno, self::CAPTCHA_ERRNOS, true)) {
                        break 2;
                    }

                    continue;
                }

                $map = $this->extractDlinksFromDownloadJson($json, $fsIds);
                if ($map !== []) {
                    return $map;
                }
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $json
     * @param  list<string>  $fsIds
     * @return array<string, string>
     */
    private function extractDlinksFromDownloadJson(array $json, array $fsIds): array
    {
        if (isset($json['dlink']) && is_string($json['dlink']) && $json['dlink'] !== '' && isset($fsIds[0])) {
            return [$fsIds[0] => $json['dlink']];
        }

        $map = [];
        $list = $json['list'] ?? $json['info'] ?? (is_array($json['dlink'] ?? null) ? $json['dlink'] : []);
        if (is_array($list)) {
            foreach ($list as $idx => $entry) {
                if (! is_array($entry) || empty($entry['dlink'])) {
                    continue;
                }
                $key = ! empty($entry['fs_id']) ? (string) $entry['fs_id'] : ($fsIds[$idx] ?? null);
                if ($key !== null) {
                    $map[$key] = (string) $entry['dlink'];
                }
            }
        }

        return $map;
    }

    private function withUnlockCookie(string $cookie, string $randsk): string
    {
        if ($randsk === '' || str_contains($cookie, 'BOXCLND=')) {
            return $cookie;
        }

        return $cookie === '' ? "BOXCLND={$randsk}" : "{$cookie}; BOXCLND={$randsk}";
    }

    /**
     * Save share files temporarily into the authenticated account drive, read real dlinks via
     * /api/filemetas?dlink=1, and schedule automatic deferred cleanup after downloads complete.
     *
     * @param  list<array<string, mixed>>  $rawList
     * @param  list<string>  $fsIds
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    private function fetchDlinksViaTransferFallback(
        string $incomingOrigin,
        string $cookie,
        string $referer,
        string $shareId,
        string $uk,
        array $rawList,
        array $fsIds,
        array $tokens,
        int &$budget,
    ): array {
        $this->cleanupExpiredTempFolders($budget);

        $nameToFsId = [];
        foreach ($rawList as $item) {
            if (is_array($item) && ! empty($item['fs_id'])) {
                $fname = (string) ($item['server_filename'] ?? $item['filename'] ?? '');
                if ($fname !== '') {
                    $nameToFsId[$fname] = (string) $item['fs_id'];
                }
            }
        }

        foreach ($this->candidateOrigins('https://dm.1024terabox.com', $incomingOrigin) as $origin) {
            if ($budget <= 3) {
                break;
            }
            $this->consumeBudget($budget);

            try {
                $mainResp = $this->upstreamGet("{$origin}/main", [], $cookie, "{$origin}/");
            } catch (\Throwable $e) {
                Log::warning('TeraBox transfer fallback /main failed', [
                    'origin' => $origin,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }

            $mainTokens = $this->extractTokensFromHtml($mainResp->body());
            $bdstoken = (string) ($mainTokens['bdstoken'] ?? $tokens['bdstoken'] ?? '');
            $jsToken = (string) ($mainTokens['js_token'] ?? $tokens['js_token'] ?? '');
            if ($bdstoken === '') {
                Log::warning('TeraBox transfer fallback missing bdstoken', [
                    'origin' => $origin,
                    'http_status' => $mainResp->status(),
                    'body_len' => strlen($mainResp->body()),
                    'verify_challenge' => $this->looksLikeVerifyChallenge($mainResp->body()),
                    'relay' => $this->shouldUseCloudflareRelay(),
                ]);

                continue;
            }

            $tmpDir = '/.__tmp_dl_'.bin2hex(random_bytes(4));
            $created = false;
            $succeeded = false;

            try {
                $this->consumeBudget($budget);
                $mkdirResp = $this->upstreamPostForm(
                    "{$origin}/api/create?".http_build_query([
                        'a' => 'commit',
                        'channel' => 'dubox',
                        'web' => '1',
                        'app_id' => '250528',
                        'clienttype' => '0',
                        'bdstoken' => $bdstoken,
                    ]),
                    [
                        'path' => $tmpDir,
                        'isdir' => '1',
                        'block_list' => '[]',
                    ],
                    $cookie,
                    "{$origin}/main"
                );
                $mkdirJson = $mkdirResp->json();
                if (! is_array($mkdirJson) || (int) ($mkdirJson['errno'] ?? -1) !== 0) {
                    Log::warning('TeraBox transfer fallback /api/create failed', [
                        'origin' => $origin,
                        'http_status' => $mkdirResp->status(),
                        'errno' => is_array($mkdirJson) ? ($mkdirJson['errno'] ?? null) : null,
                    ]);

                    continue;
                }
                $created = true;

                $this->consumeBudget($budget);
                $transferResp = $this->upstreamPostForm(
                    "{$origin}/share/transfer?".http_build_query(array_filter([
                        'shareid' => $shareId,
                        'from' => $uk,
                        'ondup' => 'newcopy',
                        'async' => '1',
                        'channel' => 'dubox',
                        'web' => '1',
                        'app_id' => '250528',
                        'clienttype' => '0',
                        'bdstoken' => $bdstoken,
                        'jsToken' => $jsToken,
                    ])),
                    [
                        'fsidlist' => '['.implode(',', $fsIds).']',
                        'path' => $tmpDir,
                        'sekey' => (string) ($tokens['randsk'] ?? ''),
                    ],
                    $cookie,
                    $referer
                );
                $trJson = $transferResp->json();
                if (! is_array($trJson) || (int) ($trJson['errno'] ?? -1) !== 0) {
                    Log::warning('TeraBox transfer fallback /share/transfer failed', [
                        'origin' => $origin,
                        'http_status' => $transferResp->status(),
                        'errno' => is_array($trJson) ? ($trJson['errno'] ?? null) : null,
                    ]);

                    continue;
                }

                $targetPaths = [];
                foreach (($trJson['extra']['list'] ?? []) as $moved) {
                    if (is_array($moved) && ! empty($moved['to'])) {
                        $targetPaths[] = (string) $moved['to'];
                    }
                }
                if ($targetPaths === [] && $budget > 0) {
                    $this->consumeBudget($budget);
                    $listResp = $this->upstreamGet("{$origin}/api/list", [
                        'app_id' => '250528',
                        'web' => '1',
                        'channel' => 'dubox',
                        'clienttype' => '0',
                        'dir' => $tmpDir,
                    ], $cookie, "{$origin}/main");
                    foreach (($listResp->json()['list'] ?? []) as $saved) {
                        if (is_array($saved) && ! empty($saved['path'])) {
                            $targetPaths[] = (string) $saved['path'];
                        }
                    }
                }
                if ($targetPaths === [] || $budget <= 0) {
                    Log::warning('TeraBox transfer fallback no target paths after transfer', [
                        'origin' => $origin,
                        'budget' => $budget,
                    ]);

                    continue;
                }

                $this->consumeBudget($budget);
                $metasResp = $this->upstreamGet("{$origin}/api/filemetas", [
                    'app_id' => '250528',
                    'web' => '1',
                    'channel' => 'dubox',
                    'clienttype' => '0',
                    'dlink' => '1',
                    'target' => json_encode($targetPaths),
                ], $cookie, "{$origin}/main");

                $metasJson = $metasResp->json();
                $map = [];
                foreach (($metasJson['info'] ?? []) as $idx => $meta) {
                    if (! is_array($meta) || empty($meta['dlink'])) {
                        continue;
                    }
                    $filename = (string) ($meta['server_filename'] ?? '');
                    $origFsId = $nameToFsId[$filename] ?? ($fsIds[$idx] ?? null);
                    if ($origFsId !== null) {
                        $map[(string) $origFsId] = (string) $meta['dlink'];
                    }
                }

                if ($map === []) {
                    Log::warning('TeraBox transfer fallback /api/filemetas returned no dlink', [
                        'origin' => $origin,
                        'http_status' => $metasResp->status(),
                        'errno' => is_array($metasJson) ? ($metasJson['errno'] ?? null) : null,
                        'info_count' => is_array($metasJson['info'] ?? null) ? count($metasJson['info']) : 0,
                    ]);
                }

                if ($map !== []) {
                    $succeeded = true;
                    $this->queueDeferredTempCleanup([
                        'origin' => $origin,
                        'path' => $tmpDir,
                        'bdstoken' => $bdstoken,
                        'js_token' => $jsToken,
                        'cookie' => $cookie,
                        'expires_at' => time() + 900,
                    ]);

                    return $map;
                }
            } catch (\Throwable) {
                continue;
            } finally {
                // Keep temp file alive while active dlink is streamed/downloaded; only clean failed attempts immediately.
                if ($created && ! $succeeded && $budget > 0) {
                    $this->deleteTempDirectory($origin, $tmpDir, $bdstoken, $jsToken, $cookie, $budget);
                }
            }
        }

        return [];
    }

    /**
     * @param  array{origin: string, path: string, bdstoken: string, js_token: string, cookie: string, expires_at: int}  $entry
     */
    private function queueDeferredTempCleanup(array $entry): void
    {
        /** @var list<array{origin: string, path: string, bdstoken: string, js_token: string, cookie: string, expires_at: int}> $queued */
        $queued = Cache::get('terabox:tmp_folders', []);
        $queued[] = $entry;
        Cache::put('terabox:tmp_folders', $queued, 3600);
    }

    public function cleanupExpiredTempFolders(int &$budget): void
    {
        /** @var list<array<string, mixed>> $queued */
        $queued = Cache::get('terabox:tmp_folders', []);
        if ($queued === []) {
            return;
        }

        $now = time();
        $remaining = [];
        foreach ($queued as $entry) {
            if (! is_array($entry) || empty($entry['path']) || empty($entry['origin'])) {
                continue;
            }
            if ((int) ($entry['expires_at'] ?? 0) <= $now && $budget > 0) {
                $this->deleteTempDirectory(
                    (string) $entry['origin'],
                    (string) $entry['path'],
                    (string) ($entry['bdstoken'] ?? ''),
                    (string) ($entry['js_token'] ?? ''),
                    (string) ($entry['cookie'] ?? ''),
                    $budget,
                );
            } else {
                $remaining[] = $entry;
            }
        }

        if ($remaining === []) {
            Cache::forget('terabox:tmp_folders');
        } else {
            Cache::put('terabox:tmp_folders', $remaining, 3600);
        }
    }

    private function deleteTempDirectory(string $origin, string $tmpDir, string $bdstoken, string $jsToken, string $cookie, int &$budget): void
    {
        if ($budget <= 0) {
            return;
        }

        try {
            $this->consumeBudget($budget);
            $this->upstreamPostForm(
                "{$origin}/api/filemanager?".http_build_query(array_filter([
                    'opera' => 'delete',
                    'async' => '1',
                    'onnest' => 'fail',
                    'channel' => 'dubox',
                    'web' => '1',
                    'app_id' => '250528',
                    'clienttype' => '0',
                    'bdstoken' => $bdstoken,
                    'jsToken' => $jsToken,
                ])),
                ['filelist' => json_encode([$tmpDir])],
                $cookie,
                "{$origin}/main"
            );
        } catch (\Throwable) {
            // Best-effort cleanup; ignore secondary errors.
        }
    }

    private function resolveDirectRedirect(string $dlink, string $cookie, int &$budget, ?string $refererOrigin = null): string
    {
        if ($dlink === '' || $budget <= 0 || $this->shouldUseCloudflareRelay()) {
            return $dlink;
        }

        try {
            $this->consumeBudget($budget);
            $referer = rtrim($refererOrigin !== null && $refererOrigin !== '' ? $refererOrigin : (string) config('terabox.api_base_url'), '/').'/';
            $response = $this->httpClient($cookie, $referer)
                ->withOptions(['allow_redirects' => false])
                ->head($dlink);

            $location = $response->header('Location');
            if (is_string($location) && $location !== '') {
                return $location;
            }
        } catch (\Throwable) {
            // Fall back to original dlink if HEAD fails.
        }

        return $dlink;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeFileEntry(array $item, string $dlink, ?string $directUrl): array
    {
        $filename = (string) ($item['server_filename'] ?? $item['filename'] ?? 'unnamed');
        $isDir = (bool) ((int) ($item['isdir'] ?? 0) === 1);
        $size = (int) ($item['size'] ?? 0);
        $categoryId = (int) ($item['category'] ?? 0);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $isVideo = ! $isDir && ($categoryId === 1 || in_array($ext, self::VIDEO_EXTENSIONS, true));
        $category = $this->resolveCategoryName($filename, $categoryId, $isDir);

        $thumbs = is_array($item['thumbs'] ?? null) ? $item['thumbs'] : [];
        $thumb = $thumbs['url3'] ?? $thumbs['url2'] ?? $thumbs['url1'] ?? $thumbs['icon'] ?? null;

        return [
            'fs_id' => (string) ($item['fs_id'] ?? ''),
            'filename' => $filename,
            'file_name' => $filename,
            'path' => (string) ($item['path'] ?? "/{$filename}"),
            'size' => $size,
            'size_bytes' => $size,
            'size_formatted' => $this->formatBytes($size),
            'file_size' => $this->formatBytes($size),
            'is_dir' => $isDir,
            'is_video' => $isVideo,
            'mime_type' => $this->guessMimeType($filename, $isDir),
            'category' => $category,
            'category_id' => $categoryId,
            'md5' => $item['md5'] ?? null,
            'thumb' => is_string($thumb) ? $thumb : null,
            'thumbnail' => is_string($thumb) ? $thumb : null,
            'modified_at' => isset($item['server_mtime']) ? (int) $item['server_mtime'] : null,
            'dlink' => $dlink !== '' ? $dlink : null,
            'direct_url' => ($directUrl !== null && $directUrl !== '') ? $directUrl : ($dlink !== '' ? $dlink : null),
        ];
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
                        $abs = $this->resolveRelativeUrl($manifestUrl, $matches[1]);

                        return 'URI="'.$this->mintSegmentProxyUrl($abs, $headers, $segmentEndpoint, $apiKey).'"';
                    }, $line);
                }
                $rewritten[] = $line;

                continue;
            }

            $abs = $this->resolveRelativeUrl($manifestUrl, $trimmed);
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

    private function resolveRelativeUrl(string $base, string $relative): string
    {
        if (preg_match('#^https?://#i', $relative)) {
            return $relative;
        }

        $baseParts = parse_url($base);
        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? 'www.terabox.com';
        $port = ! empty($baseParts['port']) ? ':'.$baseParts['port'] : '';

        if (str_starts_with($relative, '//')) {
            return "{$scheme}:{$relative}";
        }

        if (str_starts_with($relative, '/')) {
            return "{$scheme}://{$host}{$port}{$relative}";
        }

        $dir = dirname($baseParts['path'] ?? '/');
        $dir = $dir === '.' ? '' : rtrim($dir, '/');

        return "{$scheme}://{$host}{$port}{$dir}/{$relative}";
    }

    private function fromTeraboxErrno(int $errno): TeraboxException
    {
        if (in_array($errno, self::TERMINAL_PASSWORD_ERRNOS, true)) {
            return new TeraboxException('This share requires a valid password.', 401, $errno, 'password_required');
        }

        if (in_array($errno, self::TERMINAL_NOT_FOUND_ERRNOS, true)) {
            return new TeraboxException('Share link is expired, deleted, or not found.', 404, $errno, 'not_found');
        }

        if (in_array($errno, self::CAPTCHA_ERRNOS, true)) {
            return new TeraboxException('TeraBox is requesting CAPTCHA verification on this request.', 503, $errno, 'verification_required');
        }

        if (in_array($errno, self::COOKIE_RETRY_ERRNOS, true)) {
            return new TeraboxException("TeraBox cookie/session rejected (errno {$errno}).", 502, $errno, 'cookie_invalid');
        }

        return new TeraboxException("TeraBox returned unexpected error code {$errno}.", 502, $errno, 'upstream_unexpected');
    }

    private function isTerminalError(TeraboxException $e): bool
    {
        return in_array($e->errorCode, ['password_required', 'not_found'], true);
    }

    private function pickMoreInformativeError(?TeraboxException $current, TeraboxException $candidate): TeraboxException
    {
        if ($current === null) {
            return $candidate;
        }

        $rank = [
            'password_required' => 100,
            'not_found' => 95,
            'verification_required' => 90,
            'cookie_invalid' => 80,
            'budget_exhausted' => 70,
            'rate_limited' => 60,
            'empty_share' => 50,
            'upstream_unexpected' => 30,
            'upstream_unavailable' => 20,
        ];

        $currentScore = $rank[$current->errorCode] ?? 10;
        $candidateScore = $rank[$candidate->errorCode] ?? 10;

        return $candidateScore >= $currentScore ? $candidate : $current;
    }

    private function looksLikeVerifyChallenge(string $body): bool
    {
        return str_contains($body, 'need verify') || str_contains($body, 'dragdrop')
            || str_contains($body, '400141') || str_contains($body, '4000020');
    }

    private function consumeBudget(int &$budget): void
    {
        if ($budget <= 0) {
            throw new TeraboxException('Subrequest budget exhausted while resolving this share.', 503, null, 'budget_exhausted');
        }

        $budget--;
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

    /**
     * @return list<string>
     */
    private function mirrorOrigins(?string $incomingOrigin = null): array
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
    private function candidateOrigins(string $preferredOrigin, ?string $incomingOrigin = null): array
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

    /**
     * @param  array<string, mixed>  $query
     */
    private function upstreamGet(string $url, array $query, string $cookie, string $referer, bool $mobile = false, bool $bypassRelay = false): HttpResponse
    {
        if (! $bypassRelay && $this->shouldUseCloudflareRelay()) {
            $fullUrl = $query === [] ? $url : $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query);

            return $this->sendViaCloudflareRelay('GET', $fullUrl, $this->buildRequestHeaders($cookie, $referer, $mobile));
        }

        return $this->httpClient($cookie, $referer, $mobile)->get($url, $query);
    }

    /**
     * @param  array<string, mixed>  $form
     */
    private function upstreamPostForm(string $url, array $form, string $cookie, string $referer, bool $bypassRelay = false): HttpResponse
    {
        if (! $bypassRelay && $this->shouldUseCloudflareRelay()) {
            $headers = $this->buildRequestHeaders($cookie, $referer);
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';

            return $this->sendViaCloudflareRelay('POST', $url, $headers, http_build_query($form));
        }

        return $this->httpClient($cookie, $referer)->asForm()->post($url, $form);
    }

    private function shouldUseCloudflareRelay(): bool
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
    private function sendViaCloudflareRelay(string $method, string $targetUrl, array $headers, ?string $body = null): HttpResponse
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
                'force_ip_resolve' => 'v4',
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
    private function buildRequestHeaders(string $cookie, string $referer, bool $mobile = false): array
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
     * @return array<string, mixed>|null
     */
    private function extractInitialStateJson(string $html): ?array
    {
        foreach (['window.__INITIAL_STATE__', '__INITIAL_STATE__', 'window.__REDUX_STATE__'] as $marker) {
            $pos = strpos($html, $marker);
            if ($pos === false) {
                continue;
            }

            $eq = strpos($html, '=', $pos + strlen($marker));
            if ($eq === false) {
                continue;
            }

            $start = strcspn($html, '{[', $eq + 1);
            $openPos = $eq + 1 + $start;
            if (! isset($html[$openPos])) {
                continue;
            }

            $raw = $this->sliceBalancedJson($html, $openPos);
            if ($raw === null) {
                continue;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function sliceBalancedJson(string $source, int $from): ?string
    {
        $open = $source[$from] ?? '';
        if ($open !== '{' && $open !== '[') {
            return null;
        }
        $close = $open === '{' ? '}' : ']';

        $depth = 0;
        $inString = false;
        $escaped = false;
        $len = strlen($source);

        for ($i = $from; $i < $len; $i++) {
            $ch = $source[$i];
            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === $open) {
                $depth++;
            } elseif ($ch === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $from, $i - $from + 1);
                }
            }
        }

        return null;
    }

    /**
     * Shape-agnostic graph search for file objects inside WAP __INITIAL_STATE__.
     *
     * @param  array<mixed>  $node
     * @return list<array<string, mixed>>
     */
    private function collectRawFilesFromGraph(array $node, int $depth = 0): array
    {
        if ($depth > 8) {
            return [];
        }

        $found = [];
        foreach ($node as $value) {
            if (! is_array($value)) {
                continue;
            }
            if (isset($value['fs_id']) && (isset($value['server_filename']) || isset($value['filename']))) {
                $found[] = $value;
            } else {
                $nested = $this->collectRawFilesFromGraph($value, $depth + 1);
                if ($nested !== []) {
                    array_push($found, ...$nested);
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<mixed>  $node
     * @return array{shareid?: string, uk?: string, sign?: string, timestamp?: int}
     */
    private function extractShareRecordFromGraph(array $node, int $depth = 0): array
    {
        if ($depth > 8) {
            return [];
        }

        $record = [];
        if (isset($node['shareid']) || isset($node['share_id'])) {
            $record['shareid'] = (string) ($node['shareid'] ?? $node['share_id']);
        }
        if (isset($node['uk'])) {
            $record['uk'] = (string) $node['uk'];
        }
        if (isset($node['sign'])) {
            $record['sign'] = (string) $node['sign'];
        }
        if (isset($node['timestamp'])) {
            $record['timestamp'] = (int) $node['timestamp'];
        }

        if (! empty($record['shareid']) && ! empty($record['sign'])) {
            return $record;
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $nested = $this->extractShareRecordFromGraph($value, $depth + 1);
                $record = array_merge($nested, $record);
            }
        }

        return $record;
    }

    /**
     * @param  array<mixed>|null  $initialState
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>|null
     */
    private function listFromInitialState(?array $initialState, array $tokens): ?array
    {
        if (! is_array($initialState)) {
            return null;
        }

        $stateFiles = $this->collectRawFilesFromGraph($initialState);
        $deduped = [];
        foreach ($stateFiles as $item) {
            $fid = (string) ($item['fs_id'] ?? '');
            if ($fid !== '' && ! isset($deduped[$fid])) {
                $deduped[$fid] = $item;
            }
        }

        if ($deduped === []) {
            return null;
        }

        $stateShare = $this->extractShareRecordFromGraph($initialState);

        return [
            'errno' => 0,
            'share_id' => $stateShare['shareid'] ?? ($tokens['shareid'] ?? ''),
            'uk' => $stateShare['uk'] ?? ($tokens['uk'] ?? ''),
            'sign' => $stateShare['sign'] ?? ($tokens['sign'] ?? ''),
            'timestamp' => $stateShare['timestamp'] ?? ($tokens['timestamp'] ?? 0),
            'list' => array_values($deduped),
            'has_more' => false,
        ];
    }

    /**
     * @return list<string>
     */
    private function shortUrlCandidates(string $surl): array
    {
        $candidates = [$surl];
        if (str_starts_with($surl, '1') && strlen($surl) > 1) {
            $candidates[] = substr($surl, 1);
        }

        return array_values(array_unique($candidates));
    }

    private function httpClient(string $cookie, string $referer, bool $mobile = false): PendingRequest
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

        $options = [
            'verify' => $this->resolveSslVerifyOption(),
            'connect_timeout' => max(2, min(15, (int) config('terabox.connect_timeout', 5))),
            'force_ip_resolve' => 'v4',
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        return Http::withHeaders($headers)
            ->timeout(max(5, (int) config('terabox.timeout', 25)))
            ->withOptions($options);
    }

    private function resolveSslVerifyOption(): bool|string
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

    private function mergeResponseCookies(string $existingCookie, HttpResponse $response): string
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

    private function pickUserAgent(): string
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

    private function resolveCategoryName(string $filename, int $categoryId, bool $isDir): string
    {
        if ($isDir) {
            return 'directory';
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($categoryId === 1 || in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return 'video';
        }
        if ($categoryId === 2 || in_array($ext, self::AUDIO_EXTENSIONS, true)) {
            return 'audio';
        }
        if ($categoryId === 3 || in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return 'image';
        }
        if ($categoryId === 4 || in_array($ext, self::DOCUMENT_EXTENSIONS, true)) {
            return 'document';
        }
        if ($categoryId === 5 || in_array($ext, self::ARCHIVE_EXTENSIONS, true)) {
            return 'application';
        }

        return 'other';
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 2).' '.$units[$power];
    }

    private function guessMimeType(string $filename, bool $isDir): string
    {
        if ($isDir) {
            return 'inode/directory';
        }

        return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'mp4', 'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mkv' => 'video/x-matroska',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'ts' => 'video/mp2t',
            'flv' => 'video/x-flv',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}
