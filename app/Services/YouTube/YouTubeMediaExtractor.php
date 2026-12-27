<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YouTube;

use App\Exceptions\TeraboxException;
use App\Services\Proxy\ProxyPoolService;
use App\Services\YtDlp\YtDlpService;
use Illuminate\Support\Facades\Log;

class YouTubeMediaExtractor
{
    public function __construct(
        private ?YouTubeUrlParser $parser = null,
        private ?YouTubeHttpClient $http = null,
    ) {
        $this->parser ??= new YouTubeUrlParser;
        $this->http ??= new YouTubeHttpClient;
    }

    /**
     * Extract YouTube Video, Shorts, Live, or Music metadata and playable formats using a
     * multi-strategy pipeline: Watch HTML -> InnerTube ANDROID -> iOS -> TV Embedded -> oEmbed.
     *
     * @return array{
     *     content_type: string,
     *     video_id: string,
     *     canonical_url: string,
     *     embed_url: string,
     *     strategy: string,
     *     title: string,
     *     author: string,
     *     description: ?string,
     *     thumbnail: ?string,
     *     duration_seconds: ?int,
     *     duration_formatted: ?string,
     *     views: ?string,
     *     published_at: ?string,
     *     video_qualities: list<array<string, mixed>>,
     *     native_audio: list<array<string, mixed>>,
     *     note: ?string
     * }
     */
    public function extract(string $url): array
    {
        $parsed = $this->parser->parse($url);
        $videoId = $parsed['id'];

        // Optional primary mode: try self-hosted yt-dlp first when configured as "always"
        $ytDlp = app(YtDlpService::class);
        if ($ytDlp->getMode() === 'always' && $ytDlp->isAvailableFor('youtube')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'youtube');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        $html = '';
        $playerJson = null;
        $strategy = 'youtube_innertube_ios';
        $apiKey = null;
        $lastStatus = 0;
        $lastError = null;
        $streamUserAgent = null;

        // Strategy 1 (Fast, bypasses /watch 429 & ciphers): InnerTube IOS 20 -> ANDROID_VR
        $playerClients = [];
        if ((bool) config('terabox.youtube.enable_innertube_ios', true)) {
            $playerClients[] = [
                'strategy' => 'youtube_innertube_ios',
                'headers' => [
                    'User-Agent' => 'com.google.ios.youtube/20.10.4 (iPhone16,2; U; CPU iOS 18_3_2 like Mac OS X;)',
                    'X-YouTube-Client-Name' => '5',
                    'X-YouTube-Client-Version' => '20.10.4',
                ],
                'context' => [
                    'client' => [
                        'clientName' => 'IOS',
                        'clientVersion' => '20.10.4',
                        'deviceMake' => 'Apple',
                        'deviceModel' => 'iPhone16,2',
                        'osName' => 'iPhone',
                        'osVersion' => '18.3.2.22D82',
                        'hl' => 'en',
                        'gl' => 'US',
                    ],
                ],
            ];
        }
        if ((bool) config('terabox.youtube.enable_innertube_android', true)) {
            $playerClients[] = [
                'strategy' => 'youtube_innertube_android_vr',
                'headers' => [
                    'User-Agent' => 'com.google.android.apps.youtube.vr.oculus/1.56.21 (Linux; U; Android 12L; eureka-user Build/SQ3A.220605.009.A1) gzip',
                    'X-YouTube-Client-Name' => '28',
                    'X-YouTube-Client-Version' => '1.56.21',
                ],
                'context' => [
                    'client' => [
                        'clientName' => 'ANDROID_VR',
                        'clientVersion' => '1.56.21',
                        'deviceMake' => 'Oculus',
                        'deviceModel' => 'Quest 3',
                        'osName' => 'Android',
                        'osVersion' => '12L',
                        'hl' => 'en',
                        'gl' => 'US',
                    ],
                ],
            ];
        }

        $usedRelay = false;
        $tryInnerTube = function (array $clients, ?string $key, bool $skipRelay = false) use (&$playerJson, &$strategy, &$lastStatus, &$lastError, &$streamUserAgent, &$usedRelay, $videoId): bool {
            $endpoint = $key !== null
                ? "https://www.youtube.com/youtubei/v1/player?key={$key}&prettyPrint=false"
                : 'https://www.youtube.com/youtubei/v1/player?prettyPrint=false';

            foreach ($clients as $clientDef) {
                $innerFetch = $this->http->safePostJson(
                    $endpoint,
                    [
                        'videoId' => $videoId,
                        'context' => $clientDef['context'],
                        'contentCheckOk' => true,
                        'racyCheckOk' => true,
                    ],
                    $clientDef['headers'],
                    $skipRelay,
                );
                if (! empty($innerFetch['via_relay'])) {
                    $usedRelay = true;
                }
                $innerResp = $innerFetch['response'];
                $lastStatus = $innerFetch['status'] ?: $lastStatus;
                $lastError = $innerFetch['error'] ?? $lastError;

                if ($innerResp !== null && $innerResp->successful()) {
                    $candidate = $innerResp->json();
                    if (is_array($candidate) && $this->hasDirectPlayableUrl($candidate)) {
                        $playerJson = $candidate;
                        $strategy = ! empty($innerFetch['via_relay']) ? $clientDef['strategy'].'_relay' : $clientDef['strategy'];
                        $streamUserAgent = $clientDef['headers']['User-Agent'] ?? null;

                        return true;
                    }
                    if ($playerJson === null && is_array($candidate)) {
                        $playerJson = $candidate;
                    }
                }
            }

            return false;
        };

        // Prefer direct InnerTube first when Proxy Pool is off so googlevideo url_ip matches our download IP (prevents HTTP 403)
        $poolEnabled = app(ProxyPoolService::class)->getPoolSettings()['enabled'];
        if ($poolEnabled) {
            $gotPlayable = $tryInnerTube($playerClients, null, false);
            if (! $gotPlayable && $usedRelay) {
                $gotPlayable = $tryInnerTube($playerClients, null, true);
            }
        } else {
            $gotPlayable = $tryInnerTube($playerClients, null, true);
            if (! $gotPlayable && (bool) config('terabox.use_cloudflare_relay', false)) {
                $gotPlayable = $tryInnerTube($playerClients, null, false);
            }
        }

        // If IOS returned only adaptive video-only streams, merge muxed (audio+video) formats from ANDROID_VR
        $extraMuxedFormats = [];
        if (str_starts_with($strategy, 'youtube_innertube_ios') && ! $this->hasMuxedPlayableUrl($playerJson) && (bool) config('terabox.youtube.enable_innertube_android', true)) {
            $vrFetch = $this->http->safePostJson(
                'https://www.youtube.com/youtubei/v1/player?prettyPrint=false',
                [
                    'videoId' => $videoId,
                    'context' => [
                        'client' => [
                            'clientName' => 'ANDROID_VR',
                            'clientVersion' => '1.56.21',
                            'deviceMake' => 'Oculus',
                            'deviceModel' => 'Quest 3',
                            'osName' => 'Android',
                            'osVersion' => '12L',
                            'hl' => 'en',
                            'gl' => 'US',
                        ],
                    ],
                    'contentCheckOk' => true,
                    'racyCheckOk' => true,
                ],
                [
                    'User-Agent' => 'com.google.android.apps.youtube.vr.oculus/1.56.21 (Linux; U; Android 12L; eureka-user Build/SQ3A.220605.009.A1) gzip',
                    'X-YouTube-Client-Name' => '28',
                    'X-YouTube-Client-Version' => '1.56.21',
                ],
                ! str_ends_with($strategy, '_relay'),
            );
            $vrJson = $vrFetch['response']?->json();
            if (is_array($vrJson) && is_array($vrJson['streamingData']['formats'] ?? null)) {
                foreach ($vrJson['streamingData']['formats'] as $vrFmt) {
                    if (is_array($vrFmt) && ! empty($vrFmt['url'])) {
                        $extraMuxedFormats[] = $vrFmt;
                    }
                }
            }
        }

        // Strategy 2 -> 3 -> 4: Watch HTML, Embed HTML, and Mobile HTML fallback
        if (! $this->hasDirectPlayableUrl($playerJson)) {
            $pageCandidates = [
                ['strategy' => 'youtube_watch_html', 'url' => "https://www.youtube.com/watch?v={$videoId}&hl=en", 'referer' => 'https://www.youtube.com/'],
                ['strategy' => 'youtube_embed_html', 'url' => "https://www.youtube.com/embed/{$videoId}?hl=en", 'referer' => 'https://www.youtube.com/'],
                ['strategy' => 'youtube_mobile_html', 'url' => "https://m.youtube.com/watch?v={$videoId}&hl=en", 'referer' => 'https://m.youtube.com/'],
            ];

            foreach ($pageCandidates as $pageDef) {
                $fetch = $this->http->safeGet($pageDef['url'], $pageDef['referer']);
                $resp = $fetch['response'];
                $lastStatus = $fetch['status'] ?: $lastStatus;
                $lastError = $fetch['error'] ?? $lastError;

                if ($resp === null || ! $resp->successful()) {
                    continue;
                }

                $body = $resp->body();
                if ($html === '') {
                    $html = $body;
                }

                if ($apiKey === null && preg_match('/"INNERTUBE_API_KEY"\s*:\s*"([^"]+)"/', $body, $m)) {
                    $apiKey = $m[1];
                }

                $candidateJson = $this->extractJsonVariable($body, 'ytInitialPlayerResponse');
                if (is_array($candidateJson)) {
                    if ($this->hasDirectPlayableUrl($candidateJson)) {
                        $playerJson = $candidateJson;
                        $strategy = $pageDef['strategy'];
                        $html = $body;
                        break;
                    }
                    if ($playerJson === null) {
                        $playerJson = $candidateJson;
                    }
                }

                if ($apiKey !== null && $pageDef['strategy'] === 'youtube_watch_html') {
                    break;
                }
            }
        }

        // Strategy 5: Retry InnerTube with extracted INNERTUBE_API_KEY + TV Embedded fallback
        if (! $this->hasDirectPlayableUrl($playerJson)) {
            $retryClients = $apiKey !== null ? $playerClients : [];
            if ((bool) config('terabox.youtube.enable_tv_embed_fallback', true)) {
                $retryClients[] = [
                    'strategy' => 'youtube_innertube_tv_embed',
                    'headers' => ['User-Agent' => 'Mozilla/5.0 (ChromiumStylePlatform) Cobalt/Version'],
                    'context' => [
                        'client' => [
                            'clientName' => 'TVHTML5_SIMPLY_EMBEDDED_PLAYER',
                            'clientVersion' => '2.0',
                            'hl' => 'en',
                            'gl' => 'US',
                        ],
                        'thirdParty' => [
                            'embedUrl' => $parsed['embed_url'],
                        ],
                    ],
                ];
            }
            if ($retryClients !== []) {
                $tryInnerTube($retryClients, $apiKey);
            }
        }

        // Strategy 6: oEmbed metadata safety net (check before giving up on 429)
        $oembedData = null;
        if ($html === '' && $playerJson === null) {
            $oembedFetch = $this->http->safeGet($parsed['oembed_url']);
            $oembedResp = $oembedFetch['response'];
            if ($oembedResp !== null && $oembedResp->successful() && is_array($oembedResp->json())) {
                $oembedData = $oembedResp->json();
                $strategy = 'youtube_oembed_fallback';
            }
        }

        if ($html === '' && $playerJson === null && $oembedData === null) {
            if ($ytDlp->getMode() === 'fallback' && $ytDlp->isAvailableFor('youtube')) {
                $ydRes = $ytDlp->extract($parsed['canonical_url'], 'youtube');
                if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                    return $ydRes;
                }
            }
            if ($lastStatus === 429) {
                throw new TeraboxException(
                    'YouTube temporarily rate-limited this server IP (HTTP 429). Wait a minute, enable Cloudflare Worker relay, set an HTTP proxy in Admin → Proxy & Runtime, or add a YouTube cookie in Admin → YouTube API.',
                    429,
                    null,
                    'rate_limited'
                );
            }
            $detail = $lastError ?? ('HTTP '.$lastStatus);
            throw new TeraboxException("Unable to fetch YouTube page ({$detail}).", 502, null, 'upstream_unavailable');
        }

