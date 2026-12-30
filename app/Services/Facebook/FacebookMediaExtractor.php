<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Facebook;

use App\Exceptions\TeraboxException;
use App\Services\MediaExtractorService;
use App\Services\Proxy\ProxyPoolService;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class FacebookMediaExtractor
{
    public function __construct(
        private ?FacebookUrlParser $parser = null,
    ) {
        $this->parser ??= new FacebookUrlParser;
    }

    /**
     * Extract public Facebook Video and Reels streams + metadata across desktop,
     * JSON Relay payloads, DASH manifests, embed plugin, and mobile fallbacks.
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
     *     video_qualities: list<array<string, mixed>>,
     *     native_audio: list<array<string, mixed>>
     * }
     */
    public function extract(string $url): array
    {
        $parsed = $this->parser->parse($url);
        $strategy = 'facebook_desktop_html';
        $lastStatus = 0;

        $resp = $this->fetchPage($parsed['canonical_url']);
        $lastStatus = $resp->status();
        $html = $resp->successful() ? $resp->body() : '';

        $extracted = $html !== '' ? $this->parseHtmlPayload($html, $parsed) : $this->emptyPayload($parsed);

        // Strategy 2: Embed video plugin fallback (helps on Reels/Watch shares missing inline JSON)
        if ($extracted['video_qualities'] === [] && (bool) config('terabox.facebook.enable_embed_fallback', true)) {
            $embedResp = $this->fetchPage($parsed['embed_url'], 'https://www.facebook.com/');
            if ($embedResp->successful()) {
                $embedParsed = $this->parseHtmlPayload($embedResp->body(), $parsed);
                if ($embedParsed['video_qualities'] !== []) {
                    $extracted = $this->mergePayloads($extracted, $embedParsed);
                    $strategy = 'facebook_embed_plugin';
                }
            }
        }

        // Strategy 3: mbasic / mobile fallback (extracts /video_redirect/?src= links on classic HTML pages)
        if ($extracted['video_qualities'] === [] && (bool) config('terabox.facebook.enable_mbasic_fallback', true) && $parsed['mbasic_url'] !== $parsed['canonical_url']) {
            $mbasicResp = $this->fetchPage($parsed['mbasic_url'], 'https://mbasic.facebook.com/');
            if ($mbasicResp->successful()) {
                $mbasicParsed = $this->parseHtmlPayload($mbasicResp->body(), $parsed);
                if ($mbasicParsed['video_qualities'] !== []) {
                    $extracted = $this->mergePayloads($extracted, $mbasicParsed);
                    $strategy = 'facebook_mbasic_html';
                }
            }
        }

        if ($html === '' && $extracted['video_qualities'] === [] && $lastStatus > 0) {
            throw new TeraboxException("Unable to fetch Facebook page (HTTP {$lastStatus}).", 502, null, 'upstream_unavailable');
        }

        $extracted['strategy'] = $strategy;

        return $extracted;
    }

    /**
     * Parse raw Facebook HTML/JSON script responses into structured qualities, audio, and metadata.
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function parseHtmlPayload(string $html, array $parsed): array
    {
        $title = $this->extractMetaTag($html, 'og:title')
            ?? $this->extractHtmlTitle($html)
            ?? ($parsed['type'] === 'reel' ? 'Facebook Reel' : 'Facebook Video');
        $title = trim(preg_replace('/\s*\|\s*Facebook\s*$/i', '', html_entity_decode($title, ENT_QUOTES | ENT_HTML5)) ?? 'Facebook Video');
        if ($title === '') {
            $title = $parsed['type'] === 'reel' ? 'Facebook Reel' : 'Facebook Video';
        }

        $thumb = $this->extractThumbnail($html);
        $description = $this->extractMetaTag($html, 'og:description');
        $author = $this->extractAuthor($html) ?? 'Facebook';

        $durationSeconds = null;
        if (preg_match('/"playable_duration_in_ms"\s*:\s*(\d+)/', $html, $dm)) {
            $ms = (int) $dm[1];
            if ($ms > 0) {
                $durationSeconds = (int) round($ms / 1000);
            }
        }

        $videoId = $parsed['id'];
        if ($videoId === null && preg_match('/"(?:video_id|target_id|id)"\s*:\s*"?(\d{6,25})"?/', $html, $vm)) {
            $videoId = $vm[1];
        }

        $videoQualities = [];
        $seenUrls = [];

        $addQuality = static function (array $item) use (&$videoQualities, &$seenUrls): void {
            $streamUrl = (string) ($item['url'] ?? '');
            if ($streamUrl === '' || ! str_starts_with($streamUrl, 'http') || isset($seenUrls[$streamUrl])) {
                return;
            }
            $seenUrls[$streamUrl] = true;
            $videoQualities[] = $item;
        };

        $hdPatterns = [
            '/"(?:playable_url_quality_hd|browser_native_hd_url|hd_src_no_ratelimit|hd_src)"\s*:\s*"([^"]+)"/',
        ];
        foreach ($hdPatterns as $regex) {
            if (preg_match_all($regex, $html, $matches)) {
                foreach ($matches[1] as $raw) {
                    $decoded = $this->unescapeJsonString($raw);
                    $addQuality([
                        'quality' => '1080p',
                        'label' => '1080p / HD (MP4)',
                        'format' => 'mp4',
                        'mime_type' => 'video/mp4',
                        'height' => 1080,
                        'size_bytes' => null,
                        'size_formatted' => 'HD MP4',
                        'has_audio' => true,
                        'source_type' => 'direct_url',
                        'url' => $decoded,
                    ]);
                }
            }
        }

        $sdPatterns = [
            '/"(?:playable_url|browser_native_sd_url|sd_src_no_ratelimit|sd_src)"\s*:\s*"([^"]+)"/',
        ];
        foreach ($sdPatterns as $regex) {
            if (preg_match_all($regex, $html, $matches)) {
                foreach ($matches[1] as $raw) {
                    $decoded = $this->unescapeJsonString($raw);
                    $addQuality([
                        'quality' => '360p',
                        'label' => '360p / SD (MP4)',
                        'format' => 'mp4',
                        'mime_type' => 'video/mp4',
                        'height' => 360,
                        'size_bytes' => null,
                        'size_formatted' => 'SD MP4',
                        'has_audio' => true,
                        'source_type' => 'direct_url',
                        'url' => $decoded,
                    ]);
                }
            }
        }

        // Parse mbasic /video_redirect/?src=... direct CDN download links
        if (preg_match_all('#/video_redirect/\?[^"\']*?src=([^"\'&]+)#i', $html, $redirMatches)) {
            foreach ($redirMatches[1] as $encodedSrc) {
                $decoded = urldecode(html_entity_decode($encodedSrc, ENT_QUOTES | ENT_HTML5));
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original MP4 (Mobile)',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 720,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $decoded,
                ]);
            }
        }

        // Parse DASH manifest XML representations for additional resolutions & audio tracks
        $nativeAudio = [];
        if ((bool) config('terabox.facebook.enable_dash', true) && preg_match('/"dash_manifest"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $dashMatch)) {
            $decodedManifest = json_decode('"'.$dashMatch[1].'"');
            $manifestXml = is_string($decodedManifest) ? $decodedManifest : $this->unescapeJsonString($dashMatch[1]);
            [$dashVideos, $dashAudio] = $this->parseDashManifest($manifestXml);
            foreach ($dashVideos as $dv) {
                $addQuality($dv);
            }
            $nativeAudio = $dashAudio;
        }

        // Fallback to og:video meta tag if no other playable stream was extracted
        if ($videoQualities === []) {
            $ogVideo = $this->extractMetaTag($html, 'og:video') ?? $this->extractMetaTag($html, 'og:video:url');
            if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original (MP4)',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 720,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $ogVideo,
                ]);
            }
        }

        if (! (bool) config('terabox.facebook.prefer_hd', true) && count($videoQualities) > 1) {
            usort($videoQualities, static fn (array $a, array $b): int => ($a['height'] ?? 720) <=> ($b['height'] ?? 720));
        }

        return [
            'content_type' => (string) $parsed['type'],
            'video_id' => $videoId,
            'canonical_url' => (string) $parsed['canonical_url'],
            'strategy' => 'facebook_desktop_html',
            'title' => $title,
            'author' => $author,
            'description' => $description,
            'thumbnail' => $thumb,
            'duration_seconds' => $durationSeconds,
            'duration_formatted' => $durationSeconds !== null ? $this->formatDuration($durationSeconds) : null,
            'video_qualities' => $videoQualities,
            'native_audio' => $nativeAudio,
        ];
    }

    /**
     * Extract video & audio representations from an embedded DASH MPD manifest.
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function parseDashManifest(string $xml): array
    {
        $videos = [];
        $audio = [];

        if (! preg_match_all('/<AdaptationSet\b[^>]*>(.*?)<\/AdaptationSet>/is', $xml, $sets)) {
            return [$videos, $audio];
        }

        foreach ($sets[0] as $setXml) {
            $isAudioSet = (bool) preg_match('/contentType=["\']audio["\']|mimeType=["\']audio\//i', $setXml);
            if (! preg_match_all('/<Representation\b([^>]*)>(.*?)<\/Representation>/is', $setXml, $reps, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($reps as $rep) {
                $attrs = $rep[1];
                $inner = $rep[2];
                if (! preg_match('/<BaseURL[^>]*>([^<]+)<\/BaseURL>/i', $inner, $bm)) {
                    continue;
                }
                $baseUrl = html_entity_decode(trim($bm[1]), ENT_QUOTES | ENT_XML1);
                if (! str_starts_with($baseUrl, 'http')) {
                    continue;
                }

                if ($isAudioSet || preg_match('/mimeType=["\']audio\//i', $attrs)) {
                    $bw = preg_match('/bandwidth=["\'](\d+)["\']/', $attrs, $bwm) ? (int) $bwm[1] : 128000;
                    $kbps = max(64, (int) round($bw / 1000));
                    $audio[] = [
                        'format' => 'm4a',
                        'bitrate' => "{$kbps}kbps",
                        'label' => "M4A Audio ({$kbps} kbps Native)",
                        'mime_type' => 'audio/mp4',
                        'size_formatted' => 'Native DASH Audio',
                        'native' => true,
                        'requires_ffmpeg' => false,
                        'available' => true,
                        'url' => $baseUrl,
                    ];

                    continue;
                }

                $height = preg_match('/height=["\'](\d+)["\']/', $attrs, $hm) ? (int) $hm[1] : 720;
                $qLabel = $height >= 1080 ? '1080p' : ($height >= 720 ? '720p' : ($height >= 480 ? '480p' : '360p'));
                $videos[] = [
                    'quality' => $qLabel,
                    'label' => "{$qLabel} (DASH Video)",
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => $height,
                    'size_bytes' => null,
                    'size_formatted' => 'DASH MP4',
                    'has_audio' => false,
                    'source_type' => 'direct_url',
                    'url' => $baseUrl,
                ];
            }
        }

        usort($videos, static fn (array $a, array $b): int => ($b['height'] ?? 0) <=> ($a['height'] ?? 0));

        return [$videos, $audio];
    }

    private function fetchPage(string $url, string $referer = 'https://www.facebook.com/')
    {
        $pool = app(ProxyPoolService::class)->sendWithFailover(
            'facebook',
            'GET',
            $url,
            $this->buildHeaders($referer),
            null,
            (string) (parse_url($url, PHP_URL_PATH) ?: $url),
        );
        if ($pool !== null && $pool['response'] !== null) {
            return $pool['response'];
        }

        return $this->browserHttp($referer)->get($url);
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(string $referer): array
    {
        $fbUa = config('terabox.facebook.user_agent');
        $ua = is_string($fbUa) && trim($fbUa) !== '' ? trim($fbUa) : (string) config('terabox.user_agent');

        $headers = [
            'User-Agent' => $ua,
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Upgrade-Insecure-Requests' => '1',
        ];
        $fbCookie = config('terabox.facebook.cookie');
        if (is_string($fbCookie) && trim($fbCookie) !== '') {
            $headers['Cookie'] = trim($fbCookie);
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
        ];
        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        return Http::withHeaders($this->buildHeaders($referer))->timeout(max(5, (int) config('terabox.timeout', 25)))->withOptions($options);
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
            'strategy' => 'facebook_desktop_html',
            'title' => $parsed['type'] === 'reel' ? 'Facebook Reel' : 'Facebook Video',
            'author' => 'Facebook',
            'description' => null,
            'thumbnail' => null,
            'duration_seconds' => null,
            'duration_formatted' => null,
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
        $fallbackHasTitle = $fallback['title'] !== 'Facebook Video' && $fallback['title'] !== 'Facebook Reel';

        return [
            ...$primary,
            'title' => $fallbackHasTitle ? $fallback['title'] : $primary['title'],
            'author' => $fallback['author'] !== 'Facebook' ? $fallback['author'] : $primary['author'],
            'description' => $fallback['description'] ?? $primary['description'],
            'thumbnail' => MediaExtractorService::sanitizeThumbnailUrl(isset($fallback['thumbnail']) ? (string) $fallback['thumbnail'] : null)
                ?? MediaExtractorService::sanitizeThumbnailUrl(isset($primary['thumbnail']) ? (string) $primary['thumbnail'] : null),
            'duration_seconds' => $fallback['duration_seconds'] ?? $primary['duration_seconds'],
            'duration_formatted' => $fallback['duration_formatted'] ?? $primary['duration_formatted'],
            'video_id' => $primary['video_id'] ?? $fallback['video_id'],
            'video_qualities' => $fallback['video_qualities'],
            'native_audio' => $primary['native_audio'] !== [] ? $primary['native_audio'] : $fallback['native_audio'],
        ];
    }

    /**
     * Extract a real video poster thumbnail from Facebook HTML/JSON without falling back
     * to generic `"uri"` keys that match UI spinner GIFs (`static.xx.fbcdn.net/rsrc.php/...`).
     */
    private function extractThumbnail(string $html): ?string
    {
        $candidates = [
            $this->extractMetaTag($html, 'og:image'),
            $this->extractMetaTag($html, 'twitter:image'),
        ];

        // Nested Facebook Relay JSON: "preferred_thumbnail":{"image":{"uri":"https://..."}}
        if (preg_match_all('/"(?:preferred_thumbnail|thumbnailImage)"\s*:\s*\{[^{}]*"image"\s*:\s*\{[^{}]*"uri"\s*:\s*"([^"]+)"/s', $html, $nm)) {
            foreach ($nm[1] as $raw) {
                $candidates[] = $this->unescapeJsonString($raw);
            }
        }
        if (preg_match_all('/"(?:preferred_thumbnail|thumbnailImage|thumbnail_url|video_thumbnail)"\s*:\s*"([^"]+)"/', $html, $sm)) {
            foreach ($sm[1] as $raw) {
                $candidates[] = $this->unescapeJsonString($raw);
            }
        }

        foreach ($candidates as $candidate) {
            $clean = MediaExtractorService::sanitizeThumbnailUrl($candidate);
            if ($clean !== null) {
                return $clean;
            }
        }

        return null;
    }

    private function extractAuthor(string $html): ?string
    {
        if (preg_match('/"owner"\s*:\s*\{[^}]*?"name"\s*:\s*"([^"]+)"/', $html, $m)) {
            $name = trim($this->unescapeJsonString($m[1]));
            if ($name !== '') {
                return $name;
            }
        }
        if (preg_match('/"owning_profile"\s*:\s*\{[^}]*?"name"\s*:\s*"([^"]+)"/', $html, $m)) {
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
