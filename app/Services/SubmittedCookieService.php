<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Models\User;
use App\Services\Terabox\TeraboxHttpClient;
use Illuminate\Support\Str;

/**
 * Manages opt-in, user-submitted cookies across all platforms awaiting Admin verification.
 *
 * Platform Routing:
 * - terabox   -> /admin#cookies  (promotes into active TeraBox Cookie Pool)
 * - facebook  -> /admin#facebook (saves into FB_COOKIE setting)
 * - xhamster  -> /admin#xhamster (saves into XH_COOKIE setting)
 * - youtube   -> /admin#youtube  (saves into YT_COOKIE setting)
 * - instagram -> /admin#instagram (saves into IG_COOKIE setting)
 * - twitter   -> /admin#twitter   (saves into X_COOKIE setting)
 *
 * Security & Key Invariants:
 * - Only stores cookies when a user explicitly submits or opts in.
 * - Stored in the existing `terabox_settings` table via SettingsService (zero DB migrations).
 * - Deduplicates by SHA-256(platform|cookie) and caps queue size at 200 entries.
 * - Never returns raw cookies to Admin views or logs — always exposes masked values only.
 */
class SubmittedCookieService
{
    private const MAX_ENTRIES = 200;

    public const SUPPORTED_PLATFORMS = ['terabox', 'facebook', 'xhamster', 'xnxx', 'youtube', 'instagram', 'twitter'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public function __construct(
        private SettingsService $settings,
        private CookiePoolService $cookiePool,
    ) {}

    public static function adminHashForPlatform(string $platform): string
    {
        return match (strtolower(trim($platform))) {
            'facebook' => 'facebook',
            'xhamster' => 'xhamster',
            'xnxx' => 'xnxx',
            'youtube' => 'youtube',
            'instagram' => 'instagram',
            'twitter' => 'twitter',
            default => 'cookies',
        };
    }

    public static function platformLabel(string $platform): string
    {
        return match (strtolower(trim($platform))) {
            'terabox' => 'TeraBox',
            'facebook' => 'Facebook',
            'xhamster' => 'xHamster',
            'xnxx' => 'XNXX',
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            'twitter' => 'X / Twitter',
            default => ucfirst(trim($platform) ?: 'TeraBox'),
        };
    }

    /**
     * Queue (or refresh) a user-submitted platform cookie for Admin verification.
     *
     * @return array{id: string, platform: string, admin_tab: string, masked: string, status: string, duplicate: bool}
     */
    public function submit(string $rawCookie, ?User $user = null, ?string $ip = null, string $platform = 'terabox'): array
    {
        $plat = strtolower(trim($platform));
        if (! in_array($plat, self::SUPPORTED_PLATFORMS, true)) {
            $plat = 'terabox';
        }

        $normalized = $plat === 'terabox'
            ? $this->cookiePool->normalizeCookie($rawCookie)
            : trim(preg_replace('/^cookie:\s*/i', '', trim($rawCookie)) ?? trim($rawCookie));

        $hash = hash('sha256', $plat.'|'.$normalized);
        $masked = $this->maskCookie($normalized, $plat);
        $now = now()->toIso8601String();
        $tab = self::adminHashForPlatform($plat);

        $userLabel = $user !== null
            ? trim($user->name.' <'.$user->email.'>')
            : 'Guest';
        $ipHash = ($ip !== null && $ip !== '')
            ? substr(hash('sha256', $ip.'|'.config('app.key')), 0, 12)
            : null;

        $entries = $this->settings->getSubmittedCookies();

        // 1. Deduplicate by platform+hash so repeated submits update counters instead of spamming rows
        foreach ($entries as $idx => $existing) {
            if (($existing['cookie_hash'] ?? '') === $hash) {
                $entries[$idx]['uses'] = ((int) ($existing['uses'] ?? 1)) + 1;
                $entries[$idx]['last_used_at'] = $now;
                if ($user !== null && empty($existing['user_id'])) {
                    $entries[$idx]['user_id'] = $user->id;
                    $entries[$idx]['user_label'] = $userLabel;
                }
                $this->settings->saveSubmittedCookies($entries);

                return [
                    'id' => (string) $existing['id'],
                    'platform' => $plat,
                    'admin_tab' => $tab,
                    'masked' => $masked,
                    'status' => (string) ($existing['status'] ?? self::STATUS_PENDING),
                    'duplicate' => true,
                ];
            }
        }

        // 2. Prepend new pending submission and enforce queue cap
        $id = 'sc_'.Str::random(12);
        array_unshift($entries, [
            'id' => $id,
            'platform' => $plat,
            'user_id' => $user?->id,
            'user_label' => $userLabel,
            'ip_hash' => $ipHash,
            'cookie' => $normalized,
            'cookie_hash' => $hash,
            'masked' => $masked,
            'status' => self::STATUS_PENDING,
            'uses' => 1,
            'last_check' => null,
            'last_check_ok' => null,
            'created_at' => $now,
            'last_used_at' => $now,
            'reviewed_at' => null,
        ]);

        $this->settings->saveSubmittedCookies(array_slice($entries, 0, self::MAX_ENTRIES));

        return [
            'id' => $id,
            'platform' => $plat,
            'admin_tab' => $tab,
            'masked' => $masked,
            'status' => self::STATUS_PENDING,
            'duplicate' => false,
        ];
    }

    /**
     * Return masked submission rows safe to render in Admin views (optionally filtered by platform).
     *
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(?string $platform = null): array
    {
        $filter = $platform !== null ? strtolower(trim($platform)) : null;
        $rows = [];

        foreach ($this->settings->getSubmittedCookies() as $entry) {
            if (! is_array($entry) || empty($entry['id'])) {
                continue;
            }
            $entryPlat = strtolower((string) ($entry['platform'] ?? 'terabox'));
            if ($filter !== null && $entryPlat !== $filter) {
                continue;
            }
            $rows[] = [
                'id' => (string) $entry['id'],
                'platform' => $entryPlat,
                'admin_tab' => self::adminHashForPlatform($entryPlat),
                'user_id' => $entry['user_id'] ?? null,
                'user_label' => (string) ($entry['user_label'] ?? 'Guest'),
                'masked' => (string) ($entry['masked'] ?? $this->maskCookie((string) ($entry['cookie'] ?? ''), $entryPlat)),
                'status' => (string) ($entry['status'] ?? self::STATUS_PENDING),
                'uses' => (int) ($entry['uses'] ?? 1),
                'last_check' => $entry['last_check'] ?? null,
                'last_check_ok' => $entry['last_check_ok'] ?? null,
                'created_at' => $entry['created_at'] ?? null,
                'last_used_at' => $entry['last_used_at'] ?? null,
                'reviewed_at' => $entry['reviewed_at'] ?? null,
            ];
        }

        return $rows;
    }

    public function pendingCount(?string $platform = null): int
    {
        $filter = $platform !== null ? strtolower(trim($platform)) : null;
        $count = 0;

        foreach ($this->settings->getSubmittedCookies() as $entry) {
            $entryPlat = strtolower((string) ($entry['platform'] ?? 'terabox'));
            if ($filter !== null && $entryPlat !== $filter) {
                continue;
            }
            if (($entry['status'] ?? self::STATUS_PENDING) === self::STATUS_PENDING) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return array<string, int>
     */
    public function pendingCountsByPlatform(): array
    {
        $counts = [];
        foreach (self::SUPPORTED_PLATFORMS as $p) {
            $counts[$p] = 0;
        }
        foreach ($this->settings->getSubmittedCookies() as $entry) {
            if (($entry['status'] ?? self::STATUS_PENDING) === self::STATUS_PENDING) {
                $p = strtolower((string) ($entry['platform'] ?? 'terabox'));
                $counts[$p] = ($counts[$p] ?? 0) + 1;
            }
        }

        return $counts;
    }

    public function adminTabForEntry(string $id): string
    {
        $entries = $this->settings->getSubmittedCookies();
        $idx = $this->findIndex($entries, $id);
        if ($idx === null) {
            return 'cookies';
        }

        return self::adminHashForPlatform((string) ($entries[$idx]['platform'] ?? 'terabox'));
    }

    /**
     * Verify a submitted cookie using platform-appropriate checks (never logs raw cookies).
     *
     * @return array{ok: bool, message: string, admin_tab: string}
     */
    public function verify(string $id): array
    {
        $entries = $this->settings->getSubmittedCookies();
        $foundIdx = $this->findIndex($entries, $id);
        if ($foundIdx === null) {
            return ['ok' => false, 'message' => 'Submitted cookie entry not found.', 'admin_tab' => 'cookies'];
        }

        $plat = strtolower((string) ($entries[$foundIdx]['platform'] ?? 'terabox'));
        $tab = self::adminHashForPlatform($plat);
        $cookie = (string) ($entries[$foundIdx]['cookie'] ?? '');

        if ($plat === 'facebook') {
            $hasPair = stripos($cookie, 'c_user=') !== false && stripos($cookie, 'xs=') !== false;
            $ok = $hasPair;
            $msg = $hasPair
                ? 'Valid Facebook session format (c_user & xs detected). Ready to approve.'
                : 'Missing c_user= or xs= cookie token for Facebook.';
        } elseif ($plat === 'youtube') {
            $ok = stripos($cookie, 'SAPISID=') !== false
                || stripos($cookie, '__Secure-1PSID=') !== false
                || stripos($cookie, 'SID=') !== false;
            $msg = $ok
                ? 'Valid YouTube session format detected (SID/SAPISID/__Secure-1PSID). Ready to approve.'
                : 'Missing SID=, SAPISID=, or __Secure-1PSID= token for YouTube.';
        } elseif ($plat === 'xhamster') {
            $ok = str_contains($cookie, '=') && strlen($cookie) >= 8;
            $msg = $ok
                ? 'Valid xHamster cookie format detected. Ready to approve.'
                : 'Cookie string looks too short or invalid.';
        } elseif ($plat === 'xnxx') {
            $ok = str_contains($cookie, '=') && strlen($cookie) >= 8;
            $msg = $ok
                ? 'Valid XNXX cookie format detected. Ready to approve.'
                : 'Cookie string looks too short or invalid.';
        } elseif ($plat === 'instagram') {
            $ok = stripos($cookie, 'sessionid=') !== false || (str_contains($cookie, '=') && strlen($cookie) >= 12);
            $msg = $ok
                ? 'Valid Instagram cookie format detected. Ready to approve.'
                : 'Missing sessionid= token for Instagram.';
        } elseif ($plat === 'twitter') {
            $ok = stripos($cookie, 'auth_token=') !== false || (str_contains($cookie, '=') && strlen($cookie) >= 12);
            $msg = $ok
                ? 'Valid X / Twitter cookie format detected. Ready to approve.'
                : 'Missing auth_token= token for X / Twitter.';
        } elseif ($plat === 'terabox') {
            if ($cookie === '' || stripos($cookie, 'ndus=') === false) {
                $ok = false;
                $msg = 'Cookie does not contain an ndus= token.';
            } else {
                [$ok, $msg] = $this->verifyTeraboxCookieLive($cookie);
            }
        } else {
            $ok = str_contains($cookie, '=') && strlen($cookie) >= 8;
            $msg = $ok ? 'Cookie pair format looks valid.' : 'Cookie string looks too short or invalid.';
        }

        $entries[$foundIdx]['last_check'] = $msg;
        $entries[$foundIdx]['last_check_ok'] = $ok;
        $this->settings->saveSubmittedCookies($entries);

        return ['ok' => $ok, 'message' => $msg, 'admin_tab' => $tab];
    }

    /**
     * Promote a submitted cookie into the matching platform config or TeraBox Cookie Pool.
     *
     * @return array{ok: bool, added_to_pool: bool, message: string, admin_tab: string}
     */
    public function approve(string $id): array
    {
        $entries = $this->settings->getSubmittedCookies();
        $foundIdx = $this->findIndex($entries, $id);
        if ($foundIdx === null) {
            return ['ok' => false, 'added_to_pool' => false, 'message' => 'Submitted cookie entry not found.', 'admin_tab' => 'cookies'];
        }

        $plat = strtolower((string) ($entries[$foundIdx]['platform'] ?? 'terabox'));
        $tab = self::adminHashForPlatform($plat);
        $cookie = (string) ($entries[$foundIdx]['cookie'] ?? '');
        $userLabel = (string) ($entries[$foundIdx]['user_label'] ?? 'Guest');
        $addedToPool = false;

        if ($plat === 'facebook') {
            $fb = $this->settings->getFacebookSettings();
            $fb['cookie'] = $cookie;
            $this->settings->saveFacebookSettings($fb);
            $msg = "Approved & saved Facebook cookie (from {$userLabel}) into FB_COOKIE.";
            $addedToPool = true;
        } elseif ($plat === 'xhamster') {
            $xh = $this->settings->getXhamsterSettings();
            $xh['cookie'] = $cookie;
            $this->settings->saveXhamsterSettings($xh);
            $msg = "Approved & saved xHamster cookie (from {$userLabel}) into XH_COOKIE.";
            $addedToPool = true;
        } elseif ($plat === 'xnxx') {
            $xnxx = $this->settings->getXnxxSettings();
            $xnxx['cookie'] = $cookie;
            $this->settings->saveXnxxSettings($xnxx);
            $msg = "Approved & saved XNXX cookie (from {$userLabel}) into XNXX_COOKIE.";
            $addedToPool = true;
        } elseif ($plat === 'youtube') {
            $yt = $this->settings->getYouTubeSettings();
            $yt['cookie'] = $cookie;
            $this->settings->saveYouTubeSettings($yt);
            $msg = "Approved & saved YouTube cookie (from {$userLabel}) into YT_COOKIE.";
            $addedToPool = true;
        } elseif ($plat === 'instagram') {
            $ig = $this->settings->getInstagramSettings();
            $ig['cookie'] = $cookie;
            $this->settings->saveInstagramSettings($ig);
            $msg = "Approved & saved Instagram cookie (from {$userLabel}) into IG_COOKIE.";
            $addedToPool = true;
        } elseif ($plat === 'twitter') {
            $tw = $this->settings->getTwitterSettings();
            $tw['cookie'] = $cookie;
            $this->settings->saveTwitterSettings($tw);
            $msg = "Approved & saved X / Twitter cookie (from {$userLabel}) into X_COOKIE.";
            $addedToPool = true;
        } else {
            $pool = $this->settings->getCookies();
            $alreadyInPool = false;
            foreach ($pool as $existing) {
                if ($this->cookiePool->normalizeCookie((string) ($existing['cookie'] ?? '')) === $cookie) {
                    $alreadyInPool = true;
                    break;
                }
            }
            if (! $alreadyInPool && $cookie !== '') {
                $pool[] = [
                    'id' => (string) Str::uuid(),
                    'label' => 'User: '.mb_substr($userLabel, 0, 40),
                    'cookie' => $cookie,
                    'enabled' => true,
                    'created_at' => now()->toIso8601String(),
                ];
                $this->settings->saveCookies($pool);
                $addedToPool = true;
            }
            $msg = $addedToPool
                ? "Approved and saved cookie for {$userLabel} into the active TeraBox Cookie Pool."
                : 'Marked approved (this cookie was already in the active pool).';
        }

        $entries[$foundIdx]['status'] = self::STATUS_APPROVED;
        $entries[$foundIdx]['reviewed_at'] = now()->toIso8601String();
        $this->settings->saveSubmittedCookies($entries);

        return ['ok' => true, 'added_to_pool' => $addedToPool, 'message' => $msg, 'admin_tab' => $tab];
    }

    public function reject(string $id): ?string
    {
        $entries = $this->settings->getSubmittedCookies();
        $foundIdx = $this->findIndex($entries, $id);
        if ($foundIdx === null) {
            return null;
        }

        $tab = self::adminHashForPlatform((string) ($entries[$foundIdx]['platform'] ?? 'terabox'));
        $entries[$foundIdx]['status'] = self::STATUS_REJECTED;
        $entries[$foundIdx]['reviewed_at'] = now()->toIso8601String();
        $this->settings->saveSubmittedCookies($entries);

        return $tab;
    }

    public function delete(string $id): ?string
    {
        $entries = $this->settings->getSubmittedCookies();
        $foundIdx = $this->findIndex($entries, $id);
        if ($foundIdx === null) {
            return null;
        }

        $tab = self::adminHashForPlatform((string) ($entries[$foundIdx]['platform'] ?? 'terabox'));
        unset($entries[$foundIdx]);
        $this->settings->saveSubmittedCookies(array_values($entries));

        return $tab;
    }

    public function maskCookie(string $cookie, string $platform = 'terabox'): string
    {
        $plat = strtolower(trim($platform));
        $keys = match ($plat) {
            'facebook' => ['c_user', 'xs'],
            'youtube' => ['__Secure-1PSID', 'SAPISID', 'SID'],
            'terabox' => ['ndus'],
            default => ['ndus', 'prs', 'uid', 'sessionid'],
        };

        $maskedParts = [];
        foreach ($keys as $key) {
            if (preg_match('/(?:^|;\s*)'.preg_quote($key, '/').'=([^;\s]+)/i', $cookie, $m)) {
                $val = $m[1];
                $maskedParts[] = strlen($val) <= 8
                    ? "{$key}=****"
                    : "{$key}=".substr($val, 0, 4).'...'.substr($val, -4);
            }
        }

        if ($maskedParts !== []) {
            return implode('; ', $maskedParts);
        }

        $trimmed = trim($cookie);
        if (strlen($trimmed) <= 8) {
            return '****';
        }

        return substr($trimmed, 0, 4).'...'.substr($trimmed, -4);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function verifyTeraboxCookieLive(string $cookie): array
    {
        try {
            $http = app(TeraboxHttpClient::class);
            $origin = rtrim((string) config('terabox.api_base_url', 'https://www.terabox.com'), '/');
            $resp = $http->upstreamGet(
                "{$origin}/api/user/getinfo",
                ['clienttype' => '0', 'app_id' => '250528'],
                $cookie,
                "{$origin}/",
            );
            $json = $resp->json();
            $errno = is_array($json) && isset($json['errno']) ? (int) $json['errno'] : null;

            if ($resp->successful() && $errno === 0) {
                return [true, 'Verified active (TeraBox errno=0). Ready to approve.'];
            }
            if ($errno !== null) {
                return [false, "TeraBox returned errno={$errno} (HTTP {$resp->status()})."];
            }

            return [false, "Unexpected response (HTTP {$resp->status()})."];
        } catch (\Throwable $e) {
            return [false, 'Verification request failed: '.mb_substr($e->getMessage(), 0, 120)];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function findIndex(array $entries, string $id): ?int
    {
        foreach ($entries as $idx => $entry) {
            if (is_array($entry) && ($entry['id'] ?? '') === $id) {
                return $idx;
            }
        }

        return null;
    }
}
