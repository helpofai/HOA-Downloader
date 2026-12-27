<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xhamster;

class XhamsterHtmlParser
{
    /**
     * Parse xHamster HTML (`window.initials`, `xplayerSettings`, meta tags, video sources).
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function parseHtmlPayload(string $html, array $parsed): array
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
     * Place direct MP4 qualities ahead of HLS variants so Hybrid FFmpeg transcoding uses direct MP4 first.
     *
     * @param  list<array<string, mixed>>  $qualities
     * @return list<array<string, mixed>>
     */
    public function sortQualities(array $qualities): array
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
    public function mergePayloads(array $primary, array $fallback): array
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

    public function detectSoftBlock(string $html): ?string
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

    /**
     * Extract a balanced JS JSON assignment (such as window.initials = {...};).
     *
     * @return array<string, mixed>|null
     */
    public function extractJsonVariable(string $html, string $varName): ?array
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

    public function extractHtmlTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m)) {
            return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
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
