<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\RelaySyncService;
use App\Services\SettingsService;
use App\Services\Xnxx\XnxxUrlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class XnxxDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.xnxx.enabled', true);
        config()->set('terabox.xnxx.require_api_key', false);
        config()->set('terabox.use_cloudflare_relay', false);
        config()->set('terabox.sync_relay_nodes', false);
        config()->set('terabox.admin_password', 'secret-admin-pass');
    }

    public function test_url_parser_supports_multiple_domains_and_blocks_ssrf(): void
    {
        $parser = new XnxxUrlParser;

        $p1 = $parser->parse('https://www.xnxx.com/video-abc123/example-clip');
        $this->assertSame('abc123', $p1['id']);
        $this->assertSame('video', $p1['type']);
        $this->assertSame('https://www.xnxx.com/embedframe/abc123', $p1['embed_url']);
        $this->assertNotEmpty($p1['mirror_urls']);

        $p2 = $parser->parse('https://xnxx2.com/video-xyz789/another-clip');
        $this->assertSame('xyz789', $p2['id']);
        $this->assertSame('xnxx2.com', $p2['host']);

        $p3 = $parser->parse('https://www.xnxx.tv/embedframe/em999');
        $this->assertSame('embed', $p3['type']);
        $this->assertSame('em999', $p3['id']);

        $this->expectExceptionMessage('Unsupported XNXX host');
        $parser->parse('https://127.0.0.1/video-abc123/evil');
    }

    public function test_resolve_extracts_html5player_mp4_and_hls_variants(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head><title>Sample Clip Title - XNXX.COM</title></head>
<body>
<script>
html5player.setVideoTitle('Sample Clip Title');
html5player.setUploaderName('DemoUploader');
html5player.setThumbUrl169('https://img-hw.xnxx-cdn.com/thumb.jpg');
html5player.setVideoUrlHigh('https://cdn.xnxx-cdn.com/videos/high_720p.mp4?e=1');
html5player.setVideoUrlLow('https://cdn.xnxx-cdn.com/videos/low_360p.mp4?e=1');
html5player.setVideoHLS('https://cdn.xnxx-cdn.com/videos/hls.m3u8');
</script>
</body>
</html>
HTML;

        $masterM3u8 = <<<'M3U8'
#EXTM3U
#EXT-X-STREAM-INF:BANDWIDTH=2500000,RESOLUTION=1280x720
hls-720p.m3u8
#EXT-X-STREAM-INF:BANDWIDTH=1000000,RESOLUTION=640x360
hls-360p.m3u8
M3U8;

        $variantM3u8 = <<<'M3U8'
#EXTM3U
#EXTINF:10.0,
seg-0.ts
#EXTINF:10.0,
seg-1.ts
#EXT-X-ENDLIST
M3U8;

        Http::fake([
            'https://www.xnxx.com/video-abc123/*' => Http::response($html, 200),
            'https://cdn.xnxx-cdn.com/videos/hls.m3u8' => Http::response($masterM3u8, 200),
            'https://cdn.xnxx-cdn.com/videos/hls-720p.m3u8' => Http::response($variantM3u8, 200),
            '*' => Http::response('', 404),
        ]);

        $resp = $this->postJson('/api/xnxx/resolve', [
            'url' => 'https://www.xnxx.com/video-abc123/sample-clip',
        ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'xnxx')
            ->assertJsonPath('data.strategy', 'xnxx_hybrid_mp4_hls')
            ->assertJsonPath('data.metadata.title', 'Sample Clip Title')
            ->assertJsonPath('data.metadata.author', 'DemoUploader');

        $qualities = $resp->json('data.video_qualities');
        $this->assertGreaterThanOrEqual(4, count($qualities));
        $this->assertSame('high', $qualities[0]['quality']);
        $this->assertStringContainsString('/api/xnxx/download', $qualities[0]['download_url']);

        $hlsEntry = collect($qualities)->firstWhere('source_type', 'xnxx_hls');
        $this->assertNotNull($hlsEntry);
        $this->assertStringContainsString('/api/xnxx/hls', $hlsEntry['hls_url']);
        $this->assertStringContainsString('/api/xnxx/download', $hlsEntry['download_url']);

        // Rewritten HLS playlist points segments through signed /api/xnxx/segment
        $hlsResp = $this->get($hlsEntry['hls_url']);
        $hlsResp->assertOk();
        $this->assertStringContainsString('/api/xnxx/segment?token=', $hlsResp->getContent());
    }

    public function test_mirror_failover_recovers_when_primary_domain_fails(): void
    {
        $embedHtml = '<script>html5player.setVideoTitle(\'Mirror Saved Clip\');html5player.setVideoUrlHigh(\'https://cdn.xnxx-cdn.com/mirror_720p.mp4\');</script>';

        Http::fake([
            'https://www.xnxx.com/video-m1/*' => Http::response('blocked', 503),
            'https://www.xnxx.com/embedframe/m1' => Http::response('blocked', 503),
            'https://www.xnxx2.com/video-m1/*' => Http::response($embedHtml, 200),
            '*' => Http::response('', 404),
        ]);

        $resp = $this->postJson('/api/xnxx/resolve', [
            'url' => 'https://www.xnxx.com/video-m1/demo',
        ]);

        $resp->assertOk()
            ->assertJsonPath('data.strategy', 'xnxx_mirror_fallback')
            ->assertJsonPath('data.metadata.title', 'Mirror Saved Clip');
    }

    public function test_http_451_is_preserved_over_mirror_530(): void
    {
        Http::fake([
            'https://www.xnxx.com/video-geo1/*' => Http::response('Legal block', 451),
            'https://www.xnxx.com/embedframe/geo1' => Http::response('Mirror error', 530),
            'https://www.xnxx2.com/*' => Http::response('Mirror error', 530),
            'https://www.xnxx3.com/*' => Http::response('Mirror error', 530),
            'https://www.xnxx.tv/*' => Http::response('Mirror error', 530),
        ]);

        $resp = $this->postJson('/api/xnxx/resolve', [
            'url' => 'https://www.xnxx.com/video-geo1/blocked',
        ]);

        $resp->assertStatus(502)
            ->assertJsonPath('error_code', 'upstream_geo_blocked');
    }

    public function test_disabled_xnxx_api_returns_503(): void
    {
        config()->set('terabox.xnxx.enabled', false);

        $this->postJson('/api/xnxx/resolve', [
            'url' => 'https://www.xnxx.com/video-abc123/demo',
        ])->assertStatus(503)
            ->assertJsonPath('error_code', 'xnxx_disabled');
    }

    public function test_media_resolve_auto_detects_xnxx_and_mints_hls_routes(): void
    {
        $html = '<script>html5player.setVideoTitle(\'Unified Clip\');html5player.setVideoHLS(\'https://cdn.xnxx-cdn.com/u/hls.m3u8\');</script>';

        Http::fake([
            'https://www.xnxx.com/video-u1/*' => Http::response($html, 200),
            'https://cdn.xnxx-cdn.com/u/hls.m3u8' => Http::response("#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1200000,RESOLUTION=1280x720\n720.m3u8\n", 200),
            '*' => Http::response('', 404),
        ]);

        $resp = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.xnxx.com/video-u1/unified',
        ]);

        $resp->assertOk()
            ->assertJsonPath('data.platform', 'xnxx')
            ->assertJsonPath('data.metadata.title', 'Unified Clip');

        $q0 = $resp->json('data.video_qualities.0');
        $this->assertStringContainsString('/api/xnxx/hls', $q0['hls_url']);
        $this->assertStringContainsString('/api/xnxx/download', $q0['download_url']);
    }

    public function test_admin_multi_domain_and_mirror_management_and_relay_sync(): void
    {
        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/xnxx/domains', ['domain' => 'custom-xnxx.example, xnxx9.com'])
            ->assertRedirect(route('admin.dashboard').'#xnxx');

        $settings = app(SettingsService::class)->getXnxxSettings();
        $this->assertContains('custom-xnxx.example', $settings['allowed_hosts']);
        $this->assertContains('xnxx9.com', $settings['allowed_hosts']);

        $suffixes = app(RelaySyncService::class)->collectAllRelaySuffixes();
        $this->assertContains('custom-xnxx.example', $suffixes);
        $this->assertContains('xnxx-cdn.com', $suffixes);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/xnxx/mirrors', ['origin' => 'https://mirror9.xnxx.example'])
            ->assertRedirect(route('admin.dashboard').'#xnxx');

        $settings = app(SettingsService::class)->getXnxxSettings();
        $this->assertContains('https://mirror9.xnxx.example', $settings['mirror_origins']);
        $this->assertContains('mirror9.xnxx.example', $settings['allowed_hosts']);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/xnxx/domains/delete', ['domain' => 'custom-xnxx.example'])
            ->assertRedirect(route('admin.dashboard').'#xnxx');

        $settings = app(SettingsService::class)->getXnxxSettings();
        $this->assertNotContains('custom-xnxx.example', $settings['allowed_hosts']);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->post('/admin/xnxx/mirrors/delete', ['origin' => 'https://mirror9.xnxx.example'])
            ->assertRedirect(route('admin.dashboard').'#xnxx');

        $this->assertNotContains('https://mirror9.xnxx.example', app(SettingsService::class)->getXnxxSettings()['mirror_origins']);

        $this->withSession(['terabox_admin_authenticated' => true])
            ->get('/admin')
            ->assertOk()
            ->assertSee('XNXX Multi-Domain API Settings');
    }

    public function test_xnxx_ui_and_docs_pages_render(): void
    {
        $this->get('/xnxx')
            ->assertOk()
            ->assertSee('XNXX Multi-Domain Downloader');

        $this->get('/docs')
            ->assertOk()
            ->assertSee('/api/xnxx/resolve');
    }

    public function test_extension_version_and_relay_allowlist_writer_include_xnxx_hosts(): void
    {
        $tmpJs = tempnam(sys_get_temp_dir(), 'hoa_mjs_');
        $tmpPhp = tempnam(sys_get_temp_dir(), 'hoa_php_');
        copy(base_path('relay-nodes/server.mjs'), $tmpJs);
        copy(base_path('relay-nodes/relay.php'), $tmpPhp);

        try {
            $sync = app(RelaySyncService::class);
            $suffixes = array_merge($sync->collectAllRelaySuffixes(), ['xnxx.example']);

            $this->assertTrue($sync->writeSuffixAllowlist($tmpJs, $suffixes, false));
            $this->assertTrue($sync->writeSuffixAllowlist($tmpPhp, $suffixes, false));
            $this->assertStringContainsString("'xnxx.example',", (string) file_get_contents($tmpJs));
            $this->assertStringContainsString("'xnxx.example',", (string) file_get_contents($tmpPhp));

            config()->set('terabox.xnxx.allowed_hosts', ['xnxx.com', 'xnxx.example']);
            $this->getJson('/api/extension/version')
                ->assertOk()
                ->assertJsonPath('supported_hosts.xnxx', ['xnxx.com', 'xnxx.example']);
        } finally {
            @unlink($tmpJs);
            @unlink($tmpPhp);
        }
    }
}
