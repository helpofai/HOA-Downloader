<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xhamster;

use App\Exceptions\TeraboxException;

class XhamsterUrlParser
{
    /**
     * @var list<string>
     */
    private const DEFAULT_ALLOWED_HOSTS = [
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
    ];

    /**
     * Validate and normalize an xHamster video, moment, or embed URL (blocking SSRF).
     *
     * @return array{
     *     original_url: string,
     *     canonical_url: string,
     *     embed_url: ?string,
     *     mirror_urls: list<string>,
     *     type: string,
     *     id: ?string,
     *     host: string,
     *     path: string
     * }
     */
    public function parse(string $rawUrl): array
    {
        if (! config('terabox.xhamster.enabled', true)) {
            throw new TeraboxException('xHamster Hybrid Downloader API is currently disabled by the administrator.', 503, null, 'xhamster_disabled');
        }

        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            throw new TeraboxException('Please provide an xHamster video URL.', 400, null, 'missing_parameter');
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            throw new TeraboxException('Invalid xHamster URL format.', 400, null, 'invalid_url');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new TeraboxException('Only HTTP and HTTPS xHamster links are supported.', 400, null, 'invalid_url');
        }

        $host = strtolower($parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Unsupported xHamster host: {$host}", 422, null, 'invalid_url');
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }

        $type = 'video';
        $id = null;

        if (preg_match('#^/embed/([A-Za-z0-9_-]+)#i', $path, $m)) {
            $type = 'embed';
            $id = $m[1];
        } elseif (preg_match('#^/moments/(?:[^/]*?-)?([A-Za-z0-9]+)$#i', rtrim($path, '/'), $m)) {
            $type = 'moment';
            $id = $m[1];
        } elseif (preg_match('#^/videos/(?:[^/]*?-)?(xh[A-Za-z0-9]+|\d+)$#i', rtrim($path, '/'), $m)) {
            $type = 'video';
            $id = $m[1];
        } elseif (preg_match('#(?:xh\.video)/([A-Za-z0-9]+)#i', $host.$path, $m)) {
            $type = 'short_link';
            $id = $m[1];
        }

        $query = ! empty($parts['query']) ? '?'.$parts['query'] : '';
        $canonicalUrl = "https://{$host}{$path}{$query}";
        $embedUrl = $id !== null ? "https://{$host}/embed/{$id}" : null;

        $mirrorOrigins = config('terabox.xhamster.mirror_origins', [
            'https://xhamster.com',
            'https://xhamster19.com',
            'https://m.xhamster.com',
        ]);
        if (! is_array($mirrorOrigins)) {
            $mirrorOrigins = [];
        }

        $mirrorUrls = [];
        foreach ($mirrorOrigins as $origin) {
            if (! is_string($origin) || trim($origin) === '') {
                continue;
            }
            $cleanOrigin = rtrim(trim($origin), '/');
            $candidate = $cleanOrigin.$path.$query;
            if ($candidate !== $canonicalUrl && ! in_array($candidate, $mirrorUrls, true)) {
                $mirrorUrls[] = $candidate;
            }
        }

        return [
            'original_url' => $trimmed,
            'canonical_url' => $canonicalUrl,
            'embed_url' => $embedUrl,
            'mirror_urls' => $mirrorUrls,
            'type' => $type,
            'id' => $id,
            'host' => $host,
            'path' => $path,
        ];
    }

    public function isAllowedHost(string $host): bool
    {
        $configured = config('terabox.xhamster.allowed_hosts', self::DEFAULT_ALLOWED_HOSTS);
        if (! is_array($configured) || $configured === []) {
            $configured = self::DEFAULT_ALLOWED_HOSTS;
        }

        foreach ($configured as $allowed) {
            $allowed = strtolower(trim((string) $allowed));
            if ($allowed === '') {
                continue;
            }
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        // Allow official numbered mirror domains such as xhamster19.com, xhamster21.com, *.xhamster42.com
        return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host);
    }
}
