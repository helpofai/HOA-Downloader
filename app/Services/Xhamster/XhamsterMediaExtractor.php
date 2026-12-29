<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xhamster;

use App\Exceptions\TeraboxException;
use App\Services\FfmpegService;
use App\Services\YtDlp\YtDlpService;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class XhamsterMediaExtractor
{
    private const SEGMENT_CACHE_PREFIX = 'terabox:xh:seg:';

    public function __construct(
        private ?XhamsterUrlParser $parser = null,
        private ?XhamsterHtmlParser $htmlParser = null,
        private ?XhamsterHttpClient $httpClient = null,
    ) {
        $this->parser ??= new XhamsterUrlParser;
        $this->htmlParser ??= new XhamsterHtmlParser;
        $this->httpClient ??= new XhamsterHttpClient($this->htmlParser);
    }

    /**
     * Extract video streams (MP4 qualities + adaptive HLS variants) and metadata using a
     * hybrid multi-strategy pipeline: window.initials JSON -> xplayer JSON -> /embed -> mirrors.
     *
     * @return array{
     *     content_type: string,
     *     video_id: ?string,
     *     canonical_url: string,
     *     strategy: string,
     *     title: string,
     *     author: string,
     *     description: ?string,
     *     thumbnail: ?string,
     *     duration_seconds: ?int,
     *     duration_formatted: ?string,
     *     views: ?int,
     *     hls_master_url: ?string,
     *     video_qualities: list<array<string, mixed>>,
     *     native_audio: list<array<string, mixed>>
     * }
     */
    public function extract(string $url): array
    {
        $parsed = $this->parser->parse($url);

        // Optional primary mode: try self-hosted yt-dlp first when configured as "always"
        $ytDlp = app(YtDlpService::class);
        if ($ytDlp->getMode() === 'always' && $ytDlp->isAvailableFor('xhamster')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'xhamster');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        $strategy = 'xhamster_initials_json';
        $lastStatus = 0;
        $lastError = null;
        $lastSoftBlock = null;

        $primaryFetch = $this->httpClient->safeFetchPage($parsed['canonical_url']);
        $resp = $primaryFetch['response'];
        $lastStatus = $primaryFetch['status'];
        $lastError = $primaryFetch['error'];
        $primaryStatus = $primaryFetch['status'];
        $usedRelay = (bool) ($primaryFetch['via_relay'] ?? false);
        $sawLegalBlock = $primaryStatus === 451;
        $html = ($resp !== null && $resp->successful()) ? $resp->body() : '';
        $extracted = $html !== '' ? $this->htmlParser->parseHtmlPayload($html, $parsed) : $this->htmlParser->emptyPayload($parsed);

        if ($extracted['video_qualities'] === []) {
            $lastSoftBlock = $this->httpClient->logPageDiagnostic('primary', $parsed['canonical_url'], $primaryFetch, $html);
        }

        // Strategy 1b: If a relay returned HTTP 451/403/503/530 or stripped streams (common on UK/CF edges), try direct fetch once
        if ($extracted['video_qualities'] === [] && $usedRelay) {
            $directFetch = $this->httpClient->safeFetchPage($parsed['canonical_url'], null, true);
            $directResp = $directFetch['response'];
            if ($directResp !== null && $directResp->successful()) {
                $directHtml = $directResp->body();
                $directParsed = $this->htmlParser->parseHtmlPayload($directHtml, $parsed);
                if ($directParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $directParsed);
                    $html = $directHtml;
                    $strategy = 'xhamster_direct_fallback';
                } else {
                    $lastSoftBlock = $this->httpClient->logPageDiagnostic('primary_direct', $parsed['canonical_url'], $directFetch, $directHtml) ?? $lastSoftBlock;
                }
            } elseif ($directFetch['status'] === 451) {
                $sawLegalBlock = true;
            }
        }

        // Strategy 2: Embed player page fallback (/embed/<id>)
        if ($extracted['video_qualities'] === [] && $parsed['embed_url'] !== null && (bool) config('terabox.xhamster.enable_embed_fallback', true)) {
            $embedFetch = $this->httpClient->safeFetchPage($parsed['embed_url'], $parsed['canonical_url']);
            $embedResp = $embedFetch['response'];
            if ($embedResp !== null && $embedResp->successful()) {
                $embedHtml = $embedResp->body();
                $embedParsed = $this->htmlParser->parseHtmlPayload($embedHtml, $parsed);
                if ($embedParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $embedParsed);
                    $strategy = 'xhamster_embed_fallback';
                } else {
                    $lastSoftBlock = $this->httpClient->logPageDiagnostic('embed', $parsed['embed_url'], $embedFetch, $embedHtml) ?? $lastSoftBlock;
                }
            } elseif ($embedFetch['status'] > 0 || $embedFetch['error'] !== null) {
                $lastStatus = $embedFetch['status'] ?: $lastStatus;
                $lastError = $embedFetch['error'] ?? $lastError;
                $this->httpClient->logPageDiagnostic('embed', $parsed['embed_url'], $embedFetch, '');
            }
        }

        // Strategy 3: Mirror failover across configured mirrors (safely ignoring blocked/timed-out origins)
        if ($extracted['video_qualities'] === [] && (bool) config('terabox.xhamster.enable_mirror_fallback', true)) {
            foreach ($parsed['mirror_urls'] as $mirrorUrl) {
                $mirrorFetch = $this->httpClient->safeFetchPage($mirrorUrl, $mirrorUrl);
                $mirrorResp = $mirrorFetch['response'];
                if ($mirrorResp === null || ! $mirrorResp->successful()) {
                    if ($mirrorFetch['status'] === 451) {
                        $sawLegalBlock = true;
                    }
                    // Preserve meaningful primary status (e.g. 451/403/410) over dead-mirror 530/503
                    if ($lastStatus === 0 || ($mirrorFetch['status'] > 0 && ! in_array($lastStatus, [403, 410, 429, 451], true))) {
                        $lastStatus = $mirrorFetch['status'];
                    }
                    $lastError = $mirrorFetch['error'] ?? $lastError;
                    $this->httpClient->logPageDiagnostic('mirror', $mirrorUrl, $mirrorFetch, '');

                    continue;
                }
                $mirrorHtml = $mirrorResp->body();
                $mirrorParsed = $this->htmlParser->parseHtmlPayload($mirrorHtml, $parsed);
                if ($mirrorParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $mirrorParsed);
                    $extracted['canonical_url'] = $mirrorUrl;
                    $strategy = 'xhamster_mirror_fallback';
                    break;
                }
                $lastSoftBlock = $this->httpClient->logPageDiagnostic('mirror', $mirrorUrl, $mirrorFetch, $mirrorHtml) ?? $lastSoftBlock;
            }
        }

        // Strategy 4: Mirror /embed/<id> fallback (often bypasses 18+ watch-page interstitials)
        if ($extracted['video_qualities'] === [] && ! empty($parsed['id']) && (bool) config('terabox.xhamster.enable_embed_fallback', true)) {
            $mirrorEmbedHosts = ['https://xhamster.com', 'https://xhamster19.com', 'https://xhamster42.com'];
            foreach ($mirrorEmbedHosts as $embedOrigin) {
                $mirrorEmbedUrl = "{$embedOrigin}/embed/{$parsed['id']}";
                if ($mirrorEmbedUrl === ($parsed['embed_url'] ?? null)) {
                    continue;
                }
                $mEmbedFetch = $this->httpClient->safeFetchPage($mirrorEmbedUrl, "{$embedOrigin}/");
                $mEmbedResp = $mEmbedFetch['response'];
                if ($mEmbedResp === null || ! $mEmbedResp->successful()) {
                    continue;
                }
                $mEmbedHtml = $mEmbedResp->body();
                $mEmbedParsed = $this->htmlParser->parseHtmlPayload($mEmbedHtml, $parsed);
                if ($mEmbedParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $mEmbedParsed);
                    $strategy = 'xhamster_mirror_embed_fallback';
                    break;
                }
                $lastSoftBlock = $this->httpClient->logPageDiagnostic('mirror_embed', $mirrorEmbedUrl, $mEmbedFetch, $mEmbedHtml) ?? $lastSoftBlock;
            }
        }

        if ($extracted['video_qualities'] === [] && $ytDlp->getMode() === 'fallback' && $ytDlp->isAvailableFor('xhamster')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'xhamster');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        if ($html === '' && $extracted['video_qualities'] === []) {
            if ($sawLegalBlock || $lastStatus === 451) {
                throw new TeraboxException(
                    'xHamster blocked this IP by region/law (HTTP 451 — e.g. UK Online Safety Act). Enable Proxy & Relay Pool with a non-restricted region (US, DE, NL, or SG).',
                    502,
                    null,
                    'upstream_geo_blocked'
                );
            }
            if ($lastError !== null) {
                throw new TeraboxException("Unable to reach xHamster upstream ({$lastError}). Try enabling an HTTP proxy or switching mirror.", 502, null, 'upstream_unavailable');
            }
            if ($lastStatus > 0) {
                throw new TeraboxException("Unable to fetch xHamster page (HTTP {$lastStatus}).", 502, null, 'upstream_unavailable');
            }
        }

        if ($extracted['video_qualities'] === [] && $lastSoftBlock !== null) {
            throw new TeraboxException(
                "xHamster blocked this request ({$lastSoftBlock}). Enable Cloudflare Worker relay, set an HTTP proxy, or add a valid xHamster cookie in Admin.",
                502,
                null,
                'upstream_blocked'
            );
        }

        // Hybrid HLS master playlist expansion if adaptive M3U8 is exposed
        if ((bool) config('terabox.xhamster.enable_hls', true) && ! empty($extracted['hls_master_url'])) {
            $hlsVariants = $this->expandHlsMaster(
                (string) $extracted['hls_master_url'],
                $extracted['canonical_url'],
                isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null,
            );
            if ($hlsVariants !== []) {
                $extracted['video_qualities'] = array_values(array_filter(
                    $extracted['video_qualities'],
                    static fn (array $q): bool => ($q['quality'] ?? '') !== 'hls_auto'
                ));
                $extracted['video_qualities'] = $this->htmlParser->mergeUniqueQualities($extracted['video_qualities'], $hlsVariants);
                if ($strategy === 'xhamster_initials_json') {
                    $strategy = 'xhamster_hybrid_mp4_hls';
                }
            }
        }

        $extracted['video_qualities'] = $this->htmlParser->sortQualities($extracted['video_qualities']);
        $extracted['strategy'] = $strategy;

        return $extracted;
    }

    /**
     * Fetch an upstream HLS playlist (resolving master -> variant when requested) and
     * rewrite every media segment & key URI into HMAC-signed local proxy URLs.
     */
    public function fetchAndRewriteHlsPlaylist(
        string $m3u8Url,
        string $referer,
        string $segmentBaseUrl,
        ?string $apiKey = null,
    ): string {
        $fetch = $this->httpClient->safeFetchPage($m3u8Url, $referer);
        $resp = $fetch['response'];
        if ($resp === null || ! $resp->successful()) {
            $detail = $fetch['error'] ?? ('HTTP '.$fetch['status']);
            throw new TeraboxException("Unable to fetch xHamster HLS playlist ({$detail}).", 502, null, 'upstream_unavailable');
        }

        $body = $resp->body();
        $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];

        // If upstream returned a master playlist, resolve the highest bandwidth variant first
        if (str_contains($body, '#EXT-X-STREAM-INF')) {
            $variants = $this->htmlParser->parseMasterVariants($body, $m3u8Url);
            if ($variants !== []) {
                $targetUrl = (string) $variants[0]['url'];
                $variantFetch = $this->httpClient->safeFetchPage($targetUrl, $referer);
                $variantResp = $variantFetch['response'];
                if ($variantResp !== null && $variantResp->successful()) {
                    $m3u8Url = $targetUrl;
                    $body = $variantResp->body();
                    $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
                }
            }
        }

        $headers = [
            'User-Agent' => $this->httpClient->pickUserAgent(),
            'Referer' => $referer,
            'Accept' => '*/*',
        ];
        $cookie = config('terabox.xhamster.cookie');
        if (is_string($cookie) && trim($cookie) !== '') {
            $headers['Cookie'] = trim($cookie);
        }

        $rewritten = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $rewritten[] = $line;

                continue;
            }

            if (str_starts_with($trimmed, '#')) {
                if (preg_match('/URI="([^"]+)"/i', $trimmed, $m)) {
                    $abs = $this->htmlParser->resolveRelativeUrl($m[1], $m3u8Url);
                    $signed = $this->signSegmentUrl($abs, $headers, $segmentBaseUrl, $apiKey);
                    $rewritten[] = str_replace($m[1], $signed, $line);
                } else {
                    $rewritten[] = $line;
                }

                continue;
            }

            $abs = $this->htmlParser->resolveRelativeUrl($trimmed, $m3u8Url);
            $rewritten[] = $this->signSegmentUrl($abs, $headers, $segmentBaseUrl, $apiKey);
        }

        return implode("\n", $rewritten);
    }

    /**
     * Resolve an HMAC-signed segment token back to its upstream segment/key URL & headers.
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
     * Resolve an HLS master/variant playlist into ordered segment URLs and estimated total bytes.
     *
     * @return array{playlist_url: string, init_url: ?string, segments: list<string>, estimated_bytes: ?int}
     */
    public function resolveHlsSegments(string $m3u8Url, string $referer): array
    {
        $fetch = $this->httpClient->safeFetchPage($m3u8Url, $referer);
        $resp = $fetch['response'];
        if ($resp === null || ! $resp->successful()) {
            $detail = $fetch['error'] ?? ('HTTP '.$fetch['status']);
            throw new TeraboxException("Unable to fetch xHamster HLS playlist ({$detail}).", 502, null, 'upstream_unavailable');
        }

        $body = $resp->body();
        if (str_contains($body, '#EXT-X-STREAM-INF')) {
            $variants = $this->htmlParser->parseMasterVariants($body, $m3u8Url);
            if ($variants !== []) {
                $m3u8Url = (string) $variants[0]['url'];
                $varFetch = $this->httpClient->safeFetchPage($m3u8Url, $referer);
                $varResp = $varFetch['response'];
                if ($varResp === null || ! $varResp->successful()) {
                    $detail = $varFetch['error'] ?? ('HTTP '.$varFetch['status']);
                    throw new TeraboxException("Unable to fetch xHamster HLS variant ({$detail}).", 502, null, 'upstream_unavailable');
                }
                $body = $varResp->body();
            }
        }

        $initUrl = null;
        if (preg_match('/#EXT-X-MAP:[^\r\n]*URI="([^"]+)"/i', $body, $mapMatch)) {
            $initUrl = $this->htmlParser->resolveRelativeUrl($mapMatch[1], $m3u8Url);
        }

        $segments = [];
        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $segments[] = $this->htmlParser->resolveRelativeUrl($trimmed, $m3u8Url);
        }

        if ($segments === []) {
            throw new TeraboxException('HLS playlist contains zero playable video segments.', 502, null, 'upstream_unavailable');
        }

        $estimatedBytes = $this->estimateHlsTotalBytes($segments, $m3u8Url, $referer);

        return [
            'playlist_url' => $m3u8Url,
            'init_url' => $initUrl,
            'segments' => $segments,
            'estimated_bytes' => $estimatedBytes,
        ];
    }

    /**
     * Download & assemble all HLS video segments into a full video stream (MP4 when Server FFmpeg is
     * available, or full concatenated MPEG-TS stream when FFmpeg is absent on shared hosting).
     */
    public function streamHlsVideoResponse(
        string $m3u8Url,
        string $referer,
        string $filename,
        bool $asAttachment = true,
        bool $headOnly = false,
        ?FfmpegService $ffmpeg = null,
        ?string $userAgent = null,
        ?string $platform = null,
    ): StreamedResponse {
        $baseName = pathinfo(str_replace(['"', "\r", "\n", '\\', '/'], '_', $filename), PATHINFO_FILENAME) ?: 'video';
        $disposition = $asAttachment ? 'attachment' : 'inline';
        $effectiveUa = (is_string($userAgent) && trim($userAgent) !== '')
            ? trim($userAgent)
            : $this->httpClient->pickUserAgent();
        $isXhamster = $platform === null || strtolower($platform) === 'xhamster';
        $xhCookie = $isXhamster ? config('terabox.xhamster.cookie') : null;
        $cookieHeader = (is_string($xhCookie) && trim($xhCookie) !== '') ? trim($xhCookie) : null;

        // Live-stream FFmpeg HLS->MP4 straight to stdout (`pipe:1`) — instant first byte,
        // zero /tmp buffering, no 120s synchronous timeout, works cleanly for 5h+ videos.
        $binary = (! $headOnly && $ffmpeg !== null && $ffmpeg->isServerReady())
            ? $ffmpeg->resolveBinaryPath()
            : null;

        if ($binary !== null && is_file($binary)) {
            $headerLines = "Referer: {$referer}\r\n";
            if ($cookieHeader !== null) {
                $headerLines .= "Cookie: {$cookieHeader}\r\n";
            }

            $cmd = [
                $binary, '-y', '-hide_banner', '-loglevel', 'error',
                '-user_agent', $effectiveUa,
                '-headers', $headerLines,
                '-reconnect', '1',
                '-reconnect_streamed', '1',
                '-reconnect_delay_max', '5',
                '-i', $m3u8Url,
                '-c', 'copy',
                '-bsf:a', 'aac_adtstoasc',
                '-movflags', 'frag_keyframe+empty_moov+default_base_moof',
                '-f', 'mp4',
                'pipe:1',
            ];

            $proxy = config('terabox.http_proxy');
            if (is_string($proxy) && trim($proxy) !== '') {
                array_splice($cmd, 4, 0, ['-http_proxy', trim($proxy)]);
            }

            return new StreamedResponse(function () use ($cmd, $m3u8Url, $referer, $effectiveUa, $cookieHeader): void {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(0);
                }
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }

                $proc = @proc_open(
                    $cmd,
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                    $pipes
                );

                $emittedBytes = 0;
                if (is_resource($proc)) {
                    fclose($pipes[0]);
                    stream_set_blocking($pipes[2], false);
                    try {
                        while (! feof($pipes[1])) {
                            if (function_exists('connection_aborted') && connection_aborted()) {
                                break;
                            }
                            $chunk = fread($pipes[1], 65536);
                            if ($chunk === false) {
                                break;
                            }
                            if ($chunk !== '') {
                                $emittedBytes += strlen($chunk);
                                echo $chunk;
                                if (function_exists('flush')) {
                                    flush();
                                }
                            }
                        }
                    } finally {
                        $status = @proc_get_status($proc);
                        if (is_array($status) && ! empty($status['running'])) {
                            @proc_terminate($proc);
                        }
                        fclose($pipes[1]);
                        fclose($pipes[2]);
                        @proc_close($proc);
                    }
                }

                // Seamless fallback if FFmpeg could not emit any bytes (e.g. unusual codec or host restriction)
                if ($emittedBytes === 0 && ! (function_exists('connection_aborted') && connection_aborted())) {
                    $resolved = $this->resolveHlsSegments($m3u8Url, $referer);
                    $this->pipeSegmentsWithCurl($resolved['init_url'], $resolved['segments'], $referer, static function (string $chunk): void {
                        echo $chunk;
                        if (function_exists('flush')) {
                            flush();
                        }
                    }, $effectiveUa, $cookieHeader);
                }
            }, 200, [
                'Content-Type' => 'video/mp4',
                'Accept-Ranges' => 'none',
                'X-HOA-Resumable' => '0',
                'X-HOA-Stream-Mode' => 'live-hls-mux',
                'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode',
                'Content-Disposition' => "{$disposition}; filename=\"{$baseName}.mp4\"",
                'Cache-Control' => 'private, no-store',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        // Pure-PHP Keep-Alive Segment Streaming (full video TS stream; browser WASM remuxes to MP4)
        $resolved = $this->resolveHlsSegments($m3u8Url, $referer);
        $segments = $resolved['segments'];
        $initUrl = $resolved['init_url'];
        $estimatedBytes = $resolved['estimated_bytes'];
        $headers = [
            'Content-Type' => 'video/mp2t',
            'Accept-Ranges' => 'none',
            'X-HOA-Resumable' => '0',
            'X-HOA-Stream-Mode' => 'live-hls-mux',
            'Content-Disposition' => "{$disposition}; filename=\"{$baseName}.ts\"",
            'X-Accel-Buffering' => 'no',
            'Cache-Control' => 'private, no-store',
            'X-HLS-Segment-Count' => (string) count($segments),
            'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HLS-Segment-Count, X-HOA-Resumable, X-HOA-Stream-Mode',
        ];
        if ($estimatedBytes !== null && $estimatedBytes > 0) {
            $headers['X-Total-Bytes'] = (string) $estimatedBytes;
        }

        return new StreamedResponse(function () use ($initUrl, $segments, $referer, $headOnly, $effectiveUa, $cookieHeader): void {
            if ($headOnly) {
                return;
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }

            $this->pipeSegmentsWithCurl($initUrl, $segments, $referer, static function (string $chunk): void {
                echo $chunk;
                if (function_exists('flush')) {
                    flush();
                }
            }, $effectiveUa, $cookieHeader);
        }, 200, $headers);
    }

    /**
     * Estimate total HLS download size accurately by pooling parallel HEAD checks across all
     * segments (when <= 30) or 16 evenly-spaced segments across the timeline (intro..middle..end).
     *
     * @param  list<string>  $segments
     */
    private function estimateHlsTotalBytes(array $segments, string $playlistUrl, string $referer): ?int
    {
        $totalSegments = count($segments);
        if ($totalSegments === 0) {
            return null;
        }

        $cacheKey = 'terabox:xh:hls_bytes:'.sha1($playlistUrl);
        $cached = Cache::get($cacheKey);
        if (is_int($cached) && $cached > 0) {
            return $cached;
        }

        $sampleUrls = [];
        if ($totalSegments <= 30) {
            $sampleUrls = $segments;
        } else {
            $sampleCount = 16;
            for ($i = 0; $i < $sampleCount; $i++) {
                $idx = (int) round($i * ($totalSegments - 1) / ($sampleCount - 1));
                $sampleUrls[] = $segments[$idx];
            }
            $sampleUrls = array_values(array_unique($sampleUrls));
        }

        $verify = config('terabox.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;
        $options = [
            'verify' => $verify,
            'connect_timeout' => max(2, min(8, (int) config('terabox.connect_timeout', 5))),
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }
        $headers = [
            'User-Agent' => $this->httpClient->pickUserAgent(),
            'Referer' => $referer,
            'Accept' => '*/*',
        ];
        $xhCookie = config('terabox.xhamster.cookie');
        if (is_string($xhCookie) && trim($xhCookie) !== '') {
            $headers['Cookie'] = trim($xhCookie);
        }

        try {
            $responses = Http::pool(static fn (Pool $pool): array => array_map(
                static fn (string $u) => $pool->withOptions($options)->withHeaders($headers)->timeout(6)->head($u),
                $sampleUrls
            ));

            $sumBytes = 0;
            $validCount = 0;
            foreach ($responses as $r) {
                if ($r instanceof Response && $r->successful()) {
                    $len = (int) ($r->header('Content-Length') ?: 0);
                    if ($len > 0) {
                        $sumBytes += $len;
                        $validCount++;
                    }
                }
            }

            if ($validCount > 0) {
                $estimate = $totalSegments <= 30 && $validCount === $totalSegments
                    ? $sumBytes
                    : (int) round(($sumBytes / $validCount) * $totalSegments);
                Cache::put($cacheKey, $estimate, 300);

                return $estimate;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Stream all HLS segments in sequence reusing one persistent cURL handle (TCP/TLS keep-alive).
     *
     * @param  list<string>  $segments
     * @param  callable(string): void  $sink
     */
    private function pipeSegmentsWithCurl(?string $initUrl, array $segments, string $referer, callable $sink, ?string $userAgent = null, ?string $cookieHeader = null): void
    {
        $queue = $segments;
        if ($initUrl !== null && $initUrl !== '') {
            array_unshift($queue, $initUrl);
        }

        $verifySsl = (bool) config('terabox.verify_ssl', true);
        $caPath = CaBundle::getSystemCaRootBundlePath();
        $reqHeaders = [
            'User-Agent: '.(($userAgent !== null && trim($userAgent) !== '') ? trim($userAgent) : $this->httpClient->pickUserAgent()),
            'Referer: '.$referer,
            'Accept: */*',
            'Connection: keep-alive',
        ];
        if ($cookieHeader !== null && trim($cookieHeader) !== '') {
            $reqHeaders[] = 'Cookie: '.trim($cookieHeader);
        }

        $ch = curl_init();
        if ($ch === false) {
            return;
        }

        $curlOpts = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_HTTPHEADER => $reqHeaders,
            CURLOPT_CONNECTTIMEOUT => max(3, min(15, (int) config('terabox.connect_timeout', 5))),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_WRITEFUNCTION => static function (mixed $curl, string $chunk) use ($sink): int {
                $sink($chunk);

                return strlen($chunk);
            },
        ];
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_WHATEVER')) {
            $curlOpts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_WHATEVER;
        } elseif (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
            $curlOpts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        if ($verifySsl && is_file($caPath)) {
            $curlOpts[CURLOPT_CAINFO] = $caPath;
        }
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $curlOpts[CURLOPT_PROXY] = trim($proxy);
        }
        curl_setopt_array($ch, $curlOpts);

        try {
            foreach ($queue as $segUrl) {
                if (function_exists('connection_aborted') && connection_aborted()) {
                    break;
                }
                curl_setopt($ch, CURLOPT_URL, $segUrl);
                curl_exec($ch);
            }
        } finally {
            curl_close($ch);
        }
    }

    /**
     * Fetch & parse a master HLS M3U8 into discrete resolution variants.
     *
     * @return list<array<string, mixed>>
     */
    private function expandHlsMaster(string $masterUrl, string $referer, ?int $durationSeconds = null): array
    {
        try {
            $resp = $this->httpClient->browserHttp($referer)->get($masterUrl);
            if (! $resp->successful()) {
                return [];
            }
            $body = $resp->body();
        } catch (\Throwable) {
            return [];
        }

        return $this->htmlParser->parseMasterVariants($body, $masterUrl, $durationSeconds);
    }

    private function signSegmentUrl(string $upstreamUrl, array $headers, string $segmentBaseUrl, ?string $apiKey): string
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
        ]);

        return $segmentBaseUrl.'?'.http_build_query($params);
    }
}
