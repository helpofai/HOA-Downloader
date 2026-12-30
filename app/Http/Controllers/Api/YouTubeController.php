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

class YouTubeController extends Controller
{
    use HandlesSignedMediaTokens;

    private const TOKEN_PREFIX = 'terabox:yt:tok:';

    public function __construct(
        private MediaExtractorService $extractor,
        private StreamProxyService $streamProxy,
        private HumanVerificationService $humanVerify,
        private FfmpegService $ffmpeg,
    ) {}

    /**
     * Resolve a YouTube Watch, Shorts, Live, Embed, Music, or youtu.be URL into signed video/audio streams.
     */
    public function resolve(Request $request): JsonResponse
    {
        if (! config('terabox.youtube.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'youtube_disabled',
                'error' => 'YouTube Video & Shorts API is currently disabled by the administrator.',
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
                'error' => 'Please provide a YouTube Video or Shorts URL via url or link.',
            ], 400);
        }

        $request->merge(['url' => $rawUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $result = $this->extractor->resolveYouTube($validated['url']);
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
                'errno' => $e->teraboxErrno,
            ], $e->statusCode);
        }

        $apiKey = $this->extractRequestApiKey($request);
        $title = (string) ($result['metadata']['title'] ?? 'YouTube Video');
        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?: 'youtube_video';
        $userId = $request->user()?->id;
        $forceRelay = str_ends_with((string) ($result['strategy'] ?? ''), '_relay');
        $streamUserAgent = str_contains((string) ($result['strategy'] ?? ''), 'innertube_ios')
            ? 'com.google.ios.youtube/20.10.4 (iPhone16,2; U; CPU iOS 18_3_2 like Mac OS X;)'
            : null;

        $result['files'] = array_map(function (array $file) use ($apiKey, $result, $userId, $forceRelay, $streamUserAgent, $validated): array {
            if (! empty($file['direct_url'])) {
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $file['direct_url'],
                    'is_hls' => $this->isHlsMediaPayload($file),
                    'filename' => (string) ($file['filename'] ?? 'youtube-video.mp4'),
                    'mime_type' => (string) ($file['mime_type'] ?? 'video/mp4'),
                    'referer' => 'https://www.youtube.com/',
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'file',
                    'itag' => $file['itag'] ?? null,
                    'user_agent' => $file['user_agent'] ?? $streamUserAgent,
                    'force_relay' => $forceRelay,
                    'user_id' => $userId,
                    'platform' => 'youtube',
                    'platform_label' => 'YouTube',
                    'title' => (string) ($result['metadata']['title'] ?? $file['filename'] ?? 'YouTube Video'),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($file['quality'] ?? 'original'),
                    'format' => (string) ($file['extension'] ?? 'mp4'),
                    'size_formatted' => $file['size_formatted'] ?? null,
                    'size_bytes' => isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $file['stream_url'] = url('/api/youtube/stream').'?'.$params;
                $file['download_url'] = url('/api/youtube/download').'?'.$params;
            }
            unset($file['direct_url']);

            return $file;
        }, $result['files']);

        $bestMuxAudio = $this->pickBestMuxAudio($result);
        $result['video_qualities'] = array_map(function (array $q) use ($apiKey, $safeBase, $result, $userId, $forceRelay, $streamUserAgent, $bestMuxAudio, $validated): array {
            if (! empty($q['url'])) {
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $q['url'],
                    'is_hls' => $this->isHlsMediaPayload($q),
                    'filename' => "{$safeBase}_{$q['quality']}.{$q['format']}",
                    'mime_type' => (string) ($q['mime_type'] ?? 'video/mp4'),
                    'referer' => 'https://www.youtube.com/',
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'video',
                    'itag' => $q['itag'] ?? null,
                    'user_agent' => $q['user_agent'] ?? $streamUserAgent,
                    'force_relay' => $forceRelay,
                    'user_id' => $userId,
                    'platform' => 'youtube',
                    'platform_label' => 'YouTube',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($q['quality'] ?? 'original'),
                    'format' => (string) ($q['format'] ?? 'mp4'),
                    'size_formatted' => $q['size_formatted'] ?? null,
                    'size_bytes' => isset($q['size_bytes']) ? (int) $q['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $q['stream_url'] = url('/api/youtube/stream').'?'.$params;
                $q['download_url'] = url('/api/youtube/download').'?'.$params;
                $q = $this->applyAdaptiveMuxMetadata(
                    $q,
                    $result,
                    $bestMuxAudio,
                    $safeBase,
                    $apiKey,
                    $userId,
                    'https://www.youtube.com/',
                    $streamUserAgent,
                    $forceRelay,
                    $this->ffmpeg,
                );
                unset($q['url']);
            }

            return $q;
        }, $result['video_qualities']);

        $primarySourceDownloadUrl = null;
        foreach ($result['video_qualities'] as $vq) {
            if (! empty($vq['download_url']) && ! empty($vq['has_audio'])) {
                $primarySourceDownloadUrl = (string) $vq['download_url'];
                break;
            }
        }
        $primarySourceDownloadUrl ??= $result['video_qualities'][0]['download_url'] ?? null;

        $primaryAudioSourceDownloadUrl = null;
        $result['audio_formats'] = array_map(function (array $a) use ($apiKey, $safeBase, $result, $userId, $primarySourceDownloadUrl, $forceRelay, $streamUserAgent, $validated, &$primaryAudioSourceDownloadUrl): array {
            if (! empty($a['url']) && empty($a['requires_ffmpeg'])) {
                $token = $this->mintSignedMediaToken(self::TOKEN_PREFIX, [
                    'url' => (string) $a['url'],
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mp4'),
                    'referer' => 'https://www.youtube.com/',
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'audio',
                    'itag' => $a['itag'] ?? null,
                    'user_agent' => $a['user_agent'] ?? $streamUserAgent,
                    'force_relay' => $forceRelay,
                    'user_id' => $userId,
                    'platform' => 'youtube',
                    'platform_label' => 'YouTube',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'm4a'),
                    'size_formatted' => $a['size_formatted'] ?? null,
                    'size_bytes' => isset($a['size_bytes']) ? (int) $a['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/youtube/download').'?'.$params;
                $a['available'] = true;
                $primaryAudioSourceDownloadUrl ??= $a['download_url'];
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'server' && ! empty($a['url'])) {
                $token = $this->mintSignedMediaToken('terabox:media:tok:', [
                    'url' => (string) $a['url'],
                    'target_format' => (string) ($a['format'] ?? 'mp3'),
                    'bitrate' => (string) ($a['bitrate'] ?? '192kbps'),
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mpeg'),
                    'referer' => 'https://www.youtube.com/',
                    'user_id' => $userId,
                    'platform' => 'youtube',
                    'platform_label' => 'YouTube',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'mp3'),
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/media/transcode').'?'.$params;
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'browser_wasm' && ($primaryAudioSourceDownloadUrl !== null || $primarySourceDownloadUrl !== null)) {
                $a['download_url'] = null;
                // Prefer native audio-only stream (10x smaller & faster for long/5h+ MP3 conversions)
                $a['source_download_url'] = $primaryAudioSourceDownloadUrl ?? $primarySourceDownloadUrl;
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
                        'referer' => 'https://www.youtube.com/',
                        'user_id' => $userId,
                        'platform' => 'youtube',
                        'platform_label' => 'YouTube',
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
            platformLabel: 'YouTube',
            poster: $result['metadata']['thumbnail'] ?? null,
        );

        MediaActivity::recordSafe([
            'user_id' => $userId,
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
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
        if (! config('terabox.youtube.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'youtube_disabled',
                'error' => 'YouTube Video & Shorts API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: $request->boolean('download'),
            defaultReferer: 'https://www.youtube.com/',
        );
    }

    public function download(Request $request): Response
    {
        if (! config('terabox.youtube.enabled', true)) {
            return response()->json([
                'success' => false,
                'error_code' => 'youtube_disabled',
                'error' => 'YouTube Video & Shorts API is currently disabled by the administrator.',
            ], 503);
        }

        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: true,
            defaultReferer: 'https://www.youtube.com/',
            ffmpeg: $this->ffmpeg,
        );
    }
}
