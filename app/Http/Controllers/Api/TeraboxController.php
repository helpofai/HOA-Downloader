<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api;

use App\Exceptions\TeraboxException;
use App\Http\Controllers\Controller;
use App\Services\CookiePoolService;
use App\Services\FfmpegService;
use App\Services\MediaExtractorService;
use App\Services\PlayerEmbedService;
use App\Services\StreamProxyService;
use App\Services\SubmittedCookieService;
use App\Services\TeraboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TeraboxController extends Controller
{
    public function __construct(
        private TeraboxService $terabox,
        private CookiePoolService $cookiePool,
        private StreamProxyService $streamProxy,
    ) {}

    /**
     * Public health & capability endpoint (never exposes raw cookies or API keys).
     */
    public function health(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);
        $cookies = $this->cookiePool->status();

        return response()->json([
            'success' => true,
            'status' => 'ok',
            'request_id' => $requestId,
            'service' => config('app.name'),
            'api_key_required' => (bool) config('terabox.require_api_key', false),
            'allow_custom_cookie' => (bool) config('terabox.allow_custom_cookie', true),
            'cookies_configured' => $cookies['total'],
            'cookies' => $cookies,
            'rate_limit_per_minute' => (int) config('terabox.rate_limit_per_minute', 60),
        ])->header('X-Request-Id', $requestId);
    }

    /**
     * Return masked cookie pool status.
     */
    public function cookieStatus(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);

        return response()->json([
            'success' => true,
            'request_id' => $requestId,
            'cookies' => $this->cookiePool->status(),
        ])->header('X-Request-Id', $requestId);
    }

    /**
     * Clear all cookie cooldowns and counters.
     */
    public function resetCookies(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);
        $this->cookiePool->resetAll();

        return response()->json([
            'success' => true,
            'request_id' => $requestId,
            'message' => 'Cookie pool cooldowns and counters have been reset.',
            'cookies' => $this->cookiePool->status(),
        ])->header('X-Request-Id', $requestId);
    }

    /**
     * Resolve a TeraBox share link (accepts url or link, pwd or password).
     */
    public function resolve(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);
        if (! MediaExtractorService::isPlatformEnabled('terabox')) {
            return $this->errorResponse('TeraBox downloader is currently disabled by the administrator.', 503, 'terabox_disabled', null, $requestId);
        }

        $shareUrl = $request->input('url') ?? $request->input('link');
        if (! is_string($shareUrl) || trim($shareUrl) === '') {
            return $this->errorResponse('Please provide a TeraBox share URL via url or link.', 400, 'missing_parameter', null, $requestId);
        }

        $request->merge(['url' => $shareUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'dir' => ['nullable', 'string', 'max:512'],
            'pwd' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'max:32'],
            'fs_id' => ['nullable', 'string', 'max:64'],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
            'cookie' => ['nullable', 'string', 'max:4096'],
            'share_cookie_with_admin' => ['nullable', 'boolean'],
            'bypass_cache' => ['nullable', 'boolean'],
        ]);

        $customCookie = $validated['cookie'] ?? $request->header('X-Terabox-Cookie');
        if (is_string($customCookie) && trim($customCookie) !== '' && ! empty($validated['share_cookie_with_admin'])) {
            try {
                app(SubmittedCookieService::class)->submit($customCookie, $request->user(), $request->ip(), 'terabox');
            } catch (\Throwable) {
                // Never fail the user's resolve if queueing the optional submission hits a storage issue
            }
        }
        $pwd = $validated['pwd'] ?? $validated['password'] ?? null;

        try {
            $result = $this->terabox->resolve($validated['url'], [
                'dir' => $validated['dir'] ?? '/',
                'pwd' => $pwd,
                'page' => (int) ($validated['page'] ?? 1),
                'limit' => (int) ($validated['limit'] ?? 100),
                'cookie' => is_string($customCookie) ? $customCookie : null,
                'bypass_cache' => (bool) ($validated['bypass_cache'] ?? false),
            ]);
        } catch (TeraboxException $e) {
            return $this->errorResponse($e->getMessage(), $e->statusCode, $e->errorCode, $e->teraboxErrno, $requestId);
        }

        if (! empty($validated['fs_id'])) {
            $filtered = array_values(array_filter(
                $result['files'],
                static fn (array $f): bool => (string) ($f['fs_id'] ?? '') === $validated['fs_id']
            ));
            if ($filtered === []) {
                return $this->errorResponse("File with fs_id {$validated['fs_id']} was not found.", 404, 'not_found', null, $requestId);
            }
            $result['files'] = $filtered;
            $result['file_count'] = count($filtered);
        }

        $apiKeyQuery = $this->resolveApiKeyForLinks($request);
        $hasHlsSignature = $this->terabox->hasHlsSignature(is_array($result['share'] ?? null) ? $result['share'] : []);
        $result['hls_available'] = $hasHlsSignature;
        $result['files'] = $this->enrichFilesWithProxyUrls($result['files'], $validated['url'], $result['dir'], $pwd, $apiKeyQuery, $hasHlsSignature);

        $first = $result['files'][0] ?? null;
        if (is_array($first)) {
            $result['file_name'] = $first['filename'] ?? null;
            $result['file_size'] = $first['size_formatted'] ?? null;
            $result['size_bytes'] = $first['size'] ?? null;
            $result['thumbnail'] = $first['thumb'] ?? null;
            $result['stream_url'] = $first['stream_url'] ?? null;
            $result['download_url'] = $first['download_url'] ?? null;
            $result['hls_url'] = $first['hls_url'] ?? null;
        }

        $videoEntries = [];
        foreach ($result['files'] as $f) {
            if (! empty($f['is_video']) && (! empty($f['stream_url']) || ! empty($f['hls_url']))) {
                if (! empty($f['stream_url'])) {
                    $videoEntries[] = [
                        'quality' => 'original',
                        'label' => 'Original ('.($f['size_formatted'] ?? 'MP4').')',
                        'format' => strtolower(pathinfo((string) ($f['filename'] ?? 'mp4'), PATHINFO_EXTENSION) ?: 'mp4'),
                        'stream_url' => $f['stream_url'],
                        'download_url' => $f['download_url'] ?? null,
                    ];
                }
                if (! empty($f['hls_url'])) {
                    $videoEntries[] = [
                        'quality' => '720p',
                        'label' => '720p HLS',
                        'format' => 'm3u8',
                        'source_type' => 'terabox_hls',
                        'hls_url' => $f['hls_url'],
                        'stream_url' => $f['hls_url'],
                        'download_url' => $f['hls_url'],
                    ];
                }
                break;
            }
        }
        $result['player'] = $videoEntries !== []
            ? app(PlayerEmbedService::class)->mintFromMediaQualities(
                title: (string) ($first['filename'] ?? $result['share']['title'] ?? 'TeraBox Video'),
                qualities: $videoEntries,
                platformLabel: 'TeraBox',
                poster: is_array($first) ? ($first['thumb'] ?? null) : null,
            )
            : null;

        return response()->json([
            'success' => true,
            'status' => 'success',
            'request_id' => $requestId,
            'data' => $result,
        ])->header('X-Request-Id', $requestId);
    }

    /**
     * Resolve up to 8 TeraBox share links in a single batch request.
     */
    public function batch(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);
        if (! MediaExtractorService::isPlatformEnabled('terabox')) {
            return $this->errorResponse('TeraBox downloader is currently disabled by the administrator.', 503, 'terabox_disabled', null, $requestId);
        }
        $links = $request->input('links') ?? $request->input('urls');

        if (! is_array($links) || $links === []) {
            return $this->errorResponse('Provide a non-empty links array (max 8).', 400, 'missing_parameter', null, $requestId);
        }

        if (count($links) > 8) {
            return $this->errorResponse('Batch size is capped at 8 links per request.', 400, 'invalid_parameter', null, $requestId);
        }

        $pwd = $request->input('pwd') ?? $request->input('password');
        $customCookie = $request->input('cookie') ?? $request->header('X-Terabox-Cookie');
        $apiKeyQuery = $this->resolveApiKeyForLinks($request);

        $results = [];
        $succeeded = 0;
        $failed = 0;

        foreach ($links as $rawLink) {
            if (! is_string($rawLink) || trim($rawLink) === '') {
                $failed++;
                $results[] = [
                    'status' => 'error',
                    'url' => (string) $rawLink,
                    'error' => ['code' => 'invalid_parameter', 'message' => 'Link must be a non-empty string.'],
                ];

                continue;
            }

            try {
                $resolved = $this->terabox->resolve($rawLink, [
                    'pwd' => is_string($pwd) ? $pwd : null,
                    'cookie' => is_string($customCookie) ? $customCookie : null,
                ]);
                $hasHlsSignature = $this->terabox->hasHlsSignature(is_array($resolved['share'] ?? null) ? $resolved['share'] : []);
                $resolved['hls_available'] = $hasHlsSignature;
                $resolved['files'] = $this->enrichFilesWithProxyUrls($resolved['files'], $rawLink, $resolved['dir'], is_string($pwd) ? $pwd : null, $apiKeyQuery, $hasHlsSignature);
                $succeeded++;
                $results[] = [
                    'status' => 'success',
                    'url' => $rawLink,
                    'share' => $resolved['share'],
                    'strategy' => $resolved['strategy'],
                    'files' => $resolved['files'],
                ];
            } catch (TeraboxException $e) {
                $failed++;
                $results[] = [
                    'status' => 'error',
                    'url' => $rawLink,
                    'error' => [
                        'code' => $e->errorCode,
                        'message' => $e->getMessage(),
                        'errno' => $e->teraboxErrno,
                    ],
                ];
            }
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'request_id' => $requestId,
            'total' => count($links),
            'succeeded' => $succeeded,
            'failed' => $failed,
            'results' => $results,
        ])->header('X-Request-Id', $requestId);
    }

    /**
     * Stream video/file inline through the server proxy (supports HEAD, Range, download=1, and 403/410 self-healing).
     */
    public function stream(Request $request): Response
    {
        if (! MediaExtractorService::isPlatformEnabled('terabox')) {
            return $this->errorResponse('TeraBox downloader is currently disabled by the administrator.', 503, 'terabox_disabled', null, $this->requestId($request));
        }

        return $this->proxyFile($request, asAttachment: $request->boolean('download'));
    }

    /**
     * Download video/file as an attachment through the server proxy.
     */
    public function download(Request $request): Response
    {
        if (! MediaExtractorService::isPlatformEnabled('terabox')) {
            return $this->errorResponse('TeraBox downloader is currently disabled by the administrator.', 503, 'terabox_disabled', null, $this->requestId($request));
        }

        return $this->proxyFile($request, asAttachment: true);
    }

    /**
     * Return rewritten HLS playlist for adaptive video playback.
     */
    public function hls(Request $request): Response
    {
        $requestId = $this->requestId($request);
        if (! MediaExtractorService::isPlatformEnabled('terabox')) {
            return $this->errorResponse('TeraBox downloader is currently disabled by the administrator.', 503, 'terabox_disabled', null, $requestId);
        }
        $shareUrl = $request->input('url') ?? $request->input('link');
        if (! is_string($shareUrl) || trim($shareUrl) === '') {
            return $this->errorResponse('Please provide url or link.', 400, 'missing_parameter', null, $requestId);
        }

        $request->merge(['url' => $shareUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'fs_id' => ['nullable', 'string', 'max:64'],
            'dir' => ['nullable', 'string', 'max:512'],
            'pwd' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'max:32'],
            'quality' => ['nullable', 'in:480,720,1080'],
            'cookie' => ['nullable', 'string', 'max:4096'],
        ]);

        $pwd = $validated['pwd'] ?? $validated['password'] ?? null;
        $customCookie = $validated['cookie'] ?? $request->header('X-Terabox-Cookie');

        try {
            if ($request->boolean('download')) {
                $source = $this->terabox->resolveHlsManifest(
                    url: $validated['url'],
                    fsId: $validated['fs_id'] ?? null,
                    quality: (string) ($validated['quality'] ?? '720'),
                    pwd: is_string($pwd) ? $pwd : null,
                    cookie: is_string($customCookie) ? $customCookie : null,
                    dir: $validated['dir'] ?? '/',
                );

                return $this->terabox->streamHlsDownloadResponse(
                    source: $source,
                    ffmpeg: app(FfmpegService::class),
                    headOnly: $request->isMethod('HEAD'),
                );
            }

            $playlist = $this->terabox->fetchHlsPlaylist(
                url: $validated['url'],
                fsId: $validated['fs_id'] ?? null,
                quality: (string) ($validated['quality'] ?? '720'),
                pwd: is_string($pwd) ? $pwd : null,
                cookie: is_string($customCookie) ? $customCookie : null,
                dir: $validated['dir'] ?? '/',
                segmentBaseUrl: url('/api/segment'),
                apiKey: $this->resolveApiKeyForLinks($request),
            );
        } catch (TeraboxException $e) {
            return $this->errorResponse($e->getMessage(), $e->statusCode, $e->errorCode, $e->teraboxErrno, $requestId);
        }

        return response($playlist, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'private, no-store',
            'X-Request-Id' => $requestId,
        ]);
    }

    /**
     * Proxy one HMAC-signed HLS segment or encryption key.
     */
    public function segment(Request $request): Response
    {
        $requestId = $this->requestId($request);
        $token = $request->query('token');
        if (! is_string($token) || trim($token) === '') {
            return $this->errorResponse('Missing segment token.', 403, 'unauthorized', null, $requestId);
        }

        try {
            $segment = $this->terabox->resolveSignedSegment(trim($token));
        } catch (TeraboxException $e) {
            return $this->errorResponse($e->getMessage(), 403, $e->errorCode, null, $requestId);
        }

        return $this->streamProxy->createStreamResponse(
            sourceUrl: $segment['url'],
            filename: 'segment.ts',
            mimeType: 'video/mp2t',
            headers: $segment['headers'],
            rangeHeader: $request->header('Range'),
            asAttachment: false,
            headOnly: $request->isMethod('HEAD'),
        );
    }

    /**
     * Serve OpenAPI 3.1.0 specification matching this server's origin.
     */
    public function openapi(Request $request): JsonResponse
    {
        $origin = $request->getSchemeAndHttpHost();

        return response()->json([
            'openapi' => '3.1.0',
            'info' => [
                'title' => config('app.name', 'HOA Downloader'),
                'version' => '2.1.0',
                'description' => config('app.description', 'Self-hosted multi-platform video downloader, streaming proxy, HLS proxy, and multi-tenant developer API.'),
                'contact' => [
                    'name' => config('app.author', 'Rajib Adhikary and the HelpOfAi team'),
                    'url' => config('app.author_uri', 'https://helpofai.com'),
                ],
            ],
            'servers' => [['url' => $origin]],
            'components' => [
                'securitySchemes' => [
                    'ApiKeyHeader' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-API-Key'],
                    'BearerAuth' => ['type' => 'http', 'scheme' => 'bearer'],
                ],
            ],
            'paths' => [
                '/api/health' => ['get' => ['summary' => 'Public health & cookie pool summary']],
                '/api/resolve' => [
                    'get' => ['summary' => 'Resolve a TeraBox share URL (url/link, pwd/password, fs_id)'],
                    'post' => ['summary' => 'Resolve a TeraBox share URL via JSON body'],
                ],
                '/api/batch' => ['post' => ['summary' => 'Batch resolve up to 8 TeraBox share URLs']],
                '/api/stream' => [
                    'get' => ['summary' => 'Range-aware video stream proxy (supports download=1 & self-healing dlink retry)'],
                    'head' => ['summary' => 'Check stream headers and content length'],
                ],
                '/api/download' => ['get' => ['summary' => 'Attachment download proxy']],
                '/api/hls' => ['get' => ['summary' => 'Rewritten HLS M3U8 playlist for video files']],
                '/api/media/resolve' => [
                    'get' => ['summary' => 'Multi-platform resolve (TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, XNXX)'],
                    'post' => ['summary' => 'Multi-platform resolve via JSON body'],
                ],
                '/api/media/stream' => [
                    'get' => ['summary' => 'Signed multi-platform byte-range video stream proxy'],
                    'head' => ['summary' => 'Check multi-platform stream headers and total size'],
                ],
                '/api/media/download' => ['get' => ['summary' => 'Signed multi-platform attachment download proxy']],
                '/api/media/transcode' => ['get' => ['summary' => 'Server-side FFmpeg audio/container conversion proxy']],
                '/api/media/history' => ['get' => ['summary' => 'Session/user recently played, downloaded & platform summary']],
                '/api/media/activity' => ['post' => ['summary' => 'Record playback or client-side download activity']],
                '/api/human/challenge' => ['get' => ['summary' => 'Issue guest bot-protection verification challenge']],
                '/api/human/verify' => ['post' => ['summary' => 'Verify guest human challenge answer']],
                '/api/facebook/resolve' => [
                    'get' => ['summary' => 'Resolve Facebook Video, Watch, Reel, share link, or fb.watch URL'],
                    'post' => ['summary' => 'Resolve Facebook Video or Reel URL via JSON body'],
                ],
                '/api/facebook/stream' => [
                    'get' => ['summary' => 'Signed Facebook Range-seekable video stream proxy'],
                    'head' => ['summary' => 'Check Facebook stream headers and content length'],
                ],
                '/api/facebook/download' => ['get' => ['summary' => 'Signed Facebook attachment download proxy (MP4 / M4A)']],
                '/api/xhamster/resolve' => [
                    'get' => ['summary' => 'Resolve xHamster video/moment/mirror URL into MP4 & adaptive HLS streams'],
                    'post' => ['summary' => 'Resolve xHamster video URL via JSON body'],
                ],
                '/api/xhamster/stream' => [
                    'get' => ['summary' => 'Signed xHamster Range-seekable MP4 stream proxy'],
                    'head' => ['summary' => 'Check xHamster stream headers and byte length'],
                ],
                '/api/xhamster/download' => ['get' => ['summary' => 'Signed xHamster attachment download proxy']],
                '/api/xhamster/hls' => ['get' => ['summary' => 'Rewritten xHamster HLS M3U8 adaptive playlist proxy']],
                '/api/xhamster/segment' => ['get' => ['summary' => 'Signed xHamster HLS media segment proxy']],
                '/api/xnxx/resolve' => [
                    'get' => ['summary' => 'Resolve XNXX multi-domain video/embed URL into MP4 & adaptive HLS streams'],
                    'post' => ['summary' => 'Resolve XNXX video URL via JSON body'],
                ],
                '/api/xnxx/stream' => [
                    'get' => ['summary' => 'Signed XNXX Range-seekable MP4 stream proxy'],
                    'head' => ['summary' => 'Check XNXX stream headers and byte length'],
                ],
                '/api/xnxx/download' => ['get' => ['summary' => 'Signed XNXX attachment download proxy (MP4 / live FFmpeg HLS mux)']],
                '/api/xnxx/hls' => ['get' => ['summary' => 'Rewritten XNXX HLS M3U8 adaptive playlist proxy']],
                '/api/xnxx/segment' => ['get' => ['summary' => 'Signed XNXX HLS media segment proxy']],
                '/player' => ['get' => ['summary' => 'Iframe-embeddable Pro HLS/MP4 video player (signed ?token=, optional autoplay & download)']],
                '/api/cookies/status' => ['get' => ['summary' => 'Admin: cookie pool status']],
                '/api/cookies/reset' => ['post' => ['summary' => 'Admin: reset cookie cooldowns']],
            ],
        ]);
    }

    private function proxyFile(Request $request, bool $asAttachment): Response
    {
        $requestId = $this->requestId($request);
        $shareUrl = $request->input('url') ?? $request->input('link');
        if (! is_string($shareUrl) || trim($shareUrl) === '') {
            return $this->errorResponse('Please provide url or link.', 400, 'missing_parameter', null, $requestId);
        }

        $request->merge(['url' => $shareUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'fs_id' => ['nullable', 'string', 'max:64'],
            'dir' => ['nullable', 'string', 'max:512'],
            'pwd' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'max:32'],
            'cookie' => ['nullable', 'string', 'max:4096'],
        ]);

        $customCookie = $validated['cookie'] ?? $request->header('X-Terabox-Cookie');
        $cookieStr = is_string($customCookie) ? $customCookie : null;
        $pwd = $validated['pwd'] ?? $validated['password'] ?? null;
        $pwdStr = is_string($pwd) ? $pwd : null;
        $dir = $validated['dir'] ?? '/';
        $fsId = $validated['fs_id'] ?? null;

        try {
            $file = $this->terabox->resolveFileForDownload(
                url: $validated['url'],
                fsId: $fsId,
                cookie: $cookieStr,
                dir: $dir,
                pwd: $pwdStr,
            );
        } catch (TeraboxException $e) {
            return $this->errorResponse($e->getMessage(), $e->statusCode, $e->errorCode, $e->teraboxErrno, $requestId);
        }

        $sourceUrl = (string) ($file['direct_url'] ?? $file['dlink']);
        $filename = (string) ($file['filename'] ?? 'terabox-video.mp4');
        $mimeType = (string) ($file['mime_type'] ?? 'application/octet-stream');
        /** @var array<string, string> $headers */
        $headers = is_array($file['stream_headers'] ?? null) ? $file['stream_headers'] : [];

        $onExpired = function () use ($validated, $fsId, $cookieStr, $dir, $pwdStr): array {
            $this->terabox->forgetShareCache($validated['url'], $pwdStr, $dir);
            $fresh = $this->terabox->resolveFileForDownload(
                url: $validated['url'],
                fsId: $fsId,
                cookie: $cookieStr,
                dir: $dir,
                pwd: $pwdStr,
                bypassCache: true,
            );

            return [
                'url' => (string) ($fresh['direct_url'] ?? $fresh['dlink']),
                'headers' => is_array($fresh['stream_headers'] ?? null) ? $fresh['stream_headers'] : [],
            ];
        };

        return $this->streamProxy->createStreamResponse(
            sourceUrl: $sourceUrl,
            filename: $filename,
            mimeType: $mimeType,
            headers: $headers,
            rangeHeader: $request->header('Range'),
            asAttachment: $asAttachment,
            headOnly: $request->isMethod('HEAD'),
            onExpired: $onExpired,
            contentLength: isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @return list<array<string, mixed>>
     */
    private function enrichFilesWithProxyUrls(array $files, string $shareUrl, string $dir, ?string $pwd, ?string $apiKeyQuery, bool $hasHlsSignature = true): array
    {
        return array_map(function (array $file) use ($shareUrl, $dir, $pwd, $apiKeyQuery, $hasHlsSignature): array {
            if (! empty($file['is_dir'])) {
                $file['stream_url'] = null;
                $file['download_url'] = null;
                $file['hls_url'] = null;

                return $file;
            }

            $params = array_filter([
                'url' => $shareUrl,
                'fs_id' => $file['fs_id'],
                'dir' => $dir !== '/' ? $dir : null,
                'pwd' => $pwd,
                'api_key' => $apiKeyQuery,
            ], static fn (mixed $v): bool => $v !== null && $v !== '');

            $queryString = http_build_query($params);
            $file['stream_url'] = url('/api/stream').'?'.$queryString;
            $file['download_url'] = url('/api/download').'?'.$queryString;
            $file['hls_url'] = (! empty($file['is_video']) && $hasHlsSignature)
                ? url('/api/hls').'?'.$queryString.'&quality=720'
                : null;

            return $file;
        }, $files);
    }

    private function resolveApiKeyForLinks(Request $request): ?string
    {
        $key = $request->header('X-API-Key')
            ?: $request->bearerToken()
            ?: $request->query('api_key')
            ?: $request->query('key');

        if (! is_string($key) || $key === '') {
            return null;
        }

        return $key;
    }

    private function requestId(Request $request): string
    {
        $existing = $request->header('X-Request-Id');

        return is_string($existing) && trim($existing) !== '' ? trim($existing) : (string) Str::uuid();
    }

    private function errorResponse(string $message, int $status, string $errorCode, ?int $errno, string $requestId): JsonResponse
    {
        return response()->json([
            'success' => false,
            'status' => 'error',
            'error_code' => $errorCode,
            'error' => $message,
            'error_detail' => array_filter([
                'code' => $errorCode,
                'message' => $message,
                'errno' => $errno,
            ], static fn (mixed $v): bool => $v !== null),
            'errno' => $errno,
            'request_id' => $requestId,
        ], $status)->header('X-Request-Id', $requestId);
    }
}
