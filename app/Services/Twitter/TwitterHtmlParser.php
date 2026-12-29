<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Twitter;

/**
 * ============================================================================
 * HOA Downloader — X / Twitter Syndication JSON & HTML Payload Parser
 * ============================================================================
 * Purpose:
 *   Parses public X syndication API JSON (`mediaDetails[].video_info.variants`)
 *   and status page HTML (`og:video`, embedded `video_info` JSON) into sorted
 *   direct MP4 qualities (+ optional adaptive HLS `.m3u8` variant).
 *
 * Related Files:
 *   - app/Services/Twitter/TwitterMediaExtractor.php
 * ============================================================================
 */
class TwitterHtmlParser
{
    /**
     * @param  array<string, mixed>  $json
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function parseSyndicationJson(array $json, array $parsed): array
    {
        $user = is_array($json['user'] ?? null) ? $json['user'] : [];
        $screenName = trim((string) ($user['screen_name'] ?? $parsed['username'] ?? ''));
        $authorName = trim((string) ($user['name'] ?? ''));
        $author = $screenName !== '' ? ($authorName !== '' ? "{$authorName} (@{$screenName})" : "@{$screenName}") : 'X / Twitter';

        $rawText = trim((string) ($json['text'] ?? ''));
        $cleanText = trim((string) preg_replace('#https?://t\.co/\S+#i', '', $rawText));
        $title = $cleanText !== '' ? mb_substr($cleanText, 0, 110) : ($screenName !== '' ? "Video by @{$screenName}" : 'X / Twitter Video');
        $publishedAt = null;
        if (! empty($json['created_at']) && is_string($json['created_at'])) {
            $ts = strtotime($json['created_at']);
            $publishedAt = $ts !== false ? date('Y-m-d H:i', $ts) : null;
        }

        $videoQualities = [];
        $seenUrls = [];
        $thumbnail = null;
        $durationSeconds = null;

        $mediaDetails = is_array($json['mediaDetails'] ?? null) ? $json['mediaDetails'] : [];
        if ($mediaDetails === [] && is_array($json['video'] ?? null)) {
            $mediaDetails = [$json['video']];
        }

        foreach ($mediaDetails as $media) {
            if (! is_array($media)) {
                continue;
            }
            $mType = strtolower((string) ($media['type'] ?? ''));
            if ($mType !== 'video' && $mType !== 'animated_gif' && empty($media['video_info']) && empty($media['variants'])) {
                continue;
            }

            if ($thumbnail === null && ! empty($media['media_url_https']) && is_string($media['media_url_https'])) {
                $thumbnail = $media['media_url_https'];
            } elseif ($thumbnail === null && ! empty($media['poster']) && is_string($media['poster'])) {
                $thumbnail = $media['poster'];
            }

            $videoInfo = is_array($media['video_info'] ?? null) ? $media['video_info'] : $media;
            if ($durationSeconds === null && isset($videoInfo['duration_millis']) && is_numeric($videoInfo['duration_millis'])) {
                $ms = (int) $videoInfo['duration_millis'];
                if ($ms > 0) {
                    $durationSeconds = max(1, (int) round($ms / 1000));
                }
            } elseif ($durationSeconds === null && isset($media['durationMs']) && is_numeric($media['durationMs'])) {
                $ms = (int) $media['durationMs'];
                if ($ms > 0) {
                    $durationSeconds = max(1, (int) round($ms / 1000));
                }
            }

            $variants = is_array($videoInfo['variants'] ?? null) ? $videoInfo['variants'] : [];
            foreach ($variants as $variant) {
                if (! is_array($variant)) {
                    continue;
                }
                $streamUrl = (string) ($variant['url'] ?? $variant['src'] ?? '');
                if ($streamUrl === '' || ! str_starts_with($streamUrl, 'http') || isset($seenUrls[$streamUrl])) {
                    continue;
                }
                $contentType = strtolower((string) ($variant['content_type'] ?? $variant['type'] ?? ''));
                $isHls = str_contains($contentType, 'mpegurl') || (bool) preg_match('/\.m3u8(?:$|\?|#)/i', $streamUrl);
                if ($isHls && ! (bool) config('terabox.twitter.enable_hls', true)) {
                    continue;
                }

                $seenUrls[$streamUrl] = true;
                $bitrate = isset($variant['bitrate']) && is_numeric($variant['bitrate']) ? (int) $variant['bitrate'] : 0;
                $kbps = $bitrate > 0 ? (int) round($bitrate / 1000) : null;
                [$w, $h] = $this->parseResolutionFromUrl($streamUrl);
                $qTag = $isHls ? 'hls' : $this->normalizeQualityTag($h, $kbps);

                $estBytes = ($durationSeconds !== null && $kbps !== null && $kbps > 0)
                    ? (int) round(($kbps * 1000 / 8) * $durationSeconds)
                    : null;

                $videoQualities[] = [
                    'quality' => $qTag,
                    'label' => $isHls
                        ? 'Adaptive HLS (M3U8)'
                        : ($h > 0 ? "{$h}p (MP4)" : ($kbps ? "MP4 ({$kbps} kbps)" : 'Original (MP4)')),
                    'format' => $isHls ? 'm3u8' : 'mp4',
                    'mime_type' => $isHls ? 'application/vnd.apple.mpegurl' : 'video/mp4',
                    'width' => $w > 0 ? $w : null,
                    'height' => $h > 0 ? $h : null,
                    'bitrate_kbps' => $kbps,
                    'size_bytes' => $estBytes,
                    'size_formatted' => $isHls ? 'HLS' : ($estBytes !== null ? '~'.$this->formatBytes($estBytes) : ($kbps ? "{$kbps} kbps" : 'Direct MP4')),
                    'duration_seconds' => $durationSeconds,
                    'duration_formatted' => $durationSeconds !== null ? $this->formatDuration($durationSeconds) : null,
                    'published_at' => $publishedAt,
                    'has_audio' => true,
                    'is_hls' => $isHls,
                    'source_type' => $isHls ? 'hls_playlist' : 'direct_url',
                    'url' => $streamUrl,
                ];
            }
        }

        $videoQualities = $this->sortQualities($videoQualities);

        return [
            'content_type' => (string) ($parsed['type'] ?? 'video'),
            'video_id' => $parsed['tweet_id'] ?? ($json['id_str'] ?? null),
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'strategy' => 'twitter_syndication_json',
            'title' => $title,
            'author' => $author,
            'description' => $cleanText !== '' ? $cleanText : null,
            'thumbnail' => $thumbnail,
            'duration_seconds' => $durationSeconds,
            'duration_formatted' => $durationSeconds !== null ? $this->formatDuration($durationSeconds) : null,
            'published_at' => $publishedAt,
            'video_qualities' => $videoQualities,
            'native_audio' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function parseHtmlPayload(string $html, array $parsed): array
    {
        $title = $this->extractMetaTag($html, 'og:title') ?? 'X / Twitter Video';
        $title = trim(preg_replace('/\s+on\s+(?:X|Twitter)\s*$/i', '', html_entity_decode($title, ENT_QUOTES | ENT_HTML5)) ?? $title);
        $thumbnail = $this->extractMetaTag($html, 'og:image');
        $description = $this->extractMetaTag($html, 'og:description');

        $videoQualities = [];
        $seenUrls = [];

        $addQuality = function (string $url, bool $isHls, ?int $kbps = null) use (&$videoQualities, &$seenUrls): void {
            if ($url === '' || ! str_starts_with($url, 'http') || isset($seenUrls[$url])) {
                return;
            }
            if ($isHls && ! (bool) config('terabox.twitter.enable_hls', true)) {
                return;
            }
            $seenUrls[$url] = true;
            [$w, $h] = $this->parseResolutionFromUrl($url);
            $qTag = $isHls ? 'hls' : $this->normalizeQualityTag($h, $kbps);

            $videoQualities[] = [
                'quality' => $qTag,
                'label' => $isHls ? 'Adaptive HLS (M3U8)' : ($h > 0 ? "{$h}p (MP4)" : 'Original (MP4)'),
                'format' => $isHls ? 'm3u8' : 'mp4',
                'mime_type' => $isHls ? 'application/vnd.apple.mpegurl' : 'video/mp4',
                'width' => $w > 0 ? $w : null,
                'height' => $h > 0 ? $h : null,
                'bitrate_kbps' => $kbps,
                'size_bytes' => null,
                'size_formatted' => $isHls ? 'HLS' : 'Direct MP4',
                'has_audio' => true,
                'is_hls' => $isHls,
                'source_type' => $isHls ? 'hls_playlist' : 'direct_url',
                'url' => $url,
            ];
        };

        // 1. Direct video.twimg.com MP4 / M3U8 URLs embedded in script tags or JSON
        $normalizedHtml = str_replace(['\\/', '\\u0026'], ['/', '&'], $html);
        if (preg_match_all('#https?://video\.twimg\.com/[^"\'\s<>\\\\]+?\.(?:mp4|m3u8)(?:\?[^"\'\s<>\\\\]*)?#i', $normalizedHtml, $matches)) {
            foreach ($matches[0] as $raw) {
                $clean = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5);
                $isHls = (bool) preg_match('/\.m3u8(?:$|\?|#)/i', $clean);
                $addQuality($clean, $isHls);
            }
        }

        // 2. OpenGraph video meta tags
        foreach (['og:video:secure_url', 'og:video', 'og:video:url'] as $metaKey) {
            $ogVideo = $this->extractMetaTag($html, $metaKey);
            if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
                $isHls = (bool) preg_match('/\.m3u8(?:$|\?|#)/i', $ogVideo);
                $addQuality($ogVideo, $isHls);
            }
        }

        $videoQualities = $this->sortQualities($videoQualities);

        return [
            'content_type' => (string) ($parsed['type'] ?? 'video'),
            'video_id' => $parsed['tweet_id'] ?? null,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'strategy' => 'twitter_html_meta',
            'title' => $title !== '' ? $title : 'X / Twitter Video',
            'author' => ! empty($parsed['username']) ? '@'.$parsed['username'] : 'X / Twitter',
            'description' => $description,
            'thumbnail' => $thumbnail,
            'duration_seconds' => null,
            'duration_formatted' => null,
            'published_at' => null,
            'video_qualities' => $videoQualities,
            'native_audio' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function emptyPayload(array $parsed): array
    {
        return [
            'content_type' => (string) ($parsed['type'] ?? 'video'),
            'video_id' => $parsed['tweet_id'] ?? null,
            'canonical_url' => (string) ($parsed['canonical_url'] ?? ''),
            'strategy' => 'twitter_syndication_json',
            'title' => 'X / Twitter Video',
            'author' => ! empty($parsed['username']) ? '@'.$parsed['username'] : 'X / Twitter',
            'description' => null,
            'thumbnail' => null,
            'duration_seconds' => null,
            'duration_formatted' => null,
            'published_at' => null,
            'video_qualities' => [],
            'native_audio' => [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $qualities
     * @return list<array<string, mixed>>
     */
    private function sortQualities(array $qualities): array
    {
        $preferHd = (bool) config('terabox.twitter.prefer_hd', true);
        usort($qualities, static function (array $a, array $b) use ($preferHd): int {
            // Direct MP4 always precedes adaptive HLS playlists
            $hlsCmp = ((int) ! empty($a['is_hls'])) <=> ((int) ! empty($b['is_hls']));
            if ($hlsCmp !== 0) {
                return $hlsCmp;
            }
            $ha = (int) ($a['height'] ?? 0);
            $hb = (int) ($b['height'] ?? 0);
            if ($ha !== $hb) {
                return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
            }
            $ba = (int) ($a['bitrate_kbps'] ?? 0);
            $bb = (int) ($b['bitrate_kbps'] ?? 0);

            return $preferHd ? ($bb <=> $ba) : ($ba <=> $bb);
        });

        return $qualities;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseResolutionFromUrl(string $url): array
    {
        if (preg_match('#/(\d{2,4})x(\d{2,4})/#', $url, $m)) {
            $w = (int) $m[1];
            $h = (int) $m[2];

            return [$w, $h];
        }

        return [0, 0];
    }

    private function normalizeQualityTag(int $height, ?int $kbps): string
    {
        if ($height >= 2160) {
            return '4k';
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
        if ($kbps !== null && $kbps >= 2000) {
            return '1080p';
        }
        if ($kbps !== null && $kbps >= 800) {
            return '720p';
        }
        if ($kbps !== null && $kbps > 0) {
            return '360p';
        }

        return 'original';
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
