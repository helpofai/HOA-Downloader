<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Exceptions\TeraboxException;
use App\Services\Facebook\FacebookMediaExtractor;
use App\Services\Instagram\InstagramMediaExtractor;
use App\Services\Twitter\TwitterMediaExtractor;
use App\Services\Xhamster\XhamsterMediaExtractor;
use App\Services\Xnxx\XnxxMediaExtractor;
use App\Services\YouTube\YouTubeMediaExtractor;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Pure-PHP, zero-third-party-API media extractor supporting TeraBox plus
 * dedicated extractors for YouTube, Facebook, Instagram, X/Twitter, xHamster, and XNXX.
 */
class MediaExtractorService
{
    /**
     * @var array<string, array{label: string, badge: string, placeholder: string}>
     */
    public const PLATFORMS = [
        'auto' => ['label' => 'Auto Detect', 'badge' => 'AUTO', 'placeholder' => 'Paste any TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, or XNXX link...'],
        'terabox' => ['label' => 'TeraBox', 'badge' => 'TB', 'placeholder' => 'https://terabox.com/s/1... or https://dm.terabox.app/sharing/link?surl=...'],
        'youtube' => ['label' => 'YouTube', 'badge' => 'YT', 'placeholder' => 'https://www.youtube.com/watch?v=... or https://youtu.be/...'],
        'facebook' => ['label' => 'Facebook', 'badge' => 'FB', 'placeholder' => 'https://www.facebook.com/watch/?v=... or https://fb.watch/...'],
        'instagram' => ['label' => 'Instagram', 'badge' => 'IG', 'placeholder' => 'https://www.instagram.com/reel/... or /p/...'],
        'twitter' => ['label' => 'X / Twitter', 'badge' => 'X', 'placeholder' => 'https://x.com/user/status/... or https://twitter.com/...'],
        'xhamster' => ['label' => 'xHamster', 'badge' => 'XH', 'placeholder' => 'https://xhamster.com/videos/... or https://xhamster19.com/videos/...'],
        'xnxx' => ['label' => 'XNXX', 'badge' => 'XNXX', 'placeholder' => 'https://www.xnxx.com/video-... or https://www.xnxx2.com/video-...'],
    ];

    private FfmpegService $ffmpeg;

    private FacebookMediaExtractor $facebook;

    private InstagramMediaExtractor $instagram;

    private TwitterMediaExtractor $twitter;

    private XhamsterMediaExtractor $xhamster;

    private XnxxMediaExtractor $xnxx;

    private YouTubeMediaExtractor $youtube;

    public function __construct(
        private TeraboxService $terabox,
        ?FfmpegService $ffmpeg = null,
        ?FacebookMediaExtractor $facebook = null,
        ?XhamsterMediaExtractor $xhamster = null,
        ?YouTubeMediaExtractor $youtube = null,
        ?XnxxMediaExtractor $xnxx = null,
        ?InstagramMediaExtractor $instagram = null,
        ?TwitterMediaExtractor $twitter = null,
    ) {
        $this->ffmpeg = $ffmpeg ?? new FfmpegService;
        $this->facebook = $facebook ?? new FacebookMediaExtractor;
        $this->xhamster = $xhamster ?? new XhamsterMediaExtractor;
        $this->youtube = $youtube ?? new YouTubeMediaExtractor;
        $this->xnxx = $xnxx ?? new XnxxMediaExtractor;
        $this->instagram = $instagram ?? new InstagramMediaExtractor;
        $this->twitter = $twitter ?? new TwitterMediaExtractor;
    }

