<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TeraboxCommandsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_terabox_cookies_command_lists_and_resets_cookies(): void
    {
        config()->set('terabox.cookies', ['ndus=cli_cookie_12345']);

        $this->artisan('terabox:cookies --reset')
            ->expectsOutputToContain('Cookie pool cooldowns and counters reset.')
            ->expectsOutputToContain('ndus=cli_...2345')
            ->assertExitCode(0);
    }

    public function test_terabox_download_list_command_displays_resolved_files(): void
    {
        config()->set('terabox.cookies', ['ndus=cli_cookie_12345']);
        config()->set('terabox.cache_ttl', 0);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":10,"uk":20,"sign":"sig","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 10,
                'uk' => 20,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [
                    [
                        'fs_id' => '123456',
                        'server_filename' => 'cli-video.mp4',
                        'size' => 1048576,
                        'isdir' => 0,
                        'category' => 1,
                        'dlink' => 'https://d.terabox.com/file/cli',
                    ],
                ],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $this->artisan('terabox:download https://terabox.com/s/1cliShare --list')
            ->expectsOutputToContain('cli-video.mp4')
            ->assertExitCode(0);
    }
}
