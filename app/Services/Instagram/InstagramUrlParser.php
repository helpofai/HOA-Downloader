<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Instagram;

use App\Exceptions\TeraboxException;

/**
 * ============================================================================
 * HOA Downloader — Instagram URL Validator & Canonicalizer
 * ============================================================================
 * Purpose:
 *   Validates Instagram Reels, Posts, IGTV, Stories, and `instagr.am` links
 *   against admin-configured `terabox.instagram.allowed_hosts`, extracts the
 *   shortcode & content type, and builds canonical + embed URLs.
 *
 * Security / Key Invariants:
 *   - Strict HTTP(S) scheme check + hostname allowlist (SSRF protection).
 *   - Blocks private/non-Instagram hosts cleanly with HTTP 400.
 *
 * Related Files:
 *   - app/Services/Instagram/InstagramMediaExtractor.php
 *   - app/Http/Controllers/Admin/InstagramAdminController.php
 * ============================================================================
 */
class InstagramUrlParser
{
    /** @var list<string> */
    public const DEFAULT_ALLOWED_HOSTS = [
        'instagram.com',
        'www.instagram.com',
        'm.instagram.com',
        'instagr.am',
        'www.instagr.am',
    ];

    /**
     * @return array{
     *     type: string,
     *     shortcode: ?string,
     *     username: ?string,
     *     host: string,
     *     canonical_url: string,
     *     embed_url: string,
     *     original_url: string
     * }
     */
    public function parse(string $rawUrl): array
    {
        $url = trim($rawUrl);
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            throw new TeraboxException('Please enter a valid Instagram URL starting with https://', 400, null, 'invalid_url');
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            throw new TeraboxException('Malformed Instagram URL.', 400, null, 'invalid_url');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new TeraboxException('Only http:// and https:// Instagram URLs are allowed.', 400, null, 'invalid_url');
        }

        $host = strtolower((string) $parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Host '{$host}' is not an allowed Instagram domain.", 400, null, 'unsupported_host');
        }

        $path = trim((string) ($parts['path'] ?? '/'));
        $type = 'post';
        $shortcode = null;
        $username = null;

        // /reel/SHORTCODE, /reels/SHORTCODE, /p/SHORTCODE, /tv/SHORTCODE
        if (preg_match('#^/(?:[A-Za-z0-9._-]+/)?(reel|reels|p|tv)/([A-Za-z0-9_-]{5,32})(?:/|$)#i', $path, $m)) {
            $kind = strtolower($m[1]);
            $type = ($kind === 'reel' || $kind === 'reels') ? 'reel' : ($kind === 'tv' ? 'igtv' : 'post');
            $shortcode = $m[2];
        } elseif (preg_match('#^/stories/([A-Za-z0-9._-]+)/(\d{5,30})(?:/|$)#i', $path, $m)) {
            $type = 'story';
            $username = $m[1];
            $shortcode = $m[2];
        } elseif (preg_match('#^/share/(reel|p)/([A-Za-z0-9_-]{5,32})(?:/|$)#i', $path, $m)) {
            $type = strtolower($m[1]) === 'reel' ? 'reel' : 'post';
            $shortcode = $m[2];
        }

        if ($type === 'reel' && ! (bool) config('terabox.instagram.enable_reels', true)) {
            throw new TeraboxException('Instagram Reels downloading is currently disabled by the administrator.', 403, null, 'instagram_reels_disabled');
        }

        if ($type === 'story' && $username !== null && $shortcode !== null) {
            $canonical = "https://www.instagram.com/stories/{$username}/{$shortcode}/";
            $embed = $canonical;
        } elseif ($shortcode !== null) {
            $segment = $type === 'reel' ? 'reel' : ($type === 'igtv' ? 'tv' : 'p');
            $canonical = "https://www.instagram.com/{$segment}/{$shortcode}/";
            $embed = "https://www.instagram.com/{$segment}/{$shortcode}/embed/captioned/";
        } else {
            $cleanPath = '/'.ltrim($path, '/');
            $canonical = "https://www.instagram.com{$cleanPath}";
            $embed = rtrim($canonical, '/').'/embed/captioned/';
        }

        return [
            'type' => $type,
            'shortcode' => $shortcode,
            'username' => $username,
            'host' => $host,
            'canonical_url' => $canonical,
            'embed_url' => $embed,
            'original_url' => $url,
        ];
    }

    public function isAllowedHost(string $host): bool
    {
        $configured = (array) config('terabox.instagram.allowed_hosts', []);
        $legacy = (array) config('terabox.platform_domains.instagram', []);
        $allowed = array_unique(array_filter(array_map(
            static fn (mixed $h): string => strtolower(trim((string) $h)),
            array_merge(self::DEFAULT_ALLOWED_HOSTS, $configured, $legacy)
        )));

        foreach ($allowed as $domain) {
            if ($domain === '' || str_contains($domain, 'cdninstagram')) {
                continue;
            }
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
