<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Instagram;

use App\Exceptions\TeraboxException;
use App\Services\YtDlp\YtDlpService;

/**
 * ============================================================================
 * HOA Downloader — Instagram Multi-Strategy Media Extractor
 * ============================================================================
 * Purpose:
 *   Extracts public Instagram Reels, Posts, IGTV, and Stories using:
 *     1. Optional self-hosted yt-dlp (`mode=always`)
 *     2. Direct HTML / embedded JSON (`video_versions`, `video_url`, `og:video`)
 *     3. `/embed/captioned/` fallback (works on many public reels even when
 *        main pages show a soft login gate)
 *     4. Optional self-hosted yt-dlp fallback (`mode=fallback`)
 *
 * Related Files:
 *   - app/Services/Instagram/InstagramUrlParser.php
 *   - app/Services/Instagram/InstagramHttpClient.php
 *   - app/Services/Instagram/InstagramHtmlParser.php
 *   - app/Http/Controllers/Api/InstagramController.php
 * ============================================================================
 */
class InstagramMediaExtractor
{
    public function __construct(
        private ?InstagramUrlParser $parser = null,
        private ?InstagramHttpClient $httpClient = null,
        private ?InstagramHtmlParser $htmlParser = null,
    ) {
        $this->parser ??= new InstagramUrlParser;
        $this->httpClient ??= new InstagramHttpClient;
        $this->htmlParser ??= new InstagramHtmlParser;
    }

    /**
     * @return array<string, mixed>
     */
    public function extract(string $url): array
    {
        $parsed = $this->parser->parse($url);

        $ytDlp = app(YtDlpService::class);
        if ($ytDlp->getMode() === 'always' && $ytDlp->isAvailableFor('instagram')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'instagram');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        $strategy = 'instagram_html_json';
        $primary = $this->httpClient->safeFetchPage($parsed['canonical_url']);
        $lastStatus = $primary['status'];
        $html = ($primary['response'] !== null && $primary['response']->successful())
            ? $primary['response']->body()
            : '';

        $extracted = $html !== ''
            ? $this->htmlParser->parseHtmlPayload($html, $parsed)
            : $this->htmlParser->emptyPayload($parsed);

        // Strategy 2: Captioned embed page fallback (often exposes <video src> without full login)
        if ($extracted['video_qualities'] === [] && (bool) config('terabox.instagram.enable_embed_fallback', true) && $parsed['embed_url'] !== $parsed['canonical_url']) {
            $embed = $this->httpClient->safeFetchPage($parsed['embed_url'], 'https://www.instagram.com/');
            if ($embed['response'] !== null && $embed['response']->successful()) {
                $embedParsed = $this->htmlParser->parseHtmlPayload($embed['response']->body(), $parsed);
                if ($embedParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $embedParsed);
                    $strategy = 'instagram_embed_captioned';
                }
            }
        }

        // Strategy 2b: Lightweight /p/{shortcode}/embed/ fallback (different Instagram edge/cache path when /reel/ hits 429)
        if ($extracted['video_qualities'] === []
            && (bool) config('terabox.instagram.enable_embed_fallback', true)
            && ($parsed['type'] ?? '') !== 'story'
            && ! empty($parsed['shortcode'])
        ) {
            $postEmbedUrl = "https://www.instagram.com/p/{$parsed['shortcode']}/embed/";
            if ($postEmbedUrl !== $parsed['embed_url']) {
                $postEmbed = $this->httpClient->safeFetchPage($postEmbedUrl, 'https://www.instagram.com/');
                if ($postEmbed['response'] !== null && $postEmbed['response']->successful()) {
                    $postEmbedParsed = $this->htmlParser->parseHtmlPayload($postEmbed['response']->body(), $parsed);
                    if ($postEmbedParsed['video_qualities'] !== []) {
                        $extracted = $this->htmlParser->mergePayloads($extracted, $postEmbedParsed);
                        $strategy = 'instagram_post_embed';
                    }
                }
            }
        }

        // Strategy 3: Direct fallback if a relay returned a soft login page or non-200
        if ($extracted['video_qualities'] === [] && ! empty($primary['via_relay'])) {
            $direct = $this->httpClient->safeFetchPage($parsed['canonical_url'], 'https://www.instagram.com/', true);
            if ($direct['response'] !== null && $direct['response']->successful()) {
                $directParsed = $this->htmlParser->parseHtmlPayload($direct['response']->body(), $parsed);
                if ($directParsed['video_qualities'] !== []) {
                    $extracted = $this->htmlParser->mergePayloads($extracted, $directParsed);
                    $strategy = 'instagram_direct_fallback';
                }
            }
        }

        // Strategy 4: Optional self-hosted yt-dlp fallback
        if ($extracted['video_qualities'] === [] && $ytDlp->getMode() === 'fallback' && $ytDlp->isAvailableFor('instagram')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'instagram');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        if ($html === '' && $extracted['video_qualities'] === [] && $lastStatus > 0) {
            if ($lastStatus === 404) {
                throw new TeraboxException('Instagram post or reel was not found (HTTP 404).', 404, null, 'not_found');
            }
            if ($lastStatus === 429) {
                throw new TeraboxException('Instagram temporarily rate-limited this server IP (HTTP 429). Configure a proxy or optional Instagram cookie in Admin.', 429, null, 'rate_limited');
            }
            throw new TeraboxException("Unable to fetch Instagram page (HTTP {$lastStatus}).", 502, null, 'upstream_unavailable');
        }

        $extracted['strategy'] = $strategy;
        if ($extracted['video_qualities'] === [] && $html !== '' && $this->htmlParser->looksLikeLoginWall($html)) {
            $extracted['note'] = 'Instagram returned a login wall for this reel/post. Add an optional secondary Instagram cookie in /admin#instagram or enable Proxy Pool / yt-dlp.';
        }

        return $extracted;
    }
}
