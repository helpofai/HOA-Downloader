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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ============================================================================
 * HOA Downloader — Dedicated Instagram Reels, Posts & IGTV API Controller
 * ============================================================================
 * Purpose:
 *   Serves `/api/instagram/resolve`, `/api/instagram/stream`, and
 *   `/api/instagram/download` using shared `HandlesSignedMediaTokens`.
 *
 * Security / Key Invariants:
 *   - Respects `terabox.instagram.enabled` and `terabox.instagram.require_api_key`.
 *   - Preserves `is_hls`, `user_agent`, and `force_relay` inside every token.
 *
 * Related Files:
 *   - app/Services/Instagram/InstagramMediaExtractor.php
 *   - app/Http/Controllers/Api/Concerns/HandlesSignedMediaTokens.php
 * ============================================================================
 */
class InstagramController extends Controller
{
    use HandlesSignedMediaTokens;

    private const TOKEN_PREFIX = 'terabox:ig:tok:';

    public function __construct(
        private MediaExtractorService $extractor,
        private StreamProxyService $streamProxy,
        private HumanVerificationService $humanVerify,
        private FfmpegService $ffmpeg,
    ) {}

    public function resolve(Request $request): JsonResponse
    {
        if (! config('terabox.instagram.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'instagram_disabled',
                'error' => 'Instagram Downloader API is currently disabled by the administrator.',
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
                'error' => 'Please provide an Instagram Reel or Post URL via url or link.',
            ], 400);
        }

        $request->merge(['url' => $rawUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $result = $this->extractor->resolveInstagram($validated['url']);
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
                'errno' => $e->teraboxErrno,
            ], $e->statusCode);
        }

        $apiKey = $this->extractRequestApiKey($request);
        $title = (string) ($result['metadata']['title'] ?? 'Instagram Video');
        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?: 'instagram_video';
        $userId = $request->user()?->id;

        $result['files'] = array_map(function (array $file) use ($apiKey, $result, $userId, $validated): array {
            if (! empty($file['direct_url'])) {
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $file['direct_url'],
                    'is_hls' => $this->isHlsMediaPayload($file),
                    'filename' => (string) ($file['filename'] ?? 'instagram-video.mp4'),
                    'mime_type' => (string) ($file['mime_type'] ?? 'video/mp4'),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'file',
                    'itag' => $file['itag'] ?? null,
                    'user_agent' => $file['user_agent'] ?? null,
                    'force_relay' => ! empty($file['force_relay']),
                    'user_id' => $userId,
                    'platform' => 'instagram',
                    'platform_label' => 'Instagram',
                    'title' => (string) ($result['metadata']['title'] ?? $file['filename'] ?? 'Instagram Video'),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($file['quality'] ?? 'original'),
                    'format' => (string) ($file['extension'] ?? 'mp4'),
                    'size_formatted' => $file['size_formatted'] ?? null,
                    'size_bytes' => isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $file['stream_url'] = url('/api/instagram/stream').'?'.$params;
                $file['download_url'] = url('/api/instagram/download').'?'.$params;
            }
            unset($file['direct_url']);

            return $file;
        }, $result['files']);

        $result['video_qualities'] = array_map(function (array $q) use ($apiKey, $safeBase, $result, $userId, $validated): array {
            if (! empty($q['url'])) {
                $ext = (string) ($q['format'] ?? 'mp4');
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $q['url'],
                    'is_hls' => $this->isHlsMediaPayload($q),
                    'filename' => "{$safeBase}_{$q['quality']}.{$ext}",
                    'mime_type' => (string) ($q['mime_type'] ?? 'video/mp4'),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'video',
                    'itag' => $q['itag'] ?? null,
                    'user_agent' => $q['user_agent'] ?? null,
                    'force_relay' => ! empty($q['force_relay']),
                    'user_id' => $userId,
                    'platform' => 'instagram',
                    'platform_label' => 'Instagram',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($q['quality'] ?? 'original'),
                    'format' => $ext,
                    'size_formatted' => $q['size_formatted'] ?? null,
                    'size_bytes' => isset($q['size_bytes']) ? (int) $q['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $q['stream_url'] = url('/api/instagram/stream').'?'.$params;
                $q['download_url'] = url('/api/instagram/download').'?'.$params;
                unset($q['url']);
            }

            return $q;
        }, $result['video_qualities']);

        $primarySourceDownloadUrl = $result['video_qualities'][0]['download_url'] ?? null;

        $result['audio_formats'] = array_map(function (array $a) use ($apiKey, $safeBase, $result, $userId, $primarySourceDownloadUrl, $validated): array {
            if (! empty($a['url']) && empty($a['requires_ffmpeg'])) {
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $a['url'],
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mp4'),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'audio',
                    'itag' => $a['itag'] ?? null,
                    'user_agent' => $a['user_agent'] ?? null,
                    'force_relay' => ! empty($a['force_relay']),
                    'user_id' => $userId,
                    'platform' => 'instagram',
                    'platform_label' => 'Instagram',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'm4a'),
                    'size_formatted' => $a['size_formatted'] ?? null,
                    'size_bytes' => isset($a['size_bytes']) ? (int) $a['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/instagram/download').'?'.$params;
                $a['available'] = true;
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'server' && ! empty($a['url'])) {
                $token = $this->mintSignedMediaToken('terabox:media:tok:', [
                    'url' => (string) $a['url'],
                    'target_format' => (string) ($a['format'] ?? 'mp3'),
                    'bitrate' => (string) ($a['bitrate'] ?? '192kbps'),
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mpeg'),
                    'referer' => $result['url'],
                    'user_id' => $userId,
                    'platform' => 'instagram',
                    'platform_label' => 'Instagram',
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
                        'platform' => 'instagram',
                        'platform_label' => 'Instagram',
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
            platformLabel: 'Instagram',
            poster: $result['metadata']['thumbnail'] ?? null,
        );

        MediaActivity::recordSafe([
            'user_id' => $userId,
            'platform' => 'instagram',
            'platform_label' => 'Instagram',
            'action_type' => MediaActivity::ACTION_RESOLVED,
            'title' => $title,
            'source_url' => $validated['url'],
            'thumbnail' => $result['metadata']['thumbnail'] ?? null,
            'quality' => $result['video_qualities'][0]['quality'] ?? 'original',
            'format' => $result['video_qualities'][0]['format'] ?? 'mp4',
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
        if (! config('terabox.instagram.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'instagram_disabled',
                'error' => 'Instagram Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: $request->boolean('download'),
            defaultReferer: 'https://www.instagram.com/',
        );
    }

    public function download(Request $request): Response
    {
        if (! config('terabox.instagram.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'instagram_disabled',
                'error' => 'Instagram Downloader API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: true,
            defaultReferer: 'https://www.instagram.com/',
            ffmpeg: $this->ffmpeg,
        );
    }
}
