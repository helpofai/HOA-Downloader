<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YtDlp;

/**
 * ============================================================================
 * HOA Downloader — yt-dlp JSON → Platform Extractor Payload Mapper
 * ============================================================================
 * Purpose:
 *   Converts raw `yt-dlp --dump-json` metadata & format arrays into the exact
 *   arrays expected by YouTubeMediaExtractor and XhamsterMediaExtractor so the
 *   existing API contracts, signed media tokens, player, and download buttons
 *   work seamlessly without changing frontend or client apps.
 *
 * Related Files:
 *   - app/Services/YtDlp/YtDlpService.php
 *   - app/Services/YouTube/YouTubeMediaExtractor.php
 *   - app/Services/Xhamster/XhamsterMediaExtractor.php
 * ============================================================================
 */
class YtDlpFormatMapper
{
    // ------------------------------------------------------------------------
    // 1. YouTube Payload Mapping (matches YouTubeMediaExtractor::extract())
    // ------------------------------------------------------------------------
    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function mapYouTube(array $json, string $originalUrl): array
    {
        $videoId = (string) ($json['id'] ?? '');
        $title = (string) ($json['title'] ?? ($videoId !== '' ? "YouTube Video {$videoId}" : 'YouTube Video'));
        $author = (string) ($json['uploader'] ?? $json['channel'] ?? 'YouTube');
        $durationSec = isset($json['duration']) && is_numeric($json['duration']) && (int) $json['duration'] > 0
            ? (int) $json['duration']
            : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $publishedAt = $this->formatUploadDate($json['upload_date'] ?? null);
        $thumbnail = $this->pickBestThumbnail($json);

        $mapped = $this->extractFormats($json, $durationSec, $durationFmt, $publishedAt, (bool) config('terabox.youtube.prefer_hd', true));

        $contentType = str_contains(strtolower($originalUrl), '/shorts/')
            ? 'short'
            : (! empty($json['is_live']) ? 'live' : 'video');

        return [
            'content_type' => $contentType,
            'video_id' => $videoId,
            'canonical_url' => (string) ($json['webpage_url'] ?? $originalUrl),
            'embed_url' => $videoId !== '' ? "https://www.youtube.com/embed/{$videoId}" : '',
            'strategy' => 'ytdlp_engine',
            'title' => $title,
            'author' => $author,
            'description' => isset($json['description']) && is_string($json['description']) ? mb_substr(trim($json['description']), 0, 280) : null,
            'thumbnail' => $thumbnail,
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'views' => isset($json['view_count']) && is_numeric($json['view_count']) ? number_format((int) $json['view_count']) : null,
            'published_at' => $publishedAt,
            'video_qualities' => $mapped['video_qualities'],
            'native_audio' => $mapped['native_audio'],
            'note' => $mapped['video_qualities'] === [] ? 'yt-dlp returned metadata but zero direct playable video URLs.' : null,
        ];
    }

    // ------------------------------------------------------------------------
    // 2. xHamster Payload Mapping (matches XhamsterMediaExtractor::extract())
    // ------------------------------------------------------------------------
    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function mapXhamster(array $json, string $originalUrl): array
    {
        $videoId = isset($json['id']) && $json['id'] !== '' ? (string) $json['id'] : null;
        $durationSec = isset($json['duration']) && is_numeric($json['duration']) && (int) $json['duration'] > 0
            ? (int) $json['duration']
            : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $publishedAt = $this->formatUploadDate($json['upload_date'] ?? null);

        $mapped = $this->extractFormats($json, $durationSec, $durationFmt, $publishedAt, (bool) config('terabox.xhamster.prefer_hd', true), 'xhamster_hls');

        $hlsMaster = null;
        foreach ($mapped['video_qualities'] as $vq) {
            if (($vq['format'] ?? '') === 'm3u8' && ! empty($vq['url'])) {
                $hlsMaster = (string) $vq['url'];
                break;
            }
        }

        return [
            'content_type' => 'video',
            'video_id' => $videoId,
            'canonical_url' => (string) ($json['webpage_url'] ?? $originalUrl),
            'strategy' => 'ytdlp_engine',
            'title' => (string) ($json['title'] ?? 'xHamster Video'),
            'author' => (string) ($json['uploader'] ?? 'xHamster'),
            'description' => isset($json['description']) && is_string($json['description']) ? mb_substr(trim($json['description']), 0, 280) : null,
            'thumbnail' => $this->pickBestThumbnail($json),
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'views' => isset($json['view_count']) && is_numeric($json['view_count']) ? (int) $json['view_count'] : null,
            'hls_master_url' => $hlsMaster,
            'video_qualities' => $mapped['video_qualities'],
            'native_audio' => $mapped['native_audio'],
        ];
    }

