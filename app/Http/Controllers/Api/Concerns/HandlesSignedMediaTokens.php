<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api\Concerns;

use App\Exceptions\TeraboxException;
use App\Models\MediaActivity;
use App\Services\FfmpegService;
use App\Services\MediaExtractorService;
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
     * across ALL platforms (TeraBox, YouTube, xHamster, XNXX, Facebook, Instagram, X/Twitter).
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
            onExpired: $this->buildStreamExpiryRefresher($payload, $defaultReferer),
            contentLength: isset($payload['size_bytes']) ? (int) $payload['size_bytes'] : null,
            forceRelay: ! empty($payload['force_relay']),
        );
    }

    /**
     * Build a lazy callback for StreamProxyService that refreshes expired upstream
     * CDN URLs (e.g. YouTube ~6h signed URL expiry, Facebook/Instagram/X/xHamster/XNXX
     * expiring tokens) on HTTP 403/404/410 while preserving Range offsets and IP-lock relay.
     *
     * @param  array<string, mixed>  $payload
     * @return (callable(): array{url: string, headers: array<string, string>, force_relay: bool})|null
     */
    protected function buildStreamExpiryRefresher(array $payload, string $defaultReferer): ?callable
    {
        $platform = strtolower(trim((string) ($payload['platform'] ?? '')));
        if (! in_array($platform, ['youtube', 'facebook', 'instagram', 'twitter', 'xhamster', 'xnxx'], true)) {
            return null;
        }

        $sourceUrl = trim((string) ($payload['source_url'] ?? ''));
        if ($sourceUrl === '') {
            $fallbackRef = trim((string) ($payload['referer'] ?? ''));
            $path = (string) (parse_url($fallbackRef, PHP_URL_PATH) ?: '');
            // Only fall back to referer when it looks like a real media page URL (not bare "/")
            if ($fallbackRef !== '' && strlen($path) > 3) {
                $sourceUrl = $fallbackRef;
            }
        }
        if ($sourceUrl === '' || ! str_starts_with(strtolower($sourceUrl), 'http')) {
            return null;
        }

        return function () use ($platform, $sourceUrl, $payload, $defaultReferer): array {
            $fresh = app(MediaExtractorService::class)->resolve($sourceUrl, [
                'platform' => $platform,
                'bypass_cache' => true,
            ]);
            $picked = $this->matchRefreshedStreamEntry($fresh, $payload, $defaultReferer);
            if ($picked === null) {
                throw new TeraboxException('Unable to refresh expired media URL for the requested quality.', 502, null, 'stream_refresh_failed');
            }

            return $picked;
        };
    }

    /**
     * Match the refreshed upstream URL, headers, and relay flag for an expired signed token.
     *
     * @param  array<string, mixed>  $freshResult
     * @param  array<string, mixed>  $payload
     * @return array{url: string, headers: array<string, string>, force_relay: bool}|null
     */
    protected function matchRefreshedStreamEntry(array $freshResult, array $payload, string $defaultReferer): ?array
    {
        $targetItag = isset($payload['itag']) && $payload['itag'] !== '' ? (string) $payload['itag'] : null;
        $targetQuality = strtolower(trim((string) ($payload['quality'] ?? '')));
        $targetFormat = strtolower(trim((string) ($payload['format'] ?? '')));
        $targetKind = strtolower(trim((string) ($payload['media_kind'] ?? '')));
        $mimeType = strtolower((string) ($payload['mime_type'] ?? ''));
        $isAudio = $targetKind === 'audio' || str_starts_with($mimeType, 'audio/');

        $pools = $isAudio
            ? [(array) ($freshResult['audio_formats'] ?? []), (array) ($freshResult['video_qualities'] ?? []), (array) ($freshResult['files'] ?? [])]
            : [(array) ($freshResult['video_qualities'] ?? []), (array) ($freshResult['files'] ?? []), (array) ($freshResult['audio_formats'] ?? [])];

        $chosen = null;
        foreach ($pools as $pool) {
            $candidates = array_values(array_filter(
                $pool,
                static fn (mixed $item): bool => is_array($item)
                    && empty($item['requires_ffmpeg'])
                    && (! empty($item['url']) || ! empty($item['direct_url']))
            ));
            if ($candidates === []) {
                continue;
            }

            if ($targetItag !== null) {
                foreach ($candidates as $c) {
                    if ((string) ($c['itag'] ?? '') === $targetItag) {
                        $chosen = $c;
                        break 2;
                    }
                }
            }

            if ($targetQuality !== '' && $targetFormat !== '') {
                foreach ($candidates as $c) {
                    $q = strtolower(trim((string) ($c['quality'] ?? $c['bitrate'] ?? '')));
                    $f = strtolower(trim((string) ($c['format'] ?? $c['extension'] ?? '')));
                    if ($q === $targetQuality && $f === $targetFormat) {
                        $chosen = $c;
                        break 2;
                    }
                }
            }

            if ($targetQuality !== '') {
                foreach ($candidates as $c) {
                    $q = strtolower(trim((string) ($c['quality'] ?? $c['bitrate'] ?? '')));
                    if ($q === $targetQuality) {
                        $chosen = $c;
                        break 2;
                    }
                }
            }

            $chosen ??= $candidates[0];
        }

        if ($chosen === null) {
            return null;
        }

        $freshUrl = (string) ($chosen['url'] ?? $chosen['direct_url'] ?? '');
        if ($freshUrl === '') {
            return null;
        }

        $platform = strtolower((string) ($freshResult['platform'] ?? $payload['platform'] ?? ''));
        $strategy = (string) ($freshResult['strategy'] ?? '');
        $forceRelay = ($platform === 'youtube')
            ? str_ends_with($strategy, '_relay')
            : (! empty($chosen['force_relay']) || ! empty($payload['force_relay']));
        $defaultUa = ($platform === 'youtube' && str_contains($strategy, 'innertube_ios'))
            ? 'com.google.ios.youtube/20.10.4 (iPhone16,2; U; CPU iOS 18_3_2 like Mac OS X;)'
            : (string) config('terabox.user_agent');
        $ua = (string) ($chosen['user_agent'] ?? $payload['user_agent'] ?? $defaultUa);

        return [
            'url' => $freshUrl,
            'headers' => [
                'User-Agent' => $ua,
                'Referer' => (string) ($payload['referer'] ?? $defaultReferer),
                'Accept' => '*/*',
            ],
            'force_relay' => $forceRelay,
        ];
    }

    /**
     * Select the best native audio track from a resolved media payload for adaptive HD/4K muxing.
     * Prefers AAC/M4A/MP4 tracks so FFmpeg can use lossless `-c:a copy` instead of re-encoding.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>|null
     */
    private function pickBestMuxAudio(array $result): ?array
    {
        $candidates = array_filter(
            (array) ($result['audio_formats'] ?? []),
            static fn (mixed $a): bool => is_array($a) && empty($a['requires_ffmpeg']) && ! empty($a['url'])
        );
        if ($candidates === []) {
            return null;
        }

        usort($candidates, static function (array $a, array $b): int {
            $aCopy = in_array(strtolower((string) ($a['format'] ?? '')), ['m4a', 'mp4', 'aac'], true) ? 1 : 0;
            $bCopy = in_array(strtolower((string) ($b['format'] ?? '')), ['m4a', 'mp4', 'aac'], true) ? 1 : 0;
            if ($aCopy !== $bCopy) {
                return $bCopy <=> $aCopy;
            }
            $aBit = (int) preg_replace('/\D+/', '', (string) ($a['bitrate_kbps'] ?? $a['bitrate'] ?? '0'));
            $bBit = (int) preg_replace('/\D+/', '', (string) ($b['bitrate_kbps'] ?? $b['bitrate'] ?? '0'));

            return $bBit <=> $aBit;
        });

        return $candidates[0] ?? null;
    }

    /**
     * Attach server-FFmpeg live mux (or browser WASM dual-track mux metadata) to video-only
     * adaptive qualities (YouTube 1080p/2K/4K/8K, Facebook DASH, yt-dlp video-only).
     *
     * @param  array<string, mixed>  $q
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>|null  $bestAudio
     * @return array<string, mixed>
     */
    private function applyAdaptiveMuxMetadata(
        array $q,
        array $result,
        ?array $bestAudio,
        string $safeBase,
        ?string $apiKey,
        ?int $userId,
        string $referer,
        ?string $streamUserAgent,
        bool $forceRelay,
        ?FfmpegService $ffmpeg = null,
    ): array {
        if (($q['has_audio'] ?? true) !== false || $bestAudio === null || empty($q['url']) || $this->isHlsMediaPayload($q)) {
            return $q;
        }

        $ff = $ffmpeg ?? app(FfmpegService::class);
        $copyAudio = in_array(strtolower((string) ($bestAudio['format'] ?? '')), ['m4a', 'mp4', 'aac'], true);
        $qualityTag = (string) ($q['quality'] ?? 'hd');
        $cleanLabel = trim((string) preg_replace('/\s*\(video\s*only\)/i', '', (string) ($q['label'] ?? strtoupper($qualityTag))));

        if ($ff->isServerReady()) {
            $token = $this->mintSignedMediaToken('terabox:media:tok:', [
                'mux_mode' => true,
                'url' => (string) $q['url'],
                'audio_url' => (string) $bestAudio['url'],
                'copy_audio' => $copyAudio,
                'filename' => "{$safeBase}_{$qualityTag}.mp4",
                'mime_type' => 'video/mp4',
                'referer' => $referer,
                'user_agent' => $q['user_agent'] ?? $streamUserAgent,
                'force_relay' => $forceRelay,
                'user_id' => $userId,
                'platform' => (string) ($result['platform'] ?? 'media'),
                'platform_label' => (string) ($result['platform_label'] ?? 'Media'),
                'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                'thumbnail' => $result['metadata']['thumbnail'] ?? null,
                'quality' => $qualityTag,
                'format' => 'mp4',
            ]);
            $params = http_build_query(array_filter(['token' => $token, 'api_key' => $apiKey]));
            $muxUrl = url('/api/media/transcode').'?'.$params;
            $q['raw_video_download_url'] = $q['download_url'] ?? null;
            $q['mux_download_url'] = $muxUrl;
            $q['download_url'] = $muxUrl;
            $q['has_audio'] = true;
            $q['muxed_audio'] = true;
            $q['mux_mode'] = 'server';
            $q['label'] = "{$cleanLabel} (HD+Audio)";
        } elseif ($ff->isBrowserWasmReady()) {
            $audioToken = $this->mintSignedMediaToken('terabox:media:tok:', [
                'url' => (string) $bestAudio['url'],
                'filename' => "{$safeBase}_audio.".($bestAudio['format'] ?? 'm4a'),
                'mime_type' => (string) ($bestAudio['mime_type'] ?? 'audio/mp4'),
                'referer' => $referer,
                'user_agent' => $bestAudio['user_agent'] ?? $streamUserAgent,
                'force_relay' => $forceRelay,
                'user_id' => $userId,
                'platform' => (string) ($result['platform'] ?? 'media'),
                'platform_label' => (string) ($result['platform_label'] ?? 'Media'),
                'title' => (string) ($result['metadata']['title'] ?? $safeBase),
                'quality' => (string) ($bestAudio['bitrate'] ?? 'audio'),
                'format' => (string) ($bestAudio['format'] ?? 'm4a'),
            ]);
            $aParams = http_build_query(array_filter(['token' => $audioToken, 'api_key' => $apiKey]));
            $q['mux_mode'] = 'browser_wasm';
            $q['mux_audio_url'] = url('/api/media/download').'?'.$aParams;
            $q['mux_audio_format'] = (string) ($bestAudio['format'] ?? 'm4a');
            $q['muxed_audio'] = true;
            $q['label'] = "{$cleanLabel} (WASM Mux)";
        }

        return $q;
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
