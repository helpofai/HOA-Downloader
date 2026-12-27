<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xnxx;

/**
 * ============================================================================
 * HOA Downloader — XNXX HTML & HLS Playlist Parser
 * ============================================================================
 * Purpose:
 *   Extracts metadata and playable MP4/HLS video streams from XNXX watch and
 *   embed HTML pages (`html5player.setVideoUrl*`, JSON-LD, OpenGraph, `<source>`),
 *   plus parses adaptive HLS master playlists into discrete quality variants.
 *
 * Related Files:
 *   - app/Services/Xnxx/XnxxMediaExtractor.php
 *   - app/Services/Xnxx/XnxxHttpClient.php
 * ============================================================================
 */
class XnxxHtmlParser
{
    /**
     * Parse an XNXX watch or embed HTML page into normalized media metadata & streams.
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function parseHtmlPayload(string $html, array $parsed): array
    {
        // 1. Metadata extraction (html5player setters -> JSON-LD -> OpenGraph -> HTML title)
        $jsonLd = $this->extractVideoObjectJsonLd($html);

        $title = $this->extractPlayerCallString($html, 'setVideoTitle')
            ?? (is_string($jsonLd['name'] ?? null) ? $jsonLd['name'] : null)
            ?? $this->extractMetaTag($html, 'og:title')
            ?? $this->extractHtmlTitle($html)
            ?? 'XNXX Video';
        $title = trim(preg_replace('/\s*[-|]\s*XNXX(?:\.\w+)?\s*$/i', '', html_entity_decode($title, ENT_QUOTES | ENT_HTML5)) ?? 'XNXX Video');
        if ($title === '') {
            $title = 'XNXX Video';
        }

        $thumb = $this->extractPlayerCallString($html, 'setThumbUrl169')
            ?? $this->extractPlayerCallString($html, 'setThumbUrl')
            ?? $this->extractPlayerCallString($html, 'setThumbSlideBig')
            ?? $this->extractJsonLdThumbnail($jsonLd)
            ?? $this->extractMetaTag($html, 'og:image');

        $author = $this->extractPlayerCallString($html, 'setUploaderName')
            ?? (is_string($jsonLd['author']['name'] ?? null) ? $jsonLd['author']['name'] : null)
            ?? (is_string($jsonLd['uploadDate'] ?? null) ? 'XNXX' : null)
            ?? 'XNXX';

        $description = (is_string($jsonLd['description'] ?? null) ? trim($jsonLd['description']) : null)
            ?? $this->extractMetaTag($html, 'og:description');

        $durationSec = null;
        if (is_string($jsonLd['duration'] ?? null)) {
            $durationSec = $this->parseIsoDuration($jsonLd['duration']);
        }
        if ($durationSec === null) {
            $metaDuration = $this->extractMetaTag($html, 'og:duration');
            if ($metaDuration !== null && is_numeric($metaDuration)) {
                $durationSec = (int) $metaDuration;
            }
        }
        if ($durationSec === null && preg_match('/"duration"\s*:\s*(\d+)/', $html, $dm)) {
            $durationSec = (int) $dm[1];
        }

        $views = null;
        if (isset($jsonLd['interactionStatistic']['userInteractionCount']) && is_numeric($jsonLd['interactionStatistic']['userInteractionCount'])) {
            $views = (int) $jsonLd['interactionStatistic']['userInteractionCount'];
        } elseif (preg_match('/"views"\s*:\s*(\d+)/', $html, $vm)) {
            $views = (int) $vm[1];
        }

        $videoId = $parsed['id']
            ?? $this->extractPlayerCallString($html, 'setId')
            ?? null;

        // 2. Stream extraction (direct MP4 high/low + adaptive HLS master playlist)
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

        $highMp4 = $this->extractPlayerCallString($html, 'setVideoUrlHigh');
        if ($highMp4 !== null && str_starts_with($highMp4, 'http')) {
            $height = $this->parseHeight('', $highMp4) ?: 720;
            $addQuality([
                'quality' => 'high',
                'label' => "High ({$height}p MP4)",
                'format' => 'mp4',
                'mime_type' => 'video/mp4',
                'height' => $height,
                'size_bytes' => null,
                'size_formatted' => 'Direct MP4',
                'has_audio' => true,
                'source_type' => 'direct_url',
                'url' => $highMp4,
            ]);
        }

        $lowMp4 = $this->extractPlayerCallString($html, 'setVideoUrlLow');
        if ($lowMp4 !== null && str_starts_with($lowMp4, 'http')) {
            $height = $this->parseHeight('', $lowMp4) ?: 360;
            $addQuality([
                'quality' => 'low',
                'label' => "Low ({$height}p MP4)",
                'format' => 'mp4',
                'mime_type' => 'video/mp4',
                'height' => $height,
                'size_bytes' => null,
                'size_formatted' => 'Direct MP4',
                'has_audio' => true,
                'source_type' => 'direct_url',
                'url' => $lowMp4,
            ]);
        }

        $hlsCandidate = $this->extractPlayerCallString($html, 'setVideoHLS');
        if ($hlsCandidate !== null && str_starts_with($hlsCandidate, 'http')) {
            $hlsMasterUrl = $hlsCandidate;
        }

        // 3. Fallback: JSON-LD contentUrl, OpenGraph video, or inline .mp4 / .m3u8 URLs
        if ($videoQualities === [] && is_string($jsonLd['contentUrl'] ?? null) && str_starts_with($jsonLd['contentUrl'], 'http')) {
            $cUrl = (string) $jsonLd['contentUrl'];
            if (str_contains(strtolower($cUrl), '.m3u8')) {
                $hlsMasterUrl ??= $cUrl;
            } else {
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
                    'url' => $cUrl,
                ]);
            }
        }

        if ($videoQualities === []) {
            $ogVideo = $this->extractMetaTag($html, 'og:video') ?? $this->extractMetaTag($html, 'og:video:url');
            if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
                if (str_contains(strtolower($ogVideo), '.m3u8')) {
                    $hlsMasterUrl ??= $ogVideo;
                } else {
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
                }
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

        if ($hlsMasterUrl === null && preg_match('/(https?:\\\\?\/\\\\?\/[A-Za-z0-9._~:%+\/-]+\.m3u8(?:\?[^"\'\s<>]*)?)/i', $html, $hm)) {
            $hlsMasterUrl = $this->unescapeJsonString($hm[1]);
        }

        if ($videoQualities === [] && $hlsMasterUrl !== null && (bool) config('terabox.xnxx.enable_hls', true)) {
            $addQuality([
                'quality' => 'hls_auto',
                'label' => 'Adaptive HLS (M3U8)',
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'height' => 720,
                'size_bytes' => null,
                'size_formatted' => 'Adaptive HLS',
                'has_audio' => true,
                'source_type' => 'xnxx_hls',
                'url' => $hlsMasterUrl,
            ]);
        }

        return [
            'content_type' => (string) ($parsed['type'] ?? 'video'),
            'video_id' => $videoId,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'strategy' => 'xnxx_html5player',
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
     * Parse an HLS master M3U8 playlist into discrete quality variants sorted highest first.
     *
     * @return list<array<string, mixed>>
     */
    public function parseMasterVariants(string $playlistBody, string $masterUrl, ?int $durationSeconds = null): array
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
                'source_type' => 'xnxx_hls',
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
            $bitrateKbps = $bandwidth > 0 ? (int) round($bandwidth / 1000) : null;
            $estimatedBytes = ($bandwidth > 0 && $durationSeconds !== null && $durationSeconds > 0)
                ? (int) round(($bandwidth / 8) * $durationSeconds)
                : null;

