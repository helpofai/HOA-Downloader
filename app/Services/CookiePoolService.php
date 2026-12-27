<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

class CookiePoolService
{
    private const CACHE_INDEX_KEY = 'terabox:cookie:rr_index';

    private const CACHE_COOLDOWN_PREFIX = 'terabox:cookie:cooldown:';

    private const CACHE_HITS_PREFIX = 'terabox:cookie:hits:';

    public function __construct(
        private ?CacheRepository $cache = null,
    ) {
        $this->cache ??= Cache::store();
    }

    /**
     * Normalize a raw ndus token or cookie string into a valid Cookie header.
     */
    public function normalizeCookie(string $cookie): string
    {
        $trimmed = trim($cookie);
        if ($trimmed === '') {
            return '';
        }

        if (! str_contains($trimmed, '=')) {
            return "lang=en; ndus={$trimmed}";
        }

        if (! preg_match('/\blang=/i', $trimmed)) {
            return "lang=en; {$trimmed}";
        }

        return $trimmed;
    }

    /**
     * Return all configured cookies normalized and deduplicated.
     *
     * @return list<string>
     */
    public function getConfiguredCookies(): array
    {
        /** @var list<string> $rawCookies */
        $rawCookies = config('terabox.cookies', []);
        $normalized = [];

        foreach ($rawCookies as $cookie) {
            if (! is_string($cookie)) {
                continue;
            }
            $value = $this->normalizeCookie($cookie);
            if ($value !== '' && ! in_array($value, $normalized, true)) {
                $normalized[] = $value;
            }
        }

        return $normalized;
    }

    /**
     * Return cookies ordered according to the active rotation strategy,
     * putting healthy cookies before any currently cooling-down cookies.
     *
     * @return list<string>
     */
    public function orderedCookies(?string $customCookie = null): array
    {
        if ($customCookie !== null && trim($customCookie) !== '' && config('terabox.allow_custom_cookie', true)) {
            return [$this->normalizeCookie($customCookie)];
        }

        $cookies = $this->getConfiguredCookies();
        if ($cookies === []) {
            return [];
        }

        $healthy = [];
        $cooling = [];

        foreach ($cookies as $cookie) {
            if ($this->isInCooldown($cookie)) {
                $cooling[] = $cookie;
            } else {
                $healthy[] = $cookie;
            }
        }

        $orderedHealthy = $this->applyStrategy($healthy);

        return [...$orderedHealthy, ...$cooling];
    }

    /**
     * Pick the next single cookie using the rotation strategy.
     */
    public function nextCookie(?string $customCookie = null): ?string
    {
        $ordered = $this->orderedCookies($customCookie);

        return $ordered[0] ?? null;
    }

    /**
     * Mark a cookie as temporarily unhealthy (cooldown) after auth/rate-limit failure.
     */
    public function markFailed(string $cookie, string $reason = ''): void
    {
        $normalized = $this->normalizeCookie($cookie);
        if ($normalized === '') {
            return;
        }

        $cooldownSeconds = max(1, (int) config('terabox.cookie_cooldown_seconds', 300));
        $this->cache->put(
            $this->cooldownKey($normalized),
            [
                'reason' => $reason,
                'until' => time() + $cooldownSeconds,
            ],
            $cooldownSeconds
        );
    }

    /**
     * Record a successful request for a cookie and clear any cooldown.
     */
    public function markSuccess(string $cookie): void
    {
        $normalized = $this->normalizeCookie($cookie);
        if ($normalized === '') {
            return;
        }

        $this->cache->forget($this->cooldownKey($normalized));
        $hitsKey = $this->hitsKey($normalized);
        $hits = (int) $this->cache->get($hitsKey, 0);
        $this->cache->put($hitsKey, $hits + 1, 86400);
    }

