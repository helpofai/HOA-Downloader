<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Exceptions\TeraboxException;
use App\Services\Instagram\InstagramUrlParser;
use App\Services\YtDlp\YtDlpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.instagram.enabled', true);
        config()->set('terabox.admin_password', 'secret-admin-pass');
    }

    public function test_url_parser_handles_reels_posts_and_rejects_invalid_hosts(): void
    {
        $parser = new InstagramUrlParser;
        $reel = $parser->parse('https://www.instagram.com/reel/C12345abcde/?igsh=demo');
        $this->assertSame('reel', $reel['type']);
        $this->assertSame('C12345abcde', $reel['shortcode']);
        $this->assertSame('https://www.instagram.com/reel/C12345abcde/embed/captioned/', $reel['embed_url']);

        $this->expectException(TeraboxException::class);
        $parser->parse('https://evil.example/reel/C12345abcde/');
    }

    public function test_instagram_resolve_endpoint_extracts_video_versions_and_mints_signed_tokens(): void
    {
        $fakeHtml = '<html><head>'
            .'<meta property="og:title" content="Sample Reel | Instagram">'
            .'<meta property="og:image" content="https://scontent.cdninstagram.com/thumb.jpg">'
            .'</head><body><script>'
            .'{"username":"hoa_creator","video_duration":18.4,"video_versions":['
            .'{"width":720,"height":1280,"url":"https://scontent.cdninstagram.com/v/hd.mp4"},'
            .'{"width":480,"height":854,"url":"https://scontent.cdninstagram.com/v/sd.mp4"}'
            .']}</script></body></html>';

        Http::fake([
            'www.instagram.com/*' => Http::response($fakeHtml, 200),
        ]);

        $resp = $this->postJson('/api/instagram/resolve', [
            'url' => 'https://www.instagram.com/reel/C12345abcde/',
        ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'instagram')
            ->assertJsonPath('data.metadata.author', '@hoa_creator')
            ->assertJsonCount(2, 'data.video_qualities');

        $first = $resp->json('data.video_qualities.0');
        $this->assertStringContainsString('/api/instagram/download?token=', (string) ($first['download_url'] ?? ''));
        $this->assertArrayNotHasKey('url', $first);
    }

    public function test_instagram_embed_fallback_works_when_primary_page_lacks_streams(): void
    {
        Http::fake([
            'https://www.instagram.com/reel/C99999xyz/' => Http::response('<html><body>loginForm accounts/login</body></html>', 200),
            'https://www.instagram.com/reel/C99999xyz/embed/captioned/' => Http::response(
                '<html><head><meta property="og:title" content="Embed Fallback Reel"></head>'
                .'<body><video src="https://scontent.cdninstagram.com/v/embed.mp4"></video></body></html>',
                200
            ),
        ]);

        $this->postJson('/api/instagram/resolve', [
            'url' => 'https://www.instagram.com/reel/C99999xyz/',
        ])
            ->assertOk()
            ->assertJsonPath('data.strategy', 'instagram_embed_captioned')
            ->assertJsonCount(1, 'data.video_qualities');
    }

    public function test_instagram_falls_back_to_post_embed_when_reel_and_captioned_embed_return_429(): void
    {
        Http::fake([
            'https://www.instagram.com/reel/C429TEST/' => Http::response('Too Many Requests', 429),
            'https://www.instagram.com/reel/C429TEST/embed/captioned/' => Http::response('Too Many Requests', 429),
            'https://www.instagram.com/p/C429TEST/embed/' => Http::response(
                '<html><head><meta property="og:title" content="429 Recovery Reel"></head>'
                .'<body><video src="https://scontent.cdninstagram.com/v/post-embed.mp4"></video></body></html>',
                200
            ),
        ]);

        $this->postJson('/api/instagram/resolve', [
            'url' => 'https://www.instagram.com/reel/C429TEST/',
        ])
            ->assertOk()
            ->assertJsonPath('data.strategy', 'instagram_post_embed')
            ->assertJsonCount(1, 'data.video_qualities');
    }

    public function test_instagram_page_and_admin_tab_and_ytdlp_platforms_render_properly(): void
    {
        $this->get('/instagram')->assertOk()->assertSee('Instagram Video');

        $admin = $this->withSession(['terabox_admin_authenticated' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('data-section-panel="instagram"', false)
            ->assertSee('data-section-panel="twitter"', false);

        // Verify /admin#ytdlp lists xnxx and excludes tiktok
        $this->assertContains('xnxx', YtDlpService::SUPPORTED_PLATFORMS);
        $this->assertContains('instagram', YtDlpService::SUPPORTED_PLATFORMS);
        $this->assertContains('twitter', YtDlpService::SUPPORTED_PLATFORMS);
        $this->assertNotContains('tiktok', YtDlpService::SUPPORTED_PLATFORMS);
        $admin->assertSee('value="xnxx"', false);
    }
}
