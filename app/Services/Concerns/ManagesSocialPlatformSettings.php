<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Concerns;

/**
 * ============================================================================
 * HOA Downloader — Dedicated Instagram & X/Twitter Settings Trait
 * ============================================================================
 * Purpose:
 *   Provides `getInstagramSettings`, `saveInstagramSettings`,
 *   `getTwitterSettings`, and `saveTwitterSettings` for `SettingsService`
 *   while keeping `SettingsService.php` strictly under 1,000 lines.
 *
 * Related Files:
 *   - app/Services/SettingsService.php
 *   - app/Http/Controllers/Admin/InstagramAdminController.php
 *   - app/Http/Controllers/Admin/TwitterAdminController.php
 * ============================================================================
 */
trait ManagesSocialPlatformSettings
{
    /**
     * @return array<string, mixed>
     */
    public function getInstagramSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['instagram'] ?? null) ? $all['instagram'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.instagram.enabled', true)),
            'enable_reels' => (bool) ($stored['enable_reels'] ?? config('terabox.instagram.enable_reels', true)),
            'enable_embed_fallback' => (bool) ($stored['enable_embed_fallback'] ?? config('terabox.instagram.enable_embed_fallback', true)),
            'enable_hls' => (bool) ($stored['enable_hls'] ?? config('terabox.instagram.enable_hls', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.instagram.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.instagram.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.instagram.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.instagram.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.instagram.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.instagram.allowed_hosts', []),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function saveInstagramSettings(array $settings): void
    {
        $this->setRaw('instagram', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    /**
     * @return array<string, mixed>
     */
    public function getTwitterSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['twitter'] ?? null) ? $all['twitter'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.twitter.enabled', true)),
            'enable_syndication' => (bool) ($stored['enable_syndication'] ?? config('terabox.twitter.enable_syndication', true)),
            'enable_hls' => (bool) ($stored['enable_hls'] ?? config('terabox.twitter.enable_hls', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.twitter.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.twitter.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.twitter.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.twitter.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.twitter.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.twitter.allowed_hosts', []),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function saveTwitterSettings(array $settings): void
    {
        $this->setRaw('twitter', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }
}
