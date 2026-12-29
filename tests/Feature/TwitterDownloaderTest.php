<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Exceptions\TeraboxException;
use App\Services\Twitter\TwitterUrlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TwitterDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.twitter.enabled', true);
        config()->set('terabox.admin_password', 'secret-admin-pass');
    }

    public function test_url_parser_supports_x_twitter_fxtwitter_and_rejects_invalid_hosts(): void
    {
        $parser = new TwitterUrlParser;
        $parsed = $parser->parse('https://x.com/hoa_user/status/1876543210987654321');
        $this->assertSame('1876543210987654321', $parsed['tweet_id']);
        $this->assertSame('hoa_user', $parsed['username']);
        $this->assertStringContainsString('cdn.syndication.twimg.com/tweet-result?id=1876543210987654321', (string) $parsed['syndication_url']);

        $fx = $parser->parse('https://fxtwitter.com/hoa_user/status/1876543210987654321');
        $this->assertSame('https://x.com/hoa_user/status/1876543210987654321', $fx['canonical_url']);

        $this->expectException(TeraboxException::class);
        $parser->parse('https://evil.example/hoa_user/status/1876543210987654321');
    }

    public function test_twitter_resolve_endpoint_parses_syndication_json_and_sorts_mp4_before_hls(): void
    {
        Http::fake([
            'cdn.syndication.twimg.com/*' => Http::response([
                'id_str' => '1876543210987654321',
                'text' => 'Demo clip from X https://t.co/abc123',
                'created_at' => '2026-12-20T10:00:00.000Z',
                'user' => ['name' => 'HOA Team', 'screen_name' => 'hoa_team'],
                'mediaDetails' => [
                    [
                        'type' => 'video',
                        'media_url_https' => 'https://pbs.twimg.com/ext_tw_video_thumb/demo.jpg',
                        'video_info' => [
                            'duration_millis' => 25000,
                            'variants' => [
                                ['content_type' => 'application/x-mpegURL', 'url' => 'https://video.twimg.com/ext_tw_video/1/pl/master.m3u8'],
                                ['bitrate' => 832000, 'content_type' => 'video/mp4', 'url' => 'https://video.twimg.com/ext_tw_video/1/pu/vid/avc1/640x360/low.mp4'],
                                ['bitrate' => 2176000, 'content_type' => 'video/mp4', 'url' => 'https://video.twimg.com/ext_tw_video/1/pu/vid/avc1/1280x720/hd.mp4'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $resp = $this->postJson('/api/twitter/resolve', [
            'url' => 'https://x.com/hoa_team/status/1876543210987654321',
        ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'twitter')
            ->assertJsonPath('data.strategy', 'twitter_syndication_json')
            ->assertJsonPath('data.metadata.title', 'Demo clip from X')
            ->assertJsonCount(3, 'data.video_qualities');

        $qualities = $resp->json('data.video_qualities');
        $this->assertSame('720p', $qualities[0]['quality']);
        $this->assertSame('mp4', $qualities[0]['format']);
        $this->assertSame('hls', $qualities[2]['quality']);
        $this->assertStringContainsString('/api/twitter/download?token=', (string) ($qualities[0]['download_url'] ?? ''));
        $this->assertArrayNotHasKey('url', $qualities[0]);
    }

    public function test_twitter_html_fallback_extracts_direct_video_twimg_mp4(): void
    {
        Http::fake([
            'cdn.syndication.twimg.com/*' => Http::response([], 404),
            'x.com/*' => Http::response(
                '<html><head><meta property="og:title" content="Fallback Tweet Video on X"></head>'
                .'<body><script>{"src":"https:\/\/video.twimg.com\/amplify_video\/123\/vid\/1280x720\/clip.mp4?tag=16"}</script></body></html>',
                200
            ),
        ]);

        $this->postJson('/api/twitter/resolve', [
            'url' => 'https://twitter.com/demo/status/1876543210987654322',
        ])
            ->assertOk()
            ->assertJsonPath('data.strategy', 'twitter_html_meta')
            ->assertJsonPath('data.video_qualities.0.quality', '720p');
    }

    public function test_twitter_page_and_x_redirect_and_admin_settings_work(): void
    {
        $this->get('/twitter')->assertOk()->assertSee('X / Twitter Video Downloader');
        $this->get('/x')->assertRedirect(route('twitter.index'));

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/twitter/settings', [
                'enabled' => '1',
                'enable_syndication' => '1',
                'enable_hls' => '1',
                'prefer_hd' => '1',
                'rate_limit_per_minute' => 90,
                'allowed_hosts' => "x.com\ntwitter.com\nfxtwitter.com",
            ])
            ->assertRedirect(route('admin.dashboard').'#twitter');

        $this->assertSame(90, (int) config('terabox.twitter.rate_limit_per_minute'));
    }
}
