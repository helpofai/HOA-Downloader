<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Unit;

use App\Exceptions\TeraboxException;
use App\Services\CookiePoolService;
use App\Services\TeraboxService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TeraboxServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_parses_supported_terabox_urls_and_rejects_unknown_domains(): void
    {
        $service = new TeraboxService(new CookiePoolService);

        $a = $service->parseShareUrl('https://terabox.com/s/1abcXYZ');
        $this->assertSame('1abcXYZ', $a['surl']);

        $b = $service->parseShareUrl('https://1024terabox.com/sharing/link?surl=1demo999');
        $this->assertSame('1demo999', $b['surl']);

        $c = $service->parseShareUrl('1bareToken123');
        $this->assertSame('1bareToken123', $c['surl']);

        $this->expectException(TeraboxException::class);
        $service->parseShareUrl('https://example.com/s/1notTerabox');
    }

    public function test_rotates_to_next_cookie_when_first_cookie_fails_and_resolves_video(): void
    {
        config()->set('terabox.cookies', ['ndus=bad_cookie_1111', 'ndus=good_cookie_2222']);
        config()->set('terabox.rotation_strategy', 'round_robin');
        config()->set('terabox.cache_ttl', 0);

        $html = '<script>var x = decodeURIComponent("fn%28%22ABCDEF1234567890ABCDEF12%22%29");</script>'
            .'<script>window.yunData = {"shareid":98765,"uk":54321,"sign":"sig123","timestamp":1700000000,"dp_logid":"11223344"};</script>';

        Http::fake(function (Request $request) use ($html) {
            $url = $request->url();
            $cookie = $request->header('Cookie')[0] ?? '';

            if (str_contains($url, '/sharing/link')) {
                return Http::response($html, 200);
            }

            if (str_contains($url, '/share/list')) {
                if (str_contains($cookie, 'bad_cookie_1111')) {
                    return Http::response(['errno' => -1, 'errmsg' => 'cookie expired'], 200);
                }

                return Http::response([
                    'errno' => 0,
                    'share_id' => 98765,
                    'uk' => 54321,
                    'sign' => 'sig123',
                    'timestamp' => 1700000000,
                    'has_more' => false,
                    'list' => [
                        [
                            'fs_id' => '998877665544',
                            'server_filename' => 'sample-clip.mp4',
                            'path' => '/sample-clip.mp4',
                            'size' => 10485760,
                            'isdir' => 0,
                            'category' => 1,
                            'thumbs' => ['url3' => 'https://img.terabox.com/thumb.jpg'],
                            'dlink' => 'https://d.terabox.com/file/dlink-123',
                        ],
                    ],
                ], 200);
            }

            if (str_contains($url, 'd.terabox.com/file/dlink-123')) {
                return Http::response('', 302, [
                    'Location' => 'https://cdn.terabox.com/direct/sample-clip.mp4?token=abc',
                ]);
            }

            return Http::response([], 404);
        });

        $pool = new CookiePoolService;
        $service = new TeraboxService($pool);

        $result = $service->resolve('https://terabox.com/s/1testVideo');

        $this->assertSame('1testVideo', $result['surl']);
        $this->assertCount(1, $result['files']);
        $this->assertSame('sample-clip.mp4', $result['files'][0]['filename']);
        $this->assertTrue($result['files'][0]['is_video']);
        $this->assertSame('10.00 MB', $result['files'][0]['size_formatted']);
        $this->assertSame('https://cdn.terabox.com/direct/sample-clip.mp4?token=abc', $result['files'][0]['direct_url']);

        // First cookie should now be in cooldown, second healthy
        $status = $pool->status();
        $this->assertSame(1, $status['cooling_down']);
        $this->assertSame(1, $status['healthy']);
    }

    public function test_fetches_dlink_via_share_download_when_share_list_omits_it(): void
    {
        config()->set('terabox.cookies', ['ndus=only_cookie_9999']);
        config()->set('terabox.cache_ttl', 0);

        $html = '{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":111,"uk":222,"sign":"sig","timestamp":1700000000}';

        Http::fake([
            '*/sharing/link*' => Http::response($html, 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 111,
                'uk' => 222,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [
                    [
                        'fs_id' => '555666',
                        'server_filename' => 'movie.mkv',
                        'size' => 2048,
                        'isdir' => 0,
                        'category' => 1,
                    ],
                ],
            ], 200),
            '*/share/download*' => Http::response([
                'errno' => 0,
                'list' => [
                    [
                        'fs_id' => '555666',
                        'dlink' => 'https://d.terabox.com/file/from-download-endpoint',
                    ],
                ],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://terabox.com/s/1needsDownload');

        $this->assertSame('https://d.terabox.com/file/from-download-endpoint', $result['files'][0]['dlink']);
        $this->assertTrue($result['files'][0]['is_video']);
    }

    public function test_falls_back_to_anonymous_and_hydrates_signature_via_tplconfig(): void
    {
        config()->set('terabox.cookies', ['ndus=only_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        $html = '{"jsToken":"ABCDEF1234567890ABCDEF12"}';

        Http::fake(function (Request $request) use ($html) {
            $url = $request->url();

            if (str_contains($url, '/sharing/link')) {
                return Http::response($html, 200);
            }

            if (str_contains($url, '/share/list')) {
                // Signed call hits CAPTCHA wall (400210); anonymous (no jsToken) succeeds without signature
                if (str_contains($url, 'jsToken=ABCDEF')) {
                    return Http::response(['errno' => 400210], 200);
                }

                return Http::response([
                    'errno' => 0,
                    'share_id' => 777,
                    'uk' => 888,
                    'list' => [[
                        'fs_id' => '999',
                        'server_filename' => 'fallback.mp4',
                        'size' => 4096,
                        'isdir' => 0,
                        'category' => 1,
                    ]],
                ], 200);
            }

            if (str_contains($url, '/share/tplconfig')) {
                return Http::response([
                    'errno' => 0,
                    'data' => [
                        'sign' => 'tpl_sig_abc',
                        'timestamp' => 1700000123,
                    ],
                ], 200);
            }

            if (str_contains($url, '/share/download')) {
                return Http::response([
                    'errno' => 0,
                    'list' => [[
                        'fs_id' => '999',
                        'dlink' => 'https://d.terabox.com/file/tpl-dlink',
                    ]],
                ], 200);
            }

            return Http::response('', 200);
        });

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://terasharefile.com/s/1anonShare');

        $this->assertSame('anonymous', $result['strategy']);
        $this->assertSame('tpl_sig_abc', $result['share']['sign']);
        $this->assertSame('https://d.terabox.com/file/tpl-dlink', $result['files'][0]['dlink']);
    }

    public function test_falls_back_to_wap_initial_state_and_rewrites_hls_playlist(): void
    {
        config()->set('terabox.cookies', ['ndus=hls_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        $wapState = json_encode([
            'shareinfo' => ['shareid' => '321', 'uk' => '654', 'sign' => 'wapsig', 'timestamp' => 1700000555],
            'filelist' => [[
                'fs_id' => '112233',
                'server_filename' => 'video.mkv',
                'size' => 99999,
                'isdir' => 0,
                'category' => 1,
                'dlink' => 'https://d.terabox.com/file/wap-mkv',
            ]],
        ]);

        $m3u8 = "#EXTM3U\n#EXT-X-KEY:METHOD=AES-128,URI=\"key.bin\"\n#EXTINF:10.0,\nseg0.ts\n#EXT-X-ENDLIST\n";

        Http::fake([
            '*/sharing/link*' => Http::response('<html></html>', 200),
            '*/share/list*' => Http::response(['errno' => 400210], 200),
            '*/wap/share/filelist*' => Http::response("<script>window.__INITIAL_STATE__ = {$wapState};</script>", 200),
            '*/share/streaming*' => Http::response($m3u8, 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $service = new TeraboxService(new CookiePoolService);
        $resolved = $service->resolve('https://terabox.app/s/1wapTest');

        $this->assertSame('wap', $resolved['strategy']);
        $this->assertSame('video.mkv', $resolved['files'][0]['filename']);

        $rewritten = $service->fetchHlsPlaylist(
            url: 'https://terabox.app/s/1wapTest',
            segmentBaseUrl: 'https://api.test/api/segment',
        );

        $this->assertStringContainsString('https://api.test/api/segment?token=', $rewritten);
        $this->assertStringNotContainsString('seg0.ts', $rewritten);

        // Extract signed token and verify resolveSignedSegment works and rejects tampering
        preg_match('/token=([A-Za-z0-9]+\.[a-f0-9]+)/', $rewritten, $m);
        $this->assertNotEmpty($m[1]);
        $seg = $service->resolveSignedSegment($m[1]);
        $this->assertStringContainsString('key.bin', $seg['url']);

        $this->expectException(TeraboxException::class);
        $service->resolveSignedSegment($m[1].'tampered');
    }

    public function test_routes_upstream_via_cloudflare_relay_and_enforces_ssrf_guard(): void
    {
        config()->set('terabox.cookies', ['ndus=cf_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);
        config()->set('terabox.use_cloudflare_relay', true);
        config()->set('terabox.cloudflare_relay_url', 'https://relay.example.workers.dev');
        config()->set('terabox.cloudflare_relay_secret', 'relay-sec');

        Http::fake(function (Request $request) {
            if ($request->url() === 'https://relay.example.workers.dev') {
                $this->assertSame('relay-sec', $request->header('X-Relay-Secret')[0] ?? null);
                $targetUrl = (string) ($request->data()['url'] ?? '');

                if (str_contains($targetUrl, '/sharing/link')) {
                    return Http::response([
                        'status' => 200,
                        'headers' => [],
                        'body' => '{"jsToken":"ABCDEF1234567890ABCDEF12"}',
                    ], 200);
                }

                if (str_contains($targetUrl, '/share/list')) {
                    return Http::response([
                        'status' => 200,
                        'headers' => [],
                        'body' => json_encode([
                            'errno' => 0,
                            'list' => [[
                                'fs_id' => '777',
                                'server_filename' => 'relay.mp4',
                                'size' => 1024,
                                'isdir' => 0,
                                'category' => 1,
                                'dlink' => 'https://d.terabox.com/file/relay',
                            ]],
                        ]),
                    ], 200);
                }
            }

            return Http::response('', 200);
        });

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA&clearCache=1');

        $this->assertSame('pjwm2_R5LwNUledx0xsgKA', $result['surl']);
        $this->assertSame('https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA', $result['resolved_url']);
        $this->assertSame('relay.mp4', $result['files'][0]['filename']);

        $this->assertTrue($service->isAllowedDownloadUrl('https://d.terabox.com/file/123'));
        $this->assertTrue($service->isAllowedDownloadUrl('https://data.1024terabox.com/file/123'));
        $this->assertFalse($service->isAllowedDownloadUrl('http://169.254.169.254/latest/meta-data/'));
    }

    public function test_falls_back_across_mirrors_on_timeout_and_recovers_from_cookie_need_verify(): void
    {
        config()->set('terabox.cookies', ['ndus=flagged_cookie_4000020']);
        config()->set('terabox.cache_ttl', 0);
        config()->set('terabox.mirror_origins', [
            'https://www.1024terabox.com',
            'https://www.terabox.com',
        ]);

        Http::fake(function (Request $request) {
            $url = $request->url();
            $cookie = $request->header('Cookie')[0] ?? '';

            if (str_contains($url, 'dm.terabox.app') || str_contains($url, 'www.terabox.com')) {
                throw new ConnectionException('cURL error 28: Connection timed out after 5000 milliseconds');
            }

            if (str_contains($url, 'www.1024terabox.com/share/list')) {
                if (str_contains($cookie, 'flagged_cookie_4000020')) {
                    return Http::response(['errno' => 4000020, 'errmsg' => 'need verify'], 200);
                }

                return Http::response([
                    'errno' => 0,
                    'share_id' => 9911,
                    'uk' => 2233,
                    'sign' => 'mirror_sig',
                    'timestamp' => 1700000999,
                    'list' => [[
                        'fs_id' => '445566',
                        'server_filename' => 'recovered-via-mirror.mp4',
                        'size' => 2097152,
                        'isdir' => 0,
                        'category' => 1,
                        'dlink' => 'https://d.1024terabox.com/file/recovered',
                    ]],
                ], 200);
            }

            if (str_contains($url, '1024terabox.com/sharing/link')) {
                throw new ConnectionException('cURL error 28: Connection timed out after 5000 milliseconds');
            }

            return Http::response('', 200);
        });

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA&clearCache=1');

        $this->assertSame('anonymous', $result['strategy']);
        $this->assertFalse($result['cookie_used']);
        $this->assertSame('recovered-via-mirror.mp4', $result['files'][0]['filename']);
    }

    public function test_does_not_cache_missing_dlink_results_and_extracts_pinia_state_tokens(): void
    {
        config()->set('terabox.cookies', ['ndus=valid_cookie_1234']);
        config()->set('terabox.cache_ttl', 300);

        $html = '<script>window.__INITIAL_STATE__ = '
            .json_encode([
                'pinia' => [
                    'share' => [
                        'shareInfo' => [
                            'shareid' => 987654,
                            'uk' => '4401968488515',
                            'sign' => 'pinia_sig_xyz',
                            'timestamp' => 1797584667,
                        ],
                    ],
                ],
            ])
            .';</script><script>var t="fn%28%22ABCDEF1234567890ABCDEF12%22%29";</script>';

        $service = new TeraboxService(new CookiePoolService);
        $tokens = $service->extractTokensFromHtml($html);
        $this->assertSame('4401968488515', $tokens['uk']);
        $this->assertSame('pinia_sig_xyz', $tokens['sign']);
        $this->assertSame(1797584667, $tokens['timestamp']);

        $allowDownload = false;
        Http::fake(function (Request $request) use ($html, &$allowDownload) {
            $url = $request->url();
            if (str_contains($url, '/sharing/link')) {
                return Http::response($html, 200);
            }
            if (str_contains($url, '/share/list')) {
                return Http::response([
                    'errno' => 0,
                    'share_id' => 987654,
                    'uk' => '4401968488515',
                    'list' => [[
                        'fs_id' => '338905612831670',
                        'server_filename' => 'clip.mp4',
                        'size' => 1024,
                        'isdir' => 0,
                        'category' => 1,
                    ]],
                ], 200);
            }
            if (str_contains($url, '/share/download')) {
                if (! $allowDownload) {
                    return Http::response(['errno' => 400310, 'errmsg' => 'need verify_v2'], 200);
                }

                return Http::response([
                    'errno' => 0,
                    'list' => [[
                        'fs_id' => '338905612831670',
                        'dlink' => 'https://d.terabox.com/file/fresh-dlink',
                    ]],
                ], 200);
            }

            return Http::response('', 200);
        });

        $first = $service->resolve('https://www.1024terabox.com/sharing/link?surl=1cacheSkipTest');
        $this->assertNull($first['files'][0]['dlink']);

        // Second call should NOT hit stale null-dlink cache and should obtain fresh dlink.
        $allowDownload = true;
        $second = $service->resolveFileForDownload('https://www.1024terabox.com/sharing/link?surl=1cacheSkipTest', '338905612831670');
        $this->assertSame('https://d.terabox.com/file/fresh-dlink', $second['dlink']);
        $this->assertNotNull($second['direct_url']);
    }

    public function test_recovers_dlink_via_share_transfer_when_share_download_requests_verify(): void
    {
        config()->set('terabox.cookies', ['ndus=logged_in_ndus_123; ndut_fmt=ABC']);
        config()->set('terabox.cache_ttl', 0);

        $deletedTmp = false;
        Http::fake(function (Request $request) use (&$deletedTmp) {
            $url = $request->url();

            if (str_contains($url, '/sharing/link')) {
                return Http::response('<script>window.__INITIAL_STATE__ = '.json_encode([
                    'pinia' => ['share' => ['shareInfo' => [
                        'shareid' => 12345,
                        'uk' => '67890',
                        'sign' => 'sig_transfer',
                        'timestamp' => 1797586610,
                        'randsk' => 'randsk%3Dtest',
                    ]]],
                ]).';</script><script>var t="fn%28%22ABCDEF1234567890ABCDEF12%22%29";</script>', 200);
            }

            if (str_contains($url, '/share/list')) {
                return Http::response([
                    'errno' => 0,
                    'share_id' => 12345,
                    'uk' => '67890',
                    'list' => [[
                        'fs_id' => '998877',
                        'server_filename' => 'demo.mp4',
                        'size' => 2048,
                        'isdir' => 0,
                        'category' => 1,
                    ]],
                ], 200);
            }

            if (str_contains($url, '/share/download')) {
                return Http::response(['errno' => 400310, 'errmsg' => 'need verify_v2'], 200);
            }

            if (str_contains($url, '/main')) {
                return Http::response('{"bdstoken":"bds_tok_123"}<script>var t="fn%28%22MAINJS1234567890ABCDEF12%22%29";</script>', 200);
            }

            if (str_contains($url, '/api/create')) {
                return Http::response(['errno' => 0, 'fs_id' => 111], 200);
            }

            if (str_contains($url, '/share/transfer')) {
                return Http::response([
                    'errno' => 0,
                    'extra' => ['list' => [['to' => '/.__tmp_dl_test/demo.mp4']]],
                ], 200);
            }

            if (str_contains($url, '/api/filemetas')) {
                return Http::response([
                    'errno' => 0,
                    'info' => [[
                        'server_filename' => 'demo.mp4',
                        'dlink' => 'https://dm-d.terabox.com/file/transfer-dlink',
                    ]],
                ], 200);
            }

            if (str_contains($url, '/api/filemanager')) {
                $deletedTmp = true;

                return Http::response(['errno' => 0], 200);
            }

            return Http::response('', 200);
        });

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://dm.terabox.app/sharing/link?surl=1transferFallback');

        $this->assertFalse($deletedTmp);
        $this->assertSame('https://dm-d.terabox.com/file/transfer-dlink', $result['files'][0]['dlink']);

        // Verify expired deferred temp folders are cleaned up automatically on sweep.
        Cache::put('terabox:tmp_folders', [[
            'origin' => 'https://dm.1024terabox.com',
            'path' => '/.__tmp_dl_expired',
            'bdstoken' => 'bds_tok_123',
            'js_token' => 'MAINJS1234567890ABCDEF12',
            'cookie' => 'ndus=logged_in_ndus_123; ndut_fmt=ABC',
            'expires_at' => time() - 10,
        ]], 3600);
        $budget = 5;
        $service->cleanupExpiredTempFolders($budget);
        $this->assertTrue($deletedTmp);
    }

    public function test_uses_chunlei_tplconfig_post_nolimit_download_and_balanced_initial_state(): void
    {
        config()->set('terabox.cookies', ['ndus=valid_cookie_5678']);
        config()->set('terabox.cache_ttl', 0);

        $seenPostNolimit = false;
        $seenChunlei = false;
        $seenBoxclnd = false;

        Http::fake(function (Request $request) use (&$seenPostNolimit, &$seenChunlei, &$seenBoxclnd) {
            $url = $request->url();
            $cookie = $request->header('Cookie')[0] ?? '';

            if (str_contains($url, '/sharing/link')) {
                return Http::response('<script>window.__INITIAL_STATE__ = {"share_type":2,"note":"file {name}.mp4"};</script>', 200);
            }

            if (str_contains($url, '/share/verify')) {
                return Http::response(['errno' => 0, 'randsk' => 'unlock_key_99'], 200);
            }

            if (str_contains($url, '/share/list')) {
                if (str_contains($cookie, 'BOXCLND=unlock_key_99')) {
                    $seenBoxclnd = true;
                }

                return Http::response([
                    'errno' => 0,
                    'share_id' => 4242,
                    'uk' => '8484',
                    'list' => [[
                        'fs_id' => '123456',
                        'server_filename' => 'clip {test}.mp4',
                        'size' => 4096,
                        'isdir' => 0,
                        'category' => 1,
                    ]],
                ], 200);
            }

            if (str_contains($url, '/share/tplconfig')) {
                if (str_contains($url, 'channel=chunlei')) {
                    $seenChunlei = true;

                    return Http::response([
                        'errno' => 0,
                        'data' => ['sign' => 'chunlei_sig', 'timestamp' => 1797599999],
                    ], 200);
                }

                return Http::response(['errno' => 400210], 200);
            }

            if (str_contains($url, '/share/download')) {
                if ($request->method() === 'POST' && ($request->data()['type'] ?? '') === 'nolimit') {
                    $seenPostNolimit = true;

                    return Http::response([
                        'errno' => 0,
                        'dlink' => 'https://d.teraboxcdn.net/file/bare-string-dlink',
                    ], 200);
                }

                return Http::response(['errno' => 2], 200);
            }

            return Http::response('', 200);
        });

        $service = new TeraboxService(new CookiePoolService);
        $result = $service->resolve('https://terabox.com/s/1paidguyStyle', ['pwd' => '1234']);

        $this->assertTrue($seenBoxclnd);
        $this->assertTrue($seenChunlei);
        $this->assertTrue($seenPostNolimit);
        $this->assertSame('https://d.teraboxcdn.net/file/bare-string-dlink', $result['files'][0]['dlink']);
        $this->assertTrue($service->isAllowedDownloadUrl('https://d.teraboxcdn.net/file/123'));
        $this->assertTrue($service->isAllowedDownloadUrl('https://d.terabox.fun/file/123'));
    }
}
