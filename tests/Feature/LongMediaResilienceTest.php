<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Exceptions\TeraboxException;
use App\Http\Controllers\Api\Concerns\HandlesSignedMediaTokens;
use App\Services\FfmpegService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class LongMediaResilienceTest extends TestCase
{
    public function test_direct_disk_writer_asset_and_blade_wiring(): void
    {
        $diskJs = file_get_contents(public_path('js/hoa-dlm-disk.js'));
        $this->assertIsString($diskJs);
        $this->assertStringContainsString('showSaveFilePicker', $diskJs);
        $this->assertStringContainsString('bytes=0-0', $diskJs);
        $this->assertStringContainsString('downloadToDisk', $diskJs);
        $this->assertStringContainsString('fallback', $diskJs);
        $this->assertLessThan(
            strpos($diskJs, 'await window.showSaveFilePicker('),
            strpos($diskJs, 'bytes=0-0'),
            'Range: 206 probe must run before opening showSaveFilePicker().'
        );

        $modalBlade = file_get_contents(resource_path('views/downloader/downloader.download-modal.blade.php'));
        $this->assertStringContainsString('hoa-dlm-disk.js', (string) $modalBlade);

        $dlmScript = file_get_contents(resource_path('views/downloader/downloader.download-manager-script.blade.php'));
        $this->assertStringContainsString('HoaDlmDisk.downloadToDisk', (string) $dlmScript);
        $this->assertStringContainsString('appendClipRangeToTranscodeUrl', (string) $dlmScript);

        $studioBlade = file_get_contents(resource_path('views/downloader/downloader.studio.blade.php'));
        $this->assertStringContainsString('clipStartInput', (string) $studioBlade);
        $this->assertStringContainsString('clipEndInput', (string) $studioBlade);
        $this->assertStringContainsString('clipClearBtn', (string) $studioBlade);
    }

    public function test_stream_proxy_preserves_force_relay_on_expired_retry(): void
    {
        $proxy = file_get_contents(app_path('Services/StreamProxyService.php'));
        $this->assertIsString($proxy);
        $this->assertStringContainsString("forceRelay: ! empty(\$refreshed['force_relay']) ? true : \$forceRelay", $proxy);
    }

    public function test_all_platform_controllers_store_source_url_in_signed_tokens(): void
    {
        $controllers = [
            'MediaController.php',
            'YouTubeController.php',
            'FacebookController.php',
            'InstagramController.php',
            'TwitterController.php',
            'XhamsterController.php',
            'XnxxController.php',
        ];

        foreach ($controllers as $file) {
            $src = file_get_contents(app_path("Http/Controllers/Api/{$file}"));
            $this->assertIsString($src);
            $this->assertStringContainsString("'source_url'", $src, "{$file} must store source_url for 403/410 auto-refresh.");
        }
    }

    public function test_expiry_refresher_contract_and_itag_matching(): void
    {
        $helper = new class
        {
            use HandlesSignedMediaTokens;

            /**
             * @param  array<string, mixed>  $payload
             */
            public function build(array $payload): ?callable
            {
                return $this->buildStreamExpiryRefresher($payload, 'https://www.youtube.com/');
            }

            /**
             * @param  array<string, mixed>  $fresh
             * @param  array<string, mixed>  $payload
             * @return array<string, mixed>|null
             */
            public function match(array $fresh, array $payload): ?array
            {
                return $this->matchRefreshedStreamEntry($fresh, $payload, 'https://www.youtube.com/');
            }
        };

        $this->assertNull($helper->build(['platform' => 'terabox', 'source_url' => 'https://terabox.com/s/1abc']));
        $this->assertNull($helper->build(['platform' => 'youtube', 'referer' => 'https://www.youtube.com/']));

        foreach (['youtube', 'facebook', 'instagram', 'twitter', 'xhamster', 'xnxx'] as $platform) {
            $cb = $helper->build([
                'platform' => $platform,
                'source_url' => 'https://example.com/watch/12345',
            ]);
            $this->assertIsCallable($cb, "Expected expiry refresher callable for {$platform}");
        }

        $freshYoutube = [
            'platform' => 'youtube',
            'strategy' => 'innertube_ios_relay',
            'video_qualities' => [
                ['quality' => '720p', 'format' => 'mp4', 'itag' => 22, 'url' => 'https://rr1.googlevideo.com/old22'],
                ['quality' => '1080p', 'format' => 'mp4', 'itag' => 137, 'url' => 'https://rr1.googlevideo.com/new137'],
            ],
            'audio_formats' => [
                ['bitrate' => '128kbps', 'format' => 'm4a', 'itag' => 140, 'url' => 'https://rr1.googlevideo.com/new140'],
            ],
        ];

        $matchedVideo = $helper->match($freshYoutube, [
            'platform' => 'youtube',
            'media_kind' => 'video',
            'itag' => 137,
            'quality' => '1080p',
            'format' => 'mp4',
            'referer' => 'https://www.youtube.com/',
        ]);
        $this->assertNotNull($matchedVideo);
        $this->assertSame('https://rr1.googlevideo.com/new137', $matchedVideo['url']);
        $this->assertTrue($matchedVideo['force_relay']);
        $this->assertStringContainsString('com.google.ios.youtube/20.10.4', $matchedVideo['headers']['User-Agent']);

        $matchedAudio = $helper->match($freshYoutube, [
            'platform' => 'youtube',
            'media_kind' => 'audio',
            'quality' => '128kbps',
            'format' => 'm4a',
            'referer' => 'https://www.youtube.com/',
        ]);
        $this->assertNotNull($matchedAudio);
        $this->assertSame('https://rr1.googlevideo.com/new140', $matchedAudio['url']);
        $this->assertTrue($matchedAudio['force_relay']);
    }

    public function test_ffmpeg_clip_range_parsing_and_filename_suffix(): void
    {
        $ff = new FfmpegService;

        $this->assertSame(['start' => null, 'end' => null], $ff->normalizeClipRange(null, ''));
        $this->assertSame(['start' => 90, 'end' => 180], $ff->normalizeClipRange('90', '180'));
        $this->assertSame(['start' => 90, 'end' => 19800], $ff->normalizeClipRange('01:30', '05:30:00'));
        $this->assertSame(['start' => 300, 'end' => null], $ff->normalizeClipRange('05:00', null));

        $this->assertSame('video.mp4', $ff->appendClipSuffixToFilename('video.mp4', null, null));
        $this->assertSame('video_clip_90s-180s.mp4', $ff->appendClipSuffixToFilename('video.mp4', 90, 180));
        $this->assertSame('video_clip_from90s.mp4', $ff->appendClipSuffixToFilename('video.mp4', 90, null));
        $this->assertSame('video_clip_0s-180s.mp4', $ff->appendClipSuffixToFilename('video.mp4', null, 180));

        $this->expectException(TeraboxException::class);
        $ff->normalizeClipRange('180', '90');
    }

    public function test_transcode_endpoint_rejects_invalid_clip_range_with_422(): void
    {
        $id = Str::random(24);
        Cache::put("terabox:media:tok:{$id}", [
            'url' => 'https://example.com/sample.mp4',
            'filename' => 'sample.mp3',
            'target_format' => 'mp3',
            'platform' => 'youtube',
        ], 600);
        $sig = hash_hmac('sha256', $id, (string) config('app.key'));
        $token = "{$id}.{$sig}";

        $this->getJson("/api/media/transcode?token={$token}&start=180&end=90")
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'invalid_clip_range',
            ]);

        $this->getJson("/api/media/transcode?token={$token}&start=not-a-time")
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'invalid_clip_range',
            ]);
    }
}
