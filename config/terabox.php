<?php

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
];
