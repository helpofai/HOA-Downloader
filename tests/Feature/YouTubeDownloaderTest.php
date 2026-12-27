<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Exceptions\TeraboxException;
use App\Services\YouTube\YouTubeUrlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YouTubeDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.youtube.enabled', true);
        config()->set('terabox.youtube.enable_shorts', true);
        config()->set('terabox.youtube.require_api_key', false);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.require_guest_human_verify', false);
    }

    public function test_url_parser_supports_watch_shorts_live_music_embed_short_and_bare_id(): void
    {
        $parser = new YouTubeUrlParser;

        $this->assertSame('dQw4w9WgXcQ', $parser->parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s')['id']);
        $this->assertSame('video', $parser->parse('https://youtu.be/dQw4w9WgXcQ?si=abc')['type']);
        $this->assertSame('short', $parser->parse('https://www.youtube.com/shorts/abc123DEF45')['type']);
        $this->assertSame('live', $parser->parse('https://www.youtube.com/live/xyz987LMN01')['type']);
        $this->assertSame('music', $parser->parse('https://music.youtube.com/watch?v=dQw4w9WgXcQ')['type']);
        $this->assertSame('dQw4w9WgXcQ', $parser->parse('dQw4w9WgXcQ')['id']);

        $this->expectException(TeraboxException::class);
        $parser->parse('https://evil.example.com/watch?v=dQw4w9WgXcQ');
    }

    public function test_youtube_resolve_and_stream_and_download_work_with_watch_html(): void
    {
        $playerJson = json_encode([
            'videoDetails' => [
                'videoId' => 'dQw4w9WgXcQ',
                'title' => 'HOA Sample Video',
                'author' => 'HOA Channel',
                'lengthSeconds' => '120',
                'viewCount' => '45000',
                'shortDescription' => 'Sample description',
                'thumbnail' => ['thumbnails' => [['url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg']]],
            ],
            'microformat' => [
                'playerMicroformatRenderer' => ['publishDate' => '2026-01-15'],
            ],
            'streamingData' => [
                'formats' => [[
                    'url' => 'https://rr1---sn-test.googlevideo.com/videoplayback?itag=22',
                    'mimeType' => 'video/mp4; codecs="avc1.64001F, mp4a.40.2"',
                    'qualityLabel' => '720p',
                    'width' => 1280,
                    'height' => 720,
                    'fps' => 30,
                    'bitrate' => 1500000,
                    'audioQuality' => 'AUDIO_QUALITY_MEDIUM',
                    'contentLength' => '15728640',
                ]],
                'adaptiveFormats' => [[
                    'url' => 'https://rr1---sn-test.googlevideo.com/videoplayback?itag=140',
                    'mimeType' => 'audio/mp4; codecs="mp4a.40.2"',
                    'bitrate' => 128000,
                    'contentLength' => '1920000',
                ]],
            ],
        ]);

        Http::fake([
            'https://www.youtube.com/youtubei/v1/player*' => Http::response([], 500),
            'https://www.youtube.com/watch*' => Http::response(
                "<html><script>var ytInitialPlayerResponse = {$playerJson};</script></html>",
                200
            ),
            'https://rr1---sn-test.googlevideo.com/*' => Http::response('yt-video-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);

        $res = $this->postJson('/api/youtube/resolve', [
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'youtube')
            ->assertJsonPath('data.strategy', 'youtube_watch_html')
            ->assertJsonPath('data.metadata.title', 'HOA Sample Video')
            ->assertJsonPath('data.metadata.duration_formatted', '2:00')
            ->assertJsonPath('data.metadata.published_at', '2026-01-15')
            ->assertJsonPath('data.video_qualities.0.quality', '720p')
            ->assertJsonPath('data.video_qualities.0.size_formatted', '15.00 MB')
            ->assertJsonPath('data.audio_formats.0.format', 'm4a')
            ->assertJsonPath('data.audio_formats.0.native', true);

        $streamUrl = (string) $res->json('data.video_qualities.0.stream_url');
        $downloadUrl = (string) $res->json('data.video_qualities.0.download_url');
        $this->assertStringContainsString('/api/youtube/stream?token=', $streamUrl);
        $this->assertStringContainsString('/api/youtube/download?token=', $downloadUrl);
        $this->assertNotEmpty($res->json('data.player.embed_url'));

        $this->get($streamUrl)->assertStatus(200);
        $this->get($downloadUrl)->assertStatus(200);
    }

    public function test_youtube_falls_back_to_innertube_android_client_and_oembed(): void
    {
        $androidJson = [
            'videoDetails' => [
                'videoId' => 'abc123DEF45',
                'title' => 'Android InnerTube Clip',
                'author' => 'InnerTube Author',
                'lengthSeconds' => '60',
            ],
            'streamingData' => [
                'formats' => [[
                    'url' => 'https://rr2---sn-test.googlevideo.com/videoplayback?itag=18',
                    'mimeType' => 'video/mp4; codecs="avc1.42001E, mp4a.40.2"',
                    'qualityLabel' => '360p',
                    'height' => 360,
                    'audioQuality' => 'AUDIO_QUALITY_LOW',
                    'contentLength' => '2097152',
                ]],
            ],
        ];

        Http::fake([
            'https://www.youtube.com/watch*' => Http::response(
                '<html><script>var ytInitialPlayerResponse = {"videoDetails":{}}; var ytcfg={"INNERTUBE_API_KEY":"FAKE_KEY_123"};</script></html>',
                200
            ),
            'https://www.youtube.com/youtubei/v1/player*' => Http::response($androidJson, 200),
        ]);

        $this->postJson('/api/youtube/resolve', [
            'url' => 'https://www.youtube.com/shorts/abc123DEF45',
        ])->assertStatus(200)
            ->assertJsonPath('data.content_type', 'short')
            ->assertJsonPath('data.strategy', 'youtube_innertube_ios')
            ->assertJsonPath('data.video_qualities.0.quality', '360p');
    }

    public function test_youtube_admin_controls_and_built_in_web_ui_access_work(): void
    {
        // 1. Kill switch
        config()->set('terabox.youtube.enabled', false);
        $this->postJson('/api/youtube/resolve', ['url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'youtube_disabled');

        // 2. Shorts toggle
        config()->set('terabox.youtube.enabled', true);
        config()->set('terabox.youtube.enable_shorts', false);
        $this->postJson('/api/youtube/resolve', ['url' => 'https://www.youtube.com/shorts/abc123DEF45'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'youtube_shorts_disabled');

        // 3. Require API key blocks external clients while /youtube web UI stays open
        config()->set('terabox.youtube.enable_shorts', true);
        config()->set('terabox.youtube.require_api_key', true);
        $this->postJson('/api/youtube/resolve', ['url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'unauthorized');

        $ytPage = $this->get('/youtube')->assertStatus(200)->assertSee('YouTube Video, Shorts &amp; Music Downloader', false);
        preg_match('/const webUiToken = "([^"]+)";/', $ytPage->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? '');

        Http::fake([
            'https://www.youtube.com/youtubei/v1/player*' => Http::response([], 500),
            'https://www.youtube.com/watch*' => Http::response(
                '<html><script>var ytInitialPlayerResponse = '.json_encode([
                    'videoDetails' => ['videoId' => 'dQw4w9WgXcQ', 'title' => 'UI Open Clip', 'author' => 'HOA', 'lengthSeconds' => '30'],
                    'streamingData' => ['formats' => [['url' => 'https://rr1---sn-test.googlevideo.com/ok', 'mimeType' => 'video/mp4', 'height' => 720, 'audioQuality' => 'AUDIO_QUALITY_MEDIUM']]],
                ]).';</script></html>',
                200
            ),
        ]);

        $cookies = [];
        foreach ($ytPage->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        $res = $this->withCredentials()->withUnencryptedCookies($cookies)->postJson('/api/youtube/resolve', [
            'url' => 'https://youtu.be/dQw4w9WgXcQ',
        ], [
            'X-HOA-Web-Token' => $m[1],
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertStringContainsString('ui_tok=', (string) $res->json('data.video_qualities.0.stream_url'));
    }

    public function test_admin_can_save_and_reset_youtube_settings(): void
    {
        config()->set('terabox.admin_password', 'secret-pass');
        $this->post('/admin/login', ['password' => 'secret-pass'])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertStatus(200)->assertSee('YouTube Video, Shorts &amp; Music API', false);

        $this->post('/admin/youtube/settings', [
            'enabled' => '1',
            'enable_shorts' => '0',
            'enable_innertube_android' => '1',
            'enable_innertube_ios' => '1',
            'enable_tv_embed_fallback' => '0',
            'prefer_hd' => '1',
            'require_api_key' => '1',
            'rate_limit_per_minute' => 90,
            'allowed_hosts' => "youtube.com\nyoutu.be\nmusic.youtube.com",
        ])->assertRedirect(route('admin.dashboard').'#youtube');

        $this->assertFalse((bool) config('terabox.youtube.enable_shorts'));
        $this->assertTrue((bool) config('terabox.youtube.require_api_key'));
        $this->assertSame(90, (int) config('terabox.youtube.rate_limit_per_minute'));

        $this->post('/admin/youtube/reset')->assertRedirect(route('admin.dashboard').'#youtube');
        $this->assertTrue((bool) config('terabox.youtube.enable_shorts'));
        $this->assertFalse((bool) config('terabox.youtube.require_api_key'));
    }

    public function test_youtube_recovers_from_watch_page_429_via_innertube_android(): void
    {
        Http::fake([
            'https://www.youtube.com/watch*' => Http::response('Too Many Requests', 429),
            'https://www.youtube.com/embed/*' => Http::response('Too Many Requests', 429),
            'https://m.youtube.com/watch*' => Http::response('Too Many Requests', 429),
            'https://www.youtube.com/youtubei/v1/player*' => Http::response([
                'videoDetails' => [
                    'videoId' => 'dQw4w9WgXcQ',
                    'title' => 'Recovered From 429',
                    'author' => 'HOA',
                    'lengthSeconds' => '45',
                ],
                'streamingData' => [
                    'formats' => [[
                        'url' => 'https://rr1---sn-test.googlevideo.com/recovered',
                        'mimeType' => 'video/mp4',
                        'height' => 720,
                        'audioQuality' => 'AUDIO_QUALITY_MEDIUM',
                        'contentLength' => '5242880',
                    ]],
                ],
            ], 200),
        ]);

        $this->postJson('/api/youtube/resolve', [
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertStatus(200)
            ->assertJsonPath('data.strategy', 'youtube_innertube_ios')
            ->assertJsonPath('data.metadata.title', 'Recovered From 429')
            ->assertJsonPath('data.video_qualities.0.size_formatted', '5.00 MB');
    }
}