            $variants[] = [
                'quality' => $qTag,
                'label' => strtoupper($qTag).' (MP4 / HLS)',
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'width' => $width,
                'height' => $height ?: 720,
                'bandwidth' => $bandwidth,
                'bitrate_kbps' => $bitrateKbps,
                'size_bytes' => $estimatedBytes,
                'size_formatted' => $estimatedBytes !== null ? '~'.$this->formatBytes($estimatedBytes) : 'HLS Stream',
                'has_audio' => true,
                'source_type' => 'xnxx_hls',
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
    public function mergeUniqueQualities(array $existing, array $incoming): array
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
     * Sort qualities with direct MP4 streams ahead of adaptive HLS variants.
     *
     * @param  list<array<string, mixed>>  $qualities
     * @return list<array<string, mixed>>
     */
    public function sortQualities(array $qualities): array
    {
        $preferHd = (bool) config('terabox.xnxx.prefer_hd', true);

        usort($qualities, static function (array $a, array $b) use ($preferHd): int {
            $aHls = ($a['source_type'] ?? '') === 'xnxx_hls' ? 1 : 0;
            $bHls = ($b['source_type'] ?? '') === 'xnxx_hls' ? 1 : 0;
            if ($aHls !== $bHls) {
                return $aHls <=> $bHls;
            }

            $ha = (int) ($a['height'] ?? 720);
            $hb = (int) ($b['height'] ?? 720);

            return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
        });

        return array_values($qualities);
    }

    public function resolveRelativeUrl(string $target, string $base): string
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
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function emptyPayload(array $parsed): array
    {
        return [
            'content_type' => (string) ($parsed['type'] ?? 'video'),
            'video_id' => $parsed['id'] ?? null,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'strategy' => 'xnxx_html5player',
            'title' => 'XNXX Video',
            'author' => 'XNXX',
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
    public function mergePayloads(array $primary, array $fallback): array
    {
        $fallbackHasTitle = ($fallback['title'] ?? 'XNXX Video') !== 'XNXX Video';

        return [
            ...$primary,
            'title' => $fallbackHasTitle ? $fallback['title'] : $primary['title'],
            'author' => ($fallback['author'] ?? 'XNXX') !== 'XNXX' ? $fallback['author'] : $primary['author'],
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

    public function detectSoftBlock(string $html): ?string
    {
        // Real XNXX pages contain html5player.setVideoUrl* or setVideoHLS — do not false-positive on footer warnings.
        if (str_contains($html, 'setVideoUrlHigh') || str_contains($html, 'setVideoUrlLow') || str_contains($html, 'setVideoHLS')) {
            return null;
        }

        $lower = strtolower($html);
        $patterns = [
            'Cloudflare/bot challenge' => ['cf-challenge', 'just a moment...', 'attention required! | cloudflare', 'challenge-platform', 'turnstile'],
            'geo-restriction' => ['not available in your country', 'blocked in your country', 'restricted in your region', 'geo-blocked'],
            'age verification gate' => ['verify your age', 'age verification', 'are you 18'],
            'removed or private video' => ['video has been deleted', 'this video is deleted', 'video not found', 'page not found'],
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

    public function extractHtmlTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m)) {
            return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
        }

        return null;
    }

    /**
     * Extract string argument from `html5player.<method>('...')` calls.
     */
    private function extractPlayerCallString(string $html, string $method): ?string
    {
        $pattern = '/html5player\.'.preg_quote($method, '/').'\s*\(\s*([\'"])(.*?)\1\s*\)/s';
        if (preg_match($pattern, $html, $m)) {
            $value = trim($this->unescapeJsonString($m[2]));

            return $value !== '' ? $value : null;
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractVideoObjectJsonLd(string $html): ?array
    {
        if (! preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            return null;
        }

        foreach ($matches[1] as $raw) {
            $decoded = json_decode(trim($raw), true);
            if (! is_array($decoded)) {
                continue;
            }
            if (($decoded['@type'] ?? '') === 'VideoObject') {
                return $decoded;
            }
            if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                foreach ($decoded['@graph'] as $node) {
                    if (is_array($node) && ($node['@type'] ?? '') === 'VideoObject') {
                        return $node;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $jsonLd
     */
    private function extractJsonLdThumbnail(?array $jsonLd): ?string
    {
        if ($jsonLd === null || ! isset($jsonLd['thumbnailUrl'])) {
            return null;
        }
        $t = $jsonLd['thumbnailUrl'];
        if (is_string($t) && str_starts_with($t, 'http')) {
            return $t;
        }
        if (is_array($t)) {
            foreach ($t as $item) {
                if (is_string($item) && str_starts_with($item, 'http')) {
                    return $item;
                }
            }
        }

        return null;
    }

    private function parseIsoDuration(string $iso): ?int
    {
        if (! preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/i', trim($iso), $m)) {
            return null;
        }
        $h = (int) ($m[1] ?? 0);
        $min = (int) ($m[2] ?? 0);
        $s = (int) ($m[3] ?? 0);
        $total = ($h * 3600) + ($min * 60) + $s;

        return $total > 0 ? $total : null;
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

        return str_replace(['\\/', '\\u0026', '\\"', "\\'", '&amp;'], ['/', '&', '"', "'", '&'], $raw);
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
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $bytes;
        $i = 0;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return number_format($size, $i === 0 ? 0 : 1).' '.$units[$i];
    }
}
