<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\StreamProxyService;
use App\Services\Terabox\TeraboxShareClient;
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

    public function test_terabox_subfolder_browsing_normalizes_paths_and_propagates_dir_metadata(): void
    {
        config()->set('terabox.cookies', ['ndus=folder_test_cookie']);
        config()->set('terabox.cache_ttl', 0);
        config()->set('terabox.require_guest_human_verify', false);

        $seenListQueries = [];
        $seenWapQueries = [];

        Http::fake(function ($request) use (&$seenListQueries, &$seenWapQueries) {
            $url = $request->url();
            if (str_contains($url, '/sharing/link')) {
                return Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12"}', 200);
            }
            if (str_contains($url, '/share/list')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
                $seenListQueries[] = $q;

                if (($q['dir'] ?? null) === '/FolderA') {
                    return Http::response([
                        'errno' => 0,
                        'share_id' => 555,
                        'uk' => 666,
                        'sign' => 'sig-sub',
                        'timestamp' => 1700000100,
                        'list' => [[
                            'fs_id' => '902',
                            'server_filename' => 'inside.mp4',
                            'path' => '/FolderA/inside.mp4',
                            'size' => 10485760,
                            'isdir' => 0,
                            'category' => 1,
                            'server_mtime' => 1700000000,
                            'dlink' => 'https://d.terabox.com/file/inside',
                        ]],
                    ], 200);
                }

                return Http::response([
                    'errno' => 0,
                    'share_id' => 555,
                    'uk' => 666,
                    'sign' => 'sig-root',
                    'timestamp' => 1700000000,
                    'list' => [
                        [
                            'fs_id' => '900',
                            'server_filename' => 'FolderA',
                            'path' => 'FolderA',
                            'size' => 0,
                            'isdir' => 1,
                            'category' => 6,
                            'server_mtime' => 1700000000,
                        ],
                        [
                            'fs_id' => '901',
                            'server_filename' => 'root-clip.mp4',
                            'path' => '/root-clip.mp4',
                            'size' => 5242880,
                            'isdir' => 0,
                            'category' => 1,
                            'server_mtime' => 1700000000,
                            'dlink' => 'https://d.terabox.com/file/root-clip',
                        ],
                    ],
                ], 200);
            }
            if (str_contains($url, '/wap/share/filelist')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
                $seenWapQueries[] = $q;

                return Http::response('<script>window.__INITIAL_STATE__ = {"list":[{"fs_id":"999","server_filename":"wap_sub.mp4","path":"/WapDir/wap_sub.mp4","size":2048,"isdir":0,"category":1}]};</script>', 200);
            }

            return Http::response('', 200);
        });

        // 1. Root resolve returns normalized folder path, Folder size label, modified time, and extension
        $rootResp = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.terabox.com/s/1folderShare',
            'platform' => 'terabox',
        ])->assertStatus(200)
            ->assertJsonPath('data.dir', '/')
            ->assertJsonPath('data.files.0.path', '/FolderA')
            ->assertJsonPath('data.files.0.size_formatted', 'Folder')
            ->assertJsonPath('data.files.0.is_dir', true)
            ->assertJsonPath('data.files.1.extension', 'mp4')
            ->assertJsonPath('data.video_qualities.0.fs_id', '901');

        $this->assertNotEmpty($rootResp->json('data.files.0.modified_formatted'));
        $this->assertNotEmpty($rootResp->json('data.files.1.modified_formatted'));

        // 2. Clicking folder without leading slash still normalizes to /FolderA and sends root=0
        $subResp = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.terabox.com/s/1folderShare',
            'platform' => 'terabox',
            'dir' => 'FolderA',
        ])->assertStatus(200)
            ->assertJsonPath('data.dir', '/FolderA')
            ->assertJsonPath('data.files.0.filename', 'inside.mp4')
            ->assertJsonPath('data.files.0.size_formatted', '10.00 MB')
            ->assertJsonPath('data.files.0.extension', 'mp4');

        $this->assertNotEmpty($subResp->json('data.video_qualities.0.modified_formatted'));
        $subQuery = collect($seenListQueries)->first(static fn (array $q): bool => ($q['dir'] ?? null) === '/FolderA');
        $this->assertNotNull($subQuery);
        $this->assertSame('0', $subQuery['root'] ?? null);

        // 3. Direct WAP fallback passes dir parameter properly
        $client = app(TeraboxShareClient::class);
        $origin = 'https://www.terabox.com';
        $budget = 10;
        $wapData = $client->fetchWapShareList($origin, $origin, '1folderShare', '', $budget, 'WapDir');
        $this->assertSame('wap_sub.mp4', $wapData['list'][0]['server_filename']);
        $this->assertSame('/WapDir', $seenWapQueries[0]['dir'] ?? null);
    }

    public function test_terabox_hides_hls_qualities_when_share_lacks_sign_and_timestamp(): void
    {
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('<html></html>', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 10,
                'uk' => 20,
                'list' => [[
                    'fs_id' => '601',
                    'server_filename' => 'unsigned.mp4',
                    'size' => 1048576,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/unsigned',
                ]],
            ], 200),
            '*/share/tplconfig*' => Http::response('<html>blocked</html>', 200),
            '*/api/shorturlinfo*' => Http::response(['errno' => 400141], 200),
            '*/wap/share/filelist*' => Http::response(['errno' => 2], 200),
            '*' => Http::response([], 404),
        ]);

        // /api/resolve keeps Original MP4 download_url, omits broken hls_url
        $this->getJson('/api/resolve?url='.urlencode('https://www.terabox.app/sharing/link?surl=unsigned123'))
            ->assertStatus(200)
            ->assertJsonPath('data.hls_available', false)
            ->assertJsonPath('data.hls_url', null)
            ->assertJsonPath('data.files.0.hls_url', null);

        // /api/media/resolve emits only Original MP4 and clear reason
        $mediaResp = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.terabox.app/sharing/link?surl=unsigned123',
            'platform' => 'terabox',
        ])->assertStatus(200)
            ->assertJsonPath('data.hls_available', false)
            ->assertJsonCount(1, 'data.video_qualities')
            ->assertJsonPath('data.video_qualities.0.quality', 'original');

        $this->assertNotEmpty($mediaResp->json('data.hls_unavailable_reason'));

        // /api/hls?quality=1080&download=1 returns clear actionable 502 error
        $this->getJson('/api/hls?url='.urlencode('https://www.terabox.app/sharing/link?surl=unsigned123').'&fs_id=601&quality=1080&download=1')
            ->assertStatus(502)
            ->assertJsonPath('error_code', 'upstream_unexpected')
            ->assertJsonPath('error', 'TeraBox did not expose the signature required for HLS (1080p/720p/480p). Download the Original MP4 instead, or refresh the TeraBox ndus cookie / switch relay IP in Admin.');
    }
}
