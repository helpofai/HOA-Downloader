<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Facebook;

use App\Exceptions\TeraboxException;

class FacebookUrlParser
{
    /**
     * @var list<string>
     */
    private const ALLOWED_HOSTS = [
        'facebook.com',
        'www.facebook.com',
        'm.facebook.com',
        'mbasic.facebook.com',
        'web.facebook.com',
        'fb.watch',
        'www.fb.watch',
        'fb.com',
        'www.fb.com',
    ];

    /**
     * Validate and normalize a Facebook Video, Reel, Watch, or fb.watch URL.
     *
     * @return array{
     *     original_url: string,
     *     canonical_url: string,
     *     mobile_url: string,
     *     mbasic_url: string,
     *     embed_url: string,
     *     type: string,
     *     id: ?string,
     *     host: string
     * }
     */
    public function parse(string $rawUrl): array
    {
        if (! config('terabox.facebook.enabled', true)) {
            throw new TeraboxException('Facebook Video & Reels Downloader is disabled by the administrator.', 503, null, 'facebook_disabled');
        }

        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            throw new TeraboxException('Please provide a Facebook video or reel URL.', 400, null, 'missing_parameter');
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            throw new TeraboxException('Invalid Facebook URL format.', 400, null, 'invalid_url');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new TeraboxException('Only HTTP and HTTPS Facebook links are supported.', 400, null, 'invalid_url');
        }

        $host = strtolower($parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Unsupported Facebook host: {$host}", 422, null, 'invalid_url');
        }

        $path = (string) ($parts['path'] ?? '/');
        parse_str((string) ($parts['query'] ?? ''), $query);

        $type = 'video';
        $id = null;

        if ($host === 'fb.watch' || $host === 'www.fb.watch') {
            $type = 'short_link';
            $id = trim($path, '/') ?: null;
        } elseif (preg_match('#^/reels?/([A-Za-z0-9._-]+)#i', $path, $m)) {
            $type = 'reel';
            $id = $m[1];
        } elseif (preg_match('#^/share/r/([A-Za-z0-9._-]+)#i', $path, $m)) {
            $type = 'reel';
            $id = $m[1];
        } elseif (preg_match('#^/share/v/([A-Za-z0-9._-]+)#i', $path, $m)) {
            $type = 'video';
            $id = $m[1];
        } elseif (preg_match('#/videos/(?:[^/]+/)?(\d+)#i', $path, $m)) {
            $type = 'video';
            $id = $m[1];
        } elseif (! empty($query['v']) && is_string($query['v'])) {
            $type = 'video';
            $id = trim($query['v']);
        } elseif (preg_match('#^/share/([A-Za-z0-9._-]+)#i', $path, $m)) {
            $type = 'share';
            $id = $m[1];
        }

        if ($type === 'reel' && ! config('terabox.facebook.enable_reels', true)) {
            throw new TeraboxException('Facebook Reels downloading is currently disabled by the administrator.', 403, null, 'facebook_reels_disabled');
        }

        // Preserve desktop canonical URL while normalizing mobile subdomains for desktop strategy
        $desktopHost = in_array($host, ['m.facebook.com', 'mbasic.facebook.com', 'web.facebook.com'], true)
            ? 'www.facebook.com'
            : $host;

        $canonicalUrl = $this->rebuildUrl('https', $desktopHost, $path, $query);
        $mobileHost = ($host === 'fb.watch' || $host === 'www.fb.watch') ? $host : 'm.facebook.com';
        $mbasicHost = ($host === 'fb.watch' || $host === 'www.fb.watch') ? $host : 'mbasic.facebook.com';

        $mobileUrl = $this->rebuildUrl('https', $mobileHost, $path, $query);
        $mbasicUrl = $this->rebuildUrl('https', $mbasicHost, $path, $query);
        $embedUrl = 'https://www.facebook.com/plugins/video.php?'.http_build_query([
            'href' => $canonicalUrl,
            'show_text' => 'false',
        ]);

        return [
            'original_url' => $trimmed,
            'canonical_url' => $canonicalUrl,
            'mobile_url' => $mobileUrl,
            'mbasic_url' => $mbasicUrl,
            'embed_url' => $embedUrl,
            'type' => $type,
            'id' => $id,
            'host' => $host,
        ];
    }

    public function isAllowedHost(string $host): bool
    {
        $normalized = strtolower(trim($host));
        /** @var list<string> $configured */
        $configured = config('terabox.facebook.allowed_hosts', self::ALLOWED_HOSTS);
        $allowed = is_array($configured) && $configured !== [] ? array_map('strtolower', $configured) : self::ALLOWED_HOSTS;

        if (in_array($normalized, $allowed, true)) {
            return true;
        }

        foreach ($allowed as $domain) {
            if ($domain !== '' && ! str_starts_with($domain, 'www.') && str_ends_with($normalized, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string|int, mixed>  $query
     */
    private function rebuildUrl(string $scheme, string $host, string $path, array $query): string
    {
        $cleanPath = $path !== '' ? $path : '/';
        $qs = $query !== [] ? '?'.http_build_query($query) : '';

        return "{$scheme}://{$host}{$cleanPath}{$qs}";
    }
}