    public function detectPlatform(string $url, ?string $hint = null): string
    {
        if ($hint !== null && $hint !== '' && $hint !== 'auto' && array_key_exists($hint, self::PLATFORMS)) {
            return $hint;
        }

        $host = strtolower((string) (parse_url(trim($url), PHP_URL_HOST) ?: ''));

        if ($host === '' && preg_match('/^[A-Za-z0-9_-]{6,64}$/', trim($url))) {
            return 'terabox';
        }

        if ($this->matchesHost($host, (array) config('terabox.platform_domains.youtube', ['youtube.com', 'youtu.be']))) {
            return 'youtube';
        }
        if ($this->matchesHost($host, (array) config('terabox.facebook.allowed_hosts', ['facebook.com', 'fb.watch', 'fb.com']))) {
            return 'facebook';
        }
        if ($this->matchesHost($host, array_merge(
            (array) config('terabox.instagram.allowed_hosts', []),
            (array) config('terabox.platform_domains.instagram', ['instagram.com', 'instagr.am'])
        ))) {
            return 'instagram';
        }
        if ($this->matchesHost($host, array_merge(
            (array) config('terabox.twitter.allowed_hosts', []),
            (array) config('terabox.platform_domains.twitter', ['twitter.com', 'x.com', 'fxtwitter.com', 'vxtwitter.com'])
        ))) {
            return 'twitter';
        }
        if ($this->matchesHost($host, (array) config('terabox.xhamster.allowed_hosts', ['xhamster.com', 'xhamster19.com', 'xh.video']))
            || preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host)) {
            return 'xhamster';
        }
        if ($this->matchesHost($host, (array) config('terabox.xnxx.allowed_hosts', ['xnxx.com', 'xnxx2.com', 'xnxx3.com', 'xnxx.tv']))
            || preg_match('/^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i', $host)) {
            return 'xnxx';
        }

