<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\SettingsService;
use App\Services\Xhamster\XhamsterMediaExtractor;
use App\Services\YouTube\YouTubeMediaExtractor;
use App\Services\YtDlp\YtDlpFormatMapper;
use App\Services\YtDlp\YtDlpLogService;
use App\Services\YtDlp\YtDlpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YtDlpEngineTest extends TestCase
{
    use RefreshDatabase;

    private string $tempLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempLog = sys_get_temp_dir().'/hoa_ytdlp_test_'.uniqid().'.log';
        config()->set('terabox.ytdlp.enabled', false);
        config()->set('terabox.ytdlp.mode', 'fallback');
        config()->set('terabox.ytdlp.binary_path', null);
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempLog)) {
            @unlink($this->tempLog);
        }
        parent::tearDown();
    }

    public function test_log_service_redacts_secrets_and_reads_newest_first(): void
    {
        config()->set('terabox.ytdlp.log_enabled', true);
        config()->set('terabox.ytdlp.max_log_entries', 50);

        $logger = new YtDlpLogService($this->tempLog);
        $logger->record(
            'ERROR',
            'youtube',
            'dump_json',
            'Failed via http://myuser:supersecret@proxy.example.com:8080 with cookie=ndus=ABC123; SAPISID=XYZ999 and https://rr1.googlevideo.com/videoplayback?pot=SECRET_POT&sig=SECRET_SIG',
            ['cookie' => 'RAW_COOKIE_VAL', 'proxy' => 'socks5://bob:hunter2@127.0.0.1:1080'],
            420
        );
        $logger->record('INFO', 'xhamster', 'dump_json', 'Extracted 5 formats cleanly.', ['formats' => 5], 880);

        $result = $logger->read();
        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['info']);
        $this->assertSame(1, $result['errors']);
        $this->assertSame('xhamster', $result['entries'][0]['platform']);

        $raw = (string) file_get_contents($this->tempLog);
        $this->assertStringNotContainsString('supersecret', $raw);
        $this->assertStringNotContainsString('hunter2', $raw);
        $this->assertStringNotContainsString('ABC123', $raw);
        $this->assertStringNotContainsString('XYZ999', $raw);
        $this->assertStringNotContainsString('RAW_COOKIE_VAL', $raw);
        $this->assertStringNotContainsString('SECRET_POT', $raw);
        $this->assertStringNotContainsString('SECRET_SIG', $raw);
        $this->assertStringContainsString('myuser:****@proxy.example.com:8080', $raw);
        $this->assertStringContainsString('[REDACTED]', $raw);

        $logger->clear();
        $this->assertSame(0, $logger->read()['total']);
    }

    public function test_format_mapper_maps_youtube_and_xhamster_payloads(): void
    {
        $mapper = new YtDlpFormatMapper;

        $yt = $mapper->mapYouTube([
            'id' => 'abc123DEF45',
            'title' => 'Sample Video',
            'uploader' => 'Test Channel',
            'duration' => 125,
            'upload_date' => '20261225',
            'view_count' => 1500,
            'thumbnails' => [['url' => 'https://i.ytimg.com/vi/abc123DEF45/hqdefault.jpg']],
            'formats' => [
                ['url' => 'https://rr1.googlevideo.com/v360', 'ext' => 'mp4', 'vcodec' => 'avc1.42001E', 'acodec' => 'mp4a.40.2', 'height' => 360, 'width' => 640, 'filesize' => 5000000],
                ['url' => 'https://rr1.googlevideo.com/v1080', 'ext' => 'mp4', 'vcodec' => 'avc1.640028', 'acodec' => 'none', 'height' => 1080, 'width' => 1920, 'fps' => 60, 'filesize' => 25000000],
                ['url' => 'https://rr1.googlevideo.com/a128', 'ext' => 'm4a', 'vcodec' => 'none', 'acodec' => 'mp4a.40.2', 'abr' => 128, 'filesize' => 2000000],
                ['url' => 'https://i.ytimg.com/sb/sheet.mhtml', 'ext' => 'mhtml', 'vcodec' => 'none', 'acodec' => 'none'],
            ],
        ], 'https://www.youtube.com/watch?v=abc123DEF45');

        $this->assertSame('ytdlp_engine', $yt['strategy']);
        $this->assertSame('2:05', $yt['duration_formatted']);
        $this->assertSame('2026-12-25', $yt['published_at']);
        $this->assertSame('1,500', $yt['views']);
        $this->assertCount(2, $yt['video_qualities']);
        $this->assertSame('1080p', $yt['video_qualities'][0]['quality']);
        $this->assertCount(1, $yt['native_audio']);
        $this->assertSame('m4a', $yt['native_audio'][0]['format']);

        $xh = $mapper->mapXhamster([
            'id' => 'xhTEST99',
            'title' => 'Sample XH',
            'uploader' => 'Creator',
            'duration' => 60,
            'formats' => [
                ['url' => 'https://cdn.example.com/hls/master.m3u8', 'ext' => 'mp4', 'protocol' => 'm3u8_native', 'height' => 720, 'vcodec' => 'h264', 'acodec' => 'aac'],
            ],
        ], 'https://xhamster.com/videos/sample-xhTEST99');

        $this->assertSame('ytdlp_engine', $xh['strategy']);
        $this->assertSame('https://cdn.example.com/hls/master.m3u8', $xh['hls_master_url']);
        $this->assertSame('m3u8', $xh['video_qualities'][0]['format']);
    }

    public function test_service_is_zero_overhead_disabled_by_default(): void
    {
        $svc = new YtDlpService(new YtDlpLogService($this->tempLog));
        $this->assertFalse($svc->isAvailableFor('youtube'));
        $this->assertSame('off', $svc->getMode());
    }

    public function test_admin_can_save_reset_probe_and_view_ytdlp_dashboard(): void
    {
        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/ytdlp/settings', [
                'enabled' => '1',
                'mode' => 'fallback',
                'timeout' => 60,
                'platforms' => ['youtube', 'xhamster'],
                'use_proxy_pool' => '1',
                'use_platform_cookies' => '1',
                'auto_geo_bypass' => '1',
                'pot_provider_url' => 'http://127.0.0.1:4416',
                'player_clients' => 'default',
                'log_enabled' => '1',
                'max_log_entries' => 120,
            ])
            ->assertRedirect(route('admin.dashboard').'#ytdlp');

        $saved = app(SettingsService::class)->getYtDlpSettings();
        $this->assertTrue($saved['enabled']);
        $this->assertSame('fallback', $saved['mode']);
        $this->assertSame(60, $saved['timeout']);
        $this->assertSame(['youtube', 'xhamster'], $saved['platforms']);
        $this->assertSame('http://127.0.0.1:4416', $saved['pot_provider_url']);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('yt-dlp Engine')
            ->assertSee('Self-Hosted yt-dlp Engine')
            ->assertSee('System Preflight Check')
            ->assertSee('Live Extraction Tester')
            ->assertSee('Dedicated <code>yt-dlp</code> Diagnostic Logs', false)
            ->assertSee('Beginner Setup &amp; Documentation Guide', false)
            ->assertSee('http://127.0.0.1:4416');

        $this->withSession(['terabox_admin_authenticated' => true])
            ->postJson('/admin/ytdlp/probe')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'status' => ['ready', 'enabled', 'mode', 'proc_open', 'binary_path', 'version', 'js_runtime', 'ffmpeg_ready']]);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/ytdlp/reset')
            ->assertRedirect(route('admin.dashboard').'#ytdlp');

        $this->assertFalse(app(SettingsService::class)->getYtDlpSettings()['enabled']);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/ytdlp/logs/clear')
            ->assertRedirect(route('admin.dashboard').'#ytdlp');
    }

    public function test_install_official_binary_rejects_tiny_error_response(): void
    {
        Http::fake([
            'github.com/*' => Http::response('Not found', 200),
        ]);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->postJson('/admin/ytdlp/install')
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_detect_official_asset_name_returns_expected_binary(): void
    {
        $svc = new YtDlpService(new YtDlpLogService($this->tempLog));
        $asset = $svc->detectOfficialAssetName();
        $expected = PHP_OS_FAMILY === 'Windows' ? 'yt-dlp.exe' : (PHP_OS_FAMILY === 'Darwin' ? 'yt-dlp_macos' : 'yt-dlp_linux');
        $this->assertStringStartsWith(str_replace('_linux', '', $expected), $asset);
    }

    public function test_youtube_and_xhamster_extractors_fallback_to_ytdlp_when_php_fails(): void
    {
        Http::fake([
            'www.youtube.com/*' => Http::response('', 429),
            'm.youtube.com/*' => Http::response('', 429),
            'xhamster*' => Http::response('', 451),
            'm.xhamster*' => Http::response('', 451),
        ]);

        $fakeYtDlp = $this->createMock(YtDlpService::class);
        $fakeYtDlp->method('getMode')->willReturn('fallback');
        $fakeYtDlp->method('isAvailableFor')->willReturn(true);
        $fakeYtDlp->method('extract')->willReturnCallback(function (string $url, string $platform): array {
            if ($platform === 'youtube') {
                return [
                    'content_type' => 'video',
                    'video_id' => 'q-L0WwhEypQ',
                    'canonical_url' => $url,
                    'embed_url' => 'https://www.youtube.com/embed/q-L0WwhEypQ',
                    'strategy' => 'ytdlp_engine',
                    'title' => 'Recovered via yt-dlp',
                    'author' => 'Channel',
                    'description' => null,
                    'thumbnail' => null,
                    'duration_seconds' => 120,
                    'duration_formatted' => '2:00',
                    'views' => '100',
                    'published_at' => '2026-12-25',
                    'video_qualities' => [['quality' => '720p', 'height' => 720, 'format' => 'mp4', 'url' => 'https://rr1.googlevideo.com/ok', 'has_audio' => true]],
                    'native_audio' => [],
                    'note' => null,
                ];
            }

            return [
                'content_type' => 'video',
                'video_id' => 'xhOK1',
                'canonical_url' => $url,
                'strategy' => 'ytdlp_engine',
                'title' => 'Recovered XH',
                'author' => 'Creator',
                'description' => null,
                'thumbnail' => null,
                'duration_seconds' => 90,
                'duration_formatted' => '1:30',
                'views' => 50,
                'hls_master_url' => 'https://cdn.example.com/ok.m3u8',
                'video_qualities' => [['quality' => '720p', 'height' => 720, 'format' => 'm3u8', 'url' => 'https://cdn.example.com/ok.m3u8', 'has_audio' => true]],
                'native_audio' => [],
            ];
        });

        $this->app->instance(YtDlpService::class, $fakeYtDlp);

        $ytOut = (new YouTubeMediaExtractor)->extract('https://www.youtube.com/watch?v=q-L0WwhEypQ');
        $this->assertSame('ytdlp_engine', $ytOut['strategy']);
        $this->assertSame('Recovered via yt-dlp', $ytOut['title']);
        $this->assertCount(1, $ytOut['video_qualities']);

        $xhOut = (new XhamsterMediaExtractor)->extract('https://xhamster.com/videos/sample-xhOK1');
        $this->assertSame('ytdlp_engine', $xhOut['strategy']);
        $this->assertSame('Recovered XH', $xhOut['title']);
        $this->assertCount(1, $xhOut['video_qualities']);
    }

    public function test_xhamster_ytdlp_hls_routes_through_xhamster_download_not_raw_m3u8_proxy(): void
    {
        config()->set('terabox.require_guest_human_verify', false);

        // 1. Mapper emits xhamster_hls for xHamster m3u8 streams
        $mapper = new YtDlpFormatMapper;
        $mapped = $mapper->mapXhamster([
            'id' => 'xhOK1',
            'title' => 'Sample XH',
            'duration' => 1295,
            'formats' => [
                [
                    'url' => 'https://video-h.xhmediacdn.com/master.m3u8',
                    'ext' => 'mp4',
                    'protocol' => 'm3u8_native',
                    'vcodec' => 'avc1.640028',
                    'acodec' => 'mp4a.40.2',
                    'height' => 1080,
                ],
            ],
        ], 'https://xhamster.com/videos/sample-xhOK1');
        $this->assertSame('xhamster_hls', $mapped['video_qualities'][0]['source_type']);

        // 2. /api/media/resolve routes even legacy hls_playlist items to /api/xhamster/download
        $fakeYtDlp = $this->createMock(YtDlpService::class);
        $fakeYtDlp->method('getMode')->willReturn('always');
        $fakeYtDlp->method('isAvailableFor')->willReturn(true);
        $fakeYtDlp->method('extract')->willReturn([
            'content_type' => 'video',
            'video_id' => 'xhOK1',
            'canonical_url' => 'https://xhamster.com/videos/sample-xhOK1',
            'strategy' => 'ytdlp_engine',
            'title' => 'Sample XH',
            'author' => 'Creator',
            'description' => null,
            'thumbnail' => null,
            'duration_seconds' => 1295,
            'duration_formatted' => '21:35',
            'views' => 50,
            'hls_master_url' => 'https://video-h.xhmediacdn.com/master.m3u8',
            'video_qualities' => [[
                'quality' => '1080p',
                'label' => '1080p (HLS • yt-dlp)',
                'height' => 1080,
                'format' => 'm3u8',
                'source_type' => 'hls_playlist',
                'url' => 'https://video-h.xhmediacdn.com/master.m3u8',
                'has_audio' => true,
            ]],
            'native_audio' => [],
        ]);
        $this->app->instance(YtDlpService::class, $fakeYtDlp);

        $resp = $this->postJson('/api/media/resolve', [
            'url' => 'https://xhamster.com/videos/sample-xhOK1',
            'platform' => 'xhamster',
        ])->assertOk()->assertJsonPath('success', true);

        $q0 = $resp->json('data.video_qualities.0');
        $this->assertStringContainsString('/api/xhamster/download?', (string) ($q0['download_url'] ?? ''));
        $this->assertStringContainsString('/api/xhamster/hls?', (string) ($q0['hls_url'] ?? ''));
        $this->assertStringNotContainsString('/api/media/download?', (string) ($q0['download_url'] ?? ''));

        $f0 = $resp->json('data.files.0');
        $this->assertStringContainsString('/api/xhamster/download?', (string) ($f0['download_url'] ?? ''));
    }

    public function test_non_xhamster_hls_download_merges_segments_and_sets_is_hls_token(): void
    {
        config()->set('terabox.require_guest_human_verify', false);

        Http::fake([
            'cdn.example.org/playlist.m3u8' => Http::response("#EXTM3U\n#EXTINF:5.0,\nhttps://cdn.example.org/seg0.ts\n#EXT-X-ENDLIST\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl']),
            'cdn.example.org/seg0.ts' => Http::response('FAKE_TS_BYTES', 200, ['Content-Type' => 'video/mp2t']),
        ]);

        $fakeYtDlp = $this->createMock(YtDlpService::class);
        $fakeYtDlp->method('getMode')->willReturn('always');
        $fakeYtDlp->method('isAvailableFor')->willReturn(true);
        $fakeYtDlp->method('extract')->willReturn([
            'content_type' => 'video',
            'video_id' => 'ytHls123456',
            'canonical_url' => 'https://www.youtube.com/watch?v=ytHls123456',
            'embed_url' => 'https://www.youtube.com/embed/ytHls123456',
            'strategy' => 'ytdlp_engine',
            'title' => 'YT HLS Sample',
            'author' => 'Channel',
            'description' => null,
            'thumbnail' => null,
            'duration_seconds' => 60,
            'duration_formatted' => '1:00',
            'views' => '100',
            'published_at' => '2026-12-26',
            'video_qualities' => [[
                'quality' => '720p',
                'label' => '720p (HLS • yt-dlp)',
                'height' => 720,
                'format' => 'm3u8',
                'mime_type' => 'application/vnd.apple.mpegurl',
                'source_type' => 'hls_playlist',
                'url' => 'https://cdn.example.org/playlist.m3u8',
                'has_audio' => true,
            ]],
            'native_audio' => [],
            'note' => null,
        ]);
        $this->app->instance(YtDlpService::class, $fakeYtDlp);

        $resolve = $this->postJson('/api/youtube/resolve', [
            'url' => 'https://www.youtube.com/watch?v=ytHls123456',
        ])->assertOk()->assertJsonPath('success', true);

        $dlUrl = (string) $resolve->json('data.video_qualities.0.download_url');
        $this->assertStringContainsString('/api/youtube/download?', $dlUrl);
        parse_str((string) parse_url($dlUrl, PHP_URL_QUERY), $qs);
        $tokId = explode('.', (string) ($qs['token'] ?? ''))[0];
        $cachedPayload = Cache::get('terabox:yt:tok:'.$tokId);
        $this->assertTrue((bool) ($cachedPayload['is_hls'] ?? false));

        // Verify HEAD download routes through HLS merger (video/mp2t) instead of raw application/vnd.apple.mpegurl
        $headResp = $this->head($dlUrl)->assertOk();
        $this->assertStringContainsString('video/mp2t', (string) $headResp->headers->get('content-type'));
        $this->assertSame('1', (string) $headResp->headers->get('X-HLS-Segment-Count'));

        // Also verify /api/media/resolve flags is_hls for non-xHamster HLS streams
        $mediaResolve = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.youtube.com/watch?v=ytHls123456',
            'platform' => 'youtube',
        ])->assertOk()->assertJsonPath('success', true);
        $mDlUrl = (string) $mediaResolve->json('data.video_qualities.0.download_url');
        parse_str((string) parse_url($mDlUrl, PHP_URL_QUERY), $mqs);
        $mTokId = explode('.', (string) ($mqs['token'] ?? ''))[0];
        $mPayload = Cache::get('terabox:media:tok:'.$mTokId);
        $this->assertTrue((bool) ($mPayload['is_hls'] ?? false));
    }
}