        $details = is_array($playerJson['videoDetails'] ?? null) ? $playerJson['videoDetails'] : [];
        $micro = is_array($playerJson['microformat']['playerMicroformatRenderer'] ?? null)
            ? $playerJson['microformat']['playerMicroformatRenderer']
            : [];

        $title = (string) ($details['title'] ?? ($oembedData['title'] ?? null) ?? ($html !== '' ? $this->extractMetaTag($html, 'og:title') : null) ?? '');
        $author = (string) ($details['author'] ?? $micro['ownerChannelName'] ?? ($oembedData['author_name'] ?? null) ?? '');
        $thumbs = is_array($details['thumbnail']['thumbnails'] ?? null) ? $details['thumbnail']['thumbnails'] : [];
        $bestThumb = ! empty($thumbs)
            ? (string) ($thumbs[count($thumbs) - 1]['url'] ?? '')
            : (string) (($oembedData['thumbnail_url'] ?? null) ?? ($html !== '' ? $this->extractMetaTag($html, 'og:image') : null) ?? "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg");

        // oEmbed metadata safety net when HTML/InnerTube lacks title/author
        if (($title === '' || $author === '') && $oembedData === null) {
            $oembedFetch = $this->http->safeGet($parsed['oembed_url']);
            $oembedResp = $oembedFetch['response'];
            if ($oembedResp !== null && $oembedResp->successful()) {
                $oe = $oembedResp->json();
                if (is_array($oe)) {
                    $title = $title !== '' ? $title : (string) ($oe['title'] ?? '');
                    $author = $author !== '' ? $author : (string) ($oe['author_name'] ?? '');
                    if ($bestThumb === '' && ! empty($oe['thumbnail_url'])) {
                        $bestThumb = (string) $oe['thumbnail_url'];
                    }
                }
            }
        }

