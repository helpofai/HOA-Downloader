<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api\Concerns;

use App\Exceptions\TeraboxException;
use App\Models\MediaActivity;
use App\Services\FfmpegService;
use App\Services\StreamProxyService;
use App\Services\Xhamster\XhamsterMediaExtractor;
use App\Services\Xnxx\XnxxMediaExtractor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

trait HandlesSignedMediaTokens
{
    /**
     * Detects whether a resolved media entry or signed token points to an HLS (.m3u8) playlist
     * across ALL platforms (TeraBox, YouTube, xHamster, Facebook, Instagram, TikTok, X/Twitter).
     *
     * @param  array<string, mixed>  $entry
     */
    private function isHlsMediaPayload(array $entry): bool
    {
        if (! empty($entry['is_hls'])) {
            return true;
        }
        $sourceType = strtolower((string) ($entry['source_type'] ?? ''));
        if (in_array($sourceType, ['xhamster_hls', 'xnxx_hls', 'hls_playlist', 'terabox_hls'], true)) {
            return true;
        }
        if (strtolower((string) ($entry['format'] ?? '')) === 'm3u8') {
            return true;
        }
        if (str_contains(strtolower((string) ($entry['mime_type'] ?? '')), 'mpegurl')) {
            return true;
        }
        $url = (string) ($entry['url'] ?? $entry['direct_url'] ?? '');

        return $url !== '' && (bool) preg_match('/\.m3u8(?:$|\?|#)/i', $url);
    }

    private function mintSignedMediaToken(string $cachePrefix, array $payload): string
    {
        $id = Str::random(24);
        Cache::put($cachePrefix.$id, $payload, 3600);

        $sig = hash_hmac('sha256', $id, (string) config('app.key'));

        return "{$id}.{$sig}";
    }

    private function proxySignedMediaToken(
        Request $request,
        string $cachePrefix,
        StreamProxyService $streamProxy,
        bool $asAttachment,
        string $defaultReferer = 'https://www.google.com/',
        ?FfmpegService $ffmpeg = null,
    ): Response {
        $token = $request->query('token');
        if (! is_string($token) || ! str_contains($token, '.')) {
            return response()->json(['success' => false, 'error' => 'Invalid media token.'], 403);
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false, 'error' => 'Invalid media token signature.'], 403);
        }

        $payload = Cache::get($cachePrefix.$id);
        if (! is_array($payload) || empty($payload['url'])) {
            return response()->json(['success' => false, 'error' => 'Media token expired. Re-resolve the link.'], 403);
        }

        if (! $request->isMethod('HEAD') && ! empty($payload['referer'])) {
            MediaActivity::recordSafe([
                'user_id' => $request->user()?->id ?? ($payload['user_id'] ?? null),
                'platform' => $payload['platform'] ?? 'terabox',
                'platform_label' => $payload['platform_label'] ?? 'Media',
                'action_type' => $asAttachment ? MediaActivity::ACTION_DOWNLOADED : MediaActivity::ACTION_PLAYED,
                'title' => $payload['title'] ?? $payload['filename'] ?? 'Media',
                'source_url' => (string) $payload['referer'],
                'thumbnail' => $payload['thumbnail'] ?? null,
                'quality' => $payload['quality'] ?? 'original',
                'format' => $payload['format'] ?? 'mp4',
                'size_formatted' => $payload['size_formatted'] ?? null,
            ]);
        }

        // Cross-platform guard: never pipe a raw ~15 KB .m3u8 playlist as a downloaded video file
        if ($asAttachment && $this->isHlsMediaPayload($payload)) {
            try {
                if (strtolower((string) ($payload['platform'] ?? '')) === 'xnxx') {
                    return app(XnxxMediaExtractor::class)->streamHlsVideoResponse(
                        m3u8Url: (string) $payload['url'],
                        referer: (string) ($payload['referer'] ?? $defaultReferer),
                        filename: (string) ($payload['filename'] ?? 'xnxx_video.mp4'),
                        asAttachment: true,
                        headOnly: $request->isMethod('HEAD'),
                        ffmpeg: $ffmpeg ?? app(FfmpegService::class),
                        userAgent: isset($payload['user_agent']) ? (string) $payload['user_agent'] : null,
                    );
                }

                return app(XhamsterMediaExtractor::class)->streamHlsVideoResponse(
                    m3u8Url: (string) $payload['url'],
                    referer: (string) ($payload['referer'] ?? $defaultReferer),
                    filename: (string) ($payload['filename'] ?? 'video.mp4'),
                    asAttachment: true,
                    headOnly: $request->isMethod('HEAD'),
                    ffmpeg: $ffmpeg ?? app(FfmpegService::class),
                    userAgent: isset($payload['user_agent']) ? (string) $payload['user_agent'] : null,
                    platform: isset($payload['platform']) ? (string) $payload['platform'] : null,
                );
            } catch (TeraboxException $e) {
                return response()->json([
                    'success' => false,
                    'error_code' => $e->errorCode,
                    'error' => $e->getMessage(),
                ], $e->statusCode);
            }
        }

        return $streamProxy->createStreamResponse(
            sourceUrl: (string) $payload['url'],
            filename: (string) ($payload['filename'] ?? 'media.mp4'),
            mimeType: (string) ($payload['mime_type'] ?? 'video/mp4'),
            headers: [
                'User-Agent' => (string) ($payload['user_agent'] ?? config('terabox.user_agent')),
                'Referer' => (string) ($payload['referer'] ?? $defaultReferer),
                'Accept' => '*/*',
            ],
            rangeHeader: $request->header('Range'),
            asAttachment: $asAttachment,
            headOnly: $request->isMethod('HEAD'),
            contentLength: isset($payload['size_bytes']) ? (int) $payload['size_bytes'] : null,
            forceRelay: ! empty($payload['force_relay']),
        );
    }

    private function extractRequestApiKey(Request $request): ?string
    {
        $key = $request->header('X-API-Key')
            ?: $request->bearerToken()
            ?: $request->query('api_key')
            ?: $request->query('key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
