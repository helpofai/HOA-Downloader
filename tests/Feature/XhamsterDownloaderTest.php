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
use App\Services\Xhamster\XhamsterUrlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class XhamsterDownloaderTest extends TestCase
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

    public function test_xhamster_url_parser_validates_videos_mirrors_moments_embeds_and_blocks_ssrf(): void
    {
        $parser = new XhamsterUrlParser;

        $mirror = $parser->parse('https://xhamster19.com/videos/sample-demo-video-xhTG9Ta');
        $this->assertSame('video', $mirror['type']);
        $this->assertSame('xhTG9Ta', $mirror['id']);
        $this->assertSame('https://xhamster19.com/videos/sample-demo-video-xhTG9Ta', $mirror['canonical_url']);
        $this->assertSame('https://xhamster19.com/embed/xhTG9Ta', $mirror['embed_url']);
        $this->assertContains('https://xhamster.com/videos/sample-demo-video-xhTG9Ta', $mirror['mirror_urls']);

        $moment = $parser->parse('https://xhamster.com/moments/sample-clip-xh54321');
        $this->assertSame('moment', $moment['type']);
        $this->assertSame('xh54321', $moment['id']);

        $embed = $parser->parse('https://xhamster.com/embed/xh99887');
        $this->assertSame('embed', $embed['type']);
        $this->assertSame('xh99887', $embed['id']);

        $this->expectException(TeraboxException::class);
        $parser->parse('https://evil.example.com/videos/demo-xh1');
    }

    public function test_xhamster_api_resolves_hybrid_mp4_hls_and_falls_back_to_embed_and_mirror(): void
    {
        $initialsJson = json_encode([
            'videoModel' => [
                'idHashSlug' => 'xhTG9Ta',
                'title' => 'Sample Demo Clip',
                'duration' => 145,
                'views' => 12450,
                'thumbURL' => 'https://cdn.example.net/thumb-xh.jpg',
                'author' => ['name' => 'Demo Creator'],
                'sources' => [
                    'mp4' => [
                        '1080p' => 'https://cdn.example.net/video_1080p.mp4',
                        '720p' => 'https://cdn.example.net/video_720p.mp4',
                        '480p' => 'https://cdn.example.net/video_480p.mp4',
                    ],
                    'hls' => [
                        'h264' => [
                            'url' => 'https://cdn.example.net/hls/master.m3u8',
                        ],
                    ],
                ],
            ],
        ]);

        $masterM3u8 = "#EXTM3U\n"
            ."#EXT-X-STREAM-INF:BANDWIDTH=3200000,RESOLUTION=1920x1080\n"
            ."1080p/index.m3u8\n"
            ."#EXT-X-STREAM-INF:BANDWIDTH=1600000,RESOLUTION=1280x720\n"
            ."720p/index.m3u8\n";

        $variantM3u8 = "#EXTM3U\n"
            ."#EXT-X-TARGETDURATION:6\n"
            ."#EXT-X-KEY:METHOD=AES-128,URI=\"key.bin\"\n"
            ."#EXTINF:6.000,\n"
            ."seg-001.ts\n"
            ."#EXTINF:6.000,\n"
            ."seg-002.ts\n";

        $watchHtml = '<html><head><title>Sample Demo Clip - xHamster</title></head><body>'
            .'<script>window.initials = '.$initialsJson.';</script></body></html>';

        $embedHtml = '<html><body><script>window.initials = '
            .json_encode([
                'videoModel' => [
                    'idHashSlug' => 'xhEMBED1',
                    'title' => 'Embed Fallback Clip',
                    'sources' => ['mp4' => ['720p' => 'https://cdn.example.net/embed_720p.mp4']],
                ],
            ])
            .';</script></body></html>';

        Http::fake([
            'https://xhamster19.com/videos/sample-demo-video-xhTG9Ta' => Http::response($watchHtml, 200),
            'https://cdn.example.net/hls/master.m3u8' => Http::response($masterM3u8, 200),
            'https://cdn.example.net/hls/1080p/index.m3u8' => Http::response($variantM3u8, 200),
            'https://cdn.example.net/hls/1080p/seg-001.ts' => Http::response('SEG_DATA_1', 200, ['Content-Length' => '144000']),
            'https://cdn.example.net/hls/1080p/seg-002.ts' => Http::response('SEG_DATA_2', 200, ['Content-Length' => '856000']),
            'https://xhamster19.com/videos/embed-needed-xhEMBED1' => Http::response('<html><title>No Inline</title></html>', 200),
            'https://xhamster19.com/embed/xhEMBED1' => Http::response($embedHtml, 200),
            'https://xhamster19.com/videos/mirror-needed-xhMIRROR1' => Http::response('Blocked', 403),
            'https://xhamster19.com/embed/xhMIRROR1' => Http::response('Blocked', 403),
            'https://xhamster.com/videos/mirror-needed-xhMIRROR1' => Http::response($watchHtml, 200),
            '*' => Http::response('', 404),
        ]);

        // 1. Hybrid MP4 + Master HLS Resolution & Signed Streaming / Segment Proxying
        $res = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/sample-demo-video-xhTG9Ta',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'xhamster')
            ->assertJsonPath('data.strategy', 'xhamster_hybrid_mp4_hls')
            ->assertJsonPath('data.metadata.title', 'Sample Demo Clip')
            ->assertJsonPath('data.metadata.author', 'Demo Creator')
            ->assertJsonPath('data.metadata.duration_formatted', '2:25')
            ->assertJsonPath('data.video_qualities.0.quality', '1080p')
            ->assertJsonPath('data.video_qualities.1.quality', '720p')
            ->assertJsonPath('data.video_qualities.3.quality', '1080p')
            ->assertJsonPath('data.video_qualities.3.source_type', 'xhamster_hls');

        $mp4Stream = (string) $res->json('data.video_qualities.0.stream_url');
        $mp4Download = (string) $res->json('data.video_qualities.0.download_url');
        $hlsUrl = (string) $res->json('data.video_qualities.3.hls_url');
        $hlsDownload = (string) $res->json('data.video_qualities.3.download_url');

        $this->assertStringContainsString('/api/xhamster/stream?', $mp4Stream);
        $this->assertStringContainsString('/api/xhamster/download?', $mp4Download);
        $this->assertStringContainsString('/api/xhamster/hls?', $hlsUrl);
        $this->assertStringContainsString('/api/xhamster/download?', $hlsDownload);

        // Verify HLS download_url streams full video segments (not a small M3U8 text playlist)
        parse_str((string) parse_url($hlsDownload, PHP_URL_QUERY), $hlsDlQuery);
        $hlsDlHead = $this->head('/api/xhamster/download?token='.urlencode((string) $hlsDlQuery['token']));
        $hlsDlHead->assertStatus(200)
            ->assertHeader('X-HLS-Segment-Count', '2')
            ->assertHeader('X-Total-Bytes', '1000000');

        parse_str((string) parse_url($mp4Stream, PHP_URL_QUERY), $stQuery);
        $streamResp = $this->get('/api/xhamster/stream?token='.urlencode((string) $stQuery['token']));
        $streamResp->assertStatus(200);
        $this->assertInstanceOf(StreamedResponse::class, $streamResp->baseResponse);

        parse_str((string) parse_url($mp4Download, PHP_URL_QUERY), $dlQuery);
        $dlResp = $this->get('/api/xhamster/download?token='.urlencode((string) $dlQuery['token']));
        $dlResp->assertStatus(200);
        $this->assertStringStartsWith('attachment;', (string) $dlResp->headers->get('Content-Disposition'));

        // Rewritten HLS M3U8 + Signed Segment Proxy
        parse_str((string) parse_url($hlsUrl, PHP_URL_QUERY), $hlsQuery);
        $hlsResp = $this->get('/api/xhamster/hls?token='.urlencode((string) $hlsQuery['token']));
        $hlsResp->assertStatus(200);
        $this->assertStringContainsString('application/vnd.apple.mpegurl', (string) $hlsResp->headers->get('Content-Type'));
        $playlistText = $hlsResp->getContent();
        $this->assertStringContainsString('/api/xhamster/segment?token=', $playlistText);

        preg_match('#/api/xhamster/segment\?token=([^\s"]+)#', $playlistText, $segMatch);
        $this->assertNotEmpty($segMatch[1] ?? null);
        $segResp = $this->get('/api/xhamster/segment?token='.$segMatch[1]);
        $segResp->assertStatus(200);
        $this->assertInstanceOf(StreamedResponse::class, $segResp->baseResponse);

        // 2. Embed player fallback (/embed/<id>)
        $embedRes = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/embed-needed-xhEMBED1',
        ]);
        $embedRes->assertStatus(200)
            ->assertJsonPath('data.strategy', 'xhamster_embed_fallback')
            ->assertJsonPath('data.metadata.title', 'Embed Fallback Clip')
            ->assertJsonPath('data.video_qualities.0.quality', '720p');

        // 3. Mirror failover fallback (xhamster19.com 403 -> xhamster.com 200)
        $mirrorRes = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/mirror-needed-xhMIRROR1',
        ]);
        $mirrorRes->assertStatus(200)
            ->assertJsonPath('data.strategy', 'xhamster_mirror_fallback')
            ->assertJsonPath('data.url', 'https://xhamster.com/videos/mirror-needed-xhMIRROR1');

        // 4. Unified /api/media/resolve auto-detection support
        $unified = $this->postJson('/api/media/resolve', [
            'url' => 'https://xhamster19.com/videos/sample-demo-video-xhTG9Ta',
        ]);
        $unified->assertStatus(200)
            ->assertJsonPath('data.platform', 'xhamster')
            ->assertJsonPath('data.platform_label', 'xHamster');
    }

    public function test_xhamster_page_and_admin_controls_enforce_human_check_kill_switch_and_api_key(): void
    {
        config()->set('terabox.require_guest_human_verify', true);

        $this->get('/xhamster')
            ->assertStatus(200)
            ->assertSee('xHamster Hybrid Video Downloader')
            ->assertSee('/api/xhamster/resolve')
            ->assertSee('dl-ff-box', false)
            ->assertSee('dl-ff-fill', false);

        // Guest blocked without human_pass
        $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/sample-clip-xh12345',
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'human_verification_required');

        // Kill switch blocks all /api/xhamster/* with 503 xhamster_disabled
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.xhamster.enabled', false);
        $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/sample-clip-xh12345',
        ])->assertStatus(503)
            ->assertJsonPath('error_code', 'xhamster_disabled');

        // Per-platform API key enforcement when global API key is off
        config()->set('terabox.xhamster.enabled', true);
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.xhamster.require_api_key', true);
        $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/sample-clip-xh12345',
        ])->assertStatus(401)
            ->assertJsonPath('error_code', 'unauthorized');
        $this->getJson('/api/health')->assertStatus(200);

        // Scoped API token enforcement
        config()->set('terabox.require_api_key', true);
        $user = User::query()->create([
            'name' => 'XH API User',
            'email' => 'xhapi@example.com',
            'password' => Hash::make('StrongPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $app = ApiApp::query()->create([
            'user_id' => $user->id,
            'name' => 'XH Hybrid App',
            'slug' => 'xh-hybrid-app',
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

        $this->getJson('/api/xhamster/stream?token=x.y', ['X-API-Key' => $raw])->assertStatus(403);
        $this->getJson('/api/xhamster/hls?token=x.y', ['X-API-Key' => $raw])->assertStatus(403);
    }

    public function test_xhamster_handles_blocked_mirror_timeouts_gracefully_and_parses_standard_sources(): void
    {
        $standardHtml = '<html><body><script>window.initials = '
            .json_encode([
                'xplayerSettings' => [
                    'sources' => [
                        'standard' => [
                            'h264' => [
                                ['quality' => '1080p', 'url' => 'https://cdn.example.net/std_1080p.mp4'],
                                ['quality' => '720p', 'url' => 'https://cdn.example.net/std_720p.mp4'],
                            ],
                        ],
                    ],
                ],
                'videoModel' => [
                    'title' => 'Standard Format Clip',
                ],
            ])
            .';</script></body></html>';

        Http::fake([
            'https://xhamster19.com/videos/std-clip-xhSTD1' => Http::response('<html></html>', 200),
            'https://xhamster19.com/embed/xhSTD1' => Http::response('<html></html>', 200),
            'https://xhamster.com/videos/std-clip-xhSTD1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out after 5010 milliseconds');
            },
            'https://m.xhamster.com/videos/std-clip-xhSTD1' => Http::response($standardHtml, 200),
            'https://xhamster19.com/videos/all-down-xhDOWN1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out after 5010 milliseconds');
            },
            'https://xhamster19.com/embed/xhDOWN1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out');
            },
            'https://xhamster.com/videos/all-down-xhDOWN1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out');
            },
            'https://m.xhamster.com/videos/all-down-xhDOWN1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out');
            },
            'https://xhamster42.com/videos/all-down-xhDOWN1' => function (): void {
                throw new ConnectionException('cURL error 28: Connection timed out');
            },
            '*' => Http::response('', 404),
        ]);

        // Mirror 1 times out, Mirror 2 succeeds cleanly with standard.h264 format
        $ok = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/std-clip-xhSTD1',
        ]);
        $ok->assertStatus(200)
            ->assertJsonPath('data.strategy', 'xhamster_mirror_fallback')
            ->assertJsonPath('data.metadata.title', 'Standard Format Clip')
            ->assertJsonPath('data.video_qualities.0.quality', '1080p');

        // When every mirror times out, API returns 502 upstream_unavailable (never uncaught 500)
        $down = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/all-down-xhDOWN1',
        ]);
        $down->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'upstream_unavailable');
    }

    public function test_xhamster_routes_through_cloudflare_relay_and_detects_soft_blocks(): void
    {
        config()->set('terabox.use_cloudflare_relay', true);
        config()->set('terabox.cloudflare_relay_url', 'https://relay.example.workers.dev');
        config()->set('terabox.cloudflare_relay_secret', 'xh-relay-secret-123');

        $relayHtml = '<html><head><title>Relay Clip - xHamster</title></head><body>'
            .'<script>window.initials = '
            .json_encode([
                'videoModel' => [
                    'idHashSlug' => 'xhRELAY1',
                    'title' => 'Relay Clip',
                    'sources' => ['mp4' => ['720p' => 'https://cdn.example.net/relay_720p.mp4']],
                ],
            ])
            .';</script></body></html>';

        $hiddenGateHtml = '<html><head><title>Real Clip - xHamster</title></head><body>'
            .'<div>age verification modal</div>'
            .'<script>window.initials = {"videoModel":{"title":"Real Clip"}};</script>'
            .'<script>xplayerSettings = {"sources":{"download":{"1080p":{"link":"https://cdn.example.net/dl_1080p.mp4"}}}};</script>'
            .'</body></html>';

        Http::fake([
            'https://relay.example.workers.dev' => function ($request) use ($relayHtml, $hiddenGateHtml) {
                $target = (string) ($request['url'] ?? '');
                if (str_contains($target, 'xhBLOCKED1')) {
                    return Http::response([
                        'status' => 200,
                        'headers' => ['content-type' => 'text/html'],
                        'body' => '<html><title>Just a moment...</title><body>cf-challenge</body></html>',
                    ], 200);
                }
                if (str_contains($target, 'xhREAL99')) {
                    return Http::response([
                        'status' => 200,
                        'headers' => ['content-type' => 'text/html'],
                        'body' => $hiddenGateHtml,
                    ], 200);
                }

                return Http::response([
                    'status' => 200,
                    'headers' => ['content-type' => 'text/html'],
                    'body' => $relayHtml,
                ], 200);
            },
            '*' => Http::response('Direct should not be hit', 500),
        ]);

        // 1. Relay returns real video page -> resolves cleanly
        $ok = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/relay-clip-xhRELAY1',
        ]);
        $ok->assertStatus(200)
            ->assertJsonPath('data.metadata.title', 'Relay Clip')
            ->assertJsonPath('data.video_qualities.0.quality', '720p');

        Http::assertSent(static fn ($req): bool => $req->url() === 'https://relay.example.workers.dev'
            && $req->hasHeader('X-Relay-Secret', 'xh-relay-secret-123')
            && str_contains((string) ($req['url'] ?? ''), 'xhRELAY1'));

        // 2. HTTP 200 Cloudflare/bot challenge returns clear 502 upstream_blocked
        $blocked = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster19.com/videos/blocked-clip-xhBLOCKED1',
        ]);
        $blocked->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'upstream_blocked');
        $this->assertStringContainsString('Cloudflare/bot challenge', (string) $blocked->json('error'));

        // 3. Numbered .desi mirror (xhamster46.desi) routes through relay with age_verified=1 cookie
        $desi = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster46.desi/videos/desi-clip-xhDESI46',
        ]);
        $desi->assertStatus(200)
            ->assertJsonPath('data.metadata.title', 'Relay Clip');
        Http::assertSent(static function ($req): bool {
            if ($req->url() !== 'https://relay.example.workers.dev') {
                return false;
            }
            $target = (string) ($req['url'] ?? '');
            $cookie = (string) ($req['headers']['Cookie'] ?? '');

            return str_contains($target, 'xhamster46.desi') && str_contains($cookie, 'age_verified=1');
        });

        // 4. Real video page containing hidden "age verification" modal + standalone xplayerSettings.sources.download
        $realPage = $this->postJson('/api/xhamster/resolve', [
            'url' => 'https://xhamster46.desi/videos/real-clip-xhREAL99',
        ]);
        $realPage->assertStatus(200)
            ->assertJsonPath('data.metadata.title', 'Real Clip')
            ->assertJsonPath('data.video_qualities.0.quality', '1080p');
    }
}
