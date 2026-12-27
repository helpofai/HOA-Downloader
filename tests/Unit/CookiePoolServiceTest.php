<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Unit;

use App\Services\CookiePoolService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CookiePoolServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_normalizes_raw_ndus_and_cookie_strings(): void
    {
        $pool = new CookiePoolService;

        $this->assertSame('lang=en; ndus=abc123token', $pool->normalizeCookie('abc123token'));
        $this->assertSame('lang=en; ndus=xyz789', $pool->normalizeCookie('ndus=xyz789'));
        $this->assertSame('lang=en; ndus=xyz789; foo=bar', $pool->normalizeCookie('lang=en; ndus=xyz789; foo=bar'));
    }

    public function test_round_robin_rotates_and_cooldown_deprioritizes_failed_cookies(): void
    {
        config()->set('terabox.cookies', ['ndus=cookie_one_12345', 'ndus=cookie_two_67890', 'ndus=cookie_three_abcde']);
        config()->set('terabox.rotation_strategy', 'round_robin');
        config()->set('terabox.cookie_cooldown_seconds', 300);

        $pool = new CookiePoolService;

        $first = $pool->nextCookie();
        $second = $pool->nextCookie();
        $third = $pool->nextCookie();

        $this->assertSame('lang=en; ndus=cookie_one_12345', $first);
        $this->assertSame('lang=en; ndus=cookie_two_67890', $second);
        $this->assertSame('lang=en; ndus=cookie_three_abcde', $third);

        // Put cookie one into cooldown
        $pool->markFailed('ndus=cookie_one_12345', 'rate limited');

        $ordered = $pool->orderedCookies();
        $this->assertSame('lang=en; ndus=cookie_one_12345', $ordered[2]);

        $status = $pool->status();
        $this->assertSame(3, $status['total']);
        $this->assertSame(2, $status['healthy']);
        $this->assertSame(1, $status['cooling_down']);
        $this->assertSame('ndus=cook...2345', $status['entries'][0]['masked']);
        $this->assertStringNotContainsString('cookie_one_12345', json_encode($status));

        $pool->resetAll();
        $afterReset = $pool->status();
        $this->assertSame(3, $afterReset['healthy']);
        $this->assertSame(0, $afterReset['cooling_down']);
    }

    public function test_least_used_strategy_prefers_lower_hit_cookie(): void
    {
        config()->set('terabox.cookies', ['ndus=alpha_1111', 'ndus=beta_2222']);
        config()->set('terabox.rotation_strategy', 'least_used');

        $pool = new CookiePoolService;
        $pool->markSuccess('ndus=alpha_1111');
        $pool->markSuccess('ndus=alpha_1111');
        $pool->markSuccess('ndus=beta_2222');

        $this->assertSame('lang=en; ndus=beta_2222', $pool->nextCookie());
    }
}
