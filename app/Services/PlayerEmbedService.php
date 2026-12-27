<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PlayerEmbedService
{
    private const CACHE_PREFIX = 'terabox:player:tok:';

    /**
     * Mint a signed, embeddable player token and return embed URL + iframe HTML for API developers.
     *
     * @param  list<array<string, mixed>>  $qualities
     * @return array{embed_url: string, iframe_html: string}|null
     */
    public function mintFromMediaQualities(
        string $title,
        array $qualities,
        ?string $platformLabel = null,
        ?string $poster = null,
    ): ?array {
        $playable = [];
        foreach ($qualities as $q) {
            $streamUrl = $q['hls_url'] ?? $q['stream_url'] ?? null;
            if (! is_string($streamUrl) || trim($streamUrl) === '') {
                continue;
            }
            $playable[] = [
                'quality' => (string) ($q['quality'] ?? 'original'),
                'label' => (string) ($q['label'] ?? strtoupper((string) ($q['quality'] ?? 'HD'))),
                'format' => (string) ($q['format'] ?? 'mp4'),
                'source_type' => (string) ($q['source_type'] ?? 'direct_url'),
                'stream_url' => (string) ($q['stream_url'] ?? $streamUrl),
                'hls_url' => isset($q['hls_url']) ? (string) $q['hls_url'] : null,
                'download_url' => isset($q['download_url']) ? (string) $q['download_url'] : null,
            ];
        }

        if ($playable === []) {
            return null;
        }

        $id = Str::random(24);
        Cache::put(self::CACHE_PREFIX.$id, [
            'title' => $title,
            'platform' => $platformLabel ?? 'Video',
            'poster' => $poster,
            'qualities' => $playable,
        ], 3600);

        $sig = hash_hmac('sha256', $id, (string) config('app.key'));
        $embedUrl = url('/player').'?token='.urlencode("{$id}.{$sig}");
        $escapedUrl = htmlspecialchars($embedUrl, ENT_QUOTES, 'UTF-8');

        return [
            'embed_url' => $embedUrl,
            'iframe_html' => "<iframe src=\"{$escapedUrl}\" width=\"100%\" height=\"420\" frameborder=\"0\" allowfullscreen allow=\"autoplay; fullscreen; picture-in-picture\"></iframe>",
        ];
    }

    /**
     * Validate and resolve a signed player token back into its playback configuration.
     *
     * @return array{title: string, platform: string, poster: ?string, qualities: list<array<string, mixed>>}|null
     */
    public function resolveToken(string $token): ?array
    {
        if (! str_contains($token, '.')) {
            return null;
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $payload = Cache::get(self::CACHE_PREFIX.$id);

        return is_array($payload) && ! empty($payload['qualities']) ? $payload : null;
    }
}
