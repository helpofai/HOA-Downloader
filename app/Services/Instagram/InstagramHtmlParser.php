<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Instagram;

use App\Services\MediaExtractorService;

/**
 * ============================================================================
 * HOA Downloader — Instagram HTML, Embed & JSON Payload Parser
 * ============================================================================
 * Purpose:
 *   Extracts MP4 streams (`video_versions`, `video_url`, `og:video`, embed
 *   captioned video tags, and DASH manifests), metadata, thumbnails, and
 *   durations from public Instagram pages without any third-party API.
 *
 * Related Files:
 *   - app/Services/Instagram/InstagramMediaExtractor.php
 * ============================================================================
 */
class InstagramHtmlParser
{
    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function parseHtmlPayload(string $html, array $parsed): array
    {
        $title = $this->extractTitle($html, (string) ($parsed['type'] ?? 'post'));
        $author = $this->extractAuthor($html) ?? 'Instagram';
        $description = $this->extractMetaTag($html, 'og:description');
        $rawThumb = $this->extractMetaTag($html, 'og:image')
            ?? $this->extractFirstJsonUrl($html, ['display_url', 'thumbnail_src']);
        $thumbnail = MediaExtractorService::sanitizeThumbnailUrl($rawThumb);
        $durationSeconds = $this->extractDurationSeconds($html);

        $videoQualities = [];
        $nativeAudio = [];
        $seenUrls = [];

        $addQuality = static function (array $item) use (&$videoQualities, &$seenUrls): void {
            $u = (string) ($item['url'] ?? '');
            if ($u === '' || ! str_starts_with($u, 'http') || isset($seenUrls[$u])) {
                return;
            }
            $seenUrls[$u] = true;
            $videoQualities[] = $item;
        };

        // 1. Parse structured `video_versions` JSON arrays (multiple resolutions)
        if (preg_match_all('/"video_versions"\s*:\s*(\[.*?\])/s', $html, $vvMatches)) {
            foreach ($vvMatches[1] as $rawArray) {
                $decoded = json_decode($this->fixEscapedJson($rawArray), true);
                if (! is_array($decoded)) {
                    continue;
                }
                foreach ($decoded as $item) {
                    if (! is_array($item) || empty($item['url']) || ! is_string($item['url'])) {
                        continue;
                    }
                    $w = isset($item['width']) ? (int) $item['width'] : 0;
                    $h = isset($item['height']) ? (int) $item['height'] : 0;
                    $labelRes = $h > 0 ? "{$h}p" : ($w > 0 ? "{$w}w" : 'original');
                    $addQuality([
                        'quality' => $this->normalizeQualityTag($h),
                        'label' => $h > 0 ? "{$labelRes} (MP4)" : 'Original (MP4)',
                        'format' => 'mp4',
                        'mime_type' => 'video/mp4',
                        'width' => $w > 0 ? $w : null,
                        'height' => $h > 0 ? $h : null,
                        'size_bytes' => null,
                        'size_formatted' => $h >= 720 ? 'HD MP4' : 'Direct MP4',
                        'has_audio' => true,
                        'source_type' => 'direct_url',
                        'url' => html_entity_decode($item['url'], ENT_QUOTES | ENT_HTML5),
                    ]);
                }
            }
        }

        // 2. Parse classic `video_url` JSON keys (including escaped HTML embed scripts)
        if (preg_match_all('/"(?:video_url|playable_url_quality_hd|playable_url|contentUrl)"\s*:\s*"([^"]+)"/', $html, $vuMatches)) {
            foreach ($vuMatches[1] as $rawUrl) {
                $decodedUrl = $this->unescapeJsonString($rawUrl);
                if (! str_starts_with($decodedUrl, 'http') || ! preg_match('/\.(?:mp4|m3u8)(?:$|\?|#)|cdninstagram|fbcdn/i', $decodedUrl)) {
                    continue;
                }
                $isHls = (bool) preg_match('/\.m3u8(?:$|\?|#)/i', $decodedUrl);
                if ($isHls && ! (bool) config('terabox.instagram.enable_hls', true)) {
                    continue;
                }
                $addQuality([
                    'quality' => $isHls ? 'hls' : 'original',
                    'label' => $isHls ? 'Adaptive HLS (M3U8)' : 'Original (MP4)',
                    'format' => $isHls ? 'm3u8' : 'mp4',
                    'mime_type' => $isHls ? 'application/vnd.apple.mpegurl' : 'video/mp4',
                    'height' => 1080,
                    'size_bytes' => null,
                    'size_formatted' => $isHls ? 'HLS' : 'Direct MP4',
                    'has_audio' => true,
                    'is_hls' => $isHls,
                    'source_type' => $isHls ? 'hls_playlist' : 'direct_url',
                    'url' => $decodedUrl,
                ]);
            }
        }

        // 3. Parse <video src="..."> tag (present on /embed/captioned/ HTML responses)
        if (preg_match_all('/<video[^>]+src=["\'](https?:\/\/[^"\']+)["\']/i', $html, $vtMatches)) {
            foreach ($vtMatches[1] as $rawSrc) {
                $decodedSrc = html_entity_decode($rawSrc, ENT_QUOTES | ENT_HTML5);
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original MP4 (Embed)',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 1080,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $decodedSrc,
                ]);
            }
        }

        // 4. Parse OpenGraph video meta tags
        foreach (['og:video:secure_url', 'og:video', 'og:video:url'] as $metaKey) {
            $ogVideo = $this->extractMetaTag($html, $metaKey);
            if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
                $addQuality([
                    'quality' => 'original',
                    'label' => 'Original (MP4)',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 1080,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $ogVideo,
                ]);
            }
        }

        // 5. Optional DASH audio track extraction
        if (preg_match('/"dash_manifest"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $dm)) {
            $manifestXml = $this->unescapeJsonString($dm[1]);
            if (preg_match_all('/<AdaptationSet[^>]*contentType=["\']audio["\'][^>]*>(.*?)<\/AdaptationSet>/is', $manifestXml, $aSets)) {
                foreach ($aSets[1] as $inner) {
                    if (preg_match('/<BaseURL[^>]*>([^<]+)<\/BaseURL>/i', $inner, $bm)) {
                        $audioUrl = html_entity_decode(trim($bm[1]), ENT_QUOTES | ENT_XML1);
                        if (str_starts_with($audioUrl, 'http')) {
                            $nativeAudio[] = [
                                'format' => 'm4a',
                                'bitrate' => '128kbps',
                                'label' => 'M4A Audio (Native)',
                                'mime_type' => 'audio/mp4',
                                'size_formatted' => 'Native DASH Audio',
                                'native' => true,
                                'requires_ffmpeg' => false,
                                'available' => true,
                                'url' => $audioUrl,
                            ];
                        }
                    }
                }
            }
        }

        // Sort highest resolution first (or ascending if prefer_hd is false)
        $preferHd = (bool) config('terabox.instagram.prefer_hd', true);
        if (count($videoQualities) > 1) {
            usort($videoQualities, static function (array $a, array $b) use ($preferHd): int {
                $ha = (int) ($a['height'] ?? 0);
                $hb = (int) ($b['height'] ?? 0);
                if ($ha === $hb) {
                    return ((int) ! empty($a['is_hls'])) <=> ((int) ! empty($b['is_hls']));
                }

                return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
            });
        }

        return [
            'content_type' => (string) ($parsed['type'] ?? 'post'),
            'video_id' => $parsed['shortcode'] ?? null,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'embed_url' => (string) ($parsed['embed_url'] ?? ''),
            'strategy' => 'instagram_html_json',
            'title' => $title,
            'author' => $author,
            'description' => $description,
            'thumbnail' => $thumbnail,
            'duration_seconds' => $durationSeconds,
            'duration_formatted' => $durationSeconds !== null ? $this->formatDuration($durationSeconds) : null,
            'video_qualities' => $videoQualities,
            'native_audio' => $nativeAudio,
        ];
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function emptyPayload(array $parsed): array
    {
        $type = (string) ($parsed['type'] ?? 'post');

        return [
            'content_type' => $type,
            'video_id' => $parsed['shortcode'] ?? null,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'embed_url' => (string) ($parsed['embed_url'] ?? ''),
            'strategy' => 'instagram_html_json',
            'title' => $type === 'reel' ? 'Instagram Reel' : 'Instagram Video',
            'author' => 'Instagram',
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
    public function mergePayloads(array $primary, array $fallback): array
    {
        $fallbackHasTitle = ! in_array($fallback['title'], ['Instagram Video', 'Instagram Reel'], true);

        return [
            ...$primary,
            'title' => $fallbackHasTitle ? $fallback['title'] : $primary['title'],
            'author' => $fallback['author'] !== 'Instagram' ? $fallback['author'] : $primary['author'],
            'description' => $fallback['description'] ?? $primary['description'],
            'thumbnail' => $fallback['thumbnail'] ?? $primary['thumbnail'],
            'duration_seconds' => $fallback['duration_seconds'] ?? $primary['duration_seconds'],
            'duration_formatted' => $fallback['duration_formatted'] ?? $primary['duration_formatted'],
            'video_qualities' => $fallback['video_qualities'] !== [] ? $fallback['video_qualities'] : $primary['video_qualities'],
            'native_audio' => $primary['native_audio'] !== [] ? $primary['native_audio'] : $fallback['native_audio'],
        ];
    }

    public function looksLikeLoginWall(string $html): bool
    {
        return (bool) preg_match('/loginForm|accounts\/login|"is_logged_in"\s*:\s*false/i', $html)
            && ! str_contains($html, 'video_versions')
            && ! str_contains($html, 'video_url');
    }

    private function extractTitle(string $html, string $type): string
    {
        $raw = $this->extractMetaTag($html, 'og:title');
        if ($raw === null && preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m)) {
            $raw = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        }
        if ($raw !== null) {
            $clean = trim(preg_replace('/\s*\|\s*Instagram\s*$/i', '', $raw) ?? $raw);
            if ($clean !== '' && strtolower($clean) !== 'instagram' && strtolower($clean) !== 'login') {
                return $clean;
            }
        }

        return $type === 'reel' ? 'Instagram Reel' : 'Instagram Video';
    }

    private function extractAuthor(string $html): ?string
    {
        if (preg_match('/"username"\s*:\s*"([A-Za-z0-9._-]{1,40})"/', $html, $m)) {
            return '@'.$m[1];
        }
        if (preg_match('/class=["\'][^"\']*UsernameText[^"\']*["\'][^>]*>([^<]+)</i', $html, $m)) {
            $name = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
            if ($name !== '') {
                return str_starts_with($name, '@') ? $name : '@'.$name;
            }
        }

        return null;
    }

    private function extractDurationSeconds(string $html): ?int
    {
        if (preg_match('/"video_duration"\s*:\s*([0-9]+(?:\.[0-9]+)?)/', $html, $m)) {
            $sec = (int) round((float) $m[1]);
            if ($sec > 0) {
                return $sec;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $keys
     */
    private function extractFirstJsonUrl(string $html, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (preg_match('/"'.preg_quote($k, '/').'"\s*:\s*"([^"]+)"/', $html, $m)) {
                $val = $this->unescapeJsonString($m[1]);
                if (str_starts_with($val, 'http')) {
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

    private function fixEscapedJson(string $raw): string
    {
        if (str_contains($raw, '\"')) {
            return stripslashes($raw);
        }

        return $raw;
    }

    private function unescapeJsonString(string $raw): string
    {
        $decoded = json_decode('"'.$raw.'"');
        if (is_string($decoded)) {
            return html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5);
        }

        return str_replace(['\\/', '\\u0026', '\\"', '&amp;'], ['/', '&', '"', '&'], $raw);
    }

    private function normalizeQualityTag(int $height): string
    {
        if ($height >= 2160) {
            return '4k';
        }
        if ($height >= 1440) {
            return '2k';
        }
        if ($height >= 1080) {
            return '1080p';
        }
        if ($height >= 720) {
            return '720p';
        }
        if ($height >= 480) {
            return '480p';
        }
        if ($height > 0) {
            return "{$height}p";
        }

        return 'original';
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