    // ------------------------------------------------------------------------
    // 3. XNXX, Instagram & X/Twitter Payload Mapping
    // ------------------------------------------------------------------------
    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function mapXnxx(array $json, string $originalUrl): array
    {
        $videoId = isset($json['id']) && $json['id'] !== '' ? (string) $json['id'] : null;
        $durationSec = isset($json['duration']) && is_numeric($json['duration']) && (int) $json['duration'] > 0 ? (int) $json['duration'] : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $mapped = $this->extractFormats($json, $durationSec, $durationFmt, $this->formatUploadDate($json['upload_date'] ?? null), (bool) config('terabox.xnxx.prefer_hd', true), 'xnxx_hls');

        return [
            'content_type' => 'video',
            'video_id' => $videoId,
            'canonical_url' => (string) ($json['webpage_url'] ?? $originalUrl),
            'strategy' => 'ytdlp_engine',
            'title' => (string) ($json['title'] ?? 'XNXX Video'),
            'author' => (string) ($json['uploader'] ?? 'XNXX'),
            'description' => isset($json['description']) && is_string($json['description']) ? mb_substr(trim($json['description']), 0, 280) : null,
            'thumbnail' => $this->pickBestThumbnail($json),
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'views' => isset($json['view_count']) && is_numeric($json['view_count']) ? (int) $json['view_count'] : null,
            'video_qualities' => $mapped['video_qualities'],
            'native_audio' => $mapped['native_audio'],
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function mapInstagram(array $json, string $originalUrl): array
    {
        $videoId = isset($json['id']) && $json['id'] !== '' ? (string) $json['id'] : null;
        $durationSec = isset($json['duration']) && is_numeric($json['duration']) && (int) $json['duration'] > 0 ? (int) $json['duration'] : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $mapped = $this->extractFormats($json, $durationSec, $durationFmt, $this->formatUploadDate($json['upload_date'] ?? null), (bool) config('terabox.instagram.prefer_hd', true));

        return [
            'content_type' => str_contains(strtolower($originalUrl), '/reel') ? 'reel' : 'post',
            'video_id' => $videoId,
            'canonical_url' => (string) ($json['webpage_url'] ?? $originalUrl),
            'embed_url' => $originalUrl,
            'strategy' => 'ytdlp_engine',
            'title' => (string) ($json['title'] ?? 'Instagram Video'),
            'author' => (string) ($json['uploader'] ?? $json['channel'] ?? 'Instagram'),
            'description' => isset($json['description']) && is_string($json['description']) ? mb_substr(trim($json['description']), 0, 280) : null,
            'thumbnail' => $this->pickBestThumbnail($json),
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'video_qualities' => $mapped['video_qualities'],
            'native_audio' => $mapped['native_audio'],
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function mapTwitter(array $json, string $originalUrl): array
    {
        $videoId = isset($json['id']) && $json['id'] !== '' ? (string) $json['id'] : null;
        $durationSec = isset($json['duration']) && is_numeric($json['duration']) && (int) $json['duration'] > 0 ? (int) $json['duration'] : null;
        $durationFmt = $durationSec !== null ? $this->formatDuration($durationSec) : null;
        $publishedAt = $this->formatUploadDate($json['upload_date'] ?? null);
        $mapped = $this->extractFormats($json, $durationSec, $durationFmt, $publishedAt, (bool) config('terabox.twitter.prefer_hd', true));

        return [
            'content_type' => 'video',
            'video_id' => $videoId,
            'canonical_url' => (string) ($json['webpage_url'] ?? $originalUrl),
            'strategy' => 'ytdlp_engine',
            'title' => (string) ($json['title'] ?? 'X / Twitter Video'),
            'author' => (string) ($json['uploader'] ?? 'X / Twitter'),
            'description' => isset($json['description']) && is_string($json['description']) ? mb_substr(trim($json['description']), 0, 280) : null,
            'thumbnail' => $this->pickBestThumbnail($json),
            'duration_seconds' => $durationSec,
            'duration_formatted' => $durationFmt,
            'published_at' => $publishedAt,
            'video_qualities' => $mapped['video_qualities'],
            'native_audio' => $mapped['native_audio'],
        ];
    }

    // ------------------------------------------------------------------------
    // 4. Shared Format Normalization Helpers
    // ------------------------------------------------------------------------
    /**
     * @param  array<string, mixed>  $json
     * @return array{video_qualities: list<array<string, mixed>>, native_audio: list<array<string, mixed>>}
     */
    private function extractFormats(array $json, ?int $durationSec, ?string $durationFmt, ?string $publishedAt, bool $preferHd, string $hlsSourceType = 'hls_playlist'): array
    {
        $videoQualities = [];
        $nativeAudio = [];
        $seenUrls = [];

        $formats = is_array($json['formats'] ?? null) ? $json['formats'] : [];
        if ($formats === [] && ! empty($json['url'])) {
            $formats = [$json];
        }

        foreach ($formats as $fmt) {
            if (! is_array($fmt) || empty($fmt['url']) || ! is_string($fmt['url'])) {
                continue;
            }
            $streamUrl = $fmt['url'];
            if (! str_starts_with($streamUrl, 'http://') && ! str_starts_with($streamUrl, 'https://')) {
                continue;
            }
            if (isset($seenUrls[$streamUrl])) {
                continue;
            }
            $seenUrls[$streamUrl] = true;

            $protocol = strtolower((string) ($fmt['protocol'] ?? ''));
            $ext = strtolower((string) ($fmt['ext'] ?? 'mp4'));
            $vcodec = strtolower((string) ($fmt['vcodec'] ?? 'none'));
            $acodec = strtolower((string) ($fmt['acodec'] ?? 'none'));
            $isHls = str_contains($protocol, 'm3u8') || str_contains(strtolower($streamUrl), '.m3u8');
            $sizeBytes = isset($fmt['filesize']) && is_numeric($fmt['filesize'])
                ? (int) $fmt['filesize']
                : (isset($fmt['filesize_approx']) && is_numeric($fmt['filesize_approx']) ? (int) $fmt['filesize_approx'] : null);
            $bitrateKbps = isset($fmt['tbr']) && is_numeric($fmt['tbr'])
                ? (int) round((float) $fmt['tbr'])
                : (isset($fmt['abr']) && is_numeric($fmt['abr']) ? (int) round((float) $fmt['abr']) : null);

            $fmtUa = null;
            if (is_array($fmt['http_headers'] ?? null) && ! empty($fmt['http_headers']['User-Agent'])) {
                $fmtUa = (string) $fmt['http_headers']['User-Agent'];
            } elseif (is_array($json['http_headers'] ?? null) && ! empty($json['http_headers']['User-Agent'])) {
                $fmtUa = (string) $json['http_headers']['User-Agent'];
            }

            // Audio-only stream
            if (($vcodec === 'none' || $vcodec === '') && $acodec !== 'none' && $acodec !== '' && ! $isHls) {
                $audioExt = in_array($ext, ['m4a', 'mp3', 'opus', 'webm', 'ogg', 'wav', 'aac'], true) ? ($ext === 'webm' ? 'opus' : $ext) : 'm4a';
                $kbps = $bitrateKbps ?? 128;
                $nativeAudio[] = [
                    'format' => $audioExt,
                    'bitrate' => "{$kbps}kbps",
                    'bitrate_kbps' => $kbps,
                    'codec' => explode('.', $acodec)[0],
                    'label' => strtoupper($audioExt)." ({$kbps} kbps Native • yt-dlp)",
                    'mime_type' => $audioExt === 'mp3' ? 'audio/mpeg' : ($audioExt === 'opus' ? 'audio/opus' : 'audio/mp4'),
                    'size_bytes' => $sizeBytes,
                    'size_formatted' => $sizeBytes ? $this->formatBytes($sizeBytes) : 'Stream',
                    'duration_seconds' => $durationSec,
                    'duration_formatted' => $durationFmt,
                    'published_at' => $publishedAt,
                    'native' => true,
                    'requires_ffmpeg' => false,
                    'user_agent' => $fmtUa,
                    'url' => $streamUrl,
                ];

                continue;
            }

            // Skip storyboard / image formats
            if (in_array($ext, ['mhtml', 'jpg', 'jpeg', 'png', 'webp', 'vtt', 'srv1', 'srv2', 'srv3', 'ttml'], true)) {
                continue;
            }

            $height = isset($fmt['height']) && is_numeric($fmt['height']) ? (int) $fmt['height'] : 0;
            $hasAudio = $acodec !== 'none' && $acodec !== '';
            $qTag = $this->normalizeQualityTag($height, (string) ($fmt['format_note'] ?? ''));
            $outExt = $isHls ? 'm3u8' : (in_array($ext, ['mp4', 'webm', 'mkv', 'mov'], true) ? $ext : 'mp4');
            $mime = $isHls ? 'application/vnd.apple.mpegurl' : ($outExt === 'webm' ? 'video/webm' : 'video/mp4');
            $labelBase = $height > 0 ? "{$height}p" : strtoupper($outExt);

            $videoQualities[] = [
                'quality' => $qTag,
                'label' => $isHls ? "{$labelBase} (HLS • yt-dlp)" : ($hasAudio ? "{$labelBase} (Video+Audio)" : "{$labelBase} (Video Only)"),
                'format' => $outExt,
                'mime_type' => $mime,
                'codec' => ($vcodec !== '' && $vcodec !== 'none') ? explode('.', $vcodec)[0] : null,
                'bitrate_kbps' => $bitrateKbps,
                'width' => isset($fmt['width']) && is_numeric($fmt['width']) ? (int) $fmt['width'] : null,
                'height' => $height > 0 ? $height : null,
                'fps' => isset($fmt['fps']) && is_numeric($fmt['fps']) ? (int) round((float) $fmt['fps']) : null,
                'size_bytes' => $sizeBytes,
                'size_formatted' => $sizeBytes ? $this->formatBytes($sizeBytes) : ($isHls ? 'HLS' : 'Stream'),
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'published_at' => $publishedAt,
                'has_audio' => $hasAudio || $isHls,
                'source_type' => $isHls ? $hlsSourceType : 'direct_url',
                'user_agent' => $fmtUa,
                'url' => $streamUrl,
            ];
        }

        usort($videoQualities, static function (array $a, array $b) use ($preferHd): int {
            $ha = (int) ($a['height'] ?? 0);
            $hb = (int) ($b['height'] ?? 0);
            if ($ha !== $hb) {
                return $preferHd ? ($hb <=> $ha) : ($ha <=> $hb);
            }

            return ((int) ! empty($b['has_audio'])) <=> ((int) ! empty($a['has_audio']));
        });

        usort($nativeAudio, static fn (array $a, array $b): int => ((int) ($b['bitrate_kbps'] ?? 0)) <=> ((int) ($a['bitrate_kbps'] ?? 0)));

        return [
            'video_qualities' => $videoQualities,
            'native_audio' => $nativeAudio,
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function pickBestThumbnail(array $json): ?string
    {
        if (! empty($json['thumbnail']) && is_string($json['thumbnail'])) {
            return $json['thumbnail'];
        }
        $thumbs = is_array($json['thumbnails'] ?? null) ? $json['thumbnails'] : [];
        if ($thumbs === []) {
            return null;
        }
        $last = $thumbs[count($thumbs) - 1] ?? null;

        return is_array($last) && ! empty($last['url']) ? (string) $last['url'] : null;
    }

    private function normalizeQualityTag(int $height, string $note): string
    {
        if ($height >= 4320) {
            return '8k';
        }
        if ($height >= 2160) {
            return '4k';
        }
        if ($height >= 1440) {
            return '2k';
        }
        if ($height > 0) {
            return "{$height}p";
        }
        $clean = strtolower(trim($note));

        return $clean !== '' ? $clean : 'auto';
    }

    private function formatUploadDate(mixed $raw): ?string
    {
        if (! is_string($raw) || preg_match('/^(\d{4})(\d{2})(\d{2})$/', $raw, $m) !== 1) {
            return null;
        }

        return "{$m[1]}-{$m[2]}-{$m[3]}";
    }

    private function formatDuration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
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
