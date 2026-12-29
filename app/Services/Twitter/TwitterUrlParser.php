<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Twitter;

use App\Exceptions\TeraboxException;

/**
 * ============================================================================
 * HOA Downloader — X / Twitter URL Validator & Status ID Parser
 * ============================================================================
 * Purpose:
 *   Validates X / Twitter status links across `x.com`, `twitter.com`,
 *   `mobile.twitter.com`, `fxtwitter.com`, `vxtwitter.com`, and admin-added
 *   mirrors, extracts the numeric tweet status ID, and builds canonical +
 *   syndication JSON URLs.
 *
 * Security / Key Invariants:
 *   - Strict HTTP(S) scheme check + hostname allowlist (SSRF protection).
 *   - Rejects non-Twitter hosts cleanly with HTTP 400.
 *
 * Related Files:
 *   - app/Services/Twitter/TwitterMediaExtractor.php
 *   - app/Http/Controllers/Admin/TwitterAdminController.php
 * ============================================================================
 */
class TwitterUrlParser
{
    /** @var list<string> */
    public const DEFAULT_ALLOWED_HOSTS = [
        'x.com',
        'www.x.com',
        'twitter.com',
        'www.twitter.com',
        'mobile.twitter.com',
        'mobile.x.com',
        'fxtwitter.com',
        'vxtwitter.com',
        't.co',
    ];

    /**
     * @return array{
     *     type: string,
     *     tweet_id: ?string,
     *     username: ?string,
     *     host: string,
     *     canonical_url: string,
     *     syndication_url: ?string,
     *     original_url: string
     * }
     */
    public function parse(string $rawUrl): array
    {
        $url = trim($rawUrl);
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            throw new TeraboxException('Please enter a valid X / Twitter URL starting with https://', 400, null, 'invalid_url');
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            throw new TeraboxException('Malformed X / Twitter URL.', 400, null, 'invalid_url');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new TeraboxException('Only http:// and https:// X / Twitter URLs are allowed.', 400, null, 'invalid_url');
        }

        $host = strtolower((string) $parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Host '{$host}' is not an allowed X / Twitter domain.", 400, null, 'unsupported_host');
        }

        $path = trim((string) ($parts['path'] ?? '/'));
        $tweetId = null;
        $username = null;
        $type = 'video';

        if (preg_match('#^/([A-Za-z0-9_]{1,20})/status(?:es)?/(\d{5,25})(?:/(video|photo)/\d+)?#i', $path, $m)) {
            $username = $m[1];
            $tweetId = $m[2];
        } elseif (preg_match('#^/i/(?:web/)?status(?:es)?/(\d{5,25})#i', $path, $m)) {
            $tweetId = $m[1];
        } elseif (preg_match('#^/i/broadcasts/([A-Za-z0-9]+)#i', $path, $m)) {
            $type = 'broadcast';
            $tweetId = $m[1];
        }

        if ($tweetId !== null && ctype_digit($tweetId)) {
            $canonical = $username !== null
                ? "https://x.com/{$username}/status/{$tweetId}"
                : "https://x.com/i/web/status/{$tweetId}";
            $token = $this->computeSyndicationToken($tweetId);
            $syndicationUrl = "https://cdn.syndication.twimg.com/tweet-result?id={$tweetId}&lang=en&token={$token}";
        } else {
            $canonical = 'https://x.com/'.ltrim($path, '/');
            $syndicationUrl = null;
        }

        return [
            'type' => $type,
            'tweet_id' => $tweetId,
            'username' => $username,
            'host' => $host,
            'canonical_url' => $canonical,
            'syndication_url' => $syndicationUrl,
            'original_url' => $url,
        ];
    }

    public function isAllowedHost(string $host): bool
    {
        $configured = (array) config('terabox.twitter.allowed_hosts', []);
        $legacy = (array) config('terabox.platform_domains.twitter', []);
        $allowed = array_unique(array_filter(array_map(
            static fn (mixed $h): string => strtolower(trim((string) $h)),
            array_merge(self::DEFAULT_ALLOWED_HOSTS, $configured, $legacy)
        )));

        foreach ($allowed as $domain) {
            if ($domain === '' || str_contains($domain, 'twimg.com')) {
                continue;
            }
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Public deterministic token formula used by X's embedded tweet widget (`cdn.syndication.twimg.com`).
     */
    public function computeSyndicationToken(string $tweetId): string
    {
        $num = ((float) $tweetId / 1e15) * M_PI;
        $str = base_convert((string) (int) floor(abs($num)), 10, 36);
        $frac = abs($num) - floor(abs($num));
        $fracStr = '';
        for ($i = 0; $i < 10 && $frac > 0; $i++) {
            $frac *= 36;
            $digit = (int) floor($frac);
            $fracStr .= base_convert((string) $digit, 10, 36);
            $frac -= $digit;
        }
        $clean = ltrim(rtrim($str.$fracStr, '0'), '0');

        return $clean !== '' ? $clean : '1';
    }
}
