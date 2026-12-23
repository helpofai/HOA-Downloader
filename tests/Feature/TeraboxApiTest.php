<?php

namespace Tests\Feature;

use App\Services\StreamProxyService;
use App\Services\TeraboxService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class TeraboxApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_web_ui_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Resolve Link');
        $response->assertSee('REST API Endpoints');
    }

    public function test_health_endpoint_is_public_and_masks_cookies(): void
    {
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.api_keys', ['secret-123']);
        config()->set('terabox.cookies', ['ndus=super_secret_token_9876']);

        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('api_key_required', true)
            ->assertJsonPath('cookies.total', 1)
            ->assertJsonPath('cookies.entries.0.masked', 'ndus=supe...9876');

        $this->assertStringNotContainsString('super_secret_token_9876', $response->getContent());
    }

    public function test_api_key_middleware_enforces_optional_protection(): void
    {
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.api_keys', ['alpha-key', 'beta-key']);

        $this->getJson('/api/cookies/status')->assertStatus(401);
        $this->getJson('/api/cookies/status', ['X-API-Key' => 'wrong'])->assertStatus(401);

        $this->getJson('/api/cookies/status', ['X-API-Key' => 'alpha-key'])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->getJson('/api/cookies/status', ['Authorization' => 'Bearer beta-key'])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->getJson('/api/cookies/status?api_key=alpha-key')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_resolve_endpoint_returns_files_with_stream_and_download_urls(): void
    {
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.api_keys', ['my-api-key']);
        config()->set('terabox.cookies', ['ndus=pool_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12"}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 100,
                'uk' => 200,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [
                    [
                        'fs_id' => '424242',
                        'server_filename' => 'demo.mp4',
                        'path' => '/demo.mp4',
                        'size' => 1024,
                        'isdir' => 0,
                        'category' => 1,
                        'dlink' => 'https://d.terabox.com/file/demo',
                    ],
                ],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $response = $this->postJson('/api/resolve', [
            'url' => 'https://terabox.com/s/1demoVideo',
        ], [
            'X-API-Key' => 'my-api-key',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.surl', '1demoVideo')
            ->assertJsonPath('data.files.0.filename', 'demo.mp4')
            ->assertJsonPath('data.files.0.is_video', true);

        $streamUrl = $response->json('data.files.0.stream_url');
        $downloadUrl = $response->json('data.files.0.download_url');

        $this->assertStringContainsString('/api/stream?', $streamUrl);
        $this->assertStringContainsString('api_key=my-api-key', $streamUrl);
        $this->assertStringContainsString('/api/download?', $downloadUrl);
    }

    public function test_stream_and_download_endpoints_delegate_to_stream_proxy(): void
    {
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.cookies', ['ndus=stream_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12"}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'list' => [
                    [
                        'fs_id' => '777',
                        'server_filename' => 'clip.mp4',
                        'size' => 500,
                        'isdir' => 0,
                        'category' => 1,
                        'dlink' => 'https://d.terabox.com/file/clip',
                    ],
                ],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $mock = $this->mock(StreamProxyService::class);
        $mock->shouldReceive('createStreamResponse')
            ->once()
            ->withArgs(function (string $sourceUrl, string $filename, string $mimeType, array $headers, ?string $range, bool $asAttachment): bool {
                return $sourceUrl === 'https://d.terabox.com/file/clip'
                    && $filename === 'clip.mp4'
                    && $mimeType === 'video/mp4'
                    && $range === 'bytes=0-99'
                    && $asAttachment === false;
            })
            ->andReturn(new StreamedResponse(static function (): void {
                echo 'video-bytes';
            }, 206, ['Content-Type' => 'video/mp4']));

        $response = $this->get('/api/stream?url='.urlencode('https://terabox.com/s/1clip'), [
            'Range' => 'bytes=0-99',
        ]);

        $response->assertStatus(206);
    }

    public function test_batch_endpoint_and_link_password_aliases_and_openapi(): void
    {
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.api_keys', ['batch-key']);
        config()->set('terabox.cookies', ['ndus=batch_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12"}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 10,
                'uk' => 20,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '501',
                    'server_filename' => 'batch.mp4',
                    'size' => 2048,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/batch',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        // Test ?key= and link alias on /api/resolve
        $resolveResp = $this->getJson('/api/resolve?key=batch-key&link='.urlencode('https://terabox.com/s/1batchA'));
        $resolveResp->assertStatus(200)
            ->assertHeader('X-Request-Id')
            ->assertJsonPath('data.file_name', 'batch.mp4')
            ->assertJsonPath('data.files.0.category', 'video');
        $this->assertStringContainsString('/api/hls?', (string) $resolveResp->json('data.hls_url'));

        // Test POST /api/batch with one valid + one unsupported host
        $batchResp = $this->postJson('/api/batch', [
            'links' => [
                'https://terabox.com/s/1batchA',
                'https://evil.example.com/s/1bad',
            ],
        ], ['X-API-Key' => 'batch-key']);

        $batchResp->assertStatus(200)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('succeeded', 1)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('results.0.status', 'success')
            ->assertJsonPath('results.1.status', 'error')
            ->assertJsonPath('results.1.error.code', 'unsupported_host');

        // Public OpenAPI 3.1 document
        $this->getJson('/api/openapi.json')
            ->assertStatus(200)
            ->assertJsonPath('openapi', '3.1.0')
            ->assertJsonStructure(['servers', 'paths' => ['/api/resolve', '/api/batch', '/api/hls']]);
    }

    public function test_hls_endpoint_and_segment_signature_enforcement(): void
    {
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.cookies', ['ndus=hls_api_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":11,"uk":22,"sign":"sig","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 11,
                'uk' => 22,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '900',
                    'server_filename' => 'stream.mkv',
                    'size' => 12345,
                    'isdir' => 0,
                    'category' => 1,
                ]],
            ], 200),
            '*/share/download*' => Http::response(['errno' => 0, 'list' => []], 200),
            '*/share/streaming*' => Http::response("#EXTM3U\n#EXTINF:5.0,\nchunk1.ts\n", 200),
            '*' => Http::response([], 404),
        ]);

        $hlsResp = $this->get('/api/hls?link='.urlencode('https://terabox.com/s/1hlsApi'));
        $hlsResp->assertStatus(200);
        $this->assertStringContainsString('application/vnd.apple.mpegurl', (string) $hlsResp->headers->get('Content-Type'));
        $this->assertStringContainsString('/api/segment?token=', $hlsResp->getContent());

        // Unsigned / invalid segment token rejected with 403
        $this->get('/api/segment?token=bad.signature')->assertStatus(403);
    }

    public function test_download_reuses_resolved_cookie_and_mirror_origin_and_relay_allowlist(): void
    {
        config()->set('terabox.cookies', ['ndus=cookie_alpha_1111', 'ndus=cookie_beta_2222']);
        config()->set('terabox.rotation_strategy', 'round_robin');
        config()->set('terabox.cache_ttl', 300);

        Http::fake([
            'https://dm.terabox.app/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12"}', 200),
            'https://dm.terabox.app/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 101,
                'uk' => 202,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '303',
                    'server_filename' => 'mirror.mp4',
                    'size' => 4096,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/mirror',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        /** @var TeraboxService $terabox */
        $terabox = app(TeraboxService::class);
        $file = $terabox->resolveFileForDownload('https://dm.terabox.app/sharing/link?surl=1mirrorTest');

        $this->assertSame('lang=en; ndus=cookie_alpha_1111', $file['stream_headers']['Cookie'] ?? null);
        $this->assertStringNotContainsString('cookie_beta_2222', (string) ($file['stream_headers']['Cookie'] ?? ''));
        $this->assertSame('https://dm.terabox.app/', $file['stream_headers']['Referer'] ?? null);
        $this->assertSame('https://dm.terabox.app', $file['stream_headers']['Origin'] ?? null);

        // Default buildStreamHeaders still respects api_base_url
        config()->set('terabox.api_base_url', 'https://www.terabox.com');
        $defaultHeaders = $terabox->buildStreamHeaders('ndus=rawtoken');
        $this->assertSame('https://www.terabox.com/', $defaultHeaders['Referer']);

        /** @var StreamProxyService $proxy */
        $proxy = app(StreamProxyService::class);
        $this->assertTrue($proxy->shouldRelayHost('https://d0.baidupcs.com/file/abc'));
        $this->assertTrue($proxy->shouldRelayHost('https://cdn.terabox.fun/video.mp4'));
        $this->assertTrue($proxy->shouldRelayHost('https://d.1024terabox.app/video.mp4'));
        $this->assertFalse($proxy->shouldRelayHost('https://evil.example.com/video.mp4'));
    }
}