        return 'terabox';
    }

    /**
     * @param  list<string>  $domains
     */
    private function matchesHost(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve metadata, video qualities, video formats, and audio formats for a URL.
     *
     * @param  array{platform?: string, dir?: string, pwd?: string|null, cookie?: string|null, bypass_cache?: bool}  $options
     * @return array<string, mixed>
     */
    /**
     * Check whether a given platform is currently enabled by the administrator.
     */
    public static function isPlatformEnabled(string $platform): bool
    {
        $key = strtolower(trim($platform));

        return match ($key) {
            'auto' => true,
            'youtube' => (bool) config('terabox.youtube.enabled', true),
            'facebook' => (bool) config('terabox.facebook.enabled', true),
            'instagram' => (bool) config('terabox.instagram.enabled', true),
            'twitter' => (bool) config('terabox.twitter.enabled', true),
            'xhamster' => (bool) config('terabox.xhamster.enabled', true),
            'xnxx' => (bool) config('terabox.xnxx.enabled', true),
            'terabox' => (bool) config('terabox.platforms_enabled.terabox', true),
            default => true,
        };
    }

    /**
     * Return PLATFORMS filtered down to only enabled platforms (always preserving 'auto').
     *
     * @return array<string, array{label: string, badge: string, placeholder: string}>
     */
    public static function enabledPlatforms(): array
    {
        $filtered = [];
        foreach (self::PLATFORMS as $key => $meta) {
            if ($key === 'auto' || self::isPlatformEnabled($key)) {
                $filtered[$key] = $meta;
            }
        }

        return $filtered;
    }

    public static function sanitizeThumbnailUrl(?string $url): ?string
    {
        $trimmed = trim((string) ($url ?? ''));
        if ($trimmed === '' || ! str_starts_with(strtolower($trimmed), 'http')) {
            return null;
        }
        $path = strtolower((string) (parse_url($trimmed, PHP_URL_PATH) ?: ''));
        $host = strtolower((string) (parse_url($trimmed, PHP_URL_HOST) ?: ''));
        // Reject UI resource bundles (e.g. Facebook static.xx.fbcdn.net/rsrc.php/*.gif spinners),
        // animated loader GIFs, 1x1 tracking pixels, and favicons across all platforms.
        if (str_contains($path, '/rsrc.php/')
            || str_ends_with($path, '.gif')
            || str_ends_with($path, 'favicon.ico')
            || (in_array($host, ['static.xx.fbcdn.net', 'static.cdninstagram.com'], true) && str_contains($path, '/rsrc'))
            || preg_match('#(?:^|/)(?:blank|spacer|pixel|1x1|loading|loader|spinner|placeholder)\.[a-z0-9]+$#i', $path) === 1
        ) {
            return null;
        }

        return $trimmed;
    }

    public function resolve(string $url, array $options = []): array
    {
        $platform = $this->detectPlatform($url, $options['platform'] ?? null);
        if (! self::isPlatformEnabled($platform)) {
            $label = self::PLATFORMS[$platform]['label'] ?? ucfirst($platform);
            throw new TeraboxException("{$label} downloader is currently disabled by the administrator.", 503, null, "{$platform}_disabled");
        }

        return match ($platform) {
            'terabox' => $this->resolveTerabox($url, $options),
            'youtube' => $this->resolveYouTube($url),
            'facebook' => $this->resolveFacebook($url),
            'instagram' => $this->resolveInstagram($url),
            'twitter' => $this->resolveTwitter($url),
            'xhamster' => $this->resolveXhamster($url),
            'xnxx' => $this->resolveXnxx($url),
            default => $this->resolveTerabox($url, $options),
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function resolveTerabox(string $url, array $options): array
    {
        $resolved = $this->terabox->resolve($url, $options);
        $files = $resolved['files'];
        $primary = null;
        foreach ($files as $f) {
            if (empty($f['is_dir'])) {
                $primary = $f;
                break;
            }
        }
        $primary ??= $files[0] ?? null;

        $primaryPublished = ! empty($primary['modified_formatted'])
            ? (string) $primary['modified_formatted']
            : (! empty($primary['modified_at']) ? date('Y-m-d H:i', (int) $primary['modified_at']) : null);
        $primarySizeBytes = (int) ($primary['size_bytes'] ?? $primary['size'] ?? 0);

        $hasHlsSignature = $this->terabox->hasHlsSignature(is_array($resolved['share'] ?? null) ? $resolved['share'] : []);
        $isPrimaryVideo = is_array($primary) && empty($primary['is_dir']) && ! empty($primary['is_video']);

        $videoQualities = [];
        if (is_array($primary) && empty($primary['is_dir'])) {
            $videoQualities[] = [
                'quality' => 'original',
                'label' => 'Original ('.($primary['size_formatted'] ?? 'File').')',
                'format' => strtolower(pathinfo((string) ($primary['filename'] ?? 'mp4'), PATHINFO_EXTENSION) ?: 'mp4'),
                'mime_type' => (string) ($primary['mime_type'] ?? 'video/mp4'),
                'size_bytes' => $primarySizeBytes,
                'size_formatted' => (string) ($primary['size_formatted'] ?? '0 B'),
                'modified_at' => $primary['modified_at'] ?? null,
                'modified_formatted' => $primaryPublished,
                'published_at' => $primaryPublished,
                'has_audio' => true,
                'source_type' => 'terabox_direct',
                'fs_id' => (string) ($primary['fs_id'] ?? ''),
                'url' => $primary['direct_url'] ?? $primary['dlink'] ?? null,
            ];

            if ($isPrimaryVideo && $hasHlsSignature) {
                foreach (['1080', '720', '480'] as $q) {
                    $videoQualities[] = [
                        'quality' => "{$q}p",
                        'label' => "{$q}p (HLS Adaptive)",
                        'format' => 'm3u8',
                        'mime_type' => 'application/vnd.apple.mpegurl',
                        'size_bytes' => null,
                        'size_formatted' => 'Adaptive',
                        'modified_at' => $primary['modified_at'] ?? null,
                        'modified_formatted' => $primaryPublished,
                        'published_at' => $primaryPublished,
                        'has_audio' => true,
                        'source_type' => 'terabox_hls',
                        'hls_quality' => $q,
                        'fs_id' => (string) ($primary['fs_id'] ?? ''),
                        'url' => null,
                    ];
                }
            }
        }

        $tbTranscodeSource = ($primary !== null && empty($primary['is_dir']))
            ? (($primary['direct_url'] ?? $primary['dlink'] ?? null) ?: (! empty($primary['fs_id']) ? 'terabox://lazy' : null))
            : null;

        return [
            'platform' => 'terabox',
            'platform_label' => 'TeraBox',
            'url' => $url,
            'dir' => $resolved['dir'],
            'strategy' => $resolved['strategy'],
            'cached' => $resolved['cached'],
            'hls_available' => $hasHlsSignature,
            'hls_unavailable_reason' => ($isPrimaryVideo && ! $hasHlsSignature)
                ? 'TeraBox did not expose the signed HLS token (1080p/720p/480p) on this request — likely cookie/CAPTCHA gated. Original MP4 download still works; refresh the ndus cookie or relay IP in Admin for HLS qualities.'
                : null,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $primary['filename'] ?? ($resolved['share']['title'] ?? 'TeraBox Share'),
                'author' => ! empty($resolved['share']['uk']) ? 'UK '.$resolved['share']['uk'] : 'TeraBox Share',
                'duration_seconds' => null,
                'duration_formatted' => null,
                'views' => null,
                'published_at' => $primaryPublished,
                'thumbnail' => self::sanitizeThumbnailUrl(isset($primary['thumb']) ? (string) $primary['thumb'] : null),
                'size_bytes' => $primarySizeBytes > 0 ? $primarySizeBytes : null,
                'size_formatted' => ($primary !== null && empty($primary['is_dir'])) ? ($primary['size_formatted'] ?? null) : null,
                'mime_type' => $primary['mime_type'] ?? null,
                'share_id' => $resolved['share']['shareid'] ?: $resolved['surl'],
                'md5' => $primary['md5'] ?? null,
                'file_count' => $resolved['file_count'],
                'description' => null,
            ],
            'files' => $files,
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions([], $tbTranscodeSource, null, $primarySizeBytes, $primaryPublished),
            'video_containers' => $this->buildContainerOptions($primary['filename'] ?? 'video.mp4', $tbTranscodeSource, null, $primarySizeBytes, $primaryPublished),
        ];
    }

    /**
     * Resolve YouTube video/shorts/music metadata & streaming formats via YouTubeMediaExtractor.
     *
     * @return array<string, mixed>
     */
    public function resolveYouTube(string $url): array
    {
        $extracted = $this->youtube->extract($url);
        $title = (string) ($extracted['title'] ?? 'YouTube Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);
        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $publishedAt = $extracted['published_at'] ?? null;

        $firstPlayable = null;
        $firstSizeBytes = 0;
        foreach ($videoQualities as $vq) {
            if (! empty($vq['has_audio'])) {
                $firstPlayable = $vq['url'];
                $firstSizeBytes = (int) ($vq['size_bytes'] ?? 0);
                break;
            }
        }
        $firstPlayable ??= $videoQualities[0]['url'] ?? null;
        if ($firstSizeBytes === 0) {
            $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);
        }

        return [
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'content_type' => $extracted['content_type'] ?? 'video',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'embed_url' => $extracted['embed_url'] ?? null,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'youtube_watch_html',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'YouTube',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => $extracted['views'] ?? null,
                'published_at' => $publishedAt,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => $videoQualities[0]['mime_type'] ?? 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt, $publishedAt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $firstPlayable, $durationSec, $firstSizeBytes, $publishedAt),
            'video_containers' => $this->buildContainerOptions($title.'.mp4', $firstPlayable, $durationSec, $firstSizeBytes, $publishedAt),
            'note' => $extracted['note'] ?? null,
        ];
    }

    /**
     * Resolve public Facebook Video, Watch, Reel, or fb.watch metadata and SD/HD/DASH streams.
     *
     * @return array<string, mixed>
     */
    public function resolveFacebook(string $url): array
    {
        $extracted = $this->facebook->extract($url);
        $title = (string) ($extracted['title'] ?? 'Facebook Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);
        $sourceUrl = $videoQualities[0]['url'] ?? null;

        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $videoQualities = array_map(static function (array $q) use ($durationSec, $durationFmt): array {
            return [
                ...$q,
                'duration_seconds' => $q['duration_seconds'] ?? $durationSec,
                'duration_formatted' => $q['duration_formatted'] ?? $durationFmt,
            ];
        }, $videoQualities);
        $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);

        return [
            'platform' => 'facebook',
            'platform_label' => 'Facebook',
            'content_type' => $extracted['content_type'] ?? 'video',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'facebook_desktop_html',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'Facebook',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $sourceUrl, $durationSec, $firstSizeBytes),
            'video_containers' => $this->buildContainerOptions('facebook-video.mp4', $sourceUrl, $durationSec, $firstSizeBytes),
            'note' => $videoQualities === [] ? 'Facebook did not expose a public video stream (post or reel may be private or require login).' : null,
        ];
    }

    /**
     * Resolve xHamster video/moment metadata, direct MP4 qualities, and adaptive HLS variants.
     *
     * @return array<string, mixed>
     */
    public function resolveXhamster(string $url): array
    {
        $extracted = $this->xhamster->extract($url);
        $title = (string) ($extracted['title'] ?? 'xHamster Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);

        $sourceUrl = null;
        foreach ($videoQualities as $vq) {
            if (($vq['source_type'] ?? '') !== 'xhamster_hls' && ! empty($vq['url'])) {
                $sourceUrl = (string) $vq['url'];
                break;
            }
        }
        $sourceUrl ??= $videoQualities[0]['url'] ?? null;

        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $videoQualities = array_map(static function (array $q) use ($durationSec, $durationFmt): array {
            return [
                ...$q,
                'duration_seconds' => $q['duration_seconds'] ?? $durationSec,
                'duration_formatted' => $q['duration_formatted'] ?? $durationFmt,
            ];
        }, $videoQualities);
        $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);

        return [
            'platform' => 'xhamster',
            'platform_label' => 'xHamster',
            'content_type' => $extracted['content_type'] ?? 'video',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'xhamster_initials_json',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'xHamster',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => $extracted['views'] ?? null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $sourceUrl, $durationSec, $firstSizeBytes),
            'video_containers' => $this->buildContainerOptions('xhamster-video.mp4', $sourceUrl, $durationSec, $firstSizeBytes),
            'note' => $videoQualities === [] ? 'xHamster did not expose a public video stream (enable Mirror/Embed fallback or configure optional Cookie in Admin).' : null,
        ];
    }

    /**
     * Resolve XNXX video/embed metadata, direct MP4 qualities, and adaptive HLS variants across multiple domains.
     *
     * @return array<string, mixed>
     */
    public function resolveXnxx(string $url): array
    {
        $extracted = $this->xnxx->extract($url);
        $title = (string) ($extracted['title'] ?? 'XNXX Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);

        $sourceUrl = null;
        foreach ($videoQualities as $vq) {
            if (($vq['source_type'] ?? '') !== 'xnxx_hls' && ! empty($vq['url'])) {
                $sourceUrl = (string) $vq['url'];
                break;
            }
        }
        $sourceUrl ??= $videoQualities[0]['url'] ?? null;

        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $videoQualities = array_map(static function (array $q) use ($durationSec, $durationFmt): array {
            return [
                ...$q,
                'duration_seconds' => $q['duration_seconds'] ?? $durationSec,
                'duration_formatted' => $q['duration_formatted'] ?? $durationFmt,
            ];
        }, $videoQualities);
        $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);

        return [
            'platform' => 'xnxx',
            'platform_label' => 'XNXX',
            'content_type' => $extracted['content_type'] ?? 'video',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'xnxx_html5player',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'XNXX',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => $extracted['views'] ?? null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $sourceUrl, $durationSec, $firstSizeBytes),
            'video_containers' => $this->buildContainerOptions('xnxx-video.mp4', $sourceUrl, $durationSec, $firstSizeBytes),
            'note' => $videoQualities === [] ? 'XNXX did not expose a public video stream (enable Mirror/Embed fallback or configure optional Cookie in Admin).' : null,
        ];
    }

    /**
     * Resolve public Instagram reel, post, IGTV, or story metadata and MP4/HLS streams.
     *
     * @return array<string, mixed>
     */
    public function resolveInstagram(string $url): array
    {
        $extracted = $this->instagram->extract($url);
        $title = (string) ($extracted['title'] ?? 'Instagram Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);
        $sourceUrl = $videoQualities[0]['url'] ?? null;
        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);

        return [
            'platform' => 'instagram',
            'platform_label' => 'Instagram',
            'content_type' => $extracted['content_type'] ?? 'post',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'embed_url' => $extracted['embed_url'] ?? null,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'instagram_html_json',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'Instagram',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => $videoQualities[0]['mime_type'] ?? 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $sourceUrl, $durationSec, $firstSizeBytes),
            'video_containers' => $this->buildContainerOptions('instagram-video.mp4', $sourceUrl, $durationSec, $firstSizeBytes),
            'note' => $extracted['note'] ?? ($videoQualities === [] ? 'Instagram did not expose a public video stream (may require login or anti-bot verification).' : null),
        ];
    }

    /**
     * Resolve public X / Twitter status video or GIF streams via syndication JSON + HTML fallback.
     *
     * @return array<string, mixed>
     */
    public function resolveTwitter(string $url): array
    {
        $extracted = $this->twitter->extract($url);
        $title = (string) ($extracted['title'] ?? 'X / Twitter Video');
        $videoQualities = $extracted['video_qualities'] ?? [];
        $nativeAudio = $extracted['native_audio'] ?? [];
        $thumb = self::sanitizeThumbnailUrl(isset($extracted['thumbnail']) ? (string) $extracted['thumbnail'] : null);
        $sourceUrl = $videoQualities[0]['url'] ?? null;
        $durationSec = isset($extracted['duration_seconds']) ? (int) $extracted['duration_seconds'] : null;
        $durationFmt = $extracted['duration_formatted'] ?? ($durationSec ? $this->formatDuration($durationSec) : null);
        $publishedAt = $extracted['published_at'] ?? null;
        $firstSizeBytes = (int) ($videoQualities[0]['size_bytes'] ?? 0);

        return [
            'platform' => 'twitter',
            'platform_label' => 'X / Twitter',
            'content_type' => $extracted['content_type'] ?? 'video',
            'video_id' => $extracted['video_id'] ?? null,
            'url' => $extracted['canonical_url'] ?? $url,
            'dir' => '/',
            'strategy' => $extracted['strategy'] ?? 'twitter_syndication_json',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $extracted['author'] ?? 'X / Twitter',
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => null,
                'published_at' => $publishedAt,
                'thumbnail' => $thumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => $videoQualities[0]['mime_type'] ?? 'video/mp4',
                'share_id' => $extracted['video_id'] ?? null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $extracted['description'] ?? null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb, $durationFmt, $publishedAt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudio, $sourceUrl, $durationSec, $firstSizeBytes, $publishedAt),
            'video_containers' => $this->buildContainerOptions('twitter-video.mp4', $sourceUrl, $durationSec, $firstSizeBytes, $publishedAt),
            'note' => $extracted['note'] ?? ($videoQualities === [] ? 'X / Twitter did not expose a direct public video URL.' : null),
        ];
    }

    public function isFfmpegAvailable(): bool
    {
        return $this->ffmpeg->isServerReady();
    }

    /**
     * @return array{server_ready: bool, binary_path: ?string, proc_open_available: bool, browser_wasm_ready: bool, mode: string}
     */
    public function ffmpegStatus(): array
    {
        return $this->ffmpeg->status();
    }

    /**
     * @param  list<array<string, mixed>>  $nativeAudio
     * @return list<array<string, mixed>>
     */
    private function buildAudioOptions(
        array $nativeAudio,
        ?string $sourceVideoUrl,
        ?int $durationSeconds = null,
        int $sourceSizeBytes = 0,
        ?string $modifiedFormatted = null,
    ): array {
        $status = $this->ffmpeg->status();
        $serverReady = $status['server_ready'];
        $browserReady = $status['browser_wasm_ready'];
        $hasSource = $sourceVideoUrl !== null && trim($sourceVideoUrl) !== '';
        $transcodeAvailable = $hasSource && ($serverReady || $browserReady);
        $mode = $serverReady ? 'server' : ($browserReady ? 'browser_wasm' : 'unavailable');
        $modeLabel = $serverReady ? 'Server FFmpeg' : ($browserReady ? 'Browser FFmpeg' : 'Requires FFmpeg');
        $durationFmt = ($durationSeconds !== null && $durationSeconds > 0) ? $this->formatDuration($durationSeconds) : null;
        $options = $nativeAudio;

        foreach (['128', '192', '320', '360'] as $kbps) {
            $estBytes = ($durationSeconds !== null && $durationSeconds > 0)
                ? (int) round(((int) $kbps * 1000 / 8) * $durationSeconds)
                : null;
            $estLabel = $estBytes !== null ? '~'.$this->formatBytes($estBytes) : null;
            $options[] = [
                'format' => 'mp3',
                'bitrate' => "{$kbps}kbps",
                'bitrate_kbps' => (int) $kbps,
                'label' => "MP3 ({$kbps} kbps)",
                'mime_type' => 'audio/mpeg',
                'size_bytes' => $estBytes,
                'size_formatted' => $estLabel ?? ($transcodeAvailable ? $modeLabel : 'Requires FFmpeg'),
                'duration_seconds' => $durationSeconds,
                'duration_formatted' => $durationFmt,
                'published_at' => $modifiedFormatted,
                'native' => false,
                'requires_ffmpeg' => true,
                'transcode_mode' => $mode,
                'available' => $transcodeAvailable,
                'url' => $transcodeAvailable ? $sourceVideoUrl : null,
            ];
        }

        foreach (['m4a', 'opus', 'wav'] as $ext) {
            $alreadyNative = false;
            foreach ($nativeAudio as $n) {
                if (($n['format'] ?? '') === $ext) {
                    $alreadyNative = true;
                    break;
                }
            }
            if (! $alreadyNative) {
                $estKbps = match ($ext) {
                    'm4a' => 128,
                    'opus' => 96,
                    'wav' => 1411,
                    default => 128,
                };
                $estBytes = ($durationSeconds !== null && $durationSeconds > 0)
                    ? (int) round(($estKbps * 1000 / 8) * $durationSeconds)
                    : null;
                $estLabel = $estBytes !== null ? '~'.$this->formatBytes($estBytes) : null;
                $options[] = [
                    'format' => $ext,
                    'bitrate' => $ext === 'wav' ? '1411kbps' : 'original',
                    'bitrate_kbps' => $estKbps,
                    'label' => strtoupper($ext).' Audio',
                    'mime_type' => match ($ext) {
                        'm4a' => 'audio/mp4',
                        'opus' => 'audio/opus',
                        'wav' => 'audio/wav',
                        default => 'audio/mpeg',
                    },
                    'size_bytes' => $estBytes,
                    'size_formatted' => $estLabel ?? ($transcodeAvailable ? $modeLabel : 'Requires FFmpeg'),
                    'duration_seconds' => $durationSeconds,
                    'duration_formatted' => $durationFmt,
                    'published_at' => $modifiedFormatted,
                    'native' => false,
                    'requires_ffmpeg' => true,
                    'transcode_mode' => $mode,
                    'available' => $transcodeAvailable,
                    'url' => $transcodeAvailable ? $sourceVideoUrl : null,
                ];
            }
        }

        return $options;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildContainerOptions(
        string $filename,
        ?string $sourceVideoUrl = null,
        ?int $durationSeconds = null,
        int $sourceSizeBytes = 0,
        ?string $modifiedFormatted = null,
    ): array {
        $nativeExt = strtolower(pathinfo($filename, PATHINFO_EXTENSION) ?: 'mp4');
        $status = $this->ffmpeg->status();
        $serverReady = $status['server_ready'];
        $browserReady = $status['browser_wasm_ready'];
        $hasSource = $sourceVideoUrl !== null && trim($sourceVideoUrl) !== '';
        $durationFmt = ($durationSeconds !== null && $durationSeconds > 0) ? $this->formatDuration($durationSeconds) : null;
        $containers = ['mp4', 'mkv', 'avi', 'webm', 'mov'];
        $out = [];

        foreach ($containers as $ext) {
            $isNative = $ext === $nativeExt;
            $transcodeAvailable = ! $isNative && $hasSource && ($serverReady || $browserReady);
            $mode = $isNative ? 'native' : ($serverReady ? 'server' : ($browserReady ? 'browser_wasm' : 'unavailable'));
            $sizeFormatted = $sourceSizeBytes > 0
                ? ($isNative ? $this->formatBytes($sourceSizeBytes) : '~'.$this->formatBytes($sourceSizeBytes))
                : null;

            $out[] = [
                'format' => $ext,
                'label' => strtoupper($ext).($isNative ? ' (Native)' : ($serverReady ? ' (Server FFmpeg)' : ($browserReady ? ' (Browser FFmpeg)' : ''))),
                'size_bytes' => $sourceSizeBytes > 0 ? $sourceSizeBytes : null,
                'size_formatted' => $sizeFormatted,
                'duration_seconds' => $durationSeconds,
                'duration_formatted' => $durationFmt,
                'published_at' => $modifiedFormatted,
                'native' => $isNative,
                'requires_ffmpeg' => ! $isNative,
                'transcode_mode' => $mode,
                'available' => $isNative || $transcodeAvailable,
                'url' => $transcodeAvailable ? $sourceVideoUrl : null,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $qualities
     * @return list<array<string, mixed>>
     */
    private function qualitiesAsFileEntries(
        string $title,
        array $qualities,
        ?string $thumb,
        ?string $durationFormatted = null,
        ?string $publishedAt = null,
    ): array {
        $entries = [];
        foreach ($qualities as $idx => $q) {
            $ext = (string) ($q['format'] ?? 'mp4');
            $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?: 'video';
            $sizeBytes = (int) ($q['size_bytes'] ?? 0);
            $entries[] = [
                'fs_id' => (string) ($idx + 1),
                'filename' => "{$safeName}_{$q['quality']}.{$ext}",
                'path' => "/{$safeName}.{$ext}",
                'extension' => $ext,
                'size' => $sizeBytes,
                'size_bytes' => $sizeBytes,
                'size_formatted' => (string) ($q['size_formatted'] ?? 'Stream'),
                'duration_formatted' => $q['duration_formatted'] ?? $durationFormatted,
                'modified_formatted' => $q['published_at'] ?? $publishedAt,
                'width' => $q['width'] ?? null,
                'height' => $q['height'] ?? null,
                'fps' => $q['fps'] ?? null,
                'is_dir' => false,
                'is_video' => true,
                'mime_type' => (string) ($q['mime_type'] ?? 'video/mp4'),
                'thumb' => $thumb,
                'direct_url' => $q['url'] ?? null,
                'quality' => $q['quality'],
            ];
        }

        return $entries;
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

        return Http::withHeaders([
            'User-Agent' => (string) config('terabox.user_agent'),
            'Referer' => $referer,
            'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->timeout(max(5, (int) config('terabox.timeout', 25)))->withOptions($options);
    }

    private function extractYouTubeId(string $url): ?string
    {
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?.*v=|shorts\/|embed\/|live\/))([A-Za-z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonVariable(string $html, string $varName): ?array
    {
        $pattern = '/'.preg_quote($varName, '/').'\s*=\s*(\{.+?\})\s*;\s*(?:var\s|let\s|const\s|<\/script>)/s';
        if (preg_match($pattern, $html, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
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

        return is_string($decoded) ? $decoded : str_replace('\\/', '/', $raw);
    }

    private function normalizeQualityTag(string $label, int $height): string
    {
        if ($height >= 4320 || str_contains(strtolower($label), '4320')) {
            return '8k';
        }
        if ($height >= 2160 || str_contains(strtolower($label), '2160')) {
            return '4k';
        }
        if ($height >= 1440 || str_contains(strtolower($label), '1440')) {
            return '2k';
        }
        if ($height > 0) {
            return "{$height}p";
        }

        return strtolower($label);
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
