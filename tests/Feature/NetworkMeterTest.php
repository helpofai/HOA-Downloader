<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkMeterTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_endpoint_returns_no_store_timestamp(): void
    {
        $resp = $this->getJson('/api/network/ping')
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $this->assertIsInt($resp->json('ts'));
        $this->assertStringContainsString('no-store', (string) $resp->headers->get('Cache-Control'));
    }

    public function test_probe_endpoint_clamps_payload_and_disables_compression_cache(): void
    {
        // Request below minimum (1 KB) -> clamped to 64 KB
        $minResp = $this->get('/api/network/probe?bytes=1024')->assertStatus(200);
        $this->assertSame('65536', (string) $minResp->headers->get('Content-Length'));
        $this->assertSame('identity', (string) $minResp->headers->get('Content-Encoding'));
        $this->assertStringContainsString('no-store', (string) $minResp->headers->get('Cache-Control'));
        $this->assertSame(65536, strlen($minResp->streamedContent()));

        // Request above maximum (100 MB) -> clamped to 1 MB
        $maxResp = $this->get('/api/network/probe?bytes=104857600')->assertStatus(200);
        $this->assertSame('1048576', (string) $maxResp->headers->get('Content-Length'));
    }

    public function test_header_net_speed_meter_renders_across_site_pages(): void
    {
        foreach (['/', '/welcome', '/extension', '/docs', '/privacy-policy', '/facebook', '/youtube'] as $uri) {
            $this->get($uri)
                ->assertStatus(200)
                ->assertSee('hoa-nm-wrap', false)
                ->assertSee('hoa-net-meter.js', false)
                ->assertSee('hoa-net-meter.css', false);
        }
    }
}
