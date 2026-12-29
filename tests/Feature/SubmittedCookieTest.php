<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\SettingsService;
use App\Services\SubmittedCookieService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubmittedCookieTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.allow_custom_cookie', true);
        config()->set('terabox.cookies', []);
    }

    public function test_homepage_replaces_bento_highlights_with_public_options_card(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Multi-Quality Ladder')
            ->assertDontSee('Audio &amp; Video Formats', false)
            ->assertDontSee('3-Strategy Anti-Block')
            ->assertDontSee('Developer API Ready')
            ->assertSee('API Key &amp; Custom Cookie Options', false)
            ->assertSee('id="apiKeyInput"', false)
            ->assertSee('id="cookieInput"', false)
            ->assertSee('id="sendCookieAdminBtn"', false)
            ->assertSee('Send Cookie to Admin')
            ->assertSee('id="cookieSubmitNotice"', false)
            ->assertSee('id="shareCookieAdminToggle"', false)
            ->assertSee('data-cookie-doc="terabox"', false)
            ->assertSee('data-cookie-doc="youtube"', false)
            ->assertSee('data-cookie-doc="facebook"', false)
            ->assertSee('data-cookie-doc="xhamster"', false)
            ->assertSee('data-cookie-doc="instagram"', false)
            ->assertSee('data-cookie-doc="twitter"', false)
            ->assertDontSee('data-cookie-doc="tiktok"', false);
    }

    public function test_cookie_is_not_queued_without_explicit_opt_in(): void
    {
        $service = app(SubmittedCookieService::class);
        $this->assertSame(0, $service->pendingCount());

        Http::fake([
            '*' => Http::response(['errno' => -9], 200),
        ]);

        $this->postJson('/api/resolve', [
            'url' => 'https://www.terabox.com/sharing/link?surl=abc123456',
            'cookie' => 'ndus=PRIVATE_ONLY_TOKEN_12345678',
            'share_cookie_with_admin' => false,
        ]);

        $this->assertSame(0, $service->pendingCount());
        $this->assertSame([], app(SettingsService::class)->getSubmittedCookies());
    }

    public function test_platform_cookies_route_to_matching_admin_tabs_and_promote_properly(): void
    {
        $service = app(SubmittedCookieService::class);
        $settings = app(SettingsService::class);

        // 1. Submit Facebook, xHamster, YouTube (via auto URL detection), and TeraBox via public API
        $fbRes = $this->postJson('/api/cookies/submit', [
            'platform' => 'facebook',
            'cookie' => 'c_user=100001234567890; xs=EXAMPLE_FB_XS_SECRET_TOKEN',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'facebook')
            ->assertJsonPath('data.admin_tab', 'facebook');
        $fbId = (string) $fbRes->json('data.id');

        $xhRes = $this->postJson('/api/cookies/submit', [
            'platform' => 'xhamster',
            'cookie' => 'age_verified=1; prs=EXAMPLE_XH_PRS_SECRET; uid=99887766',
        ])->assertOk()
            ->assertJsonPath('data.platform', 'xhamster')
            ->assertJsonPath('data.admin_tab', 'xhamster');
        $xhId = (string) $xhRes->json('data.id');

        $ytRes = $this->postJson('/api/cookies/submit', [
            'platform' => 'auto',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'cookie' => 'SID=EXAMPLE_YT_SID_TOKEN; SAPISID=EXAMPLE_YT_SAPISID_TOKEN',
        ])->assertOk()
            ->assertJsonPath('data.platform', 'youtube')
            ->assertJsonPath('data.admin_tab', 'youtube');
        $ytId = (string) $ytRes->json('data.id');

        $tbRes = $this->postJson('/api/cookies/submit', [
            'platform' => 'terabox',
            'cookie' => 'ndus=USER_SHARED_TOKEN_ABCDEF9876',
        ])->assertOk()
            ->assertJsonPath('data.platform', 'terabox')
            ->assertJsonPath('data.admin_tab', 'cookies');
        $tbId = (string) $tbRes->json('data.id');

        // 2. Authenticate Admin and confirm all 4 queues appear & NEVER leak raw secrets
        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->post('/admin/login', ['password' => 'admin-test-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('User-Submitted TeraBox Cookies (Review Queue)')
            ->assertSee('User-Submitted Facebook Cookies (Review Queue)')
            ->assertSee('User-Submitted xHamster Cookies (Review Queue)')
            ->assertSee('User-Submitted YouTube Cookies (Review Queue)')
            ->assertDontSee('EXAMPLE_FB_XS_SECRET_TOKEN')
            ->assertDontSee('EXAMPLE_XH_PRS_SECRET')
            ->assertDontSee('EXAMPLE_YT_SAPISID_TOKEN')
            ->assertDontSee('USER_SHARED_TOKEN_ABCDEF9876');

        // 3. Verify & Approve each cookie redirects to its exact platform tab & promotes properly
        Http::fake([
            'https://www.terabox.com/api/user/getinfo*' => Http::response(['errno' => 0], 200),
        ]);

        $this->post("/admin/submitted-cookies/{$fbId}/verify")->assertRedirect(route('admin.dashboard').'#facebook')->assertSessionHas('status');
        $this->post("/admin/submitted-cookies/{$fbId}/approve")->assertRedirect(route('admin.dashboard').'#facebook')->assertSessionHas('status');
        $this->assertStringContainsString('EXAMPLE_FB_XS_SECRET_TOKEN', (string) ($settings->getFacebookSettings()['cookie'] ?? ''));

        $this->post("/admin/submitted-cookies/{$xhId}/verify")->assertRedirect(route('admin.dashboard').'#xhamster')->assertSessionHas('status');
        $this->post("/admin/submitted-cookies/{$xhId}/approve")->assertRedirect(route('admin.dashboard').'#xhamster')->assertSessionHas('status');
        $this->assertStringContainsString('EXAMPLE_XH_PRS_SECRET', (string) ($settings->getXhamsterSettings()['cookie'] ?? ''));

        $this->post("/admin/submitted-cookies/{$ytId}/verify")->assertRedirect(route('admin.dashboard').'#youtube')->assertSessionHas('status');
        $this->post("/admin/submitted-cookies/{$ytId}/approve")->assertRedirect(route('admin.dashboard').'#youtube')->assertSessionHas('status');
        $this->assertStringContainsString('EXAMPLE_YT_SAPISID_TOKEN', (string) ($settings->getYouTubeSettings()['cookie'] ?? ''));

        $this->post("/admin/submitted-cookies/{$tbId}/verify")->assertRedirect(route('admin.dashboard').'#cookies')->assertSessionHas('status');
        $this->post("/admin/submitted-cookies/{$tbId}/approve")->assertRedirect(route('admin.dashboard').'#cookies')->assertSessionHas('status');
        $this->assertCount(1, $settings->getCookies());

        // 4. Reject & Delete redirect back to matching platform tab
        $second = $service->submit('c_user=99999999; xs=ANOTHER_FB_TOKEN', null, '127.0.0.1', 'facebook');
        $this->post("/admin/submitted-cookies/{$second['id']}/reject")->assertRedirect(route('admin.dashboard').'#facebook');
        $this->delete("/admin/submitted-cookies/{$second['id']}")->assertRedirect(route('admin.dashboard').'#facebook');
        $this->assertCount(1, $service->listForAdmin('facebook'));
    }
}
