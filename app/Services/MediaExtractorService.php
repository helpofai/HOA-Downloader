<?php

namespace App\Services;

use App\Exceptions\TeraboxException;
use App\Services\Facebook\FacebookMediaExtractor;
use App\Services\Xhamster\XhamsterMediaExtractor;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Pure-PHP, zero-third-party-API media extractor supporting TeraBox plus direct
 * public page/player parsing for YouTube, Facebook, Instagram, TikTok, and X.
 */
class MediaExtractorService
{
    /**
     * @var array<string, array{label: string, badge: string, placeholder: string}>
     */
    public const PLATFORMS = [
        'auto' => ['label' => 'Auto Detect', 'badge' => 'AUTO', 'placeholder' => 'Paste any TeraBox, YouTube, Facebook, Instagram, TikTok, or X link...'],
        'terabox' => ['label' => 'TeraBox', 'badge' => 'TB', 'placeholder' => 'https://terabox.com/s/1... or https://dm.terabox.app/sharing/link?surl=...'],
        'youtube' => ['label' => 'YouTube', 'badge' => 'YT', 'placeholder' => 'https://www.youtube.com/watch?v=... or https://youtu.be/...'],
        'facebook' => ['label' => 'Facebook', 'badge' => 'FB', 'placeholder' => 'https://www.facebook.com/watch/?v=... or https://fb.watch/...'],
        'instagram' => ['label' => 'Instagram', 'badge' => 'IG', 'placeholder' => 'https://www.instagram.com/reel/... or /p/...'],
        'tiktok' => ['label' => 'TikTok', 'badge' => 'TT', 'placeholder' => 'https://www.tiktok.com/@user/video/...'],
        'twitter' => ['label' => 'X / Twitter', 'badge' => 'X', 'placeholder' => 'https://x.com/user/status/... or https://twitter.com/...'],
        'xhamster' => ['label' => 'xHamster', 'badge' => 'XH', 'placeholder' => 'https://xhamster.com/videos/... or https://xhamster19.com/videos/...'],
    ];

    private FfmpegService $ffmpeg;

    private FacebookMediaExtractor $facebook;

    private XhamsterMediaExtractor $xhamster;