        $title = $title !== '' ? html_entity_decode($title, ENT_QUOTES | ENT_HTML5) : "YouTube Video {$videoId}";
        $author = $author !== '' ? html_entity_decode($author, ENT_QUOTES | ENT_HTML5) : 'YouTube';
        $durationSec = isset($details['lengthSeconds']) && (int) $details['lengthSeconds'] > 0
            ? (int) $details['lengthSeconds']
            : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $publishedAt = isset($micro['publishDate']) && is_string($micro['publishDate']) ? $micro['publishDate'] : null;

        $streamingData = is_array($playerJson['streamingData'] ?? null) ? $playerJson['streamingData'] : [];
        $rawFormats = array_merge(
            $extraMuxedFormats,
            is_array($streamingData['formats'] ?? null) ? $streamingData['formats'] : [],
            is_array($streamingData['adaptiveFormats'] ?? null) ? $streamingData['adaptiveFormats'] : []
        );

        $videoQualities = [];
        $nativeAudioFormats = [];
        $seenUrls = [];

        foreach ($rawFormats as $fmt) {
            if (! is_array($fmt) || empty($fmt['url'])) {
                continue;
            }
            $streamUrl = (string) $fmt['url'];
            if (isset($seenUrls[$streamUrl])) {
                continue;
            }
            $seenUrls[$streamUrl] = true;

            $mime = (string) ($fmt['mimeType'] ?? '');
            $contentLen = isset($fmt['contentLength']) ? (int) $fmt['contentLength'] : null;
            $codec = preg_match('/codecs="([^"]+)"/i', $mime, $cm) ? explode('.', $cm[1])[0] : null;
            $bitrateKbps = isset($fmt['bitrate']) ? (int) round((int) $fmt['bitrate'] / 1000) : null;

            if (str_starts_with($mime, 'audio/')) {
                $audioKbps = $bitrateKbps ?? 128;
                $ext = str_contains($mime, 'mp4') ? 'm4a' : (str_contains($mime, 'webm') ? 'opus' : 'audio');
                $nativeAudioFormats[] = [
                    'format' => $ext,
                    'bitrate' => "{$audioKbps}kbps",
                    'bitrate_kbps' => $audioKbps,
                    'codec' => $codec,
                    'label' => strtoupper($ext)." ({$audioKbps} kbps Native)",
                    'mime_type' => explode(';', $mime)[0],
                    'size_bytes' => $contentLen,
                    'size_formatted' => $contentLen ? $this->formatBytes($contentLen) : 'Stream',
                    'duration_seconds' => $durationSec,
                    'duration_formatted' => $durationFmt,
                    'published_at' => $publishedAt,
                    'native' => true,
                    'requires_ffmpeg' => false,
                    'url' => $streamUrl,
                ];

                continue;
            }

            if (str_starts_with($mime, 'video/')) {
                $height = (int) ($fmt['height'] ?? 0);
                $qLabel = (string) ($fmt['qualityLabel'] ?? ($height > 0 ? "{$height}p" : 'video'));
                $hasAudio = ! empty($fmt['audioQuality']) || ! empty($fmt['audioSampleRate']);
                $ext = str_contains($mime, 'webm') ? 'webm' : 'mp4';

                $videoQualities[] = [
                    'quality' => $this->normalizeQualityTag($qLabel, $height),
                    'label' => $qLabel.($hasAudio ? ' (Video+Audio)' : ' (Video Only)'),
                    'format' => $ext,
                    'mime_type' => explode(';', $mime)[0],
                    'codec' => $codec,
                    'bitrate_kbps' => $bitrateKbps,
                    'width' => $fmt['width'] ?? null,
                    'height' => $height ?: null,
                    'fps' => $fmt['fps'] ?? null,
                    'size_bytes' => $contentLen,
                    'size_formatted' => $contentLen ? $this->formatBytes($contentLen) : 'Stream',
                    'duration_seconds' => $durationSec,
                    'duration_formatted' => $durationFmt,
                    'published_at' => $publishedAt,
                    'has_audio' => $hasAudio,
                    'source_type' => 'direct_url',
                    'url' => $streamUrl,
                ];
            }
        }

