<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Exceptions\TeraboxException;
use App\Models\ApiApp;
use App\Models\ApiToken;
use App\Models\User;
use App\Services\Facebook\FacebookUrlParser;
use App\Services\MediaExtractorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class FacebookDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.cache_ttl', 0);
    }

    public function test_facebook_url_parser_validates_reels_videos_short_links_and_blocks_ssrf(): void
    {
        $parser = new FacebookUrlParser;

        $reel = $parser->parse('https://m.facebook.com/reel/9876543210');
        $this->assertSame('reel', $reel['type']);
        $this->assertSame('9876543210', $reel['id']);
        $this->assertSame('https://www.facebook.com/reel/9876543210', $reel['canonical_url']);
        $this->assertStringContainsString('plugins/video.php', $reel['embed_url']);

        $shareReel = $parser->parse('https://www.facebook.com/share/r/AbCd1234/');
        $this->assertSame('reel', $shareReel['type']);
        $this->assertSame('AbCd1234', $shareReel['id']);

        $watch = $parser->parse('https://www.facebook.com/watch/?v=555666777');
        $this->assertSame('video', $watch['type']);
        $this->assertSame('555666777', $watch['id']);

        $shortLink = $parser->parse('https://fb.watch/DemoSlug/');
        $this->assertSame('short_link', $shortLink['type']);
        $this->assertSame('DemoSlug', $shortLink['id']);

        $this->expectException(TeraboxException::class);
        $parser->parse('https://evil.example.com/watch/?v=123');
    }

    public function test_facebook_api_resolves_reels_and_videos_with_dash_and_mbasic_fallback(): void
    {
        $dashXml = '<MPD><Period>'
            .'<AdaptationSet contentType="video"><Representation height="720" bandwidth="1500000"><BaseURL>https://video.fbcdn.net/dash720.mp4</BaseURL></Representation></AdaptationSet>'
            .'<AdaptationSet contentType="audio"><Representation bandwidth="128000"><BaseURL>https://video.fbcdn.net/dash_audio.m4a</BaseURL></Representation></AdaptationSet>'
            .'</Period></MPD>';

        $reelHtml = '<meta property="og:title" content="Amazing Reel | Facebook">'
            .'<meta property="og:image" content="https://scontent.fbcdn.net/reel-thumb.jpg">'
            .'<script>{"owner":{"name":"Creator Page"},"playable_duration_in_ms":34000,'
            .'"browser_native_hd_url":"https:\/\/video.fbcdn.net\/reel_hd.mp4",'
            .'"browser_native_sd_url":"https:\/\/video.fbcdn.net\/reel_sd.mp4",'
            .'"dash_manifest":'.json_encode($dashXml).'}</script>';

        Http::fake([
            'https://www.facebook.com/reel/*' => Http::response($reelHtml, 200),
            'https://www.facebook.com/plugins/video.php*' => Http::response('', 404),
            'https://www.facebook.com/watch*' => Http::response('<html><title>Desktop Login Gate</title></html>', 200),
            'https://mbasic.facebook.com/watch*' => Http::response(
                '<meta property="og:title" content="Public Mobile Clip"><a href="/video_redirect/?src=https%3A%2F%2Fvideo.fbcdn.net%2Fmobile_clip.mp4">Watch</a>',
                200
            ),
            '*' => Http::response('', 404),
        ]);

        // 1. Reel resolution with HD/SD + DASH Audio + Metadata
        $res = $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/reel/1234567890',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'facebook')
            ->assertJsonPath('data.content_type', 'reel')
            ->assertJsonPath('data.metadata.title', 'Amazing Reel')
            ->assertJsonPath('data.metadata.author', 'Creator Page')
            ->assertJsonPath('data.metadata.duration_formatted', '0:34')
            ->assertJsonPath('data.video_qualities.0.quality', '1080p')
            ->assertJsonPath('data.video_qualities.1.quality', '360p')
            ->assertJsonPath('data.video_qualities.2.quality', '720p')
            ->assertJsonPath('data.audio_formats.0.format', 'm4a')
            ->assertJsonPath('data.audio_formats.0.native', true);

        $streamUrl = (string) $res->json('data.video_qualities.0.stream_url');
        $downloadUrl = (string) $res->json('data.video_qualities.0.download_url');
        $this->assertStringContainsString('/api/facebook/stream?', $streamUrl);
        $this->assertStringContainsString('/api/facebook/download?', $downloadUrl);

        parse_str((string) parse_url($streamUrl, PHP_URL_QUERY), $streamQuery);
        $streamResp = $this->get('/api/facebook/stream?token='.urlencode((string) $streamQuery['token']));
        $streamResp->assertStatus(200);
        $this->assertInstanceOf(StreamedResponse::class, $streamResp->baseResponse);

        parse_str((string) parse_url($downloadUrl, PHP_URL_QUERY), $dlQuery);
        $dlResp = $this->get('/api/facebook/download?token='.urlencode((string) $dlQuery['token']));
        $dlResp->assertStatus(200);
        $this->assertStringStartsWith('attachment;', (string) $dlResp->headers->get('Content-Disposition'));

        // 2. Fallback to mbasic /video_redirect/ when desktop page lacks inline stream JSON
        $fallback = $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/watch/?v=99887766',
        ]);
        $fallback->assertStatus(200)
            ->assertJsonPath('data.strategy', 'facebook_mbasic_html')
            ->assertJsonPath('data.metadata.title', 'Public Mobile Clip')
            ->assertJsonPath('data.video_qualities.0.quality', 'original');
    }

    public function test_facebook_page_renders_and_enforces_guest_human_check_and_api_key_scopes(): void
    {
        config()->set('terabox.require_guest_human_verify', true);

        $this->get('/facebook')
            ->assertStatus(200)
            ->assertSee('Facebook Video &amp; Reels Downloader', false)
            ->assertSee('/api/facebook/resolve')
            ->assertSee('fbContainerList')
            ->assertSee('dl-ff-box', false);

        // Guest blocked without human_pass
        $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/reel/123456',
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'human_verification_required');

        // Scoped API key check
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', true);

        $user = User::query()->create([
            'name' => 'FB API User',
            'email' => 'fbapi@example.com',
            'password' => Hash::make('StrongPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $app = ApiApp::query()->create([
            'user_id' => $user->id,
            'name' => 'FB Reel Bot',
            'slug' => 'fb-reel-bot',
            'status' => ApiApp::STATUS_APPROVED,
            'scopes' => ['resolve'],
            'rate_limit_per_minute' => 60,
            'daily_quota' => 100,
        ]);

        $raw = ApiToken::generateRawToken();
        $app->tokens()->create([
            'name' => 'ResolveOnly',
            'key_prefix' => ApiToken::extractPrefix($raw),
            'key_hash' => ApiToken::hashToken($raw),
            'scopes' => ['resolve'],
        ]);

        // Unauthenticated fails 401; resolve-only fails stream with 403
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/reel/1'])->assertStatus(401);
        $this->getJson('/api/facebook/stream?token=x.y', ['X-API-Key' => $raw])->assertStatus(403);
    }

    public function test_facebook_admin_controls_enforce_kill_switch_reels_toggle_and_api_key(): void
    {
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', false);

        // 1. Kill switch blocks Facebook endpoints with 503 facebook_disabled
        config()->set('terabox.facebook.enabled', false);
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/reel/123456'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'facebook_disabled');

        // 2. Reels toggle blocks /reel/... URLs with 403 facebook_reels_disabled
        config()->set('terabox.facebook.enabled', true);
        config()->set('terabox.facebook.enable_reels', false);
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/reel/123456'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'facebook_reels_disabled');

        // 3. Facebook-only API key guard enforces 401 on /api/facebook/* while /api/health stays public
        config()->set('terabox.facebook.enable_reels', true);
        config()->set('terabox.facebook.require_api_key', true);
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/reel/123456'])
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'unauthorized');
        $this->getJson('/api/health')->assertStatus(200);
    }

    public function test_built_in_web_ui_works_when_api_key_is_required_while_external_clients_get_401(): void
    {
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.facebook.require_api_key', true);

        Http::fake([
            'https://www.facebook.com/*' => Http::response(
                '<html><head><meta property="og:title" content="Web UI Video" /></head><body><script>{"browser_native_hd_url":"https://video.xx.fbcdn.net/hd.mp4"}</script></body></html>',
                200
            ),
            'https://video.xx.fbcdn.net/*' => Http::response('fake-video-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);

        // 1. External app with no key gets 401
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/watch/?v=999999'])
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'unauthorized');

        // 2. External app with forged web UI token gets 401
        $this->postJson('/api/facebook/resolve', ['url' => 'https://www.facebook.com/watch/?v=999999'], [
            'X-HOA-Web-Token' => (time() + 3600).'.forgedsignature',
        ])->assertStatus(401);

        // 3. Built-in web UI loads homepage (establishing session + token) and resolves without an API key
        $home = $this->get('/')->assertStatus(200);
        preg_match('/const webUiToken = "([^"]+)";/', $home->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? '');

        $sessionCookies = [];
        foreach ($home->headers->getCookies() as $cookie) {
            $sessionCookies[$cookie->getName()] = $cookie->getValue();
        }

        $res = $this->withCredentials()->withUnencryptedCookies($sessionCookies)->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/watch/?v=999999',
        ], [
            'X-HOA-Web-Token' => $m[1],
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        $streamUrl = (string) $res->json('data.video_qualities.0.stream_url');
        $this->assertStringContainsString('ui_tok=', $streamUrl);

        // 4. Stream URL without ui_tok fails 401; with ui_tok succeeds 200
        $withoutUiTok = preg_replace('/([?&])ui_tok=[^&]*&?/', '$1', $streamUrl);
        $withoutUiTok = rtrim((string) $withoutUiTok, '?&');
        $this->get($withoutUiTok)->assertStatus(401);
        $this->get($streamUrl)->assertStatus(200);
    }

    public function test_facebook_ignores_rsrc_loading_gif_and_extracts_nested_preferred_thumbnail(): void
    {
        config()->set('terabox.require_guest_human_verify', false);

        Http::fake([
            'https://www.facebook.com/61596963620257/videos/1142678698399788*' => Http::response(
                '<html><head><title>Test Video | Facebook</title></head><body><script>{"uri":"https://static.xx.fbcdn.net/rsrc.php/v4/yd/r/3mD7kKai_7W.gif","browser_native_hd_url":"https://video.xx.fbcdn.net/hd.mp4"}</script></body></html>',
                200
            ),
            'https://www.facebook.com/61596963620257/videos/1142678698399789*' => Http::response(
                '<html><head><title>Poster Test | Facebook</title></head><body><script>{"uri":"https://static.xx.fbcdn.net/rsrc.php/v4/yd/r/3mD7kKai_7W.gif","preferred_thumbnail":{"image":{"uri":"https://scontent.xx.fbcdn.net/v/t15.5256-10/poster.jpg?ccb=1"}},"browser_native_hd_url":"https://video.xx.fbcdn.net/hd2.mp4"}</script></body></html>',
                200
            ),
        ]);

        // 1. Page with Facebook spinner GIF in generic "uri" field must return null thumbnail
        $res = $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/61596963620257/videos/1142678698399788/',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertNull($res->json('data.metadata.thumbnail'));
        $this->assertNull($res->json('data.player.poster'));

        // 2. Real nested preferred_thumbnail.image.uri extracts cleanly while skipping spinner GIF
        $res2 = $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/61596963620257/videos/1142678698399789/',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertSame(
            'https://scontent.xx.fbcdn.net/v/t15.5256-10/poster.jpg?ccb=1',
            $res2->json('data.metadata.thumbnail')
        );

        // 3. Cross-platform sanitizer rejects UI loader/favicon/gif assets and accepts real posters
        $this->assertNull(MediaExtractorService::sanitizeThumbnailUrl('https://static.xx.fbcdn.net/rsrc.php/v4/yd/r/3mD7kKai_7W.gif'));
        $this->assertNull(MediaExtractorService::sanitizeThumbnailUrl('https://example.com/assets/spinner.gif'));
        $this->assertNull(MediaExtractorService::sanitizeThumbnailUrl('https://example.com/blank.png'));
        $this->assertNull(MediaExtractorService::sanitizeThumbnailUrl('https://example.com/favicon.ico'));
        $this->assertSame(
            'https://i.ytimg.com/vi/abc123/hqdefault.jpg',
            MediaExtractorService::sanitizeThumbnailUrl('https://i.ytimg.com/vi/abc123/hqdefault.jpg')
        );
    }
}
