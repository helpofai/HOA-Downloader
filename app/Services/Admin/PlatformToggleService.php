<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Admin;

use App\Services\SettingsService;

/**
 * Single source of truth for enabling / disabling all 7 supported platforms.
 *
 * Maps `youtube`, `facebook`, `instagram`, `twitter`, `xhamster`, and `xnxx`
 * directly onto their dedicated config blocks in SettingsService (so
 * `/admin#overview` and each platform's own tab always stay 100% in sync),
 * while storing `terabox` under `terabox_settings.platforms_enabled`.
 */
class PlatformToggleService
{
    /**
     * @var array<string, array{label: string, badge: string, admin_tab: ?string, env_key: string, note: string}>
     */
    public const CATALOG = [
        'terabox' => ['label' => 'TeraBox', 'badge' => 'TB', 'admin_tab' => 'cookies', 'env_key' => 'TERABOX_ENABLED', 'note' => 'Share links, folders, HLS & /api/resolve'],
        'youtube' => ['label' => 'YouTube', 'badge' => 'YT', 'admin_tab' => 'youtube', 'env_key' => 'YT_DOWNLOADER_ENABLED', 'note' => 'Watch, Shorts, Music & /api/youtube/*'],
        'facebook' => ['label' => 'Facebook', 'badge' => 'FB', 'admin_tab' => 'facebook', 'env_key' => 'FB_DOWNLOADER_ENABLED', 'note' => 'Watch, Reels, fb.watch & /api/facebook/*'],
        'instagram' => ['label' => 'Instagram', 'badge' => 'IG', 'admin_tab' => 'instagram', 'env_key' => 'IG_DOWNLOADER_ENABLED', 'note' => 'Reels, Posts, IGTV & /api/instagram/*'],
        'twitter' => ['label' => 'X / Twitter', 'badge' => 'X', 'admin_tab' => 'twitter', 'env_key' => 'X_DOWNLOADER_ENABLED', 'note' => 'Videos, GIFs, x.com & /api/twitter/*'],
        'xhamster' => ['label' => 'xHamster', 'badge' => 'XH', 'admin_tab' => 'xhamster', 'env_key' => 'XH_DOWNLOADER_ENABLED', 'note' => 'MP4, HLS, mirrors & /api/xhamster/*'],
        'xnxx' => ['label' => 'XNXX', 'badge' => 'XNXX', 'admin_tab' => 'xnxx', 'env_key' => 'XNXX_DOWNLOADER_ENABLED', 'note' => 'Multi-domain MP4, HLS & /api/xnxx/*'],
    ];

    public function __construct(
        private SettingsService $settings,
    ) {}

    /**
     * @return array<string, bool>
     */
    public function getEnabledMap(): array
    {
        $stored = $this->settings->getPlatformsEnabledRaw();

        return [
            'terabox' => (bool) ($stored['terabox'] ?? config('terabox.platforms_enabled.terabox', true)),
            'youtube' => (bool) $this->settings->getYouTubeSettings()['enabled'],
            'facebook' => (bool) $this->settings->getFacebookSettings()['enabled'],
            'instagram' => (bool) $this->settings->getInstagramSettings()['enabled'],
            'twitter' => (bool) $this->settings->getTwitterSettings()['enabled'],
            'xhamster' => (bool) $this->settings->getXhamsterSettings()['enabled'],
            'xnxx' => (bool) $this->settings->getXnxxSettings()['enabled'],
        ];
    }

    public function setEnabled(string $platform, bool $enabled): void
    {
        $key = strtolower(trim($platform));
        if (! array_key_exists($key, self::CATALOG)) {
            return;
        }

        if ($key === 'youtube') {
            $cfg = $this->settings->getYouTubeSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveYouTubeSettings($cfg);
        } elseif ($key === 'facebook') {
            $cfg = $this->settings->getFacebookSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveFacebookSettings($cfg);
        } elseif ($key === 'instagram') {
            $cfg = $this->settings->getInstagramSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveInstagramSettings($cfg);
        } elseif ($key === 'twitter') {
            $cfg = $this->settings->getTwitterSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveTwitterSettings($cfg);
        } elseif ($key === 'xhamster') {
            $cfg = $this->settings->getXhamsterSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveXhamsterSettings($cfg);
        } elseif ($key === 'xnxx') {
            $cfg = $this->settings->getXnxxSettings();
            $cfg['enabled'] = $enabled;
            $this->settings->saveXnxxSettings($cfg);
        } else {
            $map = $this->settings->getPlatformsEnabledRaw();
            $map[$key] = $enabled;
            $this->settings->savePlatformsEnabledRaw($map);
        }
    }

    /**
     * @param  array<string, bool>  $map
     */
    public function saveEnabledMap(array $map): void
    {
        foreach (array_keys(self::CATALOG) as $key) {
            if (array_key_exists($key, $map)) {
                $this->setEnabled($key, (bool) $map[$key]);
            }
        }
    }
}