    /**
     * Check whether a cookie is currently in cooldown.
     */
    public function isInCooldown(string $cookie): bool
    {
        $normalized = $this->normalizeCookie($cookie);
        if ($normalized === '') {
            return false;
        }

        return $this->cache->has($this->cooldownKey($normalized));
    }

    /**
     * Clear cooldowns and usage counters for all configured cookies.
     */
    public function resetAll(): void
    {
        foreach ($this->getConfiguredCookies() as $cookie) {
            $this->cache->forget($this->cooldownKey($cookie));
            $this->cache->forget($this->hitsKey($cookie));
        }

        $this->cache->forget(self::CACHE_INDEX_KEY);
    }

    /**
     * Return a safe, masked status report for the cookie pool.
     *
     * @return array{
     *     strategy: string,
     *     total: int,
     *     healthy: int,
     *     cooling_down: int,
     *     entries: list<array{index: int, masked: string, status: string, hits: int, cooldown_until: ?int, reason: ?string}>
     * }
     */
    public function status(): array
    {
        $cookies = $this->getConfiguredCookies();
        $entries = [];
        $healthyCount = 0;
        $coolingCount = 0;

        foreach ($cookies as $index => $cookie) {
            $cooldown = $this->cache->get($this->cooldownKey($cookie));
            $isCooling = is_array($cooldown);

            if ($isCooling) {
                $coolingCount++;
            } else {
                $healthyCount++;
            }

            $entries[] = [
                'index' => $index + 1,
                'masked' => $this->maskCookie($cookie),
                'status' => $isCooling ? 'cooldown' : 'healthy',
                'hits' => (int) $this->cache->get($this->hitsKey($cookie), 0),
                'cooldown_until' => $isCooling ? ($cooldown['until'] ?? null) : null,
                'reason' => $isCooling ? ($cooldown['reason'] ?? null) : null,
            ];
        }

        return [
            'strategy' => (string) config('terabox.rotation_strategy', 'round_robin'),
            'total' => count($cookies),
            'healthy' => $healthyCount,
            'cooling_down' => $coolingCount,
            'entries' => $entries,
        ];
    }

    /**
     * @param  list<string>  $cookies
     * @return list<string>
     */
    private function applyStrategy(array $cookies): array
    {
        $count = count($cookies);
        if ($count <= 1) {
            return $cookies;
        }

        $strategy = (string) config('terabox.rotation_strategy', 'round_robin');

        if ($strategy === 'random') {
            $shuffled = $cookies;
            shuffle($shuffled);

            return $shuffled;
        }

        if ($strategy === 'least_used') {
            $sorted = $cookies;
            usort($sorted, function (string $a, string $b): int {
                $hitsA = (int) $this->cache->get($this->hitsKey($a), 0);
                $hitsB = (int) $this->cache->get($this->hitsKey($b), 0);

                return $hitsA <=> $hitsB;
            });

            return $sorted;
        }

        // Default: round_robin
        $index = (int) $this->cache->get(self::CACHE_INDEX_KEY, 0);
        $start = $index % $count;
        $this->cache->put(self::CACHE_INDEX_KEY, $index + 1, 86400);

        return [
            ...array_slice($cookies, $start),
            ...array_slice($cookies, 0, $start),
        ];
    }

    private function maskCookie(string $cookie): string
    {
        if (preg_match('/ndus=([^;\s]+)/i', $cookie, $matches)) {
            $token = $matches[1];
            $len = strlen($token);
            if ($len <= 8) {
                return 'ndus=****';
            }

            return 'ndus='.substr($token, 0, 4).'...'.substr($token, -4);
        }

        $len = strlen($cookie);
        if ($len <= 8) {
            return '****';
        }

        return substr($cookie, 0, 4).'...'.substr($cookie, -4);
    }

    private function cooldownKey(string $cookie): string
    {
        return self::CACHE_COOLDOWN_PREFIX.sha1($cookie);
    }

    private function hitsKey(string $cookie): string
    {
        return self::CACHE_HITS_PREFIX.sha1($cookie);
    }
}
