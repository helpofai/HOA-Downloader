<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Optional API Key Protection & Approval Policies
    |--------------------------------------------------------------------------
    */
    'require_api_key' => filter_var(env('TERABOX_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),

    'api_keys' => array_values(array_filter(array_map(
        static fn (string $key): string => trim($key),
        explode(',', (string) env('TERABOX_API_KEYS', ''))
    ))),

    'admin_password' => env('TERABOX_ADMIN_PASSWORD'),

    'require_user_approval' => filter_var(env('TERABOX_REQUIRE_USER_APPROVAL', true), FILTER_VALIDATE_BOOLEAN),

    'require_app_approval' => filter_var(env('TERABOX_REQUIRE_APP_APPROVAL', true), FILTER_VALIDATE_BOOLEAN),

    'require_guest_human_verify' => filter_var(env('TERABOX_REQUIRE_GUEST_HUMAN_VERIFY', true), FILTER_VALIDATE_BOOLEAN),

    'default_app_rate_limit' => (int) env('TERABOX_DEFAULT_APP_RATE_LIMIT', 60),

    'default_app_daily_quota' => (int) env('TERABOX_DEFAULT_APP_DAILY_QUOTA', 1000),

    /*
    |--------------------------------------------------------------------------
    | Multi-Cookie Pool & Rotation
    |--------------------------------------------------------------------------
    |
    | Supports ||-separated cookies, JSON arrays, or comma-separated ndus
    | entries (e.g. "ndus=A,ndus=B,ndus=C" or raw tokens).
    |
    */
    'cookies' => (static function (): array {
        $raw = trim((string) env('TERABOX_COOKIES', ''));

        if ($raw === '') {
            $raw = trim((string) env('TERABOX_COOKIE', env('TERABOX_NDUS', '')));
        }

        if ($raw === '') {
            return [];
        }

        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(
                    static fn (mixed $item): string => is_string($item) ? trim($item) : '',
                    $decoded
                )));
            }
        }

        if (str_contains($raw, '||')) {
            return array_values(array_filter(array_map(
                static fn (string $cookie): string => trim($cookie),
                explode('||', $raw)
            )));
        }

        if (str_contains($raw, ',') && ! preg_match('/expires=/i', $raw)) {
            return array_values(array_filter(array_map(
                static fn (string $cookie): string => trim($cookie),
                explode(',', $raw)
            )));
        }

        return [$raw];
    })(),

    /*
    | Supported strategies: round_robin, random, least_used
    */
    'rotation_strategy' => env('TERABOX_COOKIE_ROTATION_STRATEGY', 'round_robin'),

    'cookie_cooldown_seconds' => (int) env('TERABOX_COOKIE_COOLDOWN_SECONDS', 300),

    'allow_custom_cookie' => filter_var(env('TERABOX_ALLOW_CUSTOM_COOKIE', true), FILTER_VALIDATE_BOOLEAN),

    'randomize_user_agent' => filter_var(env('TERABOX_RANDOMIZE_USER_AGENT', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Networking, Caching & Rate Limiting
    |--------------------------------------------------------------------------
    */
    'api_base_url' => rtrim((string) env('TERABOX_API_BASE_URL', 'https://www.terabox.com'), '/'),

    'try_incoming_origin_first' => filter_var(env('TERABOX_TRY_INCOMING_ORIGIN_FIRST', true), FILTER_VALIDATE_BOOLEAN),

    'trust_cloudflare_proxy' => filter_var(env('TERABOX_TRUST_CLOUDFLARE_PROXY', false), FILTER_VALIDATE_BOOLEAN),

    'use_cloudflare_relay' => filter_var(env('TERABOX_USE_CLOUDFLARE_RELAY', false), FILTER_VALIDATE_BOOLEAN),

    'cloudflare_relay_url' => env('TERABOX_CLOUDFLARE_RELAY_URL') ?: null,

    'cloudflare_relay_secret' => env('TERABOX_CLOUDFLARE_RELAY_SECRET') ?: null,

    'mirror_origins' => [
        'https://www.1024terabox.com',
        'https://dm.1024terabox.com',
        'https://www.1024tera.com',
        'https://dm.terabox.app',
        'https://www.terabox.com',
        'https://www.teraboxapp.com',
        'https://www.terabox.app',
    ],

    'cache_ttl' => (int) env('TERABOX_CACHE_TTL', 300),

    'rate_limit_per_minute' => (int) env('TERABOX_RATE_LIMIT', 60),

    'timeout' => (int) env('TERABOX_TIMEOUT', 25),

    'connect_timeout' => (int) env('TERABOX_CONNECT_TIMEOUT', 5),

    'verify_ssl' => filter_var(env('TERABOX_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),

    'ca_bundle' => env('TERABOX_CA_BUNDLE') ?: null,

    'http_proxy' => env('TERABOX_HTTP_PROXY') ?: null,

    'user_agent' => env(
        'TERABOX_USER_AGENT',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
    ),

    'mobile_user_agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',

    'user_agents' => [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
    ],

    'download_dir' => env('TERABOX_DOWNLOAD_DIR', storage_path('app/terabox-downloads')),

    'ffmpeg_path' => env('TERABOX_FFMPEG_PATH') ?: null,

    'ffmpeg_mode' => env('TERABOX_FFMPEG_MODE', 'auto'),

    'relay_script_path' => env('TERABOX_RELAY_SCRIPT_PATH', base_path('cloudflare-worker/relay.js')),

    'sync_relay_nodes' => filter_var(env('TERABOX_SYNC_RELAY_NODES', true), FILTER_VALIDATE_BOOLEAN),

    // Master enable flags for platforms without dedicated config blocks below
    'platforms_enabled' => [
        'terabox' => filter_var(env('TERABOX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'platform_domains' => [
        'youtube' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'googlevideo.com', 'ytimg.com'],
        'instagram' => ['instagram.com', 'www.instagram.com', 'm.instagram.com', 'instagr.am', 'www.instagr.am', 'cdninstagram.com'],
        'twitter' => ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com', 'mobile.twitter.com', 'mobile.x.com', 'fxtwitter.com', 'vxtwitter.com', 't.co', 'twimg.com'],
    ],

    'supported_domains' => [
        'terabox.com',
        'terabox.app',
        'terabox.club',
        'teraboxapp.com',
        'teraboxlink.com',
        'teraboxshare.com',
        'terasharelink.com',
        'terasharefile.com',
        'terafileshare.com',
        'terabox1.com',
        'terabox2.com',
        '1024terabox.com',
        '1024tera.com',
        '4funbox.com',
        '4funbox.co',
        'mirrobox.com',
        'nephobox.com',
        'momerybox.com',
        'tibibox.com',
        'freeterabox.com',
        'gibibox.com',
        'box-links.com',
        'dubox.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Facebook Video & Reels API Settings
    |--------------------------------------------------------------------------
    */
    'facebook' => [
        'enabled' => filter_var(env('FB_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_reels' => filter_var(env('FB_ENABLE_REELS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_dash' => filter_var(env('FB_ENABLE_DASH', true), FILTER_VALIDATE_BOOLEAN),
        'enable_embed_fallback' => filter_var(env('FB_ENABLE_EMBED_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enable_mbasic_fallback' => filter_var(env('FB_ENABLE_MBASIC_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('FB_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('FB_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('FB_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('FB_COOKIE') ?: null,
        'user_agent' => env('FB_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'facebook.com',
            'www.facebook.com',
            'm.facebook.com',
            'mbasic.facebook.com',
            'web.facebook.com',
            'fb.watch',
            'www.fb.watch',
            'fb.com',
            'www.fb.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | xHamster Hybrid Video & HLS API Settings
    |--------------------------------------------------------------------------
    */
    'xhamster' => [
        'enabled' => filter_var(env('XH_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_hls' => filter_var(env('XH_ENABLE_HLS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_embed_fallback' => filter_var(env('XH_ENABLE_EMBED_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enable_mirror_fallback' => filter_var(env('XH_ENABLE_MIRROR_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('XH_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('XH_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('XH_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('XH_COOKIE') ?: null,
        'user_agent' => env('XH_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'xhamster.com',
            'www.xhamster.com',
            'm.xhamster.com',
            'xhamster19.com',
            'www.xhamster19.com',
            'xhamster18.com',
            'xhamster42.com',
            'xhamster43.com',
            'xhamster.desi',
            'xhamsterlive.com',
            'xh.video',
        ],
        'mirror_origins' => [
            'https://xhamster.com',
            'https://xhamster19.com',
            'https://m.xhamster.com',
            'https://xhamster42.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | XNXX Multi-Domain Video & HLS API Settings
    |--------------------------------------------------------------------------
    */
    'xnxx' => [
        'enabled' => filter_var(env('XNXX_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_hls' => filter_var(env('XNXX_ENABLE_HLS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_embed_fallback' => filter_var(env('XNXX_ENABLE_EMBED_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enable_mirror_fallback' => filter_var(env('XNXX_ENABLE_MIRROR_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('XNXX_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('XNXX_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('XNXX_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('XNXX_COOKIE') ?: null,
        'user_agent' => env('XNXX_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'xnxx.com',
            'www.xnxx.com',
            'm.xnxx.com',
            'xnxx2.com',
            'www.xnxx2.com',
            'xnxx3.com',
            'www.xnxx3.com',
            'xnxx.tv',
            'www.xnxx.tv',
            'xnxx.health',
            'xnxx.es',
            'xnxx.dev',
            'xnxx.gold',
            'xnxx.club',
            'xnxx.place',
        ],
        'mirror_origins' => [
            'https://www.xnxx.com',
            'https://www.xnxx2.com',
            'https://www.xnxx3.com',
            'https://www.xnxx.tv',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | YouTube Video, Shorts & Music API Settings
    |--------------------------------------------------------------------------
    */
    'youtube' => [
        'enabled' => filter_var(env('YT_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_shorts' => filter_var(env('YT_ENABLE_SHORTS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_innertube_android' => filter_var(env('YT_ENABLE_INNERTUBE_ANDROID', true), FILTER_VALIDATE_BOOLEAN),
        'enable_innertube_ios' => filter_var(env('YT_ENABLE_INNERTUBE_IOS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_tv_embed_fallback' => filter_var(env('YT_ENABLE_TV_EMBED_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('YT_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('YT_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('YT_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('YT_COOKIE') ?: null,
        'user_agent' => env('YT_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
            'youtu.be',
            'youtube-nocookie.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Instagram Reels, Posts & IGTV API Settings
    |--------------------------------------------------------------------------
    */
    'instagram' => [
        'enabled' => filter_var(env('IG_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_reels' => filter_var(env('IG_ENABLE_REELS', true), FILTER_VALIDATE_BOOLEAN),
        'enable_embed_fallback' => filter_var(env('IG_ENABLE_EMBED_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enable_hls' => filter_var(env('IG_ENABLE_HLS', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('IG_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('IG_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('IG_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('IG_COOKIE') ?: null,
        'user_agent' => env('IG_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'instagram.com',
            'www.instagram.com',
            'm.instagram.com',
            'instagr.am',
            'www.instagr.am',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | X / Twitter Video & GIF API Settings
    |--------------------------------------------------------------------------
    */
    'twitter' => [
        'enabled' => filter_var(env('X_DOWNLOADER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'enable_syndication' => filter_var(env('X_ENABLE_SYNDICATION', true), FILTER_VALIDATE_BOOLEAN),
        'enable_hls' => filter_var(env('X_ENABLE_HLS', true), FILTER_VALIDATE_BOOLEAN),
        'prefer_hd' => filter_var(env('X_PREFER_HD', true), FILTER_VALIDATE_BOOLEAN),
        'require_api_key' => filter_var(env('X_REQUIRE_API_KEY', false), FILTER_VALIDATE_BOOLEAN),
        'rate_limit_per_minute' => (int) env('X_RATE_LIMIT_PER_MINUTE', 60),
        'cookie' => env('X_COOKIE') ?: null,
        'user_agent' => env('X_USER_AGENT') ?: null,
        'allowed_hosts' => [
            'x.com',
            'www.x.com',
            'twitter.com',
            'www.twitter.com',
            'mobile.twitter.com',
            'mobile.x.com',
            'fxtwitter.com',
            'vxtwitter.com',
            't.co',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional Self-Hosted yt-dlp Engine (Zero Third-Party APIs)
    |--------------------------------------------------------------------------
    |
    | Works alongside the pure-PHP extractors as an optional helper binary
    | (similar to bin/ffmpeg). Disabled/zero-overhead automatically when no
    | usable yt-dlp binary is present or when proc_open() is disabled.
    |
    */
    'ytdlp' => [
        'enabled' => filter_var(env('YTDLP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'mode' => env('YTDLP_MODE', 'fallback'), // fallback | always | off
        'binary_path' => env('YTDLP_PATH') ?: null,
        'timeout' => (int) env('YTDLP_TIMEOUT', 45),
        'platforms' => ['youtube', 'xhamster', 'xnxx', 'facebook', 'instagram', 'twitter'],
        'use_proxy_pool' => filter_var(env('YTDLP_USE_PROXY_POOL', true), FILTER_VALIDATE_BOOLEAN),
        'use_platform_cookies' => filter_var(env('YTDLP_USE_PLATFORM_COOKIES', true), FILTER_VALIDATE_BOOLEAN),
        'auto_geo_bypass' => filter_var(env('YTDLP_AUTO_GEO_BYPASS', true), FILTER_VALIDATE_BOOLEAN),
        'use_impersonate' => filter_var(env('YTDLP_USE_IMPERSONATE', false), FILTER_VALIDATE_BOOLEAN),
        'impersonate' => env('YTDLP_IMPERSONATE') ?: null,
        'js_runtime' => env('YTDLP_JS_RUNTIME') ?: null,
        'pot_provider_url' => env('YTDLP_POT_PROVIDER_URL') ?: null,
        'player_clients' => env('YTDLP_PLAYER_CLIENTS') ?: null,
        'log_enabled' => filter_var(env('YTDLP_LOG_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'max_log_entries' => (int) env('YTDLP_MAX_LOG_ENTRIES', 150),
    ],

    /*
    |--------------------------------------------------------------------------
    | Browser Extension Update Feed Settings
    |--------------------------------------------------------------------------
    */
    'extension' => [
        // Optional URL to a Mozilla-signed unlisted .xpi for silent Firefox auto-updates
        'firefox_xpi_url' => env('EXTENSION_FIREFOX_XPI_URL') ?: null,
        'notes' => env('EXTENSION_RELEASE_NOTES') ?: null,
    ],
];
