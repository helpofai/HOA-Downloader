<?php

namespace App\Services\Xhamster;

use App\Exceptions\TeraboxException;
use App\Services\FfmpegService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class XhamsterMediaExtractor
{
    private const SEGMENT_CACHE_PREFIX = 'terabox:xh:seg:';

    public function __construct(
        private ?XhamsterUrlParser $parser = null,
    ) {
        $this->parser ??= new XhamsterUrlParser;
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
        $strategy = 'xhamster_initials_json';
        $lastStatus = 0;
        $lastError = null;
        $lastSoftBlock = null;

        $primaryFetch = $this->safeFetchPage($parsed['canonical_url']);
        $resp = $primaryFetch['response'];
        $lastStatus = $primaryFetch['status'];
        $lastError = $primaryFetch['error'];
        $html = ($resp !== null && $resp->successful()) ? $resp->body() : '';
        $extracted = $html !== '' ? $this->parseHtmlPayload($html, $parsed) : $this->emptyPayload($parsed);

        if ($extracted['video_qualities'] === []) {
            $lastSoftBlock = $this->logPageDiagnostic('primary', $parsed['canonical_url'], $primaryFetch, $html);
        }

        // Strategy 2: Embed player page fallback (/embed/<id>)
        if ($extracted['video_qualities'] === [] && $parsed['embed_url'] !== null && (bool) config('terabox.xhamster.enable_embed_fallback', true)) {
            $embedFetch = $this->safeFetchPage($parsed['embed_url'], $parsed['canonical_url']);
            $embedResp = $embedFetch['response'];
            if ($embedResp !== null && $embedResp->successful()) {
                $embedHtml = $embedResp->body();
                $embedParsed = $this->parseHtmlPayload($embedHtml, $parsed);
                if ($embedParsed['video_qualities'] !== []) {
                    $extracted = $this->mergePayloads($extracted, $embedParsed);
                    $strategy = 'xhamster_embed_fallback';
                } else {
                    $lastSoftBlock = $this->logPageDiagnostic('embed', $parsed['embed_url'], $embedFetch, $embedHtml) ?? $lastSoftBlock;
                }
            } elseif ($embedFetch['status'] > 0 || $embedFetch['error'] !== null) {
                $lastStatus = $embedFetch['status'] ?: $lastStatus;
                $lastError = $embedFetch['error'] ?? $lastError;
                $this->logPageDiagnostic('embed', $parsed['embed_url'], $embedFetch, '');
            }
        }

        // Strategy 3: Mirror failover across configured mirrors (safely ignoring blocked/timed-out origins)
        if ($extracted['video_qualities'] === [] && (bool) config('terabox.xhamster.enable_mirror_fallback', true)) {
            foreach ($parsed['mirror_urls'] as $mirrorUrl) {
                $mirrorFetch = $this->safeFetchPage($mirrorUrl, $mirrorUrl);
                $mirrorResp = $mirrorFetch['response'];
                if ($mirrorResp === null || ! $mirrorResp->successful()) {
                    $lastStatus = $mirrorFetch['status'] ?: $lastStatus;
                    $lastError = $mirrorFetch['error'] ?? $lastError;
                    $this->logPageDiagnostic('mirror', $mirrorUrl, $mirrorFetch, '');

                    continue;
                }
                $mirrorHtml = $mirrorResp->body();
                $mirrorParsed = $this->parseHtmlPayload($mirrorHtml, $parsed);
                if ($mirrorParsed['video_qualities'] !== []) {
                    $extracted = $this->mergePayloads($extracted, $mirrorParsed);
                    $extracted['canonical_url'] = $mirrorUrl;
                    $strategy = 'xhamster_mirror_fallback';
                    break;
                }
                $lastSoftBlock = $this->logPageDiagnostic('mirror', $mirrorUrl, $mirrorFetch, $mirrorHtml) ?? $lastSoftBlock;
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
                $mEmbedFetch = $this->safeFetchPage($mirrorEmbedUrl, "{$embedOrigin}/");
                $mEmbedResp = $mEmbedFetch['response'];
                if ($mEmbedResp === null || ! $mEmbedResp->successful()) {
                    continue;
                }
                $mEmbedHtml = $mEmbedResp->body();
                $mEmbedParsed = $this->parseHtmlPayload($mEmbedHtml, $parsed);
                if ($mEmbedParsed['video_qualities'] !== []) {
                    $extracted = $this->mergePayloads($extracted, $mEmbedParsed);
                    $strategy = 'xhamster_mirror_embed_fallback';
                    break;
                }
                $lastSoftBlock = $this->logPageDiagnostic('mirror_embed', $mirrorEmbedUrl, $mEmbedFetch, $mEmbedHtml) ?? $lastSoftBlock;
            }
        }

        if ($html === '' && $extracted['video_qualities'] === []) {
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
            $hlsVariants = $this->expandHlsMaster((string) $extracted['hls_master_url'], $extracted['canonical_url']);
            if ($hlsVariants !== []) {
                $extracted['video_qualities'] = array_values(array_filter(
                    $extracted['video_qualities'],
                    static fn (array $q): bool => ($q['quality'] ?? '') !== 'hls_auto'
                ));
                $extracted['video_qualities'] = $this->mergeUniqueQualities($extracted['video_qualities'], $hlsVariants);
                if ($strategy === 'xhamster_initials_json') {
                    $strategy = 'xhamster_hybrid_mp4_hls';
                }
            }
        }

        $extracted['video_qualities'] = $this->sortQualities($extracted['video_qualities']);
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
        $fetch = $this->safeFetchPage($m3u8Url, $referer);
        $resp = $fetch['response'];
        if ($resp === null || ! $resp->successful()) {
            $detail = $fetch['error'] ?? ('HTTP '.$fetch['status']);
            throw new TeraboxException("Unable to fetch xHamster HLS playlist ({$detail}).", 502, null, 'upstream_unavailable');
        }

        $body = $resp->body();
        $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];

        // If upstream returned a master playlist, resolve the highest bandwidth variant first
        if (str_contains($body, '#EXT-X-STREAM-INF')) {
            $variants = $this->parseMasterVariants($body, $m3u8Url);
            if ($variants !== []) {
                $targetUrl = (string) $variants[0]['url'];
                $variantFetch = $this->safeFetchPage($targetUrl, $referer);
                $variantResp = $variantFetch['response'];
                if ($variantResp !== null && $variantResp->successful()) {
                    $m3u8Url = $targetUrl;
                    $body = $variantResp->body();
                    $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
                }
            }
        }

        $headers = [
            'User-Agent' => $this->pickUserAgent(),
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
                    $abs = $this->resolveRelativeUrl($m[1], $m3u8Url);
                    $signed = $this->signSegmentUrl($abs, $headers, $segmentBaseUrl, $apiKey);
                    $rewritten[] = str_replace($m[1], $signed, $line);
                } else {
                    $rewritten[] = $line;
                }

                continue;
            }

            $abs = $this->resolveRelativeUrl($trimmed, $m3u8Url);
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
        $fetch = $this->safeFetchPage($m3u8Url, $referer);
        $resp = $fetch['response'];
        if ($resp === null || ! $resp->successful()) {
            $detail = $fetch['error'] ?? ('HTTP '.$fetch['status']);
            throw new TeraboxException("Unable to fetch xHamster HLS playlist ({$detail}).", 502, null, 'upstream_unavailable');
        }

        $body = $resp->body();
        if (str_contains($body, '#EXT-X-STREAM-INF')) {
            $variants = $this->parseMasterVariants($body, $m3u8Url);
            if ($variants !== []) {
                $m3u8Url = (string) $variants[0]['url'];
                $varFetch = $this->safeFetchPage($m3u8Url, $referer);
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
            $initUrl = $this->resolveRelativeUrl($mapMatch[1], $m3u8Url);
        }

        $segments = [];
        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $segments[] = $this->resolveRelativeUrl($trimmed, $m3u8Url);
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
            'force_ip_resolve' => 'v4',
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }
        $headers = [
            'User-Agent' => $this->pickUserAgent(),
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
    ): StreamedResponse {
        $resolved = $this->resolveHlsSegments($m3u8Url, $referer);
        $segments = $resolved['segments'];
        $initUrl = $resolved['init_url'];
        $estimatedBytes = $resolved['estimated_bytes'];
        $baseName = pathinfo(str_replace(['"', "\r", "\n", '\\', '/'], '_', $filename), PATHINFO_FILENAME) ?: 'xhamster_video';

        // Server FFmpeg mode: download all segments cleanly to temp TS and losslessly mux into a faststart MP4
        if (! $headOnly && $ffmpeg !== null && $ffmpeg->isServerReady()) {
            $binary = $ffmpeg->resolveBinaryPath();
            $tempTs = tempnam(sys_get_temp_dir(), 'hoa_xh_ts_');
            $tempMp4Base = tempnam(sys_get_temp_dir(), 'hoa_xh_mp4_');
            if ($binary !== null && $tempTs !== false && $tempMp4Base !== false) {
                @unlink($tempMp4Base);
                $tempMp4 = "{$tempMp4Base}.mp4";
                try {
                    $fh = fopen($tempTs, 'wb');
                    if ($fh === false) {
                        throw new TeraboxException('Unable to write temporary segment buffer.', 500);
                    }
                    $this->pipeSegmentsWithCurl($initUrl, $segments, $referer, static function (string $chunk) use ($fh): void {
                        fwrite($fh, $chunk);
                    });
                    fclose($fh);

                    $cmd = [
                        $binary, '-y', '-hide_banner', '-loglevel', 'error',
                        '-i', $tempTs,
                        '-c', 'copy',
                        '-bsf:a', 'aac_adtstoasc',
                        '-movflags', '+faststart',
                        $tempMp4,
                    ];
                    $proc = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                    if (is_resource($proc)) {
                        fclose($pipes[0]);
                        stream_get_contents($pipes[1]);
                        fclose($pipes[1]);
                        stream_get_contents($pipes[2]);
                        fclose($pipes[2]);
                        $code = proc_close($proc);
                        if ($code === 0 && is_file($tempMp4) && filesize($tempMp4) > 0) {
                            $size = (int) filesize($tempMp4);
                            @unlink($tempTs);
                            $disposition = $asAttachment ? 'attachment' : 'inline';

                            return new StreamedResponse(function () use ($tempMp4): void {
                                try {
                                    $out = fopen($tempMp4, 'rb');
                                    if ($out !== false) {
                                        while (! feof($out)) {
                                            echo fread($out, 65536);
                                            if (function_exists('flush')) {
                                                flush();
                                            }
                                        }
                                        fclose($out);
                                    }
                                } finally {
                                    @unlink($tempMp4);
                                }
                            }, 200, [
                                'Content-Type' => 'video/mp4',
                                'Content-Length' => (string) $size,
                                'X-Total-Bytes' => (string) $size,
                                'Access-Control-Expose-Headers' => 'Content-Length, X-Total-Bytes',
                                'Content-Disposition' => "{$disposition}; filename=\"{$baseName}.mp4\"",
                                'Cache-Control' => 'private, no-store',
                                'X-Accel-Buffering' => 'no',
                            ]);
                        }
                    }
                    @unlink($tempTs);
                    @unlink($tempMp4);
                } catch (\Throwable) {
                    @unlink($tempTs);
                    @unlink($tempMp4);
                }
            }
        }

        // Pure-PHP Keep-Alive Segment Streaming (full video TS stream; browser WASM remuxes to MP4)
        $disposition = $asAttachment ? 'attachment' : 'inline';
        $headers = [
            'Content-Type' => 'video/mp2t',
            'Content-Disposition' => "{$disposition}; filename=\"{$baseName}.ts\"",
            'X-Accel-Buffering' => 'no',
            'Cache-Control' => 'private, no-store',
            'X-HLS-Segment-Count' => (string) count($segments),
        ];
        if ($estimatedBytes !== null && $estimatedBytes > 0) {
            $headers['X-Total-Bytes'] = (string) $estimatedBytes;
            $headers['Access-Control-Expose-Headers'] = 'Content-Length, X-Total-Bytes, X-HLS-Segment-Count';
        }

        return new StreamedResponse(function () use ($initUrl, $segments, $referer, $headOnly): void {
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
            });
        }, 200, $headers);
    }

    /**
     * Stream all HLS segments in sequence reusing one persistent cURL handle (TCP/TLS keep-alive).
     *
     * @param  list<string>  $segments
     * @param  callable(string): void  $sink
     */
    private function pipeSegmentsWithCurl(?string $initUrl, array $segments, string $referer, callable $sink): void
    {
        $queue = $segments;
        if ($initUrl !== null && $initUrl !== '') {
            array_unshift($queue, $initUrl);
        }

        $verifySsl = (bool) config('terabox.verify_ssl', true);
        $caPath = CaBundle::getSystemCaRootBundlePath();
        $reqHeaders = [
            'User-Agent: '.$this->pickUserAgent(),
            'Referer: '.$referer,
            'Accept: */*',
            'Connection: keep-alive',
        ];
        $xhCookie = config('terabox.xhamster.cookie');
        if (is_string($xhCookie) && trim($xhCookie) !== '') {
            $reqHeaders[] = 'Cookie: '.trim($xhCookie);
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
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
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
     * Parse xHamster HTML (`window.initials`, `xplayerSettings`, meta tags, video sources).
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function parseHtmlPayload(string $html, array $parsed): array
    {
        $initials = $this->extractJsonVariable($html, 'window.initials') ?? [];
        $standaloneXplayer = $this->extractJsonVariable($html, 'xplayerSettings') ?? [];

        $videoModel = is_array($initials['videoModel'] ?? null) ? $initials['videoModel'] : [];
        $xplayer = is_array($initials['xplayerSettings'] ?? null)
            ? $initials['xplayerSettings']
            : $standaloneXplayer;

        $title = (string) ($videoModel['title']
            ?? $this->extractMetaTag($html, 'og:title')
            ?? $this->extractHtmlTitle($html)
            ?? 'xHamster Video');
        $title = trim(preg_replace('/\s*[-|]\s*xHamster(?:\.\w+)?\s*$/i', '', html_entity_decode($title, ENT_QUOTES | ENT_HTML5)) ?? 'xHamster Video');
        if ($title === '') {
            $title = 'xHamster Video';
        }

        $thumb = $videoModel['thumbURL']
            ?? $videoModel['thumb']
            ?? $initials['thumbURL']
            ?? $this->extractMetaTag($html, 'og:image')
            ?? $this->extractJsonStringField($html, ['thumbURL', 'poster'], true);

        $author = (string) ($videoModel['author']['name']
            ?? $videoModel['authorName']
            ?? $this->extractAuthor($html)
            ?? 'xHamster');

        $durationSec = isset($videoModel['duration']) && is_numeric($videoModel['duration'])
            ? (int) round((float) $videoModel['duration'])
            : null;
        if ($durationSec === null && preg_match('/"duration"\s*:\s*(\d+)/', $html, $dm)) {
            $durationSec = (int) $dm[1];
        }

        $views = isset($videoModel['views']) && is_numeric($videoModel['views'])
            ? (int) $videoModel['views']
            : null;

        $description = $this->extractMetaTag($html, 'og:description')
            ?? (is_string($videoModel['description'] ?? null) ? trim($videoModel['description']) : null);

        $videoId = $parsed['id']
            ?? (isset($videoModel['idHashSlug']) ? (string) $videoModel['idHashSlug'] : null)
            ?? (isset($videoModel['id']) ? (string) $videoModel['id'] : null);

        $videoQualities = [];
        $seenUrls = [];
        $hlsMasterUrl = null;

        $addQuality = static function (array $item) use (&$videoQualities, &$seenUrls): void {
            $u = trim((string) ($item['url'] ?? ''));
            if ($u === '' || ! str_starts_with($u, 'http') || isset($seenUrls[$u])) {
                return;
            }
            $seenUrls[$u] = true;
            $videoQualities[] = $item;
        };

        // 1. Extract structured MP4 & HLS sources from videoModel / xplayerSettings / standalone xplayer
        $sourcesCandidates = [
            $videoModel['sources'] ?? null,
            $xplayer['sources'] ?? null,
            $standaloneXplayer['sources'] ?? null,
            $initials['sources'] ?? null,
        ];

        foreach ($sourcesCandidates as $sources) {
            if (! is_array($sources)) {
                continue;
            }

            if (! empty($sources['mp4']) && is_array($sources['mp4'])) {
                foreach ($sources['mp4'] as $qKey => $entry) {
                    $qUrl = is_array($entry) ? ($entry['url'] ?? $entry['src'] ?? $entry['fallback'] ?? null) : $entry;
                    if (! is_string($qUrl) || ! str_starts_with($qUrl, 'http')) {
                        continue;
                    }
                    $label = is_array($entry) && ! empty($entry['label'])
                        ? (string) $entry['label']
                        : (is_array($entry) && ! empty($entry['quality']) ? (string) $entry['quality'] : (string) $qKey);
                    $height = $this->parseHeight($label, $qUrl);
                    $qTag = $height > 0 ? "{$height}p" : (is_string($qKey) && ! is_numeric($qKey) ? $qKey : 'mp4');
                    $addQuality([
                        'quality' => $qTag,
                        'label' => strtoupper($qTag).' MP4',
                        'format' => 'mp4',
                        'mime_type' => 'video/mp4',
                        'height' => $height ?: 720,
                        'size_bytes' => null,
                        'size_formatted' => 'Direct MP4',
                        'has_audio' => true,
                        'source_type' => 'direct_url',
                        'url' => $qUrl,
                    ]);
                }
            }

            // Modern xplayerSettings.sources.standard.h264 / mp4 list format
            if (! empty($sources['standard']) && is_array($sources['standard'])) {
                foreach (['h264', 'mp4', 'av1', 'vp9'] as $codecKey) {
                    if (empty($sources['standard'][$codecKey]) || ! is_array($sources['standard'][$codecKey])) {
                        continue;
                    }
                    foreach ($sources['standard'][$codecKey] as $entry) {
                        if (! is_array($entry)) {
                            continue;
                        }
                        $qUrl = $entry['url'] ?? $entry['src'] ?? $entry['fallback'] ?? null;
                        if (! is_string($qUrl) || ! str_starts_with($qUrl, 'http')) {
                            continue;
                        }
                        $label = (string) ($entry['quality'] ?? $entry['label'] ?? '');
                        $height = $this->parseHeight($label, $qUrl);
                        $qTag = $height > 0 ? "{$height}p" : ($label !== '' ? strtolower($label) : 'mp4');
                        if (str_contains(strtolower($qUrl), '.m3u8')) {
                            $hlsMasterUrl ??= $qUrl;
                        } else {
                            $addQuality([
                                'quality' => $qTag,
                                'label' => strtoupper($qTag).' MP4',
                                'format' => 'mp4',
                                'mime_type' => 'video/mp4',
                                'height' => $height ?: 720,
                                'size_bytes' => null,
                                'size_formatted' => 'Direct MP4',
                                'has_audio' => true,
                                'source_type' => 'direct_url',
                                'url' => $qUrl,
                            ]);
                        }
                    }
                }
            }

            $hlsSection = $sources['hls'] ?? null;
            if (is_string($hlsSection) && str_starts_with($hlsSection, 'http')) {
                $hlsMasterUrl ??= $hlsSection;
            } elseif (is_array($hlsSection)) {
                foreach ($hlsSection as $hk => $candidate) {
                    if (is_array($candidate)) {
                        $candidate = $candidate['url'] ?? $candidate['fallback'] ?? $candidate['src'] ?? $candidate['link'] ?? null;
                    }
                    if (is_string($candidate) && (str_starts_with($candidate, 'http') || str_starts_with($candidate, '//'))) {
                        $hlsMasterUrl ??= str_starts_with($candidate, '//') ? 'https:'.$candidate : $candidate;
                        break;
                    }
                }
            }
        }

        // 1b. Handle xplayerSettings.sources.download or direct top-level xplayer.video/fallback URLs
        foreach ([$xplayer, $standaloneXplayer] as $xp) {
            if (! is_array($xp) || ! isset($xp['sources']['download']) || ! is_array($xp['sources']['download'])) {
                continue;
            }
            foreach ($xp['sources']['download'] as $dlKey => $dlEntry) {
                $dlUrl = is_array($dlEntry) ? ($dlEntry['link'] ?? $dlEntry['url'] ?? $dlEntry['src'] ?? null) : $dlEntry;
                if (! is_string($dlUrl) || ! str_starts_with($dlUrl, 'http')) {
                    continue;
                }
                $height = $this->parseHeight((string) $dlKey, $dlUrl);
                $qTag = $height > 0 ? "{$height}p" : (is_string($dlKey) && ! is_numeric($dlKey) ? strtolower($dlKey) : 'mp4');
                $addQuality([
                    'quality' => $qTag,
                    'label' => strtoupper($qTag).' MP4',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => $height ?: 720,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $dlUrl,
                ]);
            }
        }

        // 2. Fallback inline regex patterns for MP4 / HLS URLs across minified scripts
        if ($videoQualities === []) {
            if (preg_match_all('/"(2160p|1440p|1080p|720p|480p|360p|240p)"\s*:\s*"([^"]+\.mp4[^"]*)"/i', $html, $qm, PREG_SET_ORDER)) {
                foreach ($qm as $m) {
                    $decoded = $this->unescapeJsonString($m[2]);
                    $height = $this->parseHeight($m[1], $decoded);
                    $addQuality([
                        'quality' => strtolower($m[1]),
                        'label' => strtoupper($m[1]).' MP4',
                        'format' => 'mp4',
                        'mime_type' => 'video/mp4',
                        'height' => $height ?: 720,
                        'size_bytes' => null,
                        'size_formatted' => 'Direct MP4',
                        'has_audio' => true,
                        'source_type' => 'direct_url',
                        'url' => $decoded,
                    ]);
                }
            }
        }

        if ($hlsMasterUrl === null && preg_match('/"(?:url|src|fallback|h264|av1|vp9|link)"\s*:\s*"(https?:[^"]+\.m3u8[^"]*)"/i', $html, $hm)) {
            $hlsMasterUrl = $this->unescapeJsonString($hm[1]);
        }
        if ($hlsMasterUrl === null && preg_match('/"(?:url|src|fallback|h264|av1|vp9|link)"\s*:\s*"(\/\/[^"]+\.m3u8[^"]*)"/i', $html, $hm2)) {
            $hlsMasterUrl = 'https:'.$this->unescapeJsonString($hm2[1]);
        }
        if ($hlsMasterUrl === null && preg_match('/(https?:\\\\?\/\\\\?\/[A-Za-z0-9._~:%+\/-]+\.m3u8(?:\?[^"\'\s<>]*)?)/i', $html, $hm3)) {
            $hlsMasterUrl = $this->unescapeJsonString($hm3[1]);
        }
        if ($hlsMasterUrl === null && preg_match('/<link[^>]+href=["\'](https?:[^"\']+\.m3u8[^"\']*)["\']/i', $html, $lm)) {
            $hlsMasterUrl = html_entity_decode($lm[1], ENT_QUOTES | ENT_HTML5);
        }

        // 3. Fallback <meta property="og:video"> or <video><source src="..."></video>
        if ($videoQualities === []) {
            $ogVideo = $this->extractMetaTag($html, 'og:video') ?? $this->extractMetaTag($html, 'og:video:url');
            if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original MP4',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 720,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $ogVideo,
                ]);
            } elseif (preg_match('/<source[^>]+src=["\'](https?:[^"\']+\.mp4[^"\']*)["\']/i', $html, $sm)) {
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original MP4',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 720,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5),
                ]);
            }
        }

        if ($videoQualities === [] && $hlsMasterUrl !== null && (bool) config('terabox.xhamster.enable_hls', true)) {
            $addQuality([
                'quality' => 'hls_auto',
                'label' => 'Adaptive HLS (M3U8)',
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'height' => 720,
                'size_bytes' => null,
                'size_formatted' => 'Adaptive HLS',
                'has_audio' => true,
                'source_type' => 'xhamster_hls',
                'url' => $hlsMasterUrl,
            ]);
        }

        return [
            'content_type' => (string) $parsed['type'],
            'video_id' => $videoId,
            'canonical_url' => (string) $parsed['canonical_url'],
            'strategy' => 'xhamster_initials_json',
            'title' => $title,
            'author' => $author,
            'description' => $description,
            'thumbnail' => $thumb,
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationSec !== null ? $this->formatDuration($durationSec) : null,
            'views' => $views,
            'hls_master_url' => $hlsMasterUrl,
            'video_qualities' => $videoQualities,
            'native_audio' => [],
        ];
    }

    /**
     * Fetch & parse a master HLS M3U8 into discrete resolution variants.
     *
     * @return list<array<string, mixed>>
     */
    private function expandHlsMaster(string $masterUrl, string $referer): array
    {
        try {
            $resp = $this->browserHttp($referer)->get($masterUrl);
            if (! $resp->successful()) {
                return [];
            }
            $body = $resp->body();
        } catch (\Throwable) {
            return [];
        }

        return $this->parseMasterVariants($body, $masterUrl);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseMasterVariants(string $playlistBody, string $masterUrl): array
    {
        if (! str_contains($playlistBody, '#EXT-X-STREAM-INF')) {
            return [[
                'quality' => 'hls_auto',
                'label' => 'Adaptive HLS (M3U8)',
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'height' => 720,
                'size_bytes' => null,
                'size_formatted' => 'HLS Stream',
                'has_audio' => true,
                'source_type' => 'xhamster_hls',
                'url' => $masterUrl,
            ]];
        }

        $lines = preg_split('/\r\n|\r|\n/', $playlistBody) ?: [];
        $variants = [];

        for ($i = 0, $count = count($lines); $i < $count; $i++) {
            $line = trim($lines[$i]);
            if (! str_starts_with($line, '#EXT-X-STREAM-INF')) {
                continue;
            }

            $nextUrl = null;
            for ($j = $i + 1; $j < $count; $j++) {
                $candidate = trim($lines[$j]);
                if ($candidate === '' || str_starts_with($candidate, '#')) {
                    continue;
                }
                $nextUrl = $this->resolveRelativeUrl($candidate, $masterUrl);
                break;
            }

            if ($nextUrl === null) {
                continue;
            }

            $height = 0;
            $width = null;
            if (preg_match('/RESOLUTION=(\d+)x(\d+)/i', $line, $rm)) {
                $width = (int) $rm[1];
                $height = (int) $rm[2];
            }
            $bandwidth = 0;
            if (preg_match('/BANDWIDTH=(\d+)/i', $line, $bm)) {
                $bandwidth = (int) $bm[1];
            }

            $qTag = $height > 0 ? "{$height}p" : 'hls';
            $kbps = $bandwidth > 0 ? round($bandwidth / 1000).' kbps' : 'HLS Stream';

            $variants[] = [
                'quality' => $qTag,
                'label' => strtoupper($qTag).' (MP4 / HLS)',
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'width' => $width,
                'height' => $height ?: 720,
                'bandwidth' => $bandwidth,
                'size_bytes' => null,
                'size_formatted' => $kbps,
                'has_audio' => true,
                'source_type' => 'xhamster_hls',
                'url' => $nextUrl,
            ];
        }

        usort($variants, static fn (array $a, array $b): int => ((int) ($b['height'] ?? 0)) <=> ((int) ($a['height'] ?? 0))
            ?: ((int) ($b['bandwidth'] ?? 0)) <=> ((int) ($a['bandwidth'] ?? 0)));

        return $variants;
    }

    /**
     * @param  list<array<string, mixed>>  $existing
     * @param  list<array<string, mixed>>  $incoming
     * @return list<array<string, mixed>>
     */
    private function mergeUniqueQualities(array $existing, array $incoming): array
    {
        $seen = [];
        foreach ($existing as $item) {
            if (! empty($item['url'])) {
                $seen[(string) $item['url']] = true;
            }
        }
        foreach ($incoming as $item) {
            $u = (string) ($item['url'] ?? '');
            if ($u !== '' && ! isset($seen[$u])) {
                $seen[$u] = true;
                $existing[] = $item;
            }
        }

        return $existing;
    }

    /**
     * Place direct MP4 qualities ahead of HLS variants so Hybrid FFmpeg transcoding uses direct MP4 first.
     *
     * @param  list<array<string, mixed>>  $qualities
     * @return list<array<string, mixed>>
     */
    private function sortQualities(array $qualities): array
    {
        $preferHd = (bool) config('terabox.xhamster.prefer_hd', true);

        usort($qualities, static function (array $a, array $b) use ($preferHd): int {
            $aHls = ($a['source_type'] ?? '') === 'xhamster_hls' ? 1 : 0;
            $bHls = ($b['source_type'] ?? '') === 'xhamster_hls' ? 1 : 0;
            if ($aHls !== $bHls) {
                return $aHls <=> $bHls;
            }

            $ha = (int) ($a['height'] ?? 720);
            $hb = (int) ($b['height'] ?? 720);

            return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
        });

        return array_values($qualities);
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

    private function resolveRelativeUrl(string $target, string $base): string
    {
        if (preg_match('#^https?://#i', $target)) {
            return $target;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if (str_starts_with($target, '//')) {
            return "{$scheme}:{$target}";
        }
        if (str_starts_with($target, '/')) {
            return "{$scheme}://{$host}{$port}{$target}";
        }

        $basePath = (string) ($parts['path'] ?? '/');
        $dir = rtrim(str_replace('\\', '/', dirname($basePath)), '/');

        return "{$scheme}://{$host}{$port}{$dir}/{$target}";
    }

    /**
     * Execute an HTTP GET safely (routing through Cloudflare Worker relay when enabled),
     * converting cURL / DNS / SSL timeouts into structured results so fallbacks can continue.
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    private function safeFetchPage(string $url, ?string $referer = null): array
    {
        $resolvedReferer = $referer ?? $this->originFromUrl($url);

        if ($this->shouldUseRelayForUrl($url)) {
            $relayResult = $this->fetchViaCloudflareRelay($url, $resolvedReferer);
            if ($relayResult['response'] !== null) {
                return $relayResult;
            }
            Log::warning('xHamster Cloudflare relay fetch failed, falling back to direct request', [
                'url' => $url,
                'error' => $relayResult['error'],
            ]);
        }

        try {
            $resp = $this->browserHttp($resolvedReferer)->get($url);

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => null,
                'via_relay' => false,
            ];
        } catch (ConnectionException $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => false,
            ];
        } catch (\Throwable $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => false,
            ];
        }
    }

    private function shouldUseRelayForUrl(string $url): bool
    {
        if (! config('terabox.use_cloudflare_relay', false)) {
            return false;
        }
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        if ($relayUrl === '') {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        $suffixes = array_merge(
            (array) config('terabox.xhamster.allowed_hosts', []),
            ['xhamster.com', 'xhamster19.com', 'xhamster18.com', 'xhamster42.com', 'xhamster43.com', 'xhamster.desi', 'xhmediacdn.com', 'xhcdn.com', 'ahcdn.com']
        );

        foreach (array_unique($suffixes) as $suffix) {
            $s = strtolower(trim((string) $suffix));
            if ($s !== '' && ($host === $s || str_ends_with($host, '.'.$s))) {
                return true;
            }
        }

        return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host);
    }

    /**
     * Fetch a target URL through the Cloudflare Worker relay using simple POST JSON.
     *
     * @return array{response: ?Response, status: int, error: ?string, via_relay: bool}
     */
    private function fetchViaCloudflareRelay(string $url, string $referer): array
    {
        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        $secret = trim((string) config('terabox.cloudflare_relay_secret', ''));

        $relayHeaders = ['Accept' => 'application/json'];
        if ($secret !== '') {
            $relayHeaders['X-Relay-Secret'] = $secret;
        }

        try {
            $relayResp = Http::withHeaders($relayHeaders)
                ->timeout(max(10, (int) config('terabox.timeout', 25)))
                ->withOptions([
                    'verify' => config('terabox.verify_ssl', true)
                        ? CaBundle::getSystemCaRootBundlePath()
                        : false,
                    'connect_timeout' => max(5, min(15, (int) config('terabox.connect_timeout', 5) + 3)),
                    'force_ip_resolve' => 'v4',
                ])
                ->post($relayUrl, [
                    'method' => 'GET',
                    'url' => $url,
                    'headers' => $this->buildPageHeaders($referer),
                    'stream' => false,
                ]);

            $payload = $relayResp->json();
            if (is_array($payload) && isset($payload['status'])) {
                $psr = new Psr7Response(
                    status: (int) $payload['status'],
                    headers: is_array($payload['headers'] ?? null) ? $payload['headers'] : [],
                    body: (string) ($payload['body'] ?? ''),
                );

                return [
                    'response' => new Response($psr),
                    'status' => (int) $payload['status'],
                    'error' => null,
                    'via_relay' => true,
                ];
            }

            return [
                'response' => null,
                'status' => $relayResp->status(),
                'error' => "Relay returned invalid JSON (HTTP {$relayResp->status()}).",
                'via_relay' => true,
            ];
        } catch (\Throwable $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $e->getMessage(),
                'via_relay' => true,
            ];
        }
    }

    /**
     * Log zero-secret xHamster diagnostic details (visible in /admin#diagnostics) and detect soft-blocks.
     *
     * @param  array{response: ?Response, status: int, error: ?string, via_relay?: bool}  $fetch
     */
    private function logPageDiagnostic(string $stage, string $url, array $fetch, string $html): ?string
    {
        $softBlock = $html !== '' ? $this->detectSoftBlock($html) : null;
        $title = $html !== '' ? $this->extractHtmlTitle($html) : null;
        $initials = $html !== '' ? $this->extractJsonVariable($html, 'window.initials') : null;
        $standaloneXp = $html !== '' ? $this->extractJsonVariable($html, 'xplayerSettings') : null;
        $xp = is_array($initials['xplayerSettings'] ?? null) ? $initials['xplayerSettings'] : $standaloneXp;
        $sources = $initials['videoModel']['sources'] ?? $xp['sources'] ?? $initials['sources'] ?? null;

        Log::warning('xHamster page fetch diagnostic', [
            'stage' => $stage,
            'url' => $url,
            'http_status' => $fetch['status'],
            'via_relay' => (bool) ($fetch['via_relay'] ?? false),
            'body_len' => strlen($html),
            'title' => $title !== null ? mb_substr($title, 0, 120) : null,
            'has_initials' => $html !== '' && str_contains($html, 'window.initials'),
            'initials_parsed' => is_array($initials),
            'has_xplayer' => $html !== '' && str_contains($html, 'xplayerSettings'),
            'xplayer_parsed' => is_array($xp),
            'sources_keys' => is_array($sources) ? array_keys($sources) : null,
            'has_m3u8' => $html !== '' && stripos($html, '.m3u8') !== false,
            'has_mp4' => $html !== '' && stripos($html, '.mp4') !== false,
            'soft_block' => $softBlock,
            'error' => $fetch['error'],
        ]);

        return $softBlock;
    }

    private function detectSoftBlock(string $html): ?string
    {
        // Real video pages already contain window.initials or xplayerSettings —
        // do not false-positive on hidden modal/footer "age verification" strings.
        if (str_contains($html, 'window.initials') || str_contains($html, 'xplayerSettings')) {
            return null;
        }

        $lower = strtolower($html);
        $patterns = [
            'Cloudflare/bot challenge' => ['cf-challenge', 'just a moment...', 'attention required! | cloudflare', 'challenge-platform', 'turnstile'],
            'geo-restriction' => ['not available in your country', 'blocked in your country', 'restricted in your region', 'geo-blocked'],
            'age verification gate' => ['verify your age', 'age verification', 'are you 18'],
            'removed or private video' => ['video has been removed', 'this video is deleted', 'video not found'],
            'access denied / rate limit' => ['access denied', 'too many requests', 'temporarily blocked'],
        ];

        foreach ($patterns as $label => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($lower, $needle)) {
                    return $label;
                }
            }
        }

        return null;
    }

    private function originFromUrl(string $url): string
    {
        $parts = parse_url($url);
        if (is_array($parts) && ! empty($parts['host'])) {
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));

            return "{$scheme}://".strtolower((string) $parts['host']).'/';
        }

        return 'https://xhamster.com/';
    }

    /**
     * @return array<string, string>
     */
    private function buildPageHeaders(string $referer): array
    {
        $headers = [
            'User-Agent' => $this->pickUserAgent(),
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Upgrade-Insecure-Requests' => '1',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'same-origin',
            'Cache-Control' => 'no-cache',
        ];
        $defaultCookie = 'age_verified=1; lang=en';
        $xhCookie = config('terabox.xhamster.cookie');
        if (is_string($xhCookie) && trim($xhCookie) !== '') {
            $custom = trim($xhCookie);
            $headers['Cookie'] = stripos($custom, 'age_verified=') !== false
                ? $custom
                : $defaultCookie.'; '.$custom;
        } else {
            $headers['Cookie'] = $defaultCookie;
        }

        return $headers;
    }

    private function browserHttp(string $referer): PendingRequest
    {
        $verify = config('terabox.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;

        $options = [
            'verify' => $verify,
            'connect_timeout' => max(2, min(15, (int) config('terabox.connect_timeout', 5))),
            'force_ip_resolve' => 'v4',
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        return Http::withHeaders($this->buildPageHeaders($referer))->timeout(max(5, (int) config('terabox.timeout', 25)))->withOptions($options);
    }

    private function pickUserAgent(): string
    {
        $xhUa = config('terabox.xhamster.user_agent');
        if (is_string($xhUa) && trim($xhUa) !== '') {
            return trim($xhUa);
        }

        return (string) config('terabox.user_agent');
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function emptyPayload(array $parsed): array
    {
        return [
            'content_type' => (string) $parsed['type'],
            'video_id' => $parsed['id'],
            'canonical_url' => (string) $parsed['canonical_url'],
            'strategy' => 'xhamster_initials_json',
            'title' => 'xHamster Video',
            'author' => 'xHamster',
            'description' => null,
            'thumbnail' => null,
            'duration_seconds' => null,
            'duration_formatted' => null,
            'views' => null,
            'hls_master_url' => null,
            'video_qualities' => [],
            'native_audio' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $primary
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    private function mergePayloads(array $primary, array $fallback): array
    {
        $fallbackHasTitle = $fallback['title'] !== 'xHamster Video';

        return [
            ...$primary,
            'title' => $fallbackHasTitle ? $fallback['title'] : $primary['title'],
            'author' => $fallback['author'] !== 'xHamster' ? $fallback['author'] : $primary['author'],
            'description' => $fallback['description'] ?? $primary['description'],
            'thumbnail' => $fallback['thumbnail'] ?? $primary['thumbnail'],
            'duration_seconds' => $fallback['duration_seconds'] ?? $primary['duration_seconds'],
            'duration_formatted' => $fallback['duration_formatted'] ?? $primary['duration_formatted'],
            'views' => $fallback['views'] ?? $primary['views'],
            'video_id' => $primary['video_id'] ?? $fallback['video_id'],
            'hls_master_url' => $fallback['hls_master_url'] ?? $primary['hls_master_url'],
            'video_qualities' => $fallback['video_qualities'],
            'native_audio' => $primary['native_audio'] !== [] ? $primary['native_audio'] : $fallback['native_audio'],
        ];
    }

    /**
     * Extract a balanced JS JSON assignment (such as window.initials = {...};).
     *
     * @return array<string, mixed>|null
     */
    private function extractJsonVariable(string $html, string $varName): ?array
    {
        $pos = strpos($html, $varName);
        if ($pos === false) {
            return null;
        }
        $braceStart = strpos($html, '{', $pos + strlen($varName));
        if ($braceStart === false) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escape = false;
        $len = strlen($html);

        for ($i = $braceStart; $i < $len; $i++) {
            $ch = $html[$i];
            if ($inString) {
                if ($escape) {
                    $escape = false;
                } elseif ($ch === '\\') {
                    $escape = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }

                continue;
            }
            if ($ch === '"') {
                $inString = true;

                continue;
            }
            if ($ch === '{') {
                $depth++;
            } elseif ($ch === '}') {
                $depth--;
                if ($depth === 0) {
                    $json = substr($html, $braceStart, $i - $braceStart + 1);
                    $decoded = json_decode($json, true);

                    return is_array($decoded) ? $decoded : null;
                }
            }
        }

        return null;
    }

    private function parseHeight(string $label, string $url): int
    {
        if (preg_match('/(\d{3,4})\s*p/i', $label.' '.$url, $m)) {
            return (int) $m[1];
        }
        if (stripos($label, '4k') !== false) {
            return 2160;
        }
        if (stripos($label, 'hd') !== false) {
            return 720;
        }

        return 0;
    }

    private function extractAuthor(string $html): ?string
    {
        if (preg_match('/"author"\s*:\s*\{[^}]*?"name"\s*:\s*"([^"]+)"/', $html, $m)) {
            $name = trim($this->unescapeJsonString($m[1]));
            if ($name !== '') {
                return $name;
            }
        }

        return null;
    }

    private function extractHtmlTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m)) {
            return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
        }

        return null;
    }

    /**
     * @param  list<string>  $keys
     */
    private function extractJsonStringField(string $html, array $keys, bool $urlOnly = false): ?string
    {
        foreach ($keys as $k) {
            if (preg_match('/"'.preg_quote($k, '/').'"\s*:\s*"([^"]+)"/', $html, $m)) {
                $val = $this->unescapeJsonString($m[1]);
                if (! $urlOnly || str_starts_with($val, 'http')) {
                    return $val;
                }
            }
        }

        return null;
    }

    private function extractMetaTag(string $html, string $property): ?string
    {
        $quoted = preg_quote($property, '/');
        if (preg_match('/<meta[^>]+(?:property|name)=["\']'.$quoted.'["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        }
        if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']'.$quoted.'["\']/i', $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        }

        return null;
    }

    private function unescapeJsonString(string $raw): string
    {
        $decoded = json_decode('"'.$raw.'"');
        if (is_string($decoded)) {
            return html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5);
        }

        return str_replace(['\\/', '\\u0026', '\\"', '&amp;'], ['/', '&', '"', '&'], $raw);
    }

    private function formatDuration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }
}
