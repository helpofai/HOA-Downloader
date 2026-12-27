<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YouTube;

use App\Exceptions\TeraboxException;

class YouTubeUrlParser
{
    /**
     * Validate and normalize a YouTube Watch, Shorts, Live, Embed, Music, or youtu.be URL (or bare 11-char ID).
     *
     * @return array{id: string, type: string, canonical_url: string, embed_url: string, oembed_url: string}
     */
    public function parse(string $input): array
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            throw new TeraboxException('Please provide a YouTube video or Shorts URL.', 400, null, 'missing_parameter');
        }

        // Bare 11-character YouTube video ID
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $trimmed) === 1) {
            return $this->buildResult($trimmed, 'video');
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host'])) {
            throw new TeraboxException('Invalid YouTube URL format.', 400, null, 'invalid_parameter');
        }

        $host = strtolower((string) $parts['host']);
        if (! $this->isAllowedHost($host)) {
            throw new TeraboxException("Unsupported YouTube domain: {$host}", 400, null, 'unsupported_host');
        }

        $path = (string) ($parts['path'] ?? '');
        $query = [];
        if (! empty($parts['query'])) {
            parse_str((string) $parts['query'], $query);
        }

        $type = str_starts_with($host, 'music.') ? 'music' : 'video';
        $videoId = null;

        if ($host === 'youtu.be' || str_ends_with($host, '.youtu.be')) {
            if (preg_match('#^/([A-Za-z0-9_-]{11})#', $path, $m)) {
                $videoId = $m[1];
            }
        } elseif (! empty($query['v']) && is_string($query['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $query['v'])) {
            $videoId = $query['v'];
        } elseif (preg_match('#/(shorts|live|embed|v)/([A-Za-z0-9_-]{11})#i', $path, $m)) {
            $segment = strtolower($m[1]);
            $videoId = $m[2];
            if ($segment === 'shorts') {
                $type = 'short';
            } elseif ($segment === 'live') {
                $type = 'live';
            }
        }

        if ($videoId === null) {
            throw new TeraboxException('Could not extract a valid 11-character YouTube video ID from the URL.', 400, null, 'invalid_parameter');
        }

        if ($type === 'short' && ! config('terabox.youtube.enable_shorts', true)) {
            throw new TeraboxException('YouTube Shorts downloads are currently disabled by the administrator.', 403, null, 'youtube_shorts_disabled');
        }

        return $this->buildResult($videoId, $type);
    }

    public function isAllowedHost(string $host): bool
    {
        $configured = (array) config('terabox.youtube.allowed_hosts', [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
            'youtu.be',
            'youtube-nocookie.com',
        ]);
        $extra = (array) config('terabox.platform_domains.youtube', []);
        $hosts = array_unique(array_merge($configured, $extra, ['youtube.com', 'youtu.be', 'music.youtube.com']));

        foreach ($hosts as $allowed) {
            $domain = strtolower(trim((string) $allowed));
            if ($domain !== '' && ($host === $domain || str_ends_with($host, '.'.$domain))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: string, type: string, canonical_url: string, embed_url: string, oembed_url: string}
     */
    private function buildResult(string $videoId, string $type): array
    {
        $canonical = $type === 'short'
            ? "https://www.youtube.com/shorts/{$videoId}"
            : "https://www.youtube.com/watch?v={$videoId}";

        return [
            'id' => $videoId,
            'type' => $type,
            'canonical_url' => $canonical,
            'embed_url' => "https://www.youtube.com/embed/{$videoId}",
            'oembed_url' => 'https://www.youtube.com/oembed?format=json&url='.rawurlencode("https://www.youtube.com/watch?v={$videoId}"),
        ];
    }
}
