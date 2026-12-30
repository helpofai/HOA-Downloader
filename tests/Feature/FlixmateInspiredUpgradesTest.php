<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Http\Controllers\Api\Concerns\HandlesSignedMediaTokens;
use App\Services\FfmpegService;
use App\Services\SettingsService;
use App\Services\YtDlp\YtDlpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlixmateInspiredUpgradesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ffmpeg_service_exposes_live_dual_input_mux_helper(): void
    {
        $src = (string) file_get_contents(app_path('Services/FfmpegService.php'));
        $this->assertStringContainsString('public function streamMuxResponse(', $src);
        $this->assertStringContainsString("'X-HOA-Stream-Mode' => 'live-mux'", $src);
        $this->assertStringContainsString("'Accept-Ranges' => 'none'", $src);
        $this->assertStringContainsString("'X-HOA-Resumable' => '0'", $src);
        $this->assertStringContainsString('frag_keyframe+empty_moov+default_base_moof', $src);
    }

    public function test_adaptive_mux_helper_attaches_hd_audio_merge_metadata(): void
    {
        $helper = new class
        {
            use HandlesSignedMediaTokens;

            public function runPick(array $result): ?array
            {
                return $this->pickBestMuxAudio($result);
            }

            public function runApply(array $q, array $result, ?array $audio, FfmpegService $ff): array
            {
                return $this->applyAdaptiveMuxMetadata($q, $result, $audio, 'demo', null, null, 'https://www.youtube.com/', null, false, $ff);
            }
        };

        $resolved = [
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'metadata' => ['title' => 'Demo 4K'],
            'audio_formats' => [
                ['format' => 'opus', 'bitrate' => '160kbps', 'url' => 'https://cdn.example.com/a.opus'],
                ['format' => 'm4a', 'bitrate' => '128kbps', 'url' => 'https://cdn.example.com/a.m4a', 'mime_type' => 'audio/mp4'],
            ],
        ];

        $best = $helper->runPick($resolved);
        $this->assertNotNull($best);
        $this->assertSame('m4a', $best['format']);

        $mockServerFf = \Mockery::mock(FfmpegService::class);
        $mockServerFf->shouldReceive('isServerReady')->andReturn(true);
        $mockServerFf->shouldReceive('isBrowserWasmReady')->andReturn(false);

        $muxed = $helper->runApply(
            ['quality' => '1080p', 'label' => '1080p (Video Only)', 'format' => 'mp4', 'has_audio' => false, 'url' => 'https://cdn.example.com/v1080.mp4', 'download_url' => 'https://local/raw'],
            $resolved,
            $best,
            $mockServerFf,
        );

        $this->assertTrue($muxed['has_audio']);
        $this->assertTrue($muxed['muxed_audio']);
        $this->assertSame('server', $muxed['mux_mode']);
        $this->assertStringContainsString('/api/media/transcode?', (string) $muxed['download_url']);
        $this->assertStringContainsString('(HD+Audio)', (string) $muxed['label']);

        $mockWasmFf = \Mockery::mock(FfmpegService::class);
        $mockWasmFf->shouldReceive('isServerReady')->andReturn(false);
        $mockWasmFf->shouldReceive('isBrowserWasmReady')->andReturn(true);

        $wasmMux = $helper->runApply(
            ['quality' => '1080p', 'label' => '1080p (Video Only)', 'format' => 'mp4', 'has_audio' => false, 'url' => 'https://cdn.example.com/v1080.mp4'],
            $resolved,
            $best,
            $mockWasmFf,
        );

        $this->assertSame('browser_wasm', $wasmMux['mux_mode']);
        $this->assertStringContainsString('/api/media/download?', (string) $wasmMux['mux_audio_url']);
        $this->assertSame('m4a', $wasmMux['mux_audio_format']);
    }

    public function test_multipart_engine_and_indexeddb_store_are_wired(): void
    {
        $store = (string) file_get_contents(public_path('js/hoa-dlm-store.js'));
        $this->assertStringContainsString('indexedDB.open', $store);
        $this->assertStringContainsString('saveChunk', $store);
        $this->assertStringContainsString('loadChunks', $store);

        $engine = (string) file_get_contents(public_path('js/hoa-dlm-engine.js'));
        $this->assertStringContainsString('probeRangeSupport', $engine);
        $this->assertStringContainsString('downloadParallel', $engine);
        $this->assertStringContainsString('fetchAndMergeWasm', $engine);

        $modal = (string) file_get_contents(resource_path('views/downloader/downloader.download-modal.blade.php'));
        $this->assertStringContainsString('id="dlmThreadsSelect"', $modal);
        $this->assertStringContainsString('id="dlmSpeedLimitSelect"', $modal);
        $this->assertStringContainsString('hoa-dlm-store.js', $modal);
        $this->assertStringContainsString('hoa-dlm-engine.js', $modal);

        $dlm = (string) file_get_contents(resource_path('views/downloader/downloader.download-manager-script.blade.php'));
        $this->assertStringContainsString('tryParallelDownload', $dlm);
        $this->assertStringContainsString('throttleChunk', $dlm);
        $this->assertStringContainsString('data-field="parts-bar"', $dlm);

        $transcode = (string) file_get_contents(resource_path('views/downloader/downloader.transcode-script.blade.php'));
        $this->assertStringContainsString('window.hoaStartManagedDownload = startManagedDownload;', $transcode);
        $this->assertStringContainsString('fetchAndMergeWasm', $transcode);

        $this->assertStringContainsString('throttleChunk', $engine);
        $this->assertStringContainsString('renderPartsBar', $engine);
        $this->assertStringContainsString('use ExportsEnvSettings;', (string) file_get_contents(app_path('Services/SettingsService.php')));
    }

    public function test_ytdlp_impersonate_setting_persists_and_renders_in_admin_view(): void
    {
        $settings = app(SettingsService::class);
        $settings->saveYtDlpSettings([
            'enabled' => false,
            'mode' => 'fallback',
            'timeout' => 45,
            'platforms' => ['youtube'],
            'use_impersonate' => true,
            'impersonate' => 'chrome-131',
        ]);

        $loaded = $settings->getYtDlpSettings();
        $this->assertTrue($loaded['use_impersonate']);
        $this->assertSame('chrome-131', $loaded['impersonate']);
        $this->assertTrue(method_exists(YtDlpService::class, 'detectImpersonateSupport'));

        $view = (string) file_get_contents(resource_path('views/admin/dashboard.ytdlp.blade.php'));
        $this->assertStringContainsString('name="use_impersonate"', $view);
        $this->assertStringContainsString('name="impersonate"', $view);
        $this->assertStringContainsString('curl_cffi', $view);
        $this->assertStringContainsString('chrome-131', $view);
    }
}
