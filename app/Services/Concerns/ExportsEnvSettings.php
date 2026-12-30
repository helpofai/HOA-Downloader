<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Concerns;

/**
 * ============================================================================
 * HOA Downloader — SettingsService .env Export & Sync Trait
 * ============================================================================
 * Purpose:
 *   Extracts `exportEnvValues()`, `syncToEnv()`, and `formatEnvValue()` from
 *   `SettingsService` so `SettingsService.php` stays cleanly under 1,000 lines.
 *
 * Related Files:
 *   - app/Services/SettingsService.php
 * ============================================================================
 */
trait ExportsEnvSettings
{
    /**
     * Build the equivalent .env configuration block for current settings.
     *
     * @return array<string, string>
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

        $ig = $this->getInstagramSettings();
        $tw = $this->getTwitterSettings();
        $fb = $this->getFacebookSettings();
        $xh = $this->getXhamsterSettings();
        $xn = $this->getXnxxSettings();
        $yt = $this->getYouTubeSettings();
        $yd = $this->getYtDlpSettings();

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
            // Instagram
            'IG_DOWNLOADER_ENABLED' => $ig['enabled'] ? 'true' : 'false',
            'IG_ENABLE_REELS' => $ig['enable_reels'] ? 'true' : 'false',
            'IG_ENABLE_EMBED_FALLBACK' => $ig['enable_embed_fallback'] ? 'true' : 'false',
            'IG_ENABLE_HLS' => $ig['enable_hls'] ? 'true' : 'false',
            'IG_PREFER_HD' => $ig['prefer_hd'] ? 'true' : 'false',
            'IG_REQUIRE_API_KEY' => $ig['require_api_key'] ? 'true' : 'false',
            'IG_RATE_LIMIT_PER_MINUTE' => (string) $ig['rate_limit_per_minute'],
            // X / Twitter
            'X_DOWNLOADER_ENABLED' => $tw['enabled'] ? 'true' : 'false',
            'X_ENABLE_SYNDICATION' => $tw['enable_syndication'] ? 'true' : 'false',
            'X_ENABLE_HLS' => $tw['enable_hls'] ? 'true' : 'false',
            'X_PREFER_HD' => $tw['prefer_hd'] ? 'true' : 'false',
            'X_REQUIRE_API_KEY' => $tw['require_api_key'] ? 'true' : 'false',
            'X_RATE_LIMIT_PER_MINUTE' => (string) $tw['rate_limit_per_minute'],
            // Facebook
            'FB_DOWNLOADER_ENABLED' => $fb['enabled'] ? 'true' : 'false',
            'FB_ENABLE_REELS' => $fb['enable_reels'] ? 'true' : 'false',
            'FB_ENABLE_DASH' => $fb['enable_dash'] ? 'true' : 'false',
            'FB_ENABLE_EMBED_FALLBACK' => $fb['enable_embed_fallback'] ? 'true' : 'false',
            'FB_ENABLE_MBASIC_FALLBACK' => $fb['enable_mbasic_fallback'] ? 'true' : 'false',
            'FB_PREFER_HD' => $fb['prefer_hd'] ? 'true' : 'false',
            'FB_REQUIRE_API_KEY' => $fb['require_api_key'] ? 'true' : 'false',
            'FB_RATE_LIMIT_PER_MINUTE' => (string) $fb['rate_limit_per_minute'],
            // xHamster
            'XH_DOWNLOADER_ENABLED' => $xh['enabled'] ? 'true' : 'false',
            'XH_ENABLE_HLS' => $xh['enable_hls'] ? 'true' : 'false',
            'XH_ENABLE_EMBED_FALLBACK' => $xh['enable_embed_fallback'] ? 'true' : 'false',
            'XH_ENABLE_MIRROR_FALLBACK' => $xh['enable_mirror_fallback'] ? 'true' : 'false',
            'XH_PREFER_HD' => $xh['prefer_hd'] ? 'true' : 'false',
            'XH_REQUIRE_API_KEY' => $xh['require_api_key'] ? 'true' : 'false',
            'XH_RATE_LIMIT_PER_MINUTE' => (string) $xh['rate_limit_per_minute'],
            // XNXX
            'XNXX_DOWNLOADER_ENABLED' => $xn['enabled'] ? 'true' : 'false',
            'XNXX_ENABLE_HLS' => $xn['enable_hls'] ? 'true' : 'false',
            'XNXX_ENABLE_EMBED_FALLBACK' => $xn['enable_embed_fallback'] ? 'true' : 'false',
            'XNXX_ENABLE_MIRROR_FALLBACK' => $xn['enable_mirror_fallback'] ? 'true' : 'false',
            'XNXX_PREFER_HD' => $xn['prefer_hd'] ? 'true' : 'false',
            'XNXX_REQUIRE_API_KEY' => $xn['require_api_key'] ? 'true' : 'false',
            'XNXX_RATE_LIMIT_PER_MINUTE' => (string) $xn['rate_limit_per_minute'],
            // YouTube
            'YT_DOWNLOADER_ENABLED' => $yt['enabled'] ? 'true' : 'false',
            'YT_ENABLE_SHORTS' => $yt['enable_shorts'] ? 'true' : 'false',
            'YT_ENABLE_INNERTUBE_ANDROID' => $yt['enable_innertube_android'] ? 'true' : 'false',
            'YT_ENABLE_INNERTUBE_IOS' => $yt['enable_innertube_ios'] ? 'true' : 'false',
            'YT_ENABLE_TV_EMBED_FALLBACK' => $yt['enable_tv_embed_fallback'] ? 'true' : 'false',
            'YT_PREFER_HD' => $yt['prefer_hd'] ? 'true' : 'false',
            'YT_REQUIRE_API_KEY' => $yt['require_api_key'] ? 'true' : 'false',
            'YT_RATE_LIMIT_PER_MINUTE' => (string) $yt['rate_limit_per_minute'],
            // yt-dlp Engine
            'YTDLP_ENABLED' => $yd['enabled'] ? 'true' : 'false',
            'YTDLP_MODE' => (string) $yd['mode'],
            'YTDLP_PATH' => (string) ($yd['binary_path'] ?? ''),
            'YTDLP_TIMEOUT' => (string) $yd['timeout'],
            'YTDLP_POT_PROVIDER_URL' => (string) ($yd['pot_provider_url'] ?? ''),
            'YTDLP_USE_IMPERSONATE' => ! empty($yd['use_impersonate']) ? 'true' : 'false',
            'YTDLP_IMPERSONATE' => (string) ($yd['impersonate'] ?? ''),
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
}
