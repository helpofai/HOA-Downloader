<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api;

use App\Exceptions\TeraboxException;
use App\Http\Controllers\Api\Concerns\HandlesSignedMediaTokens;
use App\Http\Controllers\Controller;
use App\Models\MediaActivity;
use App\Services\FfmpegService;
use App\Services\HumanVerificationService;
use App\Services\MediaExtractorService;
use App\Services\PlayerEmbedService;
use App\Services\StreamProxyService;
use App\Services\Xnxx\XnxxMediaExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * ============================================================================
 * HOA Downloader — Dedicated XNXX Multi-Domain Video & HLS API Controller
 * ============================================================================
 * Purpose:
 *   Serves `/api/xnxx/{resolve,stream,download,hls,segment}` reusing shared
 *   signed media tokens, Range-aware stream proxy, and live FFmpeg HLS muxing.
 *
 * Security / Key Invariants:
 *   - Enforces `terabox.xnxx.enabled` master toggle and human check for guests.
 *   - HMAC-SHA256 signed expiring media & segment tokens (`terabox:xnxx:tok:`).
 *   - Never serves raw `.m3u8` text playlists as video downloads.
 *
 * Related Files:
 *   - app/Services/Xnxx/XnxxMediaExtractor.php
 *   - app/Http/Controllers/Api/Concerns/HandlesSignedMediaTokens.php
 *   - app/Http/Controllers/Admin/XnxxAdminController.php
 * ============================================================================
 */
class XnxxController extends Controller
{
    use HandlesSignedMediaTokens;

    private const TOKEN_PREFIX = 'terabox:xnxx:tok:';

    public function __construct(
        private MediaExtractorService $extractor,
        private XnxxMediaExtractor $xnxxExtractor,
        private StreamProxyService $streamProxy,
        private HumanVerificationService $humanVerify,
        private FfmpegService $ffmpeg,
    ) {}

