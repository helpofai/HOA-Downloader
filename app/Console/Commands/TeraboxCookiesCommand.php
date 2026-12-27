<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Console\Commands;

use App\Services\CookiePoolService;
use Illuminate\Console\Command;

class TeraboxCookiesCommand extends Command
{
    protected $signature = 'terabox:cookies {--reset : Clear all cooldowns and hit counters}';

    protected $description = 'Inspect TeraBox cookie pool rotation health or reset cooldowns';

    public function handle(CookiePoolService $cookiePool): int
    {
        if ((bool) $this->option('reset')) {
            $cookiePool->resetAll();
            $this->info('Cookie pool cooldowns and counters reset.');
        }

        $status = $cookiePool->status();
        $this->line("Strategy: {$status['strategy']} | Total: {$status['total']} | Healthy: {$status['healthy']} | Cooldown: {$status['cooling_down']}");

        if ($status['entries'] === []) {
            $this->warn('No cookies configured. Set TERABOX_COOKIES or TERABOX_COOKIE in .env.');

            return self::SUCCESS;
        }

        $this->table(
            ['#', 'Cookie (Masked)', 'Status', 'Hits', 'Reason'],
            array_map(static fn (array $entry): array => [
                $entry['index'],
                $entry['masked'],
                $entry['status'],
                $entry['hits'],
                $entry['reason'] ?? '-',
            ], $status['entries'])
        );

        return self::SUCCESS;
    }
}
