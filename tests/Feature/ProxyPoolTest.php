<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\Proxy\ProxyPoolService;
use App\Services\SettingsService;
use App\Services\Terabox\TeraboxHttpClient;
use App\Services\Xhamster\XhamsterHttpClient;
use App\Services\YouTube\YouTubeHttpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProxyPoolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.use_cloudflare_relay', false);
        config()->set('terabox.cloudflare_relay_url', null);
        config()->set('terabox.http_proxy', null);
    }

    public function test_masks_proxy_credentials_and_hides_relay_secrets_in_status(): void
    {
        $settings = app(SettingsService::class);
        $pool = app(ProxyPoolService::class);

        $settings->saveProxies([
            [
                'id' => 'px_http_1',
                'label' => 'Residential US',
                'type' => 'http',
                'endpoint' => 'http://myuser:supersecretpass@geo.proxy.example:12321',
                'secret' => null,
                'region' => 'US',
                'priority' => 2,
                'platforms' => ['youtube'],
                'enabled' => true,
            ],
            [
                'id' => 'px_relay_1',
                'label' => 'Oracle SG Relay',
                'type' => 'relay',
                'endpoint' => 'https://relay-sg.example.com',
                'secret' => 'top-secret-token-xyz',
                'region' => 'SG',
                'priority' => 1,
                'platforms' => ['all'],
                'enabled' => true,
            ],
        ]);

        $status = $pool->status();
        $this->assertSame(2, $status['total']);
        $this->assertSame(2, $status['healthy']);
        $this->assertSame(1, $status['relays']);
        $this->assertSame(1, $status['proxies']);

        $json = json_encode($status, JSON_UNESCAPED_SLASHES) ?: '';
        $this->assertStringNotContainsString('supersecretpass', $json);
        $this->assertStringNotContainsString('top-secret-token-xyz', $json);
        $this->assertSame('http://myuser:****@geo.proxy.example:12321', $status['entries'][0]['masked_endpoint']);
        $this->assertTrue($status['entries'][1]['has_secret']);
    }

    public function test_orders_by_platform_and_tier_priority(): void
    {
        $settings = app(SettingsService::class);
        $pool = app(ProxyPoolService::class);

        $settings->saveProxySettings([
            'enabled' => true,
            'strategy' => 'fastest',
            'cooldown_seconds' => 180,
            'max_failover_attempts' => 4,
            'sticky_per_target' => false,
            'fallback_to_direct' => true,
        ]);
        $settings->saveProxies([
            [
                'id' => 'px_tier2_yt',
                'label' => 'Tier 2 YT Proxy',
                'type' => 'http',
                'endpoint' => 'http://u:p@yt-t2.example:8080',
                'region' => 'US',
                'priority' => 2,
                'platforms' => ['youtube'],
                'enabled' => true,
            ],
            [
                'id' => 'px_xh_only',
                'label' => 'xHamster Only',
                'type' => 'relay',
                'endpoint' => 'https://xh-relay.example.com',
                'region' => 'NL',
                'priority' => 1,
                'platforms' => ['xhamster'],
                'enabled' => true,
            ],
            [
                'id' => 'px_tier1_all',
                'label' => 'Tier 1 All Relay',
                'type' => 'relay',
                'endpoint' => 'https://all-t1.example.com',
                'region' => 'SG',
                'priority' => 1,
                'platforms' => ['all'],
                'enabled' => true,
            ],
        ]);

        $ytOrder = array_column($pool->orderedCandidates('youtube'), 'id');
        $this->assertSame(['px_tier1_all', 'px_tier2_yt'], $ytOrder);

        $xhOrder = array_column($pool->orderedCandidates('xhamster'), 'id');
        $this->assertContains('px_xh_only', $xhOrder);
        $this->assertContains('px_tier1_all', $xhOrder);
        $this->assertNotContains('px_tier2_yt', $xhOrder);
    }

    public function test_auto_failover_cools_down_blocked_node_and_forwards_secret(): void
    {
        $settings = app(SettingsService::class);
        $pool = app(ProxyPoolService::class);

        $settings->saveProxySettings([
            'enabled' => true,
            'strategy' => 'round_robin',
            'cooldown_seconds' => 300,
            'max_failover_attempts' => 3,
            'sticky_per_target' => true,
            'fallback_to_direct' => true,
        ]);
        $settings->saveProxies([
            [
                'id' => 'px_sg',
                'label' => 'SG Relay',
                'type' => 'relay',
                'endpoint' => 'https://sg-relay.example.com',
                'secret' => 'sec-sg',
                'region' => 'SG',
                'priority' => 1,
                'platforms' => ['youtube'],
                'enabled' => true,
            ],
            [
                'id' => 'px_de',
                'label' => 'DE Relay',
                'type' => 'relay',
                'endpoint' => 'https://de-relay.example.com',
                'secret' => 'sec-de',
                'region' => 'DE',
                'priority' => 2,
                'platforms' => ['youtube'],
                'enabled' => true,
            ],
        ]);

        Http::fake([
            'https://sg-relay.example.com*' => Http::response([
                'status' => 429,
                'headers' => ['content-type' => 'text/plain'],
                'body' => 'Too many requests',
            ], 200),
            'https://de-relay.example.com*' => Http::response([
                'status' => 200,
                'headers' => ['content-type' => 'application/json'],
                'body' => '{"ok":true,"video":"dQw4w9WgXcQ"}',
            ], 200),
        ]);

        $res = $pool->sendWithFailover(
            'youtube',
            'GET',
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ['User-Agent' => 'TestUA'],
            null,
            'dQw4w9WgXcQ',
        );

        $this->assertNotNull($res);
        $this->assertSame(200, $res['status']);
        $this->assertSame('px_de', $res['entry_id']);
        $this->assertSame('{"ok":true,"video":"dQw4w9WgXcQ"}', $res['response']?->body());

        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://de-relay.example.com'
            && $r->hasHeader('X-Relay-Secret', 'sec-de'));

        $status = $pool->status();
        $this->assertSame(1, $status['cooling_down']);
        $this->assertSame(1, $status['healthy']);

        // Next call skips cooling-down SG node entirely
        $remaining = array_column($pool->orderedCandidates('youtube', 'dQw4w9WgXcQ'), 'id');
        $this->assertSame(['px_de'], $remaining);
    }

    public function test_youtube_xhamster_and_terabox_clients_route_through_enabled_pool(): void
    {
        $settings = app(SettingsService::class);
        $settings->saveProxySettings([
            'enabled' => true,
            'strategy' => 'fastest',
            'cooldown_seconds' => 180,
            'max_failover_attempts' => 2,
            'sticky_per_target' => true,
            'fallback_to_direct' => false,
        ]);
        $settings->saveProxies([
            [
                'id' => 'px_main',
                'label' => 'Main Relay',
                'type' => 'relay',
                'endpoint' => 'https://main-relay.example.com',
                'secret' => 'main-sec',
                'region' => 'US',
                'priority' => 1,
                'platforms' => ['all'],
                'enabled' => true,
            ],
        ]);

        Http::fake([
            'https://main-relay.example.com*' => Http::response([
                'status' => 200,
                'headers' => ['content-type' => 'application/json'],
                'body' => '{"source":"pool_relay"}',
            ], 200),
        ]);

        $yt = app(YouTubeHttpClient::class)->safeGet('https://www.youtube.com/watch?v=jNQXAC9IVRw');
        $this->assertTrue($yt['via_relay']);
        $this->assertSame('{"source":"pool_relay"}', $yt['response']?->body());

        $xh = app(XhamsterHttpClient::class)->safeFetchPage('https://xhamster.com/videos/demo-xhAbc12');
        $this->assertTrue($xh['via_relay']);
        $this->assertSame('{"source":"pool_relay"}', $xh['response']?->body());

        $tb = app(TeraboxHttpClient::class)->upstreamGet(
            'https://www.terabox.com/api/shorturlinfo',
            ['shorturl' => 'demo123'],
            'ndus=test',
            'https://www.terabox.com/',
        );
        $this->assertSame(200, $tb->status());
        $this->assertSame('{"source":"pool_relay"}', $tb->body());

        Http::assertSentCount(3);
    }

    public function test_admin_can_crud_test_configure_and_reset_proxy_pool(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->post('/admin/login', ['password' => 'admin-test-pass'])
            ->assertRedirect(route('admin.dashboard'));

        // Save pool settings
        $this->post('/admin/proxies/settings', [
            'enabled' => '1',
            'strategy' => 'round_robin',
            'cooldown_seconds' => 240,
            'max_failover_attempts' => 4,
            'sticky_per_target' => '1',
            'fallback_to_direct' => '1',
        ])->assertRedirect(route('admin.dashboard').'#proxies');

        // Reject invalid endpoint scheme
        $this->post('/admin/proxies', [
            'label' => 'Bad Relay',
            'type' => 'relay',
            'endpoint' => 'ftp://invalid.example.com',
            'priority' => 1,
        ])->assertRedirect(route('admin.dashboard').'#proxies')
            ->assertSessionHas('error');

        // Add relay node
        $this->post('/admin/proxies', [
            'label' => 'Oracle DE Relay',
            'type' => 'relay',
            'endpoint' => 'https://de-node.example.com/',
            'secret' => 'very-secret-relay-key',
            'region' => 'de',
            'priority' => 1,
            'platforms' => ['youtube', 'xhamster'],
        ])->assertRedirect(route('admin.dashboard').'#proxies')
            ->assertSessionHas('status');

        $proxies = app(SettingsService::class)->getProxies();
        $this->assertCount(1, $proxies);
        $id = (string) $proxies[0]['id'];
        $this->assertSame('https://de-node.example.com', $proxies[0]['endpoint']);
        $this->assertSame('DE', $proxies[0]['region']);

        // Dashboard renders node and never leaks raw secret
        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Smart Proxy &amp; Multi-Region Relay Pool', false)
            ->assertSee('Oracle DE Relay')
            ->assertDontSee('very-secret-relay-key');

        // JSON health check endpoint
        Http::fake([
            'https://de-node.example.com*' => Http::response([
                'ok' => true,
                'service' => 'hoa-vps-relay',
                'allowlist_count' => 60,
            ], 200),
        ]);
        $this->postJson("/admin/proxies/{$id}/test")
            ->assertOk()
            ->assertJsonPath('ok', true);

        // Toggle off
        $this->post("/admin/proxies/{$id}/toggle")
            ->assertRedirect(route('admin.dashboard').'#proxies');
        $this->assertFalse((bool) app(SettingsService::class)->getProxies()[0]['enabled']);

        // Reset cooldowns
        $this->post('/admin/proxies/reset')
            ->assertRedirect(route('admin.dashboard').'#proxies');

        // Delete node
        $this->delete("/admin/proxies/{$id}")
            ->assertRedirect(route('admin.dashboard').'#proxies');
        $this->assertSame([], app(SettingsService::class)->getProxies());
    }
}