    public function resolve(Request $request): JsonResponse
    {
        if (! config('terabox.xnxx.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'xnxx_disabled',
                'error' => 'XNXX Multi-Domain Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        if (! $this->humanVerify->isVerifiedRequest($request)) {
            return response()->json([
                'success' => false,
                'error_code' => 'human_verification_required',
                'error' => 'Please complete the human verification challenge (or sign in to bypass it).',
                'challenge' => $this->humanVerify->issueChallenge(),
            ], 403);
        }

        $rawUrl = $request->input('url') ?? $request->input('link');
        if (! is_string($rawUrl) || trim($rawUrl) === '') {
            return response()->json([
                'success' => false,
                'error_code' => 'missing_parameter',
                'error' => 'Please provide an XNXX video URL via url or link.',
            ], 400);
        }

        $request->merge(['url' => $rawUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $result = $this->extractor->resolveXnxx($validated['url']);
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
                'errno' => $e->teraboxErrno,
            ], $e->statusCode);
        }

        $apiKey = $this->extractRequestApiKey($request);
        $title = (string) ($result['metadata']['title'] ?? 'XNXX Video');
        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?: 'xnxx_video';
        $userId = $request->user()?->id;

        $result['files'] = array_map(function (array $file) use ($apiKey, $result, $userId, $validated): array {
            if (! empty($file['direct_url'])) {
                $isHls = $this->isHlsMediaPayload($file);
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $file['direct_url'],
                    'is_hls' => $isHls,
                    'filename' => (string) ($file['filename'] ?? 'xnxx-video.mp4'),
                    'mime_type' => (string) ($file['mime_type'] ?? ($isHls ? 'application/vnd.apple.mpegurl' : 'video/mp4')),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'file',
                    'user_agent' => $file['user_agent'] ?? null,
                    'user_id' => $userId,
                    'platform' => 'xnxx',
                    'platform_label' => 'XNXX',
                    'title' => (string) ($result['metadata']['title'] ?? $file['filename'] ?? 'XNXX Video'),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($file['quality'] ?? 'original'),
                    'format' => $isHls ? 'm3u8' : 'mp4',
                    'size_formatted' => $file['size_formatted'] ?? null,
                    'size_bytes' => isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                if ($isHls) {
                    $file['hls_url'] = url('/api/xnxx/hls').'?'.$params;
                    $file['stream_url'] = $file['hls_url'];
                    $file['download_url'] = url('/api/xnxx/download').'?'.$params;
                } else {
                    $file['stream_url'] = url('/api/xnxx/stream').'?'.$params;
                    $file['download_url'] = url('/api/xnxx/download').'?'.$params;
                }
            }
            unset($file['direct_url']);

            return $file;
        }, $result['files']);

        $result['video_qualities'] = array_map(function (array $q) use ($apiKey, $safeBase, $result, $userId, $validated): array {
            if (! empty($q['url'])) {
                $isHls = $this->isHlsMediaPayload($q);
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $q['url'],
                    'is_hls' => $isHls,
                    'filename' => "{$safeBase}_{$q['quality']}.{$q['format']}",
                    'mime_type' => (string) ($q['mime_type'] ?? ($isHls ? 'application/vnd.apple.mpegurl' : 'video/mp4')),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'video',
                    'user_agent' => $q['user_agent'] ?? null,
                    'user_id' => $userId,
                    'platform' => 'xnxx',
                    'platform_label' => 'XNXX',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($q['quality'] ?? 'original'),
                    'format' => (string) ($q['format'] ?? ($isHls ? 'm3u8' : 'mp4')),
                    'size_formatted' => $q['size_formatted'] ?? null,
                    'size_bytes' => isset($q['size_bytes']) ? (int) $q['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                if ($isHls) {
                    $hlsUrl = url('/api/xnxx/hls').'?'.$params;
                    $q['hls_url'] = $hlsUrl;
                    $q['stream_url'] = $hlsUrl;
                    $q['download_url'] = url('/api/xnxx/download').'?'.$params;
                } else {
                    $q['stream_url'] = url('/api/xnxx/stream').'?'.$params;
                    $q['download_url'] = url('/api/xnxx/download').'?'.$params;
                }
                unset($q['url']);
            }

            return $q;
        }, $result['video_qualities']);

        $primarySourceDownloadUrl = null;
        foreach ($result['video_qualities'] as $vq) {
            if (($vq['source_type'] ?? '') !== 'xnxx_hls' && ! empty($vq['download_url'])) {
                $primarySourceDownloadUrl = (string) $vq['download_url'];
                break;
            }
        }
        $primarySourceDownloadUrl ??= $result['video_qualities'][0]['download_url'] ?? null;

        $result['audio_formats'] = array_map(function (array $a) use ($apiKey, $safeBase, $result, $userId, $primarySourceDownloadUrl): array {
            if (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'server' && ! empty($a['url'])) {
                $token = $this->mintSignedMediaToken('terabox:media:tok:', [
                    'url' => (string) $a['url'],
                    'target_format' => (string) ($a['format'] ?? 'mp3'),
                    'bitrate' => (string) ($a['bitrate'] ?? '192kbps'),
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mpeg'),
                    'referer' => $result['url'],
                    'user_id' => $userId,
                    'platform' => 'xnxx',
                    'platform_label' => 'XNXX',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'mp3'),
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/media/transcode').'?'.$params;
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'browser_wasm' && $primarySourceDownloadUrl !== null) {
                $a['download_url'] = null;
                $a['source_download_url'] = $primarySourceDownloadUrl;
                $a['target_format'] = (string) ($a['format'] ?? 'mp3');
                $a['filename'] = "{$safeBase}_{$a['bitrate']}.{$a['format']}";
            } else {
                $a['download_url'] = null;
            }
            unset($a['url']);

            return $a;
        }, $result['audio_formats']);

        if (! empty($result['video_containers']) && is_array($result['video_containers'])) {
            $result['video_containers'] = array_map(function (array $c) use ($apiKey, $safeBase, $result, $userId, $primarySourceDownloadUrl): array {
                if (empty($c['native']) && ! empty($c['available']) && ($c['transcode_mode'] ?? '') === 'server' && ! empty($c['url'])) {
                    $token = $this->mintSignedMediaToken('terabox:media:tok:', [
                        'url' => (string) $c['url'],
                        'target_format' => (string) ($c['format'] ?? 'mkv'),
                        'bitrate' => null,
                        'filename' => "{$safeBase}.{$c['format']}",
                        'mime_type' => $this->ffmpeg->mimeForFormat((string) ($c['format'] ?? 'mkv')),
                        'referer' => $result['url'],
                        'user_id' => $userId,
                        'platform' => 'xnxx',
                        'platform_label' => 'XNXX',
                        'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                        'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                        'quality' => 'original',
                        'format' => (string) ($c['format'] ?? 'mkv'),
                    ]);
                    $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                    $c['download_url'] = url('/api/media/transcode').'?'.$params;
                } elseif (empty($c['native']) && ! empty($c['available']) && ($c['transcode_mode'] ?? '') === 'browser_wasm' && $primarySourceDownloadUrl !== null) {
                    $c['download_url'] = null;
                    $c['source_download_url'] = $primarySourceDownloadUrl;
                    $c['target_format'] = (string) ($c['format'] ?? 'mkv');
                    $c['filename'] = "{$safeBase}.{$c['format']}";
                }
                unset($c['url']);

                return $c;
            }, $result['video_containers']);
        }

        $result['player'] = app(PlayerEmbedService::class)->mintFromMediaQualities(
            title: $title,
            qualities: $result['video_qualities'],
            platformLabel: 'XNXX',
            poster: $result['metadata']['thumbnail'] ?? null,
        );

        MediaActivity::recordSafe([
            'user_id' => $userId,
            'platform' => 'xnxx',
            'platform_label' => 'XNXX',
            'action_type' => MediaActivity::ACTION_RESOLVED,
            'title' => $title,
            'source_url' => $validated['url'],
            'thumbnail' => $result['metadata']['thumbnail'] ?? null,
            'quality' => $result['video_qualities'][0]['quality'] ?? 'original',
            'format' => (string) ($result['video_qualities'][0]['format'] ?? 'mp4'),
            'size_formatted' => $result['metadata']['size_formatted'] ?? null,
            'duration_formatted' => $result['metadata']['duration_formatted'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $result,
            'history' => MediaActivity::buildDashboardSummary($userId),
        ]);
    }

    public function stream(Request $request): Response
    {
        if (! config('terabox.xnxx.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'xnxx_disabled',
                'error' => 'XNXX Multi-Domain Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->handleSignedProxy($request, $request->boolean('download'));
    }

    public function download(Request $request): Response
    {
        if (! config('terabox.xnxx.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'xnxx_disabled',
                'error' => 'XNXX Multi-Domain Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->handleSignedProxy($request, true);
    }

    private function handleSignedProxy(Request $request, bool $asAttachment): Response
    {
        $token = $request->query('token');
        if (! is_string($token) || ! str_contains($token, '.')) {
            return response()->json(['success' => false, 'error' => 'Invalid media token.'], 403);
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false, 'error' => 'Invalid media token signature.'], 403);
        }

        $payload = Cache::get(self::TOKEN_PREFIX.$id);
        if (! is_array($payload) || empty($payload['url'])) {
            return response()->json(['success' => false, 'error' => 'Media token expired. Re-resolve the link.'], 403);
        }

        if (! empty($payload['is_hls'])) {
            if (! $request->isMethod('HEAD') && ! empty($payload['referer'])) {
                MediaActivity::recordSafe([
                    'user_id' => $request->user()?->id ?? ($payload['user_id'] ?? null),
                    'platform' => 'xnxx',
                    'platform_label' => 'XNXX',
                    'action_type' => $asAttachment ? MediaActivity::ACTION_DOWNLOADED : MediaActivity::ACTION_PLAYED,
                    'title' => $payload['title'] ?? $payload['filename'] ?? 'XNXX Video',
                    'source_url' => (string) $payload['referer'],
                    'thumbnail' => $payload['thumbnail'] ?? null,
                    'quality' => $payload['quality'] ?? 'hls',
                    'format' => 'mp4',
                    'size_formatted' => $payload['size_formatted'] ?? null,
                ]);
            }

            try {
                return $this->xnxxExtractor->streamHlsVideoResponse(
                    m3u8Url: (string) $payload['url'],
                    referer: (string) ($payload['referer'] ?? 'https://www.xnxx.com/'),
                    filename: (string) ($payload['filename'] ?? 'xnxx_video.mp4'),
                    asAttachment: $asAttachment,
                    headOnly: $request->isMethod('HEAD'),
                    ffmpeg: $this->ffmpeg,
                    userAgent: isset($payload['user_agent']) ? (string) $payload['user_agent'] : null,
                );
            } catch (TeraboxException $e) {
                return response()->json([
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'error' => $e->getMessage(),
                ], $e->statusCode);
            }
        }

        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: $asAttachment,
            defaultReferer: 'https://www.xnxx.com/',
            ffmpeg: $this->ffmpeg,
        );
    }

    public function hls(Request $request): Response
    {
        if (! config('terabox.xnxx.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'xnxx_disabled',
                'error' => 'XNXX Multi-Domain Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        $token = $request->query('token');
        if (! is_string($token) || ! str_contains($token, '.')) {
            return response()->json(['success' => false, 'error' => 'Invalid media token.'], 403);
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false, 'error' => 'Invalid media token signature.'], 403);
        }

        $payload = Cache::get(self::TOKEN_PREFIX.$id);
        if (! is_array($payload) || empty($payload['url'])) {
            return response()->json(['success' => false, 'error' => 'Media token expired. Re-resolve the link.'], 403);
        }

        try {
            $playlist = $this->xnxxExtractor->fetchAndRewriteHlsPlaylist(
                m3u8Url: (string) $payload['url'],
                referer: (string) ($payload['referer'] ?? 'https://www.xnxx.com/'),
                segmentBaseUrl: url('/api/xnxx/segment'),
                apiKey: $this->extractRequestApiKey($request),
            );
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response($playlist, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function segment(Request $request): Response
    {
        $token = $request->query('token');
        if (! is_string($token) || trim($token) === '') {
            return response()->json(['success' => false, 'error' => 'Missing segment token.'], 403);
        }

        try {
            $segment = $this->xnxxExtractor->resolveSignedSegment(trim($token));
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
            ], 403);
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
}
