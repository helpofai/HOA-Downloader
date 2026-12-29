<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\Admin\PlatformToggleService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.admin_password', 'secret-admin-pass');
    }

    public function test_admin_can_toggle_platforms_and_sync_dedicated_settings(): void
    {
        foreach (['terabox', 'youtube', 'facebook', 'instagram', 'twitter', 'xhamster', 'xnxx'] as $plat) {
            $this->withSession(['terabox_admin_authenticated' => true])
                ->post('/admin/platforms/toggle', [
                    'platform' => $plat,
                    'enabled' => '0',
                    'return_tab' => 'overview',
                ])
                ->assertRedirect(route('admin.dashboard').'#overview');
        }

        $map = app(PlatformToggleService::class)->getEnabledMap();
        foreach ($map as $enabled) {
            $this->assertFalse($enabled);
        }

        $settings = app(SettingsService::class);
        $this->assertFalse($settings->getYouTubeSettings()['enabled']);
        $this->assertFalse($settings->getFacebookSettings()['enabled']);
        $this->assertFalse($settings->getInstagramSettings()['enabled']);
        $this->assertFalse($settings->getTwitterSettings()['enabled']);
        $this->assertFalse($settings->getXhamsterSettings()['enabled']);
        $this->assertFalse($settings->getXnxxSettings()['enabled']);

        // Disabled platforms return HTTP 503 on unified & dedicated API endpoints
        $this->postJson('/api/media/resolve', ['url' => 'https://www.instagram.com/reel/abc123/'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'instagram_disabled');

        $this->postJson('/api/instagram/resolve', ['url' => 'https://www.instagram.com/reel/abc123/'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'instagram_disabled');

        $this->postJson('/api/twitter/resolve', ['url' => 'https://x.com/demo/status/1234567890'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'twitter_disabled');

        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1ExampleShare'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'terabox_disabled');

        $this->postJson('/api/youtube/resolve', ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'youtube_disabled');

        // Re-enable YouTube only and confirm homepage shows YouTube while hiding disabled Instagram
        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/platforms/toggle', [
                'platform' => 'youtube',
                'enabled' => '1',
                'return_tab' => 'overview',
            ])
            ->assertRedirect(route('admin.dashboard').'#overview');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-chip-platform="youtube"', false)
            ->assertDontSee('data-chip-platform="instagram"', false);
    }

    public function test_admin_overview_renders_all_seven_platform_switches(): void
    {
        $resp = $this->withSession(['terabox_admin_authenticated' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('Platform Availability Switches');

        foreach (['TeraBox', 'YouTube', 'Facebook', 'Instagram', 'X / Twitter', 'xHamster', 'XNXX'] as $label) {
            $resp->assertSee($label);
        }
        $resp->assertDontSee('TT_DOWNLOADER_ENABLED');
    }
}
