<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Xnxx;

use App\Exceptions\TeraboxException;

/**
 * ============================================================================
 * HOA Downloader — XNXX Multi-Domain URL Parser & SSRF Guard
 * ============================================================================
 * Purpose:
 *   Validates, normalizes, and extracts video IDs/slugs from XNXX URLs across
 *   all configured primary & regional mirror domains, and builds failover
 *   mirror candidate URLs.
 *
 * Security / Key Invariants:
 *   - Blocks non-HTTP(S) schemes and non-allowlisted hosts against SSRF.
 *   - Honors admin-configured `terabox.xnxx.allowed_hosts` and `mirror_origins`
 *     plus safe official numbered mirrors (`xnxx\d*.*`).
 *
 * Related Files:
 *   - app/Services/Xnxx/XnxxHttpClient.php
 *   - app/Services/Xnxx/XnxxMediaExtractor.php
 *   - app/Http/Controllers/Admin/XnxxAdminController.php
 * ============================================================================
 */
class XnxxUrlParser
{
    /**
     * @var list<string>
     */
    public const DEFAULT_ALLOWED_HOSTS = [
        'xnxx.com',
        'www.xnxx.com',
        'm.xnxx.com',
        'xnxx2.com',
        'www.xnxx2.com',
        'xnxx3.com',
        'www.xnxx3.com',
        'xnxx.tv',
        'www.xnxx.tv',
        'xnxx.health',
        'xnxx.es',
        'xnxx.dev',
        'xnxx.gold',
        'xnxx.club',
        'xnxx.place',
    ];

    /**
     * @var list<string>
     */
    public const DEFAULT_MIRROR_ORIGINS = [
        'https://www.xnxx.com',
        'https://www.xnxx2.com',
        'https://www.xnxx3.com',
        'https://www.xnxx.tv',
    ];

    /**
     * Validate and normalize an XNXX video or embed URL (blocking SSRF).
     *
     * @return array{
     *     original_url: string,
     *     canonical_url: string,
     *     embed_url: ?string,
     *     mirror_urls: list<string>,
     *     type: string,
     *     id: ?string,
     *     slug: ?string,
     *     host: string,
     *     path: string
     * }
     */
    public function parse(string $rawUrl): array
    {
        if (! config('terabox.xnxx.enabled', true)) {
            throw new TeraboxException('XNXX Multi-Domain Downloader API is currently disabled by the administrator.', 503, null, 'xnxx_disabled');
        }

        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            throw new TeraboxException('Please provide an XNXX video URL.', 400, null, 'missing_parameter');
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            throw new TeraboxException('Invalid XNXX URL format.', 400, null, 'invalid_url');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new TeraboxException('Only HTTP and HTTPS XNXX links are supported.', 400, null, 'invalid_url');
        }

        $host = strtolower((string) $parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Unsupported XNXX host: {$host}. Add it in Admin → XNXX API → Allowed Domains if it is a valid mirror.", 422, null, 'invalid_url');
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }

        // Parse video ID & optional slug across /video-<id>/<slug>, /embedframe/<id>, /video<id>/<slug>
        $type = 'video';
        $id = null;
        $slug = null;

        $trimmedPath = rtrim($path, '/');
        if (preg_match('#^/embedframe/([A-Za-z0-9]+)$#i', $trimmedPath, $m)) {
            $type = 'embed';
            $id = $m[1];
        } elseif (preg_match('#^/video-([A-Za-z0-9]+)(?:/([^/?\#]+))?#i', $trimmedPath, $m)) {
            $type = 'video';
            $id = $m[1];
            $slug = isset($m[2]) && $m[2] !== '' ? $m[2] : null;
        } elseif (preg_match('#^/video(\d+)(?:/([^/?\#]+))?#i', $trimmedPath, $m)) {
            $type = 'video';
            $id = $m[1];
            $slug = isset($m[2]) && $m[2] !== '' ? $m[2] : null;
        }

        $query = ! empty($parts['query']) ? '?'.$parts['query'] : '';
        $canonicalUrl = "https://{$host}{$path}{$query}";
        $embedUrl = $id !== null ? "https://{$host}/embedframe/{$id}" : null;

        $mirrorOrigins = config('terabox.xnxx.mirror_origins', self::DEFAULT_MIRROR_ORIGINS);
        if (! is_array($mirrorOrigins)) {
            $mirrorOrigins = [];
        }

        $mirrorUrls = [];
        foreach ($mirrorOrigins as $origin) {
            if (! is_string($origin) || trim($origin) === '') {
                continue;
            }
            $cleanOrigin = rtrim(trim($origin), '/');
            if (! preg_match('#^https?://#i', $cleanOrigin)) {
                $cleanOrigin = 'https://'.$cleanOrigin;
            }
            $candidateHost = strtolower((string) (parse_url($cleanOrigin, PHP_URL_HOST) ?: ''));
            if ($candidateHost === '' || ! $this->isAllowedHost($candidateHost)) {
                continue;
            }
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
            'slug' => $slug,
            'host' => $host,
            'path' => $path,
        ];
    }

    /**
     * Check whether a hostname matches admin-configured allowed hosts or official XNXX mirrors.
     */
    public function isAllowedHost(string $host): bool
    {
        $host = strtolower(trim($host));
        if ($host === '') {
            return false;
        }

        $configured = config('terabox.xnxx.allowed_hosts', self::DEFAULT_ALLOWED_HOSTS);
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

        // Allow official numbered/regional XNXX mirror domains (e.g. xnxx2.com, www.xnxx.tv, xnxx.health)
        return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i', $host);
    }
}