        $preferHd = (bool) config('terabox.youtube.prefer_hd', true);
        usort($videoQualities, static function (array $a, array $b) use ($preferHd): int {
            $ha = (int) ($a['height'] ?? 0);
            $hb = (int) ($b['height'] ?? 0);
            if ($ha !== $hb) {
                return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
            }

            return ((int) ! empty($b['has_audio'])) <=> ((int) ! empty($a['has_audio']));
        });

        usort($nativeAudioFormats, static fn (array $a, array $b): int => ((int) ($b['bitrate_kbps'] ?? 0)) <=> ((int) ($a['bitrate_kbps'] ?? 0)));

        $description = isset($details['shortDescription']) && is_string($details['shortDescription'])
            ? mb_substr(trim($details['shortDescription']), 0, 280)
            : $this->extractMetaTag($html, 'og:description');

        $note = null;
        if ($videoQualities === []) {
            if ($ytDlp->getMode() === 'fallback' && $ytDlp->isAvailableFor('youtube')) {
                $ydRes = $ytDlp->extract($parsed['canonical_url'], 'youtube');
                if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                    return $ydRes;
                }
            }

            $playability = is_array($playerJson['playabilityStatus'] ?? null) ? $playerJson['playabilityStatus'] : [];
            $pStatus = (string) ($playability['status'] ?? '');
            $pReason = trim((string) ($playability['reason'] ?? ''));
            $hasCipher = false;
            foreach ($rawFormats as $rf) {
                if (is_array($rf) && (! empty($rf['signatureCipher']) || ! empty($rf['cipher']))) {
                    $hasCipher = true;
                    break;
                }
            }