    public function __construct(
        private TeraboxService $terabox,
        ?FfmpegService $ffmpeg = null,
        ?FacebookMediaExtractor $facebook = null,
        ?XhamsterMediaExtractor $xhamster = null,
    ) {
        $this->ffmpeg = $ffmpeg ?? new FfmpegService;
        $this->facebook = $facebook ?? new FacebookMediaExtractor;
        $this->xhamster = $xhamster ?? new XhamsterMediaExtractor;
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
        if ($this->matchesHost($host, (array) config('terabox.platform_domains.instagram', ['instagram.com', 'instagr.am']))) {
            return 'instagram';
        }
        if ($this->matchesHost($host, (array) config('terabox.platform_domains.tiktok', ['tiktok.com']))) {
            return 'tiktok';
        }
        if ($this->matchesHost($host, (array) config('terabox.platform_domains.twitter', ['twitter.com', 'x.com']))) {
            return 'twitter';
        }
        if ($this->matchesHost($host, (array) config('terabox.xhamster.allowed_hosts', ['xhamster.com', 'xhamster19.com', 'xh.video']))
            || preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host)) {
            return 'xhamster';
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
    public function resolve(string $url, array $options = []): array
    {
        $platform = $this->detectPlatform($url, $options['platform'] ?? null);

        return match ($platform) {
            'terabox' => $this->resolveTerabox($url, $options),
            'youtube' => $this->resolveYouTube($url),
            'facebook' => $this->resolveFacebook($url),
            'instagram' => $this->resolveInstagram($url),
            'tiktok' => $this->resolveGenericSocial('tiktok', $url),
            'twitter' => $this->resolveGenericSocial('twitter', $url),
            'xhamster' => $this->resolveXhamster($url),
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

            if (! empty($primary['is_video'])) {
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
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $primary['filename'] ?? ($resolved['share']['title'] ?? 'TeraBox Share'),
                'author' => ! empty($resolved['share']['uk']) ? 'UK '.$resolved['share']['uk'] : 'TeraBox Share',
                'duration_seconds' => null,
                'duration_formatted' => null,
                'views' => null,
                'published_at' => $primaryPublished,
                'thumbnail' => $primary['thumb'] ?? null,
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
     * Resolve YouTube video metadata & streaming formats directly via YouTube's public watch/player endpoint.
     *
     * @return array<string, mixed>
     */
    private function resolveYouTube(string $url): array
    {
        $videoId = $this->extractYouTubeId($url);
        if ($videoId === null) {
            throw new TeraboxException('Could not extract YouTube video ID from URL.', 400, null, 'invalid_parameter');
        }

        $watchResp = $this->browserHttp('https://www.youtube.com/')->get("https://www.youtube.com/watch?v={$videoId}");
        if (! $watchResp->successful()) {
            throw new TeraboxException("Unable to fetch YouTube page (HTTP {$watchResp->status()}).", 502, null, 'upstream_unavailable');
        }

        $html = $watchResp->body();
        $playerJson = $this->extractJsonVariable($html, 'ytInitialPlayerResponse');

        // Fallback to YouTube's own InnerTube Android/Web player endpoint if streamingData is absent
        if (! is_array($playerJson) || empty($playerJson['streamingData'])) {
            $apiKey = null;
            if (preg_match('/"INNERTUBE_API_KEY"\s*:\s*"([^"]+)"/', $html, $m)) {
                $apiKey = $m[1];
            }

            if ($apiKey !== null) {
                $innerResp = $this->browserHttp('https://www.youtube.com/')
                    ->post("https://www.youtube.com/youtubei/v1/player?key={$apiKey}", [
                        'videoId' => $videoId,
                        'context' => [
                            'client' => [
                                'clientName' => 'ANDROID',
                                'clientVersion' => '19.44.38',
                                'androidSdkVersion' => 34,
                                'hl' => 'en',
                                'gl' => 'US',
                            ],
                        ],
                    ]);
                if ($innerResp->successful() && is_array($innerResp->json())) {
                    $playerJson = $innerResp->json();
                }
            }
        }

        $details = is_array($playerJson['videoDetails'] ?? null) ? $playerJson['videoDetails'] : [];
        $micro = is_array($playerJson['microformat']['playerMicroformatRenderer'] ?? null)
            ? $playerJson['microformat']['playerMicroformatRenderer']
            : [];

        $title = (string) ($details['title'] ?? $this->extractMetaTag($html, 'og:title') ?? "YouTube Video {$videoId}");
        $author = (string) ($details['author'] ?? $micro['ownerChannelName'] ?? 'YouTube');
        $durationSec = isset($details['lengthSeconds']) ? (int) $details['lengthSeconds'] : null;
        $thumbs = is_array($details['thumbnail']['thumbnails'] ?? null) ? $details['thumbnail']['thumbnails'] : [];
        $bestThumb = ! empty($thumbs) ? ($thumbs[count($thumbs) - 1]['url'] ?? null) : $this->extractMetaTag($html, 'og:image');

        $streamingData = is_array($playerJson['streamingData'] ?? null) ? $playerJson['streamingData'] : [];
        $rawFormats = array_merge(
            is_array($streamingData['formats'] ?? null) ? $streamingData['formats'] : [],
            is_array($streamingData['adaptiveFormats'] ?? null) ? $streamingData['adaptiveFormats'] : []
        );

        $videoQualities = [];
        $nativeAudioFormats = [];

        $durationFmt = $durationSec ? $this->formatDuration($durationSec) : null;
        $publishedAt = $micro['publishDate'] ?? null;

        foreach ($rawFormats as $fmt) {
            if (! is_array($fmt) || empty($fmt['url'])) {
                continue;
            }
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
                    'url' => (string) $fmt['url'],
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
                    'url' => (string) $fmt['url'],
                ];
            }
        }

        usort($videoQualities, static fn (array $a, array $b): int => ((int) ($b['height'] ?? 0)) <=> ((int) ($a['height'] ?? 0)));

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
            'url' => $url,
            'dir' => '/',
            'strategy' => 'direct_html_player',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => $title,
                'author' => $author,
                'duration_seconds' => $durationSec,
                'duration_formatted' => $durationFmt,
                'views' => isset($details['viewCount']) ? number_format((int) $details['viewCount']) : null,
                'published_at' => $publishedAt,
                'thumbnail' => $bestThumb,
                'size_bytes' => $firstSizeBytes > 0 ? $firstSizeBytes : null,
                'size_formatted' => $videoQualities[0]['size_formatted'] ?? null,
                'mime_type' => $videoQualities[0]['mime_type'] ?? 'video/mp4',
                'share_id' => $videoId,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => isset($details['shortDescription']) ? mb_substr((string) $details['shortDescription'], 0, 260) : null,
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $bestThumb, $durationFmt, $publishedAt),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions($nativeAudioFormats, $firstPlayable, $durationSec, $firstSizeBytes, $publishedAt),
            'video_containers' => $this->buildContainerOptions($title.'.mp4', $firstPlayable, $durationSec, $firstSizeBytes, $publishedAt),
            'note' => $videoQualities === []
                ? 'YouTube returned ciphered/protected streams for this video without an external JS solver.'
                : null,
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
        $thumb = $extracted['thumbnail'] ?? null;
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
        $thumb = $extracted['thumbnail'] ?? null;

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
     * Resolve public Instagram reel/post metadata and MP4 URL directly from page HTML.
     *
     * @return array<string, mixed>
     */
    private function resolveInstagram(string $url): array
    {
        $resp = $this->browserHttp('https://www.instagram.com/')->get($url);
        if (! $resp->successful()) {
            throw new TeraboxException("Unable to fetch Instagram page (HTTP {$resp->status()}).", 502, null, 'upstream_unavailable');
        }

        $html = $resp->body();
        $title = $this->extractMetaTag($html, 'og:title') ?? 'Instagram Video';
        $thumb = $this->extractMetaTag($html, 'og:image');

        $videoQualities = [];
        $ogVideo = $this->extractMetaTag($html, 'og:video');
        if ($ogVideo !== null && str_starts_with($ogVideo, 'http')) {
            $videoQualities[] = [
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
            ];
        } elseif (preg_match('/"video_url"\s*:\s*"([^"]+)"/', $html, $m)) {
            $decodedUrl = $this->unescapeJsonString($m[1]);
            if (str_starts_with($decodedUrl, 'http')) {
                $videoQualities[] = [
                    'quality' => 'original',
                    'label' => 'Original (MP4)',
                    'format' => 'mp4',
                    'mime_type' => 'video/mp4',
                    'height' => 1080,
                    'size_bytes' => null,
                    'size_formatted' => 'Direct MP4',
                    'has_audio' => true,
                    'source_type' => 'direct_url',
                    'url' => $decodedUrl,
                ];
            }
        }

        return [
            'platform' => 'instagram',
            'platform_label' => 'Instagram',
            'url' => $url,
            'dir' => '/',
            'strategy' => 'direct_html',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5),
                'author' => 'Instagram',
                'duration_seconds' => null,
                'duration_formatted' => null,
                'views' => null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_formatted' => null,
                'mime_type' => 'video/mp4',
                'share_id' => null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $this->extractMetaTag($html, 'og:description'),
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions([], $videoQualities[0]['url'] ?? null),
            'video_containers' => $this->buildContainerOptions('instagram-video.mp4', $videoQualities[0]['url'] ?? null),
            'note' => $videoQualities === [] ? 'Instagram did not expose a public video stream (may require login or anti-bot verification).' : null,
        ];
    }

    /**
     * Resolve public OpenGraph / embedded JSON video metadata for TikTok or X/Twitter.
     *
     * @return array<string, mixed>
     */
    private function resolveGenericSocial(string $platform, string $url): array
    {
        $label = self::PLATFORMS[$platform]['label'] ?? ucfirst($platform);
        $resp = $this->browserHttp($url)->get($url);
        if (! $resp->successful()) {
            throw new TeraboxException("Unable to fetch {$label} page (HTTP {$resp->status()}).", 502, null, 'upstream_unavailable');
        }

        $html = $resp->body();
        $title = $this->extractMetaTag($html, 'og:title') ?? "{$label} Video";
        $thumb = $this->extractMetaTag($html, 'og:image');
        $videoUrl = $this->extractMetaTag($html, 'og:video') ?? $this->extractMetaTag($html, 'og:video:secure_url');

        if ($videoUrl === null && preg_match('/"playAddr"\s*:\s*"([^"]+)"/', $html, $m)) {
            $videoUrl = $this->unescapeJsonString($m[1]);
        }

        $videoQualities = [];
        if ($videoUrl !== null && str_starts_with($videoUrl, 'http')) {
            $videoQualities[] = [
                'quality' => 'original',
                'label' => 'Original (MP4)',
                'format' => 'mp4',
                'mime_type' => 'video/mp4',
                'height' => 720,
                'size_bytes' => null,
                'size_formatted' => 'Direct MP4',
                'has_audio' => true,
                'source_type' => 'direct_url',
                'url' => $videoUrl,
            ];
        }

        return [
            'platform' => $platform,
            'platform_label' => $label,
            'url' => $url,
            'dir' => '/',
            'strategy' => 'direct_html',
            'cached' => false,
            'ffmpeg_available' => $this->isFfmpegAvailable(),
            'ffmpeg_status' => $this->ffmpegStatus(),
            'metadata' => [
                'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5),
                'author' => $label,
                'duration_seconds' => null,
                'duration_formatted' => null,
                'views' => null,
                'published_at' => null,
                'thumbnail' => $thumb,
                'size_formatted' => null,
                'mime_type' => 'video/mp4',
                'share_id' => null,
                'md5' => null,
                'file_count' => count($videoQualities),
                'description' => $this->extractMetaTag($html, 'og:description'),
            ],
            'files' => $this->qualitiesAsFileEntries($title, $videoQualities, $thumb),
            'video_qualities' => $videoQualities,
            'audio_formats' => $this->buildAudioOptions([], $videoQualities[0]['url'] ?? null),
            'video_containers' => $this->buildContainerOptions("{$platform}-video.mp4", $videoQualities[0]['url'] ?? null),
            'note' => $videoQualities === [] ? "{$label} did not expose a direct public video URL." : null,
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
            'force_ip_resolve' => 'v4',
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
