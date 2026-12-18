<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SettingsService
{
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
