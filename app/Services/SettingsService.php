<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Models\User;
use App\Services\Concerns\ManagesSocialPlatformSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SettingsService
{
    use ManagesSocialPlatformSettings;

    private const TABLE = 'terabox_settings';

    private const CACHE_KEY = 'terabox:admin:settings_map';

    /**
     * Overlay persisted dashboard settings onto config('terabox.*') at boot.
     */
    public function applyToConfig(): void
    {
        $all = $this->allRaw();
        if ($all === []) {
            return;
        }

        if (isset($all['cookies']) && is_array($all['cookies'])) {
            $enabledCookies = [];
            foreach ($all['cookies'] as $entry) {
                if (is_array($entry) && ! empty($entry['enabled']) && ! empty($entry['cookie'])) {
                    $enabledCookies[] = (string) $entry['cookie'];
                }
            }
            config()->set('terabox.cookies', $enabledCookies);
        }

        if (isset($all['api_keys']) && is_array($all['api_keys'])) {
            $enabledKeys = [];
            foreach ($all['api_keys'] as $entry) {
                if (is_array($entry) && ! empty($entry['enabled']) && ! empty($entry['key'])) {
                    $enabledKeys[] = (string) $entry['key'];
                }
            }
            config()->set('terabox.api_keys', $enabledKeys);
        }

        $generalKeys = [
            'require_api_key',
            'require_user_approval',
            'require_app_approval',
            'require_guest_human_verify',
            'default_app_rate_limit',
            'default_app_daily_quota',
            'rotation_strategy',
            'cookie_cooldown_seconds',
            'allow_custom_cookie',
            'randomize_user_agent',
            'api_base_url',
            'try_incoming_origin_first',
            'trust_cloudflare_proxy',
            'use_cloudflare_relay',
            'cloudflare_relay_url',
            'cloudflare_relay_secret',
            'cache_ttl',
            'rate_limit_per_minute',
            'timeout',
            'http_proxy',
            'download_dir',
            'ffmpeg_mode',
        ];

        if (isset($all['general']) && is_array($all['general'])) {
            foreach ($generalKeys as $key) {
                if (array_key_exists($key, $all['general'])) {
                    config()->set("terabox.{$key}", $all['general'][$key]);
                }
            }
        }

        if (isset($all['supported_domains']) && is_array($all['supported_domains'])) {
            config()->set('terabox.supported_domains', array_values($all['supported_domains']));
        }

        if (isset($all['mirror_origins']) && is_array($all['mirror_origins'])) {
            config()->set('terabox.mirror_origins', array_values($all['mirror_origins']));
        }

        // Overlay per-platform config sections from DB without changing config defaults
        $platformOverlayKeys = [
            'facebook' => ['enabled', 'enable_reels', 'enable_dash', 'enable_embed_fallback', 'enable_mbasic_fallback', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts'],
            'xhamster' => ['enabled', 'enable_hls', 'enable_embed_fallback', 'enable_mirror_fallback', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts', 'mirror_origins'],
            'xnxx' => ['enabled', 'enable_hls', 'enable_embed_fallback', 'enable_mirror_fallback', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts', 'mirror_origins'],
            'youtube' => ['enabled', 'enable_shorts', 'enable_innertube_android', 'enable_innertube_ios', 'enable_tv_embed_fallback', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts'],
            'instagram' => ['enabled', 'enable_reels', 'enable_embed_fallback', 'enable_hls', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts'],
            'twitter' => ['enabled', 'enable_syndication', 'enable_hls', 'prefer_hd', 'require_api_key', 'rate_limit_per_minute', 'cookie', 'user_agent', 'allowed_hosts'],
        ];
        foreach ($platformOverlayKeys as $platKey => $allowedKeys) {
            if (! isset($all[$platKey]) || ! is_array($all[$platKey])) {
                continue;
            }
            foreach ($allowedKeys as $cfgKey) {
                if (array_key_exists($cfgKey, $all[$platKey])) {
                    config()->set("terabox.{$platKey}.{$cfgKey}", $all[$platKey][$cfgKey]);
                }
            }
        }

        if (isset($all['platform_domains']) && is_array($all['platform_domains'])) {
            foreach (['youtube', 'instagram', 'twitter'] as $plat) {
                if (isset($all['platform_domains'][$plat]) && is_array($all['platform_domains'][$plat])) {
                    config()->set("terabox.platform_domains.{$plat}", array_values($all['platform_domains'][$plat]));
                }
            }
        }

        if (isset($all['proxy_settings']) && is_array($all['proxy_settings'])) {
            config()->set('terabox.proxy_pool', $all['proxy_settings']);
        }

        if (isset($all['platforms_enabled']) && is_array($all['platforms_enabled'])) {
            if (array_key_exists('terabox', $all['platforms_enabled'])) {
                config()->set('terabox.platforms_enabled.terabox', (bool) $all['platforms_enabled']['terabox']);
            }
        }

        if (isset($all['ytdlp']) && is_array($all['ytdlp'])) {
            $ydKeys = [
                'enabled',
                'mode',
                'binary_path',
                'timeout',
                'platforms',
                'use_proxy_pool',
                'use_platform_cookies',
                'auto_geo_bypass',
                'use_impersonate',
                'impersonate',
                'js_runtime',
                'pot_provider_url',
                'player_clients',
                'log_enabled',
                'max_log_entries',
            ];
            foreach ($ydKeys as $ydk) {
                if (array_key_exists($ydk, $all['ytdlp'])) {
                    config()->set("terabox.ytdlp.{$ydk}", $all['ytdlp'][$ydk]);
                }
            }
        }
    }

    /**
     * Return managed cookie entries (seeding from .env config if none saved yet).
     *
     * @return list<array{id: string, label: string, cookie: string, enabled: bool, created_at: string}>
     */
    public function getCookies(): array
    {
        $all = $this->allRaw();
        if (isset($all['cookies']) && is_array($all['cookies'])) {
            return array_values(array_filter($all['cookies'], static fn (mixed $v): bool => is_array($v)));
        }

        /** @var list<string> $envCookies */
        $envCookies = config('terabox.cookies', []);
        $seeded = [];
        foreach ($envCookies as $index => $cookie) {
            if (! is_string($cookie) || trim($cookie) === '') {
                continue;
            }
            $seeded[] = [
                'id' => (string) Str::uuid(),
                'label' => 'Env Cookie #'.($index + 1),
                'cookie' => trim($cookie),
                'enabled' => true,
                'created_at' => now()->toIso8601String(),
            ];
        }

        return $seeded;
    }

    /**
     * Persist cookie entries and update runtime config.
     *
     * @param  list<array{id: string, label: string, cookie: string, enabled: bool, created_at: string}>  $cookies
     */
    public function saveCookies(array $cookies): void
    {
        $this->setRaw('cookies', array_values($cookies));
        $this->applyToConfig();
    }

    /**
     * Return opt-in user-submitted TeraBox cookies awaiting Admin verification.
     *
     * @return list<array<string, mixed>>
     */
    public function getSubmittedCookies(): array
    {
        $all = $this->allRaw();
        if (! isset($all['submitted_cookies']) || ! is_array($all['submitted_cookies'])) {
            return [];
        }

        return array_values(array_filter($all['submitted_cookies'], static fn (mixed $v): bool => is_array($v)));
    }

    /**
     * Persist opt-in user-submitted cookie entries in `terabox_settings`.
     *
     * @param  list<array<string, mixed>>  $entries
     */
    public function saveSubmittedCookies(array $entries): void
    {
        $this->setRaw('submitted_cookies', array_values($entries));
    }

    /**
     * Return managed API key entries (seeding from .env config if none saved yet).
     *
     * @return list<array{id: string, label: string, key: string, enabled: bool, created_at: string}>
     */
    public function getApiKeys(): array
    {
        $all = $this->allRaw();
        if (isset($all['api_keys']) && is_array($all['api_keys'])) {
            return array_values(array_filter($all['api_keys'], static fn (mixed $v): bool => is_array($v)));
        }

        /** @var list<string> $envKeys */
        $envKeys = config('terabox.api_keys', []);
        $seeded = [];
        foreach ($envKeys as $index => $key) {
            if (! is_string($key) || trim($key) === '') {
                continue;
            }
            $seeded[] = [
                'id' => (string) Str::uuid(),
                'label' => 'Env Key #'.($index + 1),
                'key' => trim($key),
                'enabled' => true,
                'created_at' => now()->toIso8601String(),
            ];
        }

        return $seeded;
    }

    /**
     * Persist API key entries and update runtime config.
     *
     * @param  list<array{id: string, label: string, key: string, enabled: bool, created_at: string}>  $keys
     */
    public function saveApiKeys(array $keys): void
    {
        $this->setRaw('api_keys', array_values($keys));
        $this->applyToConfig();
    }

    /**
     * Return general control settings.
     *
     * @return array<string, mixed>
     */
    public function getGeneralSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['general'] ?? null) ? $all['general'] : [];

        return [
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.require_api_key', false)),
            'require_user_approval' => (bool) ($stored['require_user_approval'] ?? config('terabox.require_user_approval', true)),
            'require_app_approval' => (bool) ($stored['require_app_approval'] ?? config('terabox.require_app_approval', true)),
            'require_guest_human_verify' => (bool) ($stored['require_guest_human_verify'] ?? config('terabox.require_guest_human_verify', true)),
            'default_app_rate_limit' => (int) ($stored['default_app_rate_limit'] ?? config('terabox.default_app_rate_limit', 60)),
            'default_app_daily_quota' => (int) ($stored['default_app_daily_quota'] ?? config('terabox.default_app_daily_quota', 1000)),
            'rotation_strategy' => (string) ($stored['rotation_strategy'] ?? config('terabox.rotation_strategy', 'round_robin')),
            'cookie_cooldown_seconds' => (int) ($stored['cookie_cooldown_seconds'] ?? config('terabox.cookie_cooldown_seconds', 300)),
            'allow_custom_cookie' => (bool) ($stored['allow_custom_cookie'] ?? config('terabox.allow_custom_cookie', true)),
            'randomize_user_agent' => (bool) ($stored['randomize_user_agent'] ?? config('terabox.randomize_user_agent', false)),
            'api_base_url' => (string) ($stored['api_base_url'] ?? config('terabox.api_base_url', 'https://www.terabox.com')),
            'try_incoming_origin_first' => (bool) ($stored['try_incoming_origin_first'] ?? config('terabox.try_incoming_origin_first', true)),
            'trust_cloudflare_proxy' => (bool) ($stored['trust_cloudflare_proxy'] ?? config('terabox.trust_cloudflare_proxy', false)),
            'use_cloudflare_relay' => (bool) ($stored['use_cloudflare_relay'] ?? config('terabox.use_cloudflare_relay', false)),
            'cloudflare_relay_url' => $stored['cloudflare_relay_url'] ?? config('terabox.cloudflare_relay_url'),
            'cloudflare_relay_secret' => $stored['cloudflare_relay_secret'] ?? config('terabox.cloudflare_relay_secret'),
            'cache_ttl' => (int) ($stored['cache_ttl'] ?? config('terabox.cache_ttl', 300)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.rate_limit_per_minute', 60)),
            'timeout' => (int) ($stored['timeout'] ?? config('terabox.timeout', 25)),
            'http_proxy' => $stored['http_proxy'] ?? config('terabox.http_proxy'),
            'download_dir' => (string) ($stored['download_dir'] ?? config('terabox.download_dir', storage_path('app/terabox-downloads'))),
            'ffmpeg_mode' => (string) ($stored['ffmpeg_mode'] ?? config('terabox.ffmpeg_mode', 'auto')),
        ];
    }

    /**
     * Persist general settings and update runtime config.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveGeneralSettings(array $settings): void
    {
        $this->setRaw('general', $settings);
        $this->applyToConfig();
    }

    /**
     * Return Facebook Video & Reels API & extractor settings.
     *
     * @return array<string, mixed>
     */
    public function getFacebookSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['facebook'] ?? null) ? $all['facebook'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.facebook.enabled', true)),
            'enable_reels' => (bool) ($stored['enable_reels'] ?? config('terabox.facebook.enable_reels', true)),
            'enable_dash' => (bool) ($stored['enable_dash'] ?? config('terabox.facebook.enable_dash', true)),
            'enable_embed_fallback' => (bool) ($stored['enable_embed_fallback'] ?? config('terabox.facebook.enable_embed_fallback', true)),
            'enable_mbasic_fallback' => (bool) ($stored['enable_mbasic_fallback'] ?? config('terabox.facebook.enable_mbasic_fallback', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.facebook.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.facebook.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.facebook.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.facebook.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.facebook.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.facebook.allowed_hosts', []),
        ];
    }

    /**
     * Persist Facebook settings and update runtime config immediately.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveFacebookSettings(array $settings): void
    {
        $this->setRaw('facebook', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    /**
     * Return xHamster Hybrid Video & HLS API settings.
     *
     * @return array<string, mixed>
     */
    public function getXhamsterSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['xhamster'] ?? null) ? $all['xhamster'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.xhamster.enabled', true)),
            'enable_hls' => (bool) ($stored['enable_hls'] ?? config('terabox.xhamster.enable_hls', true)),
            'enable_embed_fallback' => (bool) ($stored['enable_embed_fallback'] ?? config('terabox.xhamster.enable_embed_fallback', true)),
            'enable_mirror_fallback' => (bool) ($stored['enable_mirror_fallback'] ?? config('terabox.xhamster.enable_mirror_fallback', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.xhamster.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.xhamster.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.xhamster.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.xhamster.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.xhamster.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.xhamster.allowed_hosts', []),
            'mirror_origins' => is_array($stored['mirror_origins'] ?? null)
                ? array_values($stored['mirror_origins'])
                : (array) config('terabox.xhamster.mirror_origins', []),
        ];
    }

    /**
     * Persist xHamster settings and apply immediately.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveXhamsterSettings(array $settings): void
    {
        $this->setRaw('xhamster', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    /**
     * Return XNXX Multi-Domain Video & HLS API settings.
     *
     * @return array<string, mixed>
     */
    public function getXnxxSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['xnxx'] ?? null) ? $all['xnxx'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.xnxx.enabled', true)),
            'enable_hls' => (bool) ($stored['enable_hls'] ?? config('terabox.xnxx.enable_hls', true)),
            'enable_embed_fallback' => (bool) ($stored['enable_embed_fallback'] ?? config('terabox.xnxx.enable_embed_fallback', true)),
            'enable_mirror_fallback' => (bool) ($stored['enable_mirror_fallback'] ?? config('terabox.xnxx.enable_mirror_fallback', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.xnxx.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.xnxx.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.xnxx.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.xnxx.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.xnxx.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.xnxx.allowed_hosts', []),
            'mirror_origins' => is_array($stored['mirror_origins'] ?? null)
                ? array_values($stored['mirror_origins'])
                : (array) config('terabox.xnxx.mirror_origins', []),
        ];
    }

    /**
     * Persist XNXX settings, apply immediately, and sync relay allowlists.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveXnxxSettings(array $settings): void
    {
        $this->setRaw('xnxx', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    /**
     * @return array<string, bool>
     */
    public function getPlatformsEnabledRaw(): array
    {
        $all = $this->allRaw();

        return is_array($all['platforms_enabled'] ?? null) ? $all['platforms_enabled'] : [];
    }

    /**
     * @param  array<string, bool>  $map
     */
    public function savePlatformsEnabledRaw(array $map): void
    {
        $this->setRaw('platforms_enabled', $map);
        $this->applyToConfig();
    }

    /**
     * Return managed proxy & multi-region relay pool entries.
     *
     * @return list<array<string, mixed>>
     */
    public function getProxies(): array
    {
        $all = $this->allRaw();
        if (isset($all['proxies']) && is_array($all['proxies'])) {
            return array_values(array_filter($all['proxies'], static fn (mixed $v): bool => is_array($v)));
        }

        return [];
    }

    /**
     * @param  list<array<string, mixed>>  $proxies
     */
    public function saveProxies(array $proxies): void
    {
        $this->setRaw('proxies', array_values($proxies));
    }

    /**
     * Return smart proxy rotation settings.
     *
     * @return array{enabled: bool, strategy: string, cooldown_seconds: int, max_failover_attempts: int, sticky_per_target: bool, fallback_to_direct: bool}
     */
    public function getProxySettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['proxy_settings'] ?? null) ? $all['proxy_settings'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? false),
            'strategy' => in_array($stored['strategy'] ?? '', ['round_robin', 'random', 'least_used', 'fastest'], true)
                ? (string) $stored['strategy']
                : 'fastest',
            'cooldown_seconds' => max(15, min(86400, (int) ($stored['cooldown_seconds'] ?? 180))),
            'max_failover_attempts' => max(1, min(10, (int) ($stored['max_failover_attempts'] ?? 3))),
            'sticky_per_target' => (bool) ($stored['sticky_per_target'] ?? true),
            'fallback_to_direct' => (bool) ($stored['fallback_to_direct'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function saveProxySettings(array $settings): void
    {
        $this->setRaw('proxy_settings', $settings);
        $this->applyToConfig();
    }

    /**
     * Return YouTube Video, Shorts & Music API settings.
     *
     * @return array<string, mixed>
     */
    public function getYouTubeSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['youtube'] ?? null) ? $all['youtube'] : [];

        return [
            'enabled' => (bool) ($stored['enabled'] ?? config('terabox.youtube.enabled', true)),
            'enable_shorts' => (bool) ($stored['enable_shorts'] ?? config('terabox.youtube.enable_shorts', true)),
            'enable_innertube_android' => (bool) ($stored['enable_innertube_android'] ?? config('terabox.youtube.enable_innertube_android', true)),
            'enable_innertube_ios' => (bool) ($stored['enable_innertube_ios'] ?? config('terabox.youtube.enable_innertube_ios', true)),
            'enable_tv_embed_fallback' => (bool) ($stored['enable_tv_embed_fallback'] ?? config('terabox.youtube.enable_tv_embed_fallback', true)),
            'prefer_hd' => (bool) ($stored['prefer_hd'] ?? config('terabox.youtube.prefer_hd', true)),
            'require_api_key' => (bool) ($stored['require_api_key'] ?? config('terabox.youtube.require_api_key', false)),
            'rate_limit_per_minute' => (int) ($stored['rate_limit_per_minute'] ?? config('terabox.youtube.rate_limit_per_minute', 60)),
            'cookie' => $stored['cookie'] ?? config('terabox.youtube.cookie'),
            'user_agent' => $stored['user_agent'] ?? config('terabox.youtube.user_agent'),
            'allowed_hosts' => is_array($stored['allowed_hosts'] ?? null)
                ? array_values($stored['allowed_hosts'])
                : (array) config('terabox.youtube.allowed_hosts', []),
        ];
    }

    /**
     * Return merged self-hosted yt-dlp engine settings from DB overlay and config defaults.
     *
     * @return array<string, mixed>
     */
    public function getYtDlpSettings(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['ytdlp'] ?? null) ? $all['ytdlp'] : [];
        $defaults = (array) config('terabox.ytdlp', []);
        $merged = array_merge($defaults, $stored);

        $platforms = is_array($merged['platforms'] ?? null) ? $merged['platforms'] : ['youtube', 'xhamster'];
        $cleanPlatforms = array_values(array_unique(array_filter(array_map(
            static fn (mixed $p): string => is_string($p) ? strtolower(trim($p)) : '',
            $platforms
        ))));

        $mode = strtolower((string) ($merged['mode'] ?? 'fallback'));
        if (! in_array($mode, ['fallback', 'always', 'off'], true)) {
            $mode = 'fallback';
        }

        return [
            'enabled' => (bool) ($merged['enabled'] ?? false),
            'mode' => $mode,
            'binary_path' => isset($merged['binary_path']) && is_string($merged['binary_path']) && trim($merged['binary_path']) !== '' ? trim($merged['binary_path']) : null,
            'timeout' => max(10, min(180, (int) ($merged['timeout'] ?? 45))),
            'platforms' => $cleanPlatforms,
            'use_proxy_pool' => (bool) ($merged['use_proxy_pool'] ?? true),
            'use_platform_cookies' => (bool) ($merged['use_platform_cookies'] ?? true),
            'auto_geo_bypass' => (bool) ($merged['auto_geo_bypass'] ?? true),
            'use_impersonate' => (bool) ($merged['use_impersonate'] ?? false),
            'impersonate' => isset($merged['impersonate']) && is_string($merged['impersonate']) && trim($merged['impersonate']) !== '' ? trim($merged['impersonate']) : null,
            'js_runtime' => isset($merged['js_runtime']) && is_string($merged['js_runtime']) && trim($merged['js_runtime']) !== '' ? trim($merged['js_runtime']) : null,
            'pot_provider_url' => isset($merged['pot_provider_url']) && is_string($merged['pot_provider_url']) && trim($merged['pot_provider_url']) !== '' ? rtrim(trim($merged['pot_provider_url']), '/') : null,
            'player_clients' => isset($merged['player_clients']) && is_string($merged['player_clients']) && trim($merged['player_clients']) !== '' ? trim($merged['player_clients']) : null,
            'log_enabled' => (bool) ($merged['log_enabled'] ?? true),
            'max_log_entries' => max(20, min(500, (int) ($merged['max_log_entries'] ?? 150))),
        ];
    }

    /**
     * Persist self-hosted yt-dlp engine settings and apply immediately.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveYtDlpSettings(array $settings): void
    {
        $this->setRaw('ytdlp', $settings);
        $this->applyToConfig();
    }

    public function resetYtDlpSettings(): void
    {
        $defaults = (require config_path('terabox.php'))['ytdlp'] ?? [];
        $this->saveYtDlpSettings($defaults);
    }

    /**
     * Persist YouTube settings and apply immediately.
     *
     * @param  array<string, mixed>  $settings
     */
    public function saveYouTubeSettings(array $settings): void
    {
        $this->setRaw('youtube', $settings);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    /**
     * Return per-platform domains/subdomains for YT, IG, TT, and X.
     *
     * @return array<string, list<string>>
     */
    public function getPlatformDomains(): array
    {
        $all = $this->allRaw();
        $stored = is_array($all['platform_domains'] ?? null) ? $all['platform_domains'] : [];
        $defaults = (array) config('terabox.platform_domains', []);
        $out = [];

        foreach (['youtube', 'instagram', 'twitter'] as $plat) {
            $rawList = is_array($stored[$plat] ?? null) ? $stored[$plat] : (array) ($defaults[$plat] ?? []);
            $out[$plat] = array_values(array_unique(array_filter(array_map(
                static fn (mixed $v): string => is_string($v) ? strtolower(trim($v)) : '',
                $rawList
            ))));
        }

        return $out;
    }

    /**
     * @param  array<string, list<string>>  $map
     */
    public function savePlatformDomains(array $map): void
    {
        $clean = [];
        foreach (['youtube', 'instagram', 'twitter'] as $plat) {
            $list = is_array($map[$plat] ?? null) ? $map[$plat] : [];
            $clean[$plat] = array_values(array_unique(array_filter(array_map(
                static fn (mixed $v): string => is_string($v) ? strtolower(trim($v)) : '',
                $list
            ))));
        }

        $this->setRaw('platform_domains', $clean);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    public function resetPlatformDomains(): void
    {
        $defaults = (require config_path('terabox.php'))['platform_domains'] ?? [];
        $this->savePlatformDomains($defaults);
    }

    /**
     * Auto-update cloudflare-worker/relay.js allowlist across TB, YT, FB, IG, TT, X, and XH.
     *
     * @return array{synced: bool, path: string, count: int, suffixes: list<string>}
     */
    public function syncRelayWorker(): array
    {
        return app(RelaySyncService::class)->syncRelayScript();
    }

    /**
     * @return list<string>
     */
    public function getSupportedDomains(): array
    {
        $all = $this->allRaw();
        if (isset($all['supported_domains']) && is_array($all['supported_domains'])) {
            return array_values(array_unique(array_filter(array_map(
                static fn (mixed $v): string => is_string($v) ? strtolower(trim($v)) : '',
                $all['supported_domains']
            ))));
        }

        /** @var list<string> $defaults */
        $defaults = config('terabox.supported_domains', []);

        return array_values(array_unique($defaults));
    }

    /**
     * @param  list<string>  $domains
     */
    public function saveSupportedDomains(array $domains): void
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn (string $d): string => strtolower(trim($d)),
            $domains
        ))));

        $this->setRaw('supported_domains', $clean);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    public function resetSupportedDomains(): void
    {
        $defaults = (require config_path('terabox.php'))['supported_domains'] ?? [];
        $this->saveSupportedDomains($defaults);
    }

    /**
     * @return list<string>
     */
    public function getMirrorOrigins(): array
    {
        $all = $this->allRaw();
        if (isset($all['mirror_origins']) && is_array($all['mirror_origins'])) {
            return array_values(array_unique(array_filter(array_map(
                static fn (mixed $v): string => is_string($v) ? rtrim(trim($v), '/') : '',
                $all['mirror_origins']
            ))));
        }

        /** @var list<string> $defaults */
        $defaults = config('terabox.mirror_origins', []);

        return array_values(array_unique($defaults));
    }

    /**
     * @param  list<string>  $origins
     */
    public function saveMirrorOrigins(array $origins): void
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn (string $o): string => rtrim(trim($o), '/'),
            $origins
        ))));

        $this->setRaw('mirror_origins', $clean);
        $this->applyToConfig();
        $this->syncRelayWorker();
    }

    public function resetMirrorOrigins(): void
    {
        $defaults = (require config_path('terabox.php'))['mirror_origins'] ?? [];
        $this->saveMirrorOrigins($defaults);
    }

    /**
     * Check whether an admin password exists (either in .env or stored hash).
     */
    public function hasAdminPassword(): bool
    {
        $envPass = config('terabox.admin_password');
        if (is_string($envPass) && trim($envPass) !== '') {
            return true;
        }

        $all = $this->allRaw();

        return ! empty($all['admin_password_hash']);
    }

    /**
     * Check whether either an active admin user exists or an admin password is configured.
     */
    public function hasAdminCredentials(): bool
    {
        if ($this->hasAdminPassword()) {
            return true;
        }

        try {
            if (Schema::hasTable('users')) {
                return User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->where('status', User::STATUS_ACTIVE)
                    ->exists();
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public function isEnvAdminPasswordActive(): bool
    {
        $envPass = config('terabox.admin_password');

        return is_string($envPass) && trim($envPass) !== '';
    }

    /**
     * Verify a plain-text password against the configured admin credential.
     */
    public function verifyAdminPassword(string $password): bool
    {
        $envPass = config('terabox.admin_password');
        if (is_string($envPass) && trim($envPass) !== '') {
            return hash_equals(trim($envPass), $password);
        }

        $all = $this->allRaw();
        $hash = $all['admin_password_hash'] ?? null;

        return is_string($hash) && $hash !== '' && Hash::check($password, $hash);
    }

    /**
     * Store a newly hashed admin password in the database.
     */
    public function setAdminPassword(string $plainPassword): void
    {
        $this->setRaw('admin_password_hash', Hash::make($plainPassword));
    }

    /**
     * Build the equivalent .env configuration block for current settings.
     */
    public function exportEnvValues(): array
    {
        $general = $this->getGeneralSettings();
        $enabledCookies = array_values(array_filter(array_map(
            static fn (array $entry): ?string => ! empty($entry['enabled']) ? trim((string) $entry['cookie']) : null,
            $this->getCookies()
        )));
        $enabledKeys = array_values(array_filter(array_map(
            static fn (array $entry): ?string => ! empty($entry['enabled']) ? trim((string) $entry['key']) : null,
            $this->getApiKeys()
        )));

        return [
            'TERABOX_REQUIRE_API_KEY' => $general['require_api_key'] ? 'true' : 'false',
            'TERABOX_REQUIRE_USER_APPROVAL' => $general['require_user_approval'] ? 'true' : 'false',
            'TERABOX_REQUIRE_APP_APPROVAL' => $general['require_app_approval'] ? 'true' : 'false',
            'TERABOX_API_KEYS' => implode(',', $enabledKeys),
            'TERABOX_COOKIES' => implode('||', $enabledCookies),
            'TERABOX_COOKIE_ROTATION_STRATEGY' => (string) $general['rotation_strategy'],
            'TERABOX_COOKIE_COOLDOWN_SECONDS' => (string) $general['cookie_cooldown_seconds'],
            'TERABOX_ALLOW_CUSTOM_COOKIE' => $general['allow_custom_cookie'] ? 'true' : 'false',
            'TERABOX_RANDOMIZE_USER_AGENT' => $general['randomize_user_agent'] ? 'true' : 'false',
            'TERABOX_API_BASE_URL' => (string) $general['api_base_url'],
            'TERABOX_CACHE_TTL' => (string) $general['cache_ttl'],
            'TERABOX_RATE_LIMIT' => (string) $general['rate_limit_per_minute'],
            'TERABOX_TIMEOUT' => (string) $general['timeout'],
            'TERABOX_HTTP_PROXY' => (string) ($general['http_proxy'] ?? ''),
            'TERABOX_FFMPEG_MODE' => (string) ($general['ffmpeg_mode'] ?? 'auto'),
            'TERABOX_ENABLED' => (bool) ($this->getPlatformsEnabledRaw()['terabox'] ?? config('terabox.platforms_enabled.terabox', true)) ? 'true' : 'false',
            'IG_DOWNLOADER_ENABLED' => $this->getInstagramSettings()['enabled'] ? 'true' : 'false',
            'IG_ENABLE_REELS' => $this->getInstagramSettings()['enable_reels'] ? 'true' : 'false',
            'IG_ENABLE_EMBED_FALLBACK' => $this->getInstagramSettings()['enable_embed_fallback'] ? 'true' : 'false',
            'IG_ENABLE_HLS' => $this->getInstagramSettings()['enable_hls'] ? 'true' : 'false',
            'IG_PREFER_HD' => $this->getInstagramSettings()['prefer_hd'] ? 'true' : 'false',
            'IG_REQUIRE_API_KEY' => $this->getInstagramSettings()['require_api_key'] ? 'true' : 'false',
            'IG_RATE_LIMIT_PER_MINUTE' => (string) $this->getInstagramSettings()['rate_limit_per_minute'],
            'X_DOWNLOADER_ENABLED' => $this->getTwitterSettings()['enabled'] ? 'true' : 'false',
            'X_ENABLE_SYNDICATION' => $this->getTwitterSettings()['enable_syndication'] ? 'true' : 'false',
            'X_ENABLE_HLS' => $this->getTwitterSettings()['enable_hls'] ? 'true' : 'false',
            'X_PREFER_HD' => $this->getTwitterSettings()['prefer_hd'] ? 'true' : 'false',
            'X_REQUIRE_API_KEY' => $this->getTwitterSettings()['require_api_key'] ? 'true' : 'false',
            'X_RATE_LIMIT_PER_MINUTE' => (string) $this->getTwitterSettings()['rate_limit_per_minute'],
            'FB_DOWNLOADER_ENABLED' => $this->getFacebookSettings()['enabled'] ? 'true' : 'false',
            'FB_ENABLE_REELS' => $this->getFacebookSettings()['enable_reels'] ? 'true' : 'false',
            'FB_ENABLE_DASH' => $this->getFacebookSettings()['enable_dash'] ? 'true' : 'false',
            'FB_ENABLE_EMBED_FALLBACK' => $this->getFacebookSettings()['enable_embed_fallback'] ? 'true' : 'false',
            'FB_ENABLE_MBASIC_FALLBACK' => $this->getFacebookSettings()['enable_mbasic_fallback'] ? 'true' : 'false',
            'FB_PREFER_HD' => $this->getFacebookSettings()['prefer_hd'] ? 'true' : 'false',
            'FB_REQUIRE_API_KEY' => $this->getFacebookSettings()['require_api_key'] ? 'true' : 'false',
            'FB_RATE_LIMIT_PER_MINUTE' => (string) $this->getFacebookSettings()['rate_limit_per_minute'],
            'XH_DOWNLOADER_ENABLED' => $this->getXhamsterSettings()['enabled'] ? 'true' : 'false',
            'XH_ENABLE_HLS' => $this->getXhamsterSettings()['enable_hls'] ? 'true' : 'false',
            'XH_ENABLE_EMBED_FALLBACK' => $this->getXhamsterSettings()['enable_embed_fallback'] ? 'true' : 'false',
            'XH_ENABLE_MIRROR_FALLBACK' => $this->getXhamsterSettings()['enable_mirror_fallback'] ? 'true' : 'false',
            'XH_PREFER_HD' => $this->getXhamsterSettings()['prefer_hd'] ? 'true' : 'false',
            'XH_REQUIRE_API_KEY' => $this->getXhamsterSettings()['require_api_key'] ? 'true' : 'false',
            'XH_RATE_LIMIT_PER_MINUTE' => (string) $this->getXhamsterSettings()['rate_limit_per_minute'],
            'XNXX_DOWNLOADER_ENABLED' => $this->getXnxxSettings()['enabled'] ? 'true' : 'false',
            'XNXX_ENABLE_HLS' => $this->getXnxxSettings()['enable_hls'] ? 'true' : 'false',
            'XNXX_ENABLE_EMBED_FALLBACK' => $this->getXnxxSettings()['enable_embed_fallback'] ? 'true' : 'false',
            'XNXX_ENABLE_MIRROR_FALLBACK' => $this->getXnxxSettings()['enable_mirror_fallback'] ? 'true' : 'false',
            'XNXX_PREFER_HD' => $this->getXnxxSettings()['prefer_hd'] ? 'true' : 'false',
            'XNXX_REQUIRE_API_KEY' => $this->getXnxxSettings()['require_api_key'] ? 'true' : 'false',
            'XNXX_RATE_LIMIT_PER_MINUTE' => (string) $this->getXnxxSettings()['rate_limit_per_minute'],
            'YT_DOWNLOADER_ENABLED' => $this->getYouTubeSettings()['enabled'] ? 'true' : 'false',
            'YT_ENABLE_SHORTS' => $this->getYouTubeSettings()['enable_shorts'] ? 'true' : 'false',
            'YT_ENABLE_INNERTUBE_ANDROID' => $this->getYouTubeSettings()['enable_innertube_android'] ? 'true' : 'false',
            'YT_ENABLE_INNERTUBE_IOS' => $this->getYouTubeSettings()['enable_innertube_ios'] ? 'true' : 'false',
            'YT_ENABLE_TV_EMBED_FALLBACK' => $this->getYouTubeSettings()['enable_tv_embed_fallback'] ? 'true' : 'false',
            'YT_PREFER_HD' => $this->getYouTubeSettings()['prefer_hd'] ? 'true' : 'false',
            'YT_REQUIRE_API_KEY' => $this->getYouTubeSettings()['require_api_key'] ? 'true' : 'false',
            'YT_RATE_LIMIT_PER_MINUTE' => (string) $this->getYouTubeSettings()['rate_limit_per_minute'],
            'YTDLP_ENABLED' => $this->getYtDlpSettings()['enabled'] ? 'true' : 'false',
            'YTDLP_MODE' => (string) $this->getYtDlpSettings()['mode'],
            'YTDLP_PATH' => (string) ($this->getYtDlpSettings()['binary_path'] ?? ''),
            'YTDLP_TIMEOUT' => (string) $this->getYtDlpSettings()['timeout'],
            'YTDLP_POT_PROVIDER_URL' => (string) ($this->getYtDlpSettings()['pot_provider_url'] ?? ''),
        ];
    }

    /**
     * Write current settings back to the .env file cleanly if writable.
     */
    public function syncToEnv(?string $envPath = null): bool
    {
        $path = $envPath ?? base_path('.env');
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return false;
        }

        foreach ($this->exportEnvValues() as $key => $value) {
            $formatted = $this->formatEnvValue($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, "{$key}={$formatted}", $content, 1);
            } else {
                $content = rtrim($content).PHP_EOL."{$key}={$formatted}".PHP_EOL;
            }
        }

        return file_put_contents($path, $content) !== false;
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\|=$]/', $value) === 1) {
            return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function allRaw(): array
    {
        try {
            if (! Schema::hasTable(self::TABLE)) {
                return [];
            }

            /** @var array<string, mixed> $result */
            $result = Cache::remember(self::CACHE_KEY, 300, static function (): array {
                $rows = DB::table(self::TABLE)->get(['key', 'value']);
                $map = [];
                foreach ($rows as $row) {
                    $decoded = is_string($row->value) ? json_decode($row->value, true) : null;
                    $map[(string) $row->key] = $decoded;
                }

                return $map;
            });

            return $result;
        } catch (\Throwable) {
            return [];
        }
    }

    private function setRaw(string $key, mixed $value): void
    {
        $encoded = json_encode($value);
        $now = now();

        DB::table(self::TABLE)->updateOrInsert(
            ['key' => $key],
            [
                'value' => $encoded,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $this->forgetCache();
    }
}