            Log::warning('YouTube extraction returned zero playable streams', [
                'video_id' => $videoId,
                'strategy' => $strategy,
                'http_status' => $lastStatus,
                'playability_status' => $pStatus !== '' ? $pStatus : null,
                'playability_reason' => $pReason !== '' ? mb_substr($pReason, 0, 160) : null,
                'raw_formats' => count($rawFormats),
                'has_cipher' => $hasCipher,
                'has_api_key' => $apiKey !== null,
                'error' => $lastError,
            ]);

            if ($pReason !== '') {
                $note = "YouTube returned no playable stream ({$pStatus}: {$pReason}). Try enabling Cloudflare Worker relay, setting an HTTP proxy, or adding a YouTube cookie in Admin → YouTube API.";
            } elseif ($hasCipher) {
                $note = 'YouTube returned ciphered/protected streams for this video without an external JS solver (try adding an optional YouTube cookie or HTTP proxy in Admin).';
            } else {
                $note = "YouTube did not expose direct playable streams (HTTP {$lastStatus}). Try enabling Cloudflare Worker relay, setting an HTTP proxy, or adding a YouTube cookie in Admin → YouTube API.";
            }
        }

        return [
            'content_type' => $parsed['type'],
            'video_id' => $videoId,
            'canonical_url' => $parsed['canonical_url'],
            'embed_url' => $parsed['embed_url'],
            'strategy' => $strategy,
            'title' => $title,
            'author' => $author,
            'description' => $description !== '' ? $description : null,
            'thumbnail' => $bestThumb !== '' ? $bestThumb : null,
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'views' => isset($details['viewCount']) && is_numeric($details['viewCount']) ? number_format((int) $details['viewCount']) : null,
            'published_at' => $publishedAt,
            'video_qualities' => $videoQualities,
            'native_audio' => $nativeAudioFormats,
            'note' => $note,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $playerJson
     */
    private function hasMuxedPlayableUrl(?array $playerJson): bool
    {
        if (! is_array($playerJson) || empty($playerJson['streamingData']['formats'])) {
            return false;
        }
        foreach ((array) $playerJson['streamingData']['formats'] as $fmt) {
            if (is_array($fmt) && ! empty($fmt['url']) && (! empty($fmt['audioQuality']) || ! empty($fmt['audioSampleRate']))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>|null  $playerJson
     */
    private function hasDirectPlayableUrl(?array $playerJson): bool
    {
        if (! is_array($playerJson) || empty($playerJson['streamingData'])) {
            return false;
        }
        $sd = $playerJson['streamingData'];
        foreach (array_merge((array) ($sd['formats'] ?? []), (array) ($sd['adaptiveFormats'] ?? [])) as $fmt) {
            if (is_array($fmt) && ! empty($fmt['url'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract a balanced JSON assignment (such as var ytInitialPlayerResponse = {...};).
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
                    $decoded = json_decode(substr($html, $braceStart, $i - $braceStart + 1), true);

                    return is_array($decoded) ? $decoded : null;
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

    private function normalizeQualityTag(string $label, int $height): string
    {
        $lower = strtolower($label);
        if ($height >= 4320 || str_contains($lower, '4320')) {
            return '8k';
        }
        if ($height >= 2160 || str_contains($lower, '2160')) {
            return '4k';
        }
        if ($height >= 1440 || str_contains($lower, '1440')) {
            return '2k';
        }
        if ($height > 0) {
            return "{$height}p";
        }

        return $lower;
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

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 2).' '.$units[$power];
    }
}
