<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\MediaExtractorService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.cookies', []);
        config()->set('terabox.api_keys', []);
    }

    public function test_initial_setup_and_login_flow(): void
    {
        config()->set('terabox.admin_password', null);

        // First visit redirects to setup
        $this->get('/admin')->assertRedirect(route('admin.setup'));

        // Setup creates hashed password and logs in
        $this->post('/admin/setup', [
            'password' => 'supersecret123',
            'password_confirmation' => 'supersecret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertStatus(200)->assertSee('Admin Control Center');

        // Logout and verify unified /login redirection (no standalone /admin/login page)
        $this->post('/admin/logout')->assertRedirect(route('auth.login'));
        $this->get('/admin')->assertRedirect(route('auth.login'));
        $this->get('/admin/login')->assertRedirect(route('auth.login'));
        $this->get('/')->assertStatus(200)->assertDontSee('Admin Dashboard');

        // Wrong password rejected on legacy admin login endpoint
        $this->post('/admin/login', ['password' => 'wrongpass'])
            ->assertSessionHasErrors('password');

        // Correct password logs in
        $this->post('/admin/login', ['password' => 'supersecret123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_manage_cookies_randomize_and_reset_cooldowns(): void
    {
        $this->authenticateAdmin();

        $this->post('/admin/cookies', [
            'label' => 'Pool',
            'cookie' => "token_alpha_1111||ndus=token_beta_2222\nndus=token_gamma_3333; lang=en",
        ])->assertRedirect(route('admin.dashboard'));

        $cookies = app(SettingsService::class)->getCookies();
        $this->assertCount(3, $cookies);
        $this->assertSame('lang=en; ndus=token_alpha_1111', $cookies[0]['cookie']);

        // Toggle first cookie off -> active config should have 2 cookies
        $this->post('/admin/cookies/'.$cookies[0]['id'].'/toggle')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertCount(2, config('terabox.cookies'));

        // Randomize order & reset cooldowns
        $this->post('/admin/cookies/randomize')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/cookies/reset')->assertRedirect(route('admin.dashboard'));

        // Delete first cookie
        $this->delete('/admin/cookies/'.$cookies[0]['id'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertCount(2, app(SettingsService::class)->getCookies());
    }

    public function test_admin_can_manage_api_keys_and_enforce_runtime_protection(): void
    {
        $this->authenticateAdmin();

        // Generate a random API key
        $this->post('/admin/api-keys', [
            'label' => 'Bot Key',
            'generate' => '1',
        ])->assertRedirect(route('admin.dashboard'));

        $keys = app(SettingsService::class)->getApiKeys();
        $this->assertCount(1, $keys);
        $generatedKey = $keys[0]['key'];
        $this->assertStringStartsWith('hoa_', $generatedKey);

        // Save settings enabling require_api_key + random strategy + randomize UA
        $this->post('/admin/settings', [
            'require_api_key' => '1',
            'randomize_user_agent' => '1',
            'allow_custom_cookie' => '1',
            'rotation_strategy' => 'random',
            'cookie_cooldown_seconds' => 120,
            'api_base_url' => 'https://www.1024terabox.com',
            'cache_ttl' => 60,
            'rate_limit_per_minute' => 45,
            'timeout' => 20,
            'http_proxy' => 'http://127.0.0.1:8888',
            'download_dir' => '/tmp/teradl',
        ])->assertRedirect(route('admin.dashboard'));

        // Verify runtime config & API protection immediately enforce the saved key
        $this->assertTrue((bool) config('terabox.require_api_key'));
        $this->assertTrue((bool) config('terabox.randomize_user_agent'));
        $this->assertSame('random', config('terabox.rotation_strategy'));

        $this->getJson('/api/cookies/status')->assertStatus(401);
        $this->getJson('/api/cookies/status', ['X-API-Key' => $generatedKey])->assertStatus(200);

        // Re-apply from DB on fresh SettingsService to verify persistence
        config()->set('terabox.require_api_key', false);
        app(SettingsService::class)->applyToConfig();
        $this->assertTrue((bool) config('terabox.require_api_key'));
        $this->assertSame('https://www.1024terabox.com', config('terabox.api_base_url'));
    }

    public function test_admin_can_clear_cache_and_sync_to_temp_env(): void
    {
        $this->authenticateAdmin();

        $this->post('/admin/cookies', [
            'label' => 'Primary',
            'cookie' => 'ndus=sync_cookie_9999',
        ]);

        $this->post('/admin/settings/clear-cache', [
            'regenerate_session' => '1',
        ])->assertRedirect(route('admin.dashboard'));

        $tmpEnv = tempnam(sys_get_temp_dir(), 'terabox_env_');
        $this->assertNotFalse($tmpEnv);
        file_put_contents($tmpEnv, "APP_NAME=Test\nTERABOX_COOKIES=\n");

        $ok = app(SettingsService::class)->syncToEnv($tmpEnv);
        $this->assertTrue($ok);

        $written = file_get_contents($tmpEnv);
        $this->assertIsString($written);
        $this->assertStringContainsString('TERABOX_COOKIES="lang=en; ndus=sync_cookie_9999"', $written);
        @unlink($tmpEnv);
    }

    public function test_admin_can_manage_domains_mirrors_and_cloudflare_settings(): void
    {
        $this->authenticateAdmin();

        // Add custom future domain
        $this->post('/admin/domains', [
            'domain' => 'https://dm.teraboxnewmirror.xyz/sharing/link?surl=abc',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertContains('dm.teraboxnewmirror.xyz', config('terabox.supported_domains'));

        // Add custom mirror origin
        $this->post('/admin/mirrors', [
            'origin' => 'https://dm.teraboxnewmirror.xyz',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertContains('https://dm.teraboxnewmirror.xyz', config('terabox.mirror_origins'));

        // Save Cloudflare & routing settings
        $this->post('/admin/settings/cloudflare', [
            'try_incoming_origin_first' => '1',
            'trust_cloudflare_proxy' => '1',
            'use_cloudflare_relay' => '1',
            'cloudflare_relay_url' => 'https://relay.example.workers.dev/',
            'cloudflare_relay_secret' => 'cf-secret-xyz',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertTrue((bool) config('terabox.trust_cloudflare_proxy'));
        $this->assertTrue((bool) config('terabox.use_cloudflare_relay'));
        $this->assertSame('https://relay.example.workers.dev', config('terabox.cloudflare_relay_url'));

        // TrustCloudflareProxy resolves CF-Connecting-IP into request IP
        $req = $this->withHeaders(['CF-Connecting-IP' => '198.51.100.42'])->get('/api/health');
        $req->assertStatus(200);

        // Delete and reset domains/mirrors
        $this->post('/admin/domains/delete', ['domain' => 'dm.teraboxnewmirror.xyz'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertNotContains('dm.teraboxnewmirror.xyz', config('terabox.supported_domains'));

        $this->post('/admin/domains/reset')->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/mirrors/reset')->assertRedirect(route('admin.dashboard'));
        $this->assertContains('terabox.com', config('terabox.supported_domains'));
    }

    public function test_cookies_section_displays_complete_documentation_and_live_config_data(): void
    {
        $this->authenticateAdmin();

        $this->post('/admin/cookies', [
            'label' => 'Doc Cookie',
            'cookie' => 'ndus=doc_cookie_token_1234',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/admin/settings', [
            'allow_custom_cookie' => '1',
            'randomize_user_agent' => '1',
            'rotation_strategy' => 'least_used',
            'cookie_cooldown_seconds' => 420,
            'api_base_url' => 'https://www.1024terabox.com',
            'cache_ttl' => 300,
            'rate_limit_per_minute' => 60,
            'timeout' => 25,
        ])->assertRedirect(route('admin.dashboard'));

        $response = $this->get('/admin');

        $response->assertStatus(200)
            ->assertSee('Cookie Configuration Data &amp; Documentation', false)
            ->assertSee('terabox.cookies')
            ->assertSee('TERABOX_COOKIES')
            ->assertSee('TERABOX_COOKIE_ROTATION_STRATEGY')
            ->assertSee('TERABOX_COOKIE_COOLDOWN_SECONDS')
            ->assertSee('TERABOX_ALLOW_CUSTOM_COOKIE')
            ->assertSee('TERABOX_RANDOMIZE_USER_AGENT')
            ->assertSee('least_used')
            ->assertSee('420s')
            ->assertSee('ndus=doc_...1234')
            ->assertSee('Beginner Step-by-Step Guide: How to Get TeraBox Cookies', false)
            ->assertSee('Interactive Cookie Formatter &amp; Checker', false)
            ->assertSee('cookieHelperInput', false)
            ->assertSee('errno: 460030')
            ->assertSee('php artisan terabox:cookies');
    }

    public function test_domains_section_displays_complete_documentation_and_live_config_data(): void
    {
        $this->authenticateAdmin();

        $this->post('/admin/settings/cloudflare', [
            'try_incoming_origin_first' => '1',
            'trust_cloudflare_proxy' => '1',
            'use_cloudflare_relay' => '1',
            'cloudflare_relay_url' => 'https://relay-docs.example.workers.dev/',
            'cloudflare_relay_secret' => 'cf-doc-secret-999',
        ])->assertRedirect(route('admin.dashboard'));

        $response = $this->get('/admin');

        $response->assertStatus(200)
            ->assertSee('Domains, Mirrors &amp; Cloudflare Config Data &amp; Documentation', false)
            ->assertSee('terabox.supported_domains')
            ->assertSee('terabox.mirror_origins')
            ->assertSee('TERABOX_TRY_INCOMING_ORIGIN_FIRST')
            ->assertSee('TERABOX_USE_CLOUDFLARE_RELAY')
            ->assertSee('TERABOX_CLOUDFLARE_RELAY_URL')
            ->assertSee('TERABOX_CLOUDFLARE_RELAY_SECRET')
            ->assertSee('TERABOX_TRUST_CLOUDFLARE_PROXY')
            ->assertSee('https://relay-docs.example.workers.dev')
            ->assertSee('Configured (masked)')
            ->assertSee('cloudflare-worker/relay.js');
    }

    public function test_admin_can_configure_facebook_settings_and_test_url(): void
    {
        $this->authenticateAdmin();

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Facebook Video &amp; Reels Settings &amp; API Controls', false)
            ->assertSee('FB_DOWNLOADER_ENABLED')
            ->assertSee('/api/facebook/resolve');

        $this->post('/admin/facebook/settings', [
            'enabled' => '1',
            'enable_reels' => '1',
            'require_api_key' => '1',
            'prefer_hd' => '0',
            'rate_limit_per_minute' => 30,
            'cookie' => 'c_user=123; xs=secret_fb;',
            'allowed_hosts' => 'facebook.com, fb.watch',
        ])->assertRedirect(route('admin.dashboard').'#facebook');

        $this->assertTrue((bool) config('terabox.facebook.require_api_key'));
        $this->assertFalse((bool) config('terabox.facebook.prefer_hd'));
        $this->assertSame(30, config('terabox.facebook.rate_limit_per_minute'));

        config()->set('terabox.facebook.require_api_key', false);
        config()->set('terabox.facebook.rate_limit_per_minute', 60);
        app(SettingsService::class)->applyToConfig();

        $this->assertTrue((bool) config('terabox.facebook.require_api_key'));
        $this->assertSame(30, config('terabox.facebook.rate_limit_per_minute'));

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Configured (masked)')
            ->assertSee('Complete Facebook Video &amp; Reels Documentation &amp; Example Data', false)
            ->assertSee('1. Beginner Quick-Start Guide (No Coding Required)')
            ->assertSee('2. Supported Facebook URL Formats &amp; Example Links', false)
            ->assertSee('3. API Endpoints &amp; Live Developer Examples', false)
            ->assertSee('4. Example JSON Response Payload', false)
            ->assertSee('Sunset Ocean Timelapse Reel')
            ->assertSee('FB_ENABLE_REELS')
            ->assertSee('FB_ALLOWED_HOSTS')
            ->assertSee('FB_RATE_LIMIT_PER_MINUTE=30')
            ->assertSee('facebook_reels_disabled')
            ->assertSee('human_verification_required')
            ->assertDontSee('secret_fb');

        Http::fake([
            'https://www.facebook.com/*' => Http::response(
                '<html><head><title>Demo FB Reel</title></head><body>"playable_url":"https:\\/\\/video.fxxx.fbcdn.net\\/v\\/demo.mp4"</body></html>',
                200,
                ['Content-Type' => 'text/html; charset=utf-8']
            ),
        ]);

        $testResponse = $this->post('/admin/facebook/test', [
            'fb_test_url' => 'https://www.facebook.com/reel/1234567890',
        ]);
        $testResponse->assertRedirect(route('admin.dashboard').'#facebook')
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'Facebook test succeeded'));

        $this->post('/admin/facebook/reset')
            ->assertRedirect(route('admin.dashboard').'#facebook');

        $this->assertFalse((bool) config('terabox.facebook.require_api_key'));
        $this->assertTrue((bool) config('terabox.facebook.prefer_hd'));
        $this->assertSame(60, config('terabox.facebook.rate_limit_per_minute'));
    }

    public function test_admin_can_configure_xhamster_settings_and_test_url(): void
    {
        $this->authenticateAdmin();

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('xHamster Hybrid Downloader Settings &amp; API Controls', false)
            ->assertSee('XH_DOWNLOADER_ENABLED')
            ->assertSee('/api/xhamster/resolve');

        $this->post('/admin/xhamster/settings', [
            'enabled' => '1',
            'enable_hls' => '1',
            'enable_embed_fallback' => '1',
            'enable_mirror_fallback' => '1',
            'require_api_key' => '1',
            'prefer_hd' => '0',
            'rate_limit_per_minute' => 45,
            'cookie' => 'xh_sess=secret_xh_cookie;',
            'allowed_hosts' => 'xhamster.com, xhamster19.com',
            'mirror_origins' => "https://xhamster.com\nhttps://xhamster19.com",
        ])->assertRedirect(route('admin.dashboard').'#xhamster');

        $this->assertTrue((bool) config('terabox.xhamster.require_api_key'));
        $this->assertFalse((bool) config('terabox.xhamster.prefer_hd'));
        $this->assertSame(45, config('terabox.xhamster.rate_limit_per_minute'));

        config()->set('terabox.xhamster.require_api_key', false);
        config()->set('terabox.xhamster.rate_limit_per_minute', 60);
        app(SettingsService::class)->applyToConfig();

        $this->assertTrue((bool) config('terabox.xhamster.require_api_key'));
        $this->assertSame(45, config('terabox.xhamster.rate_limit_per_minute'));

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Configured (masked)')
            ->assertDontSee('secret_xh_cookie');

        Http::fake([
            'https://xhamster19.com/*' => Http::response(
                '<html><head><title>Sample XH Clip</title></head><body><script>window.initials = {"videoModel":{"title":"Sample XH Clip","sources":{"mp4":{"720p":"https://cdn.example.net/clip_720p.mp4"}}}};</script></body></html>',
                200,
                ['Content-Type' => 'text/html; charset=utf-8']
            ),
        ]);

        $testResponse = $this->post('/admin/xhamster/test', [
            'xh_test_url' => 'https://xhamster19.com/videos/sample-clip-xh12345',
        ]);
        $testResponse->assertRedirect(route('admin.dashboard').'#xhamster')
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'xHamster test succeeded'));

        $this->post('/admin/xhamster/reset')
            ->assertRedirect(route('admin.dashboard').'#xhamster');

        $this->assertFalse((bool) config('terabox.xhamster.require_api_key'));
        $this->assertTrue((bool) config('terabox.xhamster.prefer_hd'));
        $this->assertSame(60, config('terabox.xhamster.rate_limit_per_minute'));
    }

    public function test_adding_any_platform_domain_auto_syncs_cloudflare_relay_script(): void
    {
        $this->authenticateAdmin();

        $relayPath = storage_path('framework/testing/relay_sync_test.js');
        @unlink($relayPath);
        config()->set('terabox.relay_script_path', $relayPath);

        $samples = [
            'terabox' => 'sub.tb-mirror.example',
            'youtube' => 'm2.yt-mirror.example',
            'facebook' => 'edge.fb-mirror.example',
            'instagram' => 'sub.ig-mirror.example',
            'twitter' => 'fx.x-mirror.example',
            'xhamster' => 'xhamster99.com',
            'xnxx' => 'xnxx99.example',
        ];

        foreach ($samples as $platform => $host) {
            $this->post('/admin/platform-domains', [
                'platform' => $platform,
                'domain' => "https://{$host}",
            ])->assertRedirect(route('admin.dashboard').'#domains');
        }

        $this->assertFileExists($relayPath);
        $relayContent = (string) file_get_contents($relayPath);
        foreach ($samples as $host) {
            $this->assertStringContainsString("'{$host}',", $relayContent);
        }

        // Dynamic platform auto-detection picks up newly added custom domains across platforms
        $extractor = app(MediaExtractorService::class);
        $this->assertSame('youtube', $extractor->detectPlatform('https://m2.yt-mirror.example/watch?v=123'));
        $this->assertSame('xnxx', $extractor->detectPlatform('https://xnxx99.example/video-abc/demo'));
        $this->assertSame('twitter', $extractor->detectPlatform('https://fx.x-mirror.example/status/1'));
        $this->assertSame('instagram', $extractor->detectPlatform('https://sub.ig-mirror.example/reel/1'));
        $this->assertSame('xhamster', $extractor->detectPlatform('https://xhamster99.com/videos/demo-xh1'));

        // Removing a domain removes it from relay.js automatically
        $this->post('/admin/platform-domains/delete', [
            'platform' => 'xnxx',
            'domain' => 'xnxx99.example',
        ])->assertRedirect(route('admin.dashboard').'#domains');

        $updatedContent = (string) file_get_contents($relayPath);
        $this->assertStringNotContainsString("'xnxx99.example',", $updatedContent);
        @unlink($relayPath);
    }

    public function test_diagnostics_log_viewer_redacts_secrets_and_clears_log(): void
    {
        $this->authenticateAdmin();

        $logPath = storage_path('logs/laravel.log');
        $hadExisting = is_file($logPath);
        $previous = $hadExisting ? (string) file_get_contents($logPath) : null;

        try {
            if (! is_dir(dirname($logPath))) {
                mkdir(dirname($logPath), 0755, true);
            }

            file_put_contents(
                $logPath,
                "[2026-12-23 19:30:00] testing.WARNING: TeraBox hydrateShareSignature /share/tplconfig failed {\"errno\":400210,\"cookie\":\"ndus=SUPER_SECRET_TOKEN_XYZ\",\"X-Relay-Secret\":\"MY_RELAY_SECRET\"}\n"
            );

            $response = $this->get('/admin');
            $response->assertStatus(200)
                ->assertSee('Upstream &amp; TeraBox Diagnostics Log', false)
                ->assertSee('hydrateShareSignature /share/tplconfig failed')
                ->assertSee('ndus=****')
                ->assertDontSee('SUPER_SECRET_TOKEN_XYZ')
                ->assertDontSee('MY_RELAY_SECRET');

            $this->post('/admin/diagnostics/clear')
                ->assertRedirect(route('admin.dashboard').'#diagnostics');

            $this->assertSame('', (string) file_get_contents($logPath));
        } finally {
            if ($hadExisting && $previous !== null) {
                file_put_contents($logPath, $previous);
            } elseif (is_file($logPath)) {
                @unlink($logPath);
            }
        }
    }

    public function test_runtime_facebook_and_xhamster_sections_render_beginner_guides(): void
    {
        $this->authenticateAdmin();

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Beginner Step-by-Step Guide: Runtime, Proxy &amp; Hybrid FFmpeg', false)
            ->assertSee('Quick Recommended Presets')
            ->assertSee('Beginner Step-by-Step Guide: Facebook Setup &amp; Optional Cookie', false)
            ->assertSee('c_user=100000000000000; xs=EXAMPLE_XS_TOKEN', false)
            ->assertSee('Beginner Step-by-Step Guide: xHamster Setup', false)
            ->assertSee('sources_keys: null')
            ->assertSee('xhamster46.desi');
    }

    private function authenticateAdmin(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->post('/admin/login', ['password' => 'admin-test-pass'])
            ->assertRedirect(route('admin.dashboard'));
    }
}
