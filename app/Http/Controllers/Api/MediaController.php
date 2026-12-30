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
use App\Services\SubmittedCookieService;
use App\Services\TeraboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    use HandlesSignedMediaTokens;

    private const MEDIA_TOKEN_PREFIX = 'terabox:media:tok:';

    public function __construct(
        private MediaExtractorService $extractor,
        private StreamProxyService $streamProxy,
        private HumanVerificationService $humanVerify,
        private FfmpegService $ffmpeg,
        private TeraboxService $terabox,
    ) {}

    public function humanChallenge(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'challenge' => $this->humanVerify->issueChallenge(),
        ]);
    }

    public function verifyHuman(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:256'],
            'answer' => ['required', 'string', 'max:32'],
        ]);

        try {
            $passToken = $this->humanVerify->verifyChallenge(
                $validated['token'],
                $validated['answer'],
                (string) $request->ip()
            );
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
                'challenge' => $this->humanVerify->issueChallenge(),
            ], $e->statusCode);
        }

        return response()->json([
            'success' => true,
            'human_pass' => $passToken,
            'expires_in' => 1800,
        ]);
    }

    public function resolve(Request $request): JsonResponse
    {
        if (! $this->humanVerify->isVerifiedRequest($request)) {
            return response()->json([
                'success' => false,
                'error_code' => 'human_verification_required',
                'error' => 'Please complete the human verification challenge (or sign in to bypass it).',
                'challenge' => $this->humanVerify->issueChallenge(),
            ], 403);
        }

        $shareUrl = $request->input('url') ?? $request->input('link');
        if (! is_string($shareUrl) || trim($shareUrl) === '') {
            return response()->json([
                'success' => false,
                'error_code' => 'missing_parameter',
                'error' => 'Please provide a URL via url or link.',
            ], 400);
        }

        $request->merge(['url' => $shareUrl]);
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'platform' => ['nullable', 'in:auto,terabox,youtube,facebook,instagram,twitter,xhamster,xnxx'],
            'dir' => ['nullable', 'string', 'max:512'],
            'pwd' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'max:32'],
            'cookie' => ['nullable', 'string', 'max:4096'],
            'share_cookie_with_admin' => ['nullable', 'boolean'],
            'bypass_cache' => ['nullable', 'boolean'],
        ]);

        $pwd = $validated['pwd'] ?? $validated['password'] ?? null;
        $customCookie = $validated['cookie'] ?? $request->header('X-Terabox-Cookie');
        if (is_string($customCookie) && trim($customCookie) !== '' && ! empty($validated['share_cookie_with_admin'])) {
            try {
                $cookiePlatform = (string) ($validated['platform'] ?? 'auto');
                if ($cookiePlatform === 'auto') {
                    $cookiePlatform = strtolower((string) $this->extractor->detectPlatform($validated['url']));
                }
                app(SubmittedCookieService::class)->submit($customCookie, $request->user(), $request->ip(), $cookiePlatform);
            } catch (\Throwable) {
                // Never fail the user's resolve if queueing the optional submission hits a storage issue
            }
        }

        try {
            $result = $this->extractor->resolve($validated['url'], [
                'platform' => $validated['platform'] ?? 'auto',
                'dir' => $validated['dir'] ?? '/',
                'pwd' => is_string($pwd) ? $pwd : null,
                'cookie' => is_string($customCookie) ? $customCookie : null,
                'bypass_cache' => (bool) ($validated['bypass_cache'] ?? false),
            ]);
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
                'errno' => $e->teraboxErrno,
            ], $e->statusCode);
        }

        $apiKey = $this->resolveApiKey($request);
        $title = (string) ($result['metadata']['title'] ?? 'video');
        $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?: 'media';
        $userId = $request->user()?->id;
        // Preserve YouTube IP-lock relay & client UA parity across /api/media/resolve
        $forceRelay = ($result['platform'] === 'youtube') && str_ends_with((string) ($result['strategy'] ?? ''), '_relay');
        $streamUserAgent = ($result['platform'] === 'youtube' && str_contains((string) ($result['strategy'] ?? ''), 'innertube_ios'))
            ? 'com.google.ios.youtube/20.10.4 (iPhone16,2; U; CPU iOS 18_3_2 like Mac OS X;)'
            : null;

        if ($result['platform'] === 'terabox') {
            $dir = (string) ($result['dir'] ?? '/');
            $tbHlsAvailable = ! empty($result['hls_available']);
            $result['files'] = array_map(function (array $file) use ($validated, $dir, $pwd, $apiKey, $tbHlsAvailable): array {
                if (! empty($file['is_dir'])) {
                    $file['stream_url'] = null;
                    $file['download_url'] = null;
                    $file['hls_url'] = null;

                    return $file;
                }
                $q = http_build_query(array_filter([
                    'url' => $validated['url'],
                    'fs_id' => $file['fs_id'],
                    'dir' => $dir !== '/' ? $dir : null,
                    'pwd' => $pwd,
                    'api_key' => $apiKey,
                ], static fn (mixed $v): bool => $v !== null && $v !== ''));

                $file['stream_url'] = url('/api/stream').'?'.$q;
                $file['download_url'] = url('/api/download').'?'.$q;
                $file['hls_url'] = (! empty($file['is_video']) && $tbHlsAvailable) ? url('/api/hls').'?'.$q.'&quality=720' : null;

                return $file;
            }, $result['files']);
        } else {
            $result['files'] = array_map(function (array $file) use ($apiKey, $result, $userId, $forceRelay, $streamUserAgent, $validated): array {
                if (! empty($file['direct_url'])) {
                    $isHlsFile = $this->isHlsMediaPayload($file);
                    $isXhHls = ($result['platform'] === 'xhamster') && $isHlsFile;
                    $isXnxxHls = ($result['platform'] === 'xnxx') && $isHlsFile;
                    if ($isXhHls || $isXnxxHls) {
                        $tokPrefix = $isXnxxHls ? 'terabox:xnxx:tok:' : 'terabox:xh:tok:';
                        $routeBase = $isXnxxHls ? '/api/xnxx' : '/api/xhamster';
                        $hlsId = Str::random(24);
                        Cache::put($tokPrefix.$hlsId, [
                            'url' => (string) $file['direct_url'],
                            'is_hls' => true,
                            'filename' => (string) ($file['filename'] ?? ($isXnxxHls ? 'xnxx_video.mp4' : 'xhamster_video.mp4')),
                            'mime_type' => 'application/vnd.apple.mpegurl',
                            'referer' => $result['url'],
                            'user_agent' => $file['user_agent'] ?? null,
                            'user_id' => $userId,
                            'platform' => $isXnxxHls ? 'xnxx' : 'xhamster',
                            'platform_label' => $isXnxxHls ? 'XNXX' : 'xHamster',
                            'title' => (string) ($result['metadata']['title'] ?? $file['filename'] ?? 'Video'),
                            'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                            'quality' => (string) ($file['quality'] ?? '720p'),
                            'format' => 'm3u8',
                            'size_formatted' => $file['size_formatted'] ?? null,
                        ], 3600);
                        $hlsSig = hash_hmac('sha256', $hlsId, (string) config('app.key'));
                        $hlsParams = http_build_query(array_filter(['token' => "{$hlsId}.{$hlsSig}", 'api_key' => $apiKey]));
                        $file['hls_url'] = url("{$routeBase}/hls").'?'.$hlsParams;
                        $file['stream_url'] = $file['hls_url'];
                        $file['download_url'] = url("{$routeBase}/download").'?'.$hlsParams;
                        unset($file['direct_url']);

                        return $file;
                    }

                    $token = $this->mintMediaToken([
                        'url' => (string) $file['direct_url'],
                        'is_hls' => $isHlsFile,
                        'filename' => (string) ($file['filename'] ?? 'video.mp4'),
                        'mime_type' => (string) ($file['mime_type'] ?? 'video/mp4'),
                        'referer' => $result['url'],
                        'source_url' => (string) ($result['url'] ?? $validated['url']),
                        'media_kind' => 'file',
                        'itag' => $file['itag'] ?? null,
                        'user_agent' => $file['user_agent'] ?? $streamUserAgent,
                        'force_relay' => $forceRelay,
                        'user_id' => $userId,
                        'platform' => $result['platform'],
                        'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
                        'title' => (string) ($result['metadata']['title'] ?? $file['filename'] ?? 'Video'),
                        'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                        'quality' => (string) ($file['quality'] ?? 'original'),
                        'format' => strtolower(pathinfo((string) ($file['filename'] ?? 'mp4'), PATHINFO_EXTENSION) ?: 'mp4'),
                        'size_formatted' => $file['size_formatted'] ?? null,
                        'size_bytes' => isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
                    ]);
                    $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                    $file['stream_url'] = url('/api/media/stream').'?'.$params;
                    $file['download_url'] = url('/api/media/download').'?'.$params;
                }
                unset($file['direct_url']);

                return $file;
            }, $result['files']);
        }

        $bestMuxAudio = $this->pickBestMuxAudio($result);
        $result['video_qualities'] = array_map(function (array $q) use ($validated, $pwd, $apiKey, $safeBase, $result, $userId, $forceRelay, $streamUserAgent, $bestMuxAudio): array {
            if (($q['source_type'] ?? '') === 'terabox_direct') {
                $params = http_build_query(array_filter([
                    'url' => $validated['url'],
                    'fs_id' => $q['fs_id'] ?? null,
                    'dir' => $result['dir'] !== '/' ? $result['dir'] : null,
                    'pwd' => $pwd,
                    'api_key' => $apiKey,
                ], static fn (mixed $v): bool => $v !== null && $v !== ''));
                $q['stream_url'] = url('/api/stream').'?'.$params;
                $q['download_url'] = url('/api/download').'?'.$params;
                unset($q['url']);

                return $q;
            }

            if (($q['source_type'] ?? '') === 'terabox_hls') {
                $baseParams = array_filter([
                    'url' => $validated['url'],
                    'fs_id' => $q['fs_id'] ?? null,
                    'dir' => $result['dir'] !== '/' ? $result['dir'] : null,
                    'pwd' => $pwd,
                    'quality' => $q['hls_quality'] ?? '720',
                    'api_key' => $apiKey,
                ], static fn (mixed $v): bool => $v !== null && $v !== '');
                $q['stream_url'] = url('/api/hls').'?'.http_build_query($baseParams);
                $q['download_url'] = url('/api/hls').'?'.http_build_query([...$baseParams, 'download' => '1']);
                unset($q['url']);

                return $q;
            }

            $isDedicatedHls = in_array($q['source_type'] ?? '', ['xhamster_hls', 'xnxx_hls', 'hls_playlist'], true)
                && (in_array($result['platform'], ['xhamster', 'xnxx'], true) || in_array($q['source_type'] ?? '', ['xhamster_hls', 'xnxx_hls'], true));
            $isPlatformM3u8 = in_array($result['platform'], ['xhamster', 'xnxx'], true) && strtolower((string) ($q['format'] ?? '')) === 'm3u8';
            if (($isDedicatedHls || $isPlatformM3u8) && ! empty($q['url'])) {
                $isXnxx = $result['platform'] === 'xnxx' || ($q['source_type'] ?? '') === 'xnxx_hls';
                $tokPrefix = $isXnxx ? 'terabox:xnxx:tok:' : 'terabox:xh:tok:';
                $routeBase = $isXnxx ? '/api/xnxx' : '/api/xhamster';
                $hlsId = Str::random(24);
                Cache::put($tokPrefix.$hlsId, [
                    'url' => (string) $q['url'],
                    'is_hls' => true,
                    'filename' => "{$safeBase}_{$q['quality']}.{$q['format']}",
                    'mime_type' => 'application/vnd.apple.mpegurl',
                    'referer' => $result['url'],
                    'user_agent' => $q['user_agent'] ?? null,
                    'user_id' => $userId,
                    'platform' => $isXnxx ? 'xnxx' : 'xhamster',
                    'platform_label' => $isXnxx ? 'XNXX' : 'xHamster',
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($q['quality'] ?? '720p'),
                    'format' => 'm3u8',
                    'size_formatted' => $q['size_formatted'] ?? null,
                ], 3600);
                $hlsSig = hash_hmac('sha256', $hlsId, (string) config('app.key'));
                $hlsParams = http_build_query(array_filter(['token' => "{$hlsId}.{$hlsSig}", 'api_key' => $apiKey]));
                $q['hls_url'] = url("{$routeBase}/hls").'?'.$hlsParams;
                $q['stream_url'] = $q['hls_url'];
                $q['download_url'] = url("{$routeBase}/download").'?'.$hlsParams;
                unset($q['url']);

                return $q;
            }

            if (! empty($q['url'])) {
                $token = $this->mintMediaToken([
                    'url' => (string) $q['url'],
                    'is_hls' => $this->isHlsMediaPayload($q),
                    'filename' => "{$safeBase}_{$q['quality']}.{$q['format']}",
                    'mime_type' => (string) ($q['mime_type'] ?? 'video/mp4'),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'video',
                    'itag' => $q['itag'] ?? null,
                    'user_agent' => $q['user_agent'] ?? $streamUserAgent,
                    'force_relay' => $forceRelay,
                    'user_id' => $userId,
                    'platform' => $result['platform'],
                    'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($q['quality'] ?? 'original'),
                    'format' => (string) ($q['format'] ?? 'mp4'),
                    'size_formatted' => $q['size_formatted'] ?? null,
                    'size_bytes' => isset($q['size_bytes']) ? (int) $q['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $q['stream_url'] = url('/api/media/stream').'?'.$params;
                $q['download_url'] = url('/api/media/download').'?'.$params;
                $q = $this->applyAdaptiveMuxMetadata(
                    $q,
                    $result,
                    $bestMuxAudio,
                    $safeBase,
                    $apiKey,
                    $userId,
                    (string) $result['url'],
                    $streamUserAgent,
                    $forceRelay,
                    $this->ffmpeg,
                );
                unset($q['url']);
            }

            return $q;
        }, $result['video_qualities']);

        $primarySourceDownloadUrl = null;
        $primaryAudioSourceUrl = null;
        foreach ($result['video_qualities'] as $vq) {
            if (! empty($vq['download_url']) && ($vq['source_type'] ?? '') !== 'terabox_hls') {
                $primarySourceDownloadUrl ??= (string) $vq['download_url'];
                if (! empty($vq['has_audio']) && $primaryAudioSourceUrl === null) {
                    $primaryAudioSourceUrl = (string) $vq['download_url'];
                }
            }
        }
        $primaryAudioSourceUrl ??= $primarySourceDownloadUrl;
        $primaryFsId = '';
        if ($result['platform'] === 'terabox') {
            foreach ($result['files'] as $tbFile) {
                if (empty($tbFile['is_dir']) && ! empty($tbFile['fs_id'])) {
                    $primaryFsId = (string) $tbFile['fs_id'];
                    break;
                }
            }
        }

        $result['audio_formats'] = array_map(function (array $a) use ($apiKey, $safeBase, $result, $userId, $primaryAudioSourceUrl, $primaryFsId, $validated, $pwd, $forceRelay, $streamUserAgent): array {
            if (! empty($a['url']) && empty($a['requires_ffmpeg'])) {
                $token = $this->mintMediaToken([
                    'url' => (string) $a['url'],
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mp4'),
                    'referer' => $result['url'],
                    'source_url' => (string) ($result['url'] ?? $validated['url']),
                    'media_kind' => 'audio',
                    'itag' => $a['itag'] ?? null,
                    'user_agent' => $a['user_agent'] ?? $streamUserAgent,
                    'force_relay' => $forceRelay,
                    'user_id' => $userId,
                    'platform' => $result['platform'],
                    'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'm4a'),
                    'size_formatted' => $a['size_formatted'] ?? null,
                    'size_bytes' => isset($a['size_bytes']) ? (int) $a['size_bytes'] : null,
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/media/download').'?'.$params;
                $a['available'] = true;
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'server' && ! empty($a['url'])) {
                $token = $this->mintMediaToken([
                    'url' => (string) $a['url'],
                    'terabox_url' => $result['platform'] === 'terabox' ? $validated['url'] : null,
                    'fs_id' => $primaryFsId !== '' ? $primaryFsId : null,
                    'dir' => $result['dir'] !== '/' ? $result['dir'] : null,
                    'pwd' => $pwd,
                    'target_format' => (string) ($a['format'] ?? 'mp3'),
                    'bitrate' => (string) ($a['bitrate'] ?? '192kbps'),
                    'filename' => "{$safeBase}_{$a['bitrate']}.{$a['format']}",
                    'mime_type' => (string) ($a['mime_type'] ?? 'audio/mpeg'),
                    'referer' => $result['url'],
                    'user_id' => $userId,
                    'platform' => $result['platform'],
                    'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
                    'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                    'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                    'quality' => (string) ($a['bitrate'] ?? 'audio'),
                    'format' => (string) ($a['format'] ?? 'mp3'),
                ]);
                $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
                $a['download_url'] = url('/api/media/transcode').'?'.$params;
            } elseif (! empty($a['requires_ffmpeg']) && ! empty($a['available']) && ($a['transcode_mode'] ?? '') === 'browser_wasm' && $primaryAudioSourceUrl !== null) {
                $a['download_url'] = null;
                $a['source_download_url'] = $primaryAudioSourceUrl;
                $a['target_format'] = (string) ($a['format'] ?? 'mp3');
                $a['filename'] = "{$safeBase}_{$a['bitrate']}.{$a['format']}";
            } else {
                $a['download_url'] = null;
            }
            unset($a['url']);

            return $a;
        }, $result['audio_formats']);

        if (! empty($result['video_containers']) && is_array($result['video_containers'])) {
            $result['video_containers'] = array_map(function (array $c) use ($apiKey, $safeBase, $result, $userId, $primarySourceDownloadUrl, $primaryFsId, $validated, $pwd): array {
                if (empty($c['native']) && ! empty($c['available']) && ($c['transcode_mode'] ?? '') === 'server' && ! empty($c['url'])) {
                    $token = $this->mintMediaToken([
                        'url' => (string) $c['url'],
                        'terabox_url' => $result['platform'] === 'terabox' ? $validated['url'] : null,
                        'fs_id' => $primaryFsId !== '' ? $primaryFsId : null,
                        'dir' => $result['dir'] !== '/' ? $result['dir'] : null,
                        'pwd' => $pwd,
                        'target_format' => (string) ($c['format'] ?? 'mkv'),
                        'bitrate' => null,
                        'filename' => "{$safeBase}.{$c['format']}",
                        'mime_type' => $this->ffmpeg->mimeForFormat((string) ($c['format'] ?? 'mkv')),
                        'referer' => $result['url'],
                        'user_id' => $userId,
                        'platform' => $result['platform'],
                        'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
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
            platformLabel: (string) ($result['platform_label'] ?? ucfirst((string) $result['platform'])),
            poster: $result['metadata']['thumbnail'] ?? null,
        );

        MediaActivity::recordSafe([
            'user_id' => $userId,
            'platform' => $result['platform'],
            'platform_label' => $result['platform_label'] ?? ucfirst((string) $result['platform']),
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

    public function history(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'history' => MediaActivity::buildDashboardSummary($request->user()?->id),
        ]);
    }

    public function recordActivity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:32'],
            'platform_label' => ['nullable', 'string', 'max:64'],
            'action_type' => ['required', 'in:played,downloaded'],
            'title' => ['required', 'string', 'max:255'],
            'source_url' => ['required', 'string', 'max:1024'],
            'thumbnail' => ['nullable', 'string', 'max:1024'],
            'quality' => ['nullable', 'string', 'max:40'],
            'format' => ['nullable', 'string', 'max:24'],
            'size_formatted' => ['nullable', 'string', 'max:40'],
            'duration_formatted' => ['nullable', 'string', 'max:32'],
        ]);

        $userId = $request->user()?->id;

        MediaActivity::recordSafe([
            ...$validated,
            'user_id' => $userId,
        ]);

        return response()->json([
            'success' => true,
            'history' => MediaActivity::buildDashboardSummary($userId),
        ]);
    }

    public function stream(Request $request): Response
    {
        return $this->proxyMedia($request, asAttachment: $request->boolean('download'));
    }

    public function download(Request $request): Response
    {
        return $this->proxyMedia($request, asAttachment: true);
    }

    public function transcode(Request $request): Response
    {
        $token = $request->query('token');
        if (! is_string($token) || ! str_contains($token, '.')) {
            return response()->json(['success' => false, 'error' => 'Invalid transcode token.'], 403);
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false, 'error' => 'Invalid transcode token signature.'], 403);
        }

        $payload = Cache::get(self::MEDIA_TOKEN_PREFIX.$id);
        if (! is_array($payload) || (empty($payload['url']) && empty($payload['terabox_url']))) {
            return response()->json(['success' => false, 'error' => 'Media token expired. Re-resolve the link.'], 403);
        }

        $sourceUrl = (string) ($payload['url'] ?? '');
        $headers = [
            'User-Agent' => (string) ($payload['user_agent'] ?? config('terabox.user_agent')),
            'Referer' => (string) ($payload['referer'] ?? 'https://www.google.com/'),
            'Accept' => '*/*',
        ];

        if (! empty($payload['terabox_url'])) {
            try {
                $resolved = $this->terabox->resolveFileForDownload((string) $payload['terabox_url'], [
                    'fs_id' => $payload['fs_id'] ?? null,
                    'dir' => $payload['dir'] ?? null,
                    'pwd' => $payload['pwd'] ?? null,
                ], fresh: false);
                $sourceUrl = (string) ($resolved['direct_url'] ?? $resolved['dlink'] ?? $sourceUrl);
                $headers = (array) ($resolved['stream_headers'] ?? $headers);
            } catch (TeraboxException $e) {
                return response()->json([
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'error' => $e->getMessage(),
                ], $e->statusCode);
            }
        }

        if (! empty($payload['referer'])) {
            MediaActivity::recordSafe([
                'user_id' => $request->user()?->id ?? ($payload['user_id'] ?? null),
                'platform' => $payload['platform'] ?? 'terabox',
                'platform_label' => $payload['platform_label'] ?? 'Media',
                'action_type' => MediaActivity::ACTION_DOWNLOADED,
                'title' => $payload['title'] ?? $payload['filename'] ?? 'Media',
                'source_url' => (string) $payload['referer'],
                'thumbnail' => $payload['thumbnail'] ?? null,
                'quality' => $payload['quality'] ?? 'original',
                'format' => $payload['format'] ?? 'mp3',
                'size_formatted' => 'Server FFmpeg',
            ]);
        }

        try {
            $clip = $this->ffmpeg->normalizeClipRange($request->query('start'), $request->query('end'));
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
            ], $e->statusCode);
        }

        try {
            if (! empty($payload['mux_mode']) && ! empty($payload['audio_url'])) {
                return $this->ffmpeg->streamMuxResponse(
                    videoUrl: $sourceUrl,
                    audioUrl: (string) $payload['audio_url'],
                    filename: (string) ($payload['filename'] ?? 'video_hd.mp4'),
                    headers: $headers,
                    copyAudio: ! empty($payload['copy_audio']),
                    startSec: $clip['start'],
                    endSec: $clip['end'],
                );
            }

            return $this->ffmpeg->streamTranscodeResponse(
                sourceUrl: $sourceUrl,
                filename: (string) ($payload['filename'] ?? 'converted.mp3'),
                targetFormat: (string) ($payload['target_format'] ?? 'mp3'),
                headers: $headers,
                bitrate: isset($payload['bitrate']) ? (string) $payload['bitrate'] : null,
                startSec: $clip['start'],
                endSec: $clip['end'],
            );
        } catch (TeraboxException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'error' => $e->getMessage(),
            ], $e->statusCode);
        }
    }

    private function proxyMedia(Request $request, bool $asAttachment): Response
    {
        return $this->proxySignedMediaToken(
            request: $request,
            cachePrefix: self::MEDIA_TOKEN_PREFIX,
            streamProxy: $this->streamProxy,
            asAttachment: $asAttachment,
            defaultReferer: 'https://www.google.com/',
            ffmpeg: $this->ffmpeg,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mintMediaToken(array $payload): string
    {
        $id = Str::random(24);
        Cache::put(self::MEDIA_TOKEN_PREFIX.$id, $payload, 3600);

        $sig = hash_hmac('sha256', $id, (string) config('app.key'));

        return "{$id}.{$sig}";
    }

    private function resolveApiKey(Request $request): ?string
    {
        $key = $request->header('X-API-Key')
            ?: $request->bearerToken()
            ?: $request->query('api_key')
            ?: $request->query('key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
