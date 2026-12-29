<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Admin;

use App\Services\SettingsService;

class AdminDomainManager
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    /**
     * @param  list<string>  $hosts
     * @return array{added: int, synced: bool, count: int, path: string}
     */
    public function addPlatformHosts(string $platform, array $hosts): array
    {
        $added = 0;

        if ($platform === 'terabox') {
            $list = $this->settings->getSupportedDomains();
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $this->settings->saveSupportedDomains($list);
        } elseif ($platform === 'facebook') {
            $fb = $this->settings->getFacebookSettings();
            $list = is_array($fb['allowed_hosts'] ?? null) ? $fb['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $fb['allowed_hosts'] = $list;
            $this->settings->saveFacebookSettings($fb);
        } elseif ($platform === 'xhamster') {
            $xh = $this->settings->getXhamsterSettings();
            $list = is_array($xh['allowed_hosts'] ?? null) ? $xh['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $xh['allowed_hosts'] = $list;
            $this->settings->saveXhamsterSettings($xh);
        } elseif ($platform === 'instagram') {
            $ig = $this->settings->getInstagramSettings();
            $list = is_array($ig['allowed_hosts'] ?? null) ? $ig['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $ig['allowed_hosts'] = $list;
            $this->settings->saveInstagramSettings($ig);
        } elseif ($platform === 'twitter') {
            $tw = $this->settings->getTwitterSettings();
            $list = is_array($tw['allowed_hosts'] ?? null) ? $tw['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $tw['allowed_hosts'] = $list;
            $this->settings->saveTwitterSettings($tw);
        } elseif ($platform === 'xnxx') {
            $xnxx = $this->settings->getXnxxSettings();
            $list = is_array($xnxx['allowed_hosts'] ?? null) ? $xnxx['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $xnxx['allowed_hosts'] = $list;
            $this->settings->saveXnxxSettings($xnxx);
        } else {
            $map = $this->settings->getPlatformDomains();
            $list = $map[$platform] ?? [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $map[$platform] = $list;
            $this->settings->savePlatformDomains($map);
        }

        $sync = $this->settings->syncRelayWorker();

        return [
            'added' => $added,
            ...$sync,
        ];
    }

    /**
     * @return array{synced: bool, count: int, path: string}
     */
    public function removePlatformHost(string $platform, string $target): array
    {
        $filterFn = static fn (string $d): bool => $d !== $target;

        if ($platform === 'terabox') {
            $this->settings->saveSupportedDomains(array_values(array_filter($this->settings->getSupportedDomains(), $filterFn)));
        } elseif ($platform === 'facebook') {
            $fb = $this->settings->getFacebookSettings();
            $fb['allowed_hosts'] = array_values(array_filter((array) ($fb['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveFacebookSettings($fb);
        } elseif ($platform === 'xhamster') {
            $xh = $this->settings->getXhamsterSettings();
            $xh['allowed_hosts'] = array_values(array_filter((array) ($xh['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveXhamsterSettings($xh);
        } elseif ($platform === 'instagram') {
            $ig = $this->settings->getInstagramSettings();
            $ig['allowed_hosts'] = array_values(array_filter((array) ($ig['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveInstagramSettings($ig);
        } elseif ($platform === 'twitter') {
            $tw = $this->settings->getTwitterSettings();
            $tw['allowed_hosts'] = array_values(array_filter((array) ($tw['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveTwitterSettings($tw);
        } elseif ($platform === 'xnxx') {
            $xnxx = $this->settings->getXnxxSettings();
            $xnxx['allowed_hosts'] = array_values(array_filter((array) ($xnxx['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveXnxxSettings($xnxx);
        } else {
            $map = $this->settings->getPlatformDomains();
            $map[$platform] = array_values(array_filter($map[$platform] ?? [], $filterFn));
            $this->settings->savePlatformDomains($map);
        }

        return $this->settings->syncRelayWorker();
    }

    /**
     * @return list<string>
     */
    public function parseHostList(string $raw): array
    {
        $chunks = preg_split('/[\s,]+/', trim($raw)) ?: [];
        $hosts = [];
        foreach ($chunks as $chunk) {
            $host = $this->extractHostname($chunk);
            if ($host !== '' && ! in_array($host, $hosts, true)) {
                $hosts[] = $host;
            }
        }

        return $hosts;
    }

    public function extractHostname(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);

        return is_string($host) ? strtolower(trim($host)) : '';
    }
}
