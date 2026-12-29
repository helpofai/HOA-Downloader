<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Twitter;

use App\Exceptions\TeraboxException;
use App\Services\YtDlp\YtDlpService;

/**
 * ============================================================================
 * HOA Downloader — X / Twitter Multi-Strategy Media Extractor
 * ============================================================================
 * Purpose:
 *   Extracts public X / Twitter videos & GIFs using:
 *     1. Optional self-hosted yt-dlp (`mode=always`)
 *     2. Public X syndication JSON (`cdn.syndication.twimg.com/tweet-result`)
 *     3. Status HTML / `og:video` / embedded `video.twimg.com` fallback
 *     4. Optional self-hosted yt-dlp fallback (`mode=fallback`)
 *
 * Related Files:
 *   - app/Services/Twitter/TwitterUrlParser.php
 *   - app/Services/Twitter/TwitterHttpClient.php
 *   - app/Services/Twitter/TwitterHtmlParser.php
 *   - app/Http/Controllers/Api/TwitterController.php
 * ============================================================================
 */
class TwitterMediaExtractor
{
    public function __construct(
        private ?TwitterUrlParser $parser = null,
        private ?TwitterHttpClient $httpClient = null,
        private ?TwitterHtmlParser $htmlParser = null,
    ) {
        $this->parser ??= new TwitterUrlParser;
        $this->httpClient ??= new TwitterHttpClient;
        $this->htmlParser ??= new TwitterHtmlParser;
    }

    /**
     * @return array<string, mixed>
     */
    public function extract(string $url): array
    {
        $parsed = $this->parser->parse($url);

        $ytDlp = app(YtDlpService::class);
        if ($ytDlp->getMode() === 'always' && $ytDlp->isAvailableFor('twitter')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'twitter');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        $extracted = $this->htmlParser->emptyPayload($parsed);
        $lastStatus = 0;

        // Strategy 1: Public X syndication JSON endpoint (fast, zero login, multi-bitrate MP4)
        if ((bool) config('terabox.twitter.enable_syndication', true) && ! empty($parsed['syndication_url'])) {
            $syn = $this->httpClient->safeFetch(
                (string) $parsed['syndication_url'],
                'application/json,text/plain,*/*',
                false,
                false,
                (string) ($parsed['tweet_id'] ?? $parsed['canonical_url']),
            );
            $lastStatus = $syn['status'];
            if ($syn['response'] !== null && $syn['response']->successful()) {
                $json = $syn['response']->json();
                if (is_array($json)) {
                    $synParsed = $this->htmlParser->parseSyndicationJson($json, $parsed);
                    if ($synParsed['video_qualities'] !== []) {
                        return $synParsed;
                    }
                    $extracted = $synParsed;
                }
            }
        }

        // Strategy 2: Fetch status HTML directly for og:video or embedded video.twimg.com MP4 links
        $page = $this->httpClient->safeFetch(
            $parsed['canonical_url'],
            'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            true,
            false,
            (string) ($parsed['tweet_id'] ?? $parsed['canonical_url']),
        );
        if ($page['status'] > 0) {
            $lastStatus = $page['status'];
        }
        $html = ($page['response'] !== null && $page['response']->successful())
            ? $page['response']->body()
            : '';
        if ($html !== '') {
            $htmlParsed = $this->htmlParser->parseHtmlPayload($html, $parsed);
            if ($htmlParsed['video_qualities'] !== []) {
                return $htmlParsed;
            }
            if ($extracted['title'] === 'X / Twitter Video' && $htmlParsed['title'] !== 'X / Twitter Video') {
                $extracted['title'] = $htmlParsed['title'];
            }
            $extracted['thumbnail'] ??= $htmlParsed['thumbnail'];
            $extracted['description'] ??= $htmlParsed['description'];
        }

        // Strategy 3: Optional self-hosted yt-dlp fallback
        if ($ytDlp->getMode() === 'fallback' && $ytDlp->isAvailableFor('twitter')) {
            $ydRes = $ytDlp->extract($parsed['canonical_url'], 'twitter');
            if (is_array($ydRes) && ($ydRes['video_qualities'] ?? []) !== []) {
                return $ydRes;
            }
        }

        if ($extracted['video_qualities'] === [] && $html === '' && $lastStatus === 404) {
            throw new TeraboxException('X / Twitter post was not found or may have been deleted (HTTP 404).', 404, null, 'not_found');
        }
        if ($extracted['video_qualities'] === [] && $html === '' && $lastStatus === 429) {
            throw new TeraboxException('X / Twitter temporarily rate-limited this server IP (HTTP 429). Configure a proxy or optional cookie in Admin.', 429, null, 'rate_limited');
        }
        if ($extracted['video_qualities'] === [] && $html === '' && $lastStatus >= 400) {
            throw new TeraboxException("Unable to fetch X / Twitter post (HTTP {$lastStatus}).", 502, null, 'upstream_unavailable');
        }

        if ($extracted['video_qualities'] === []) {
            $extracted['note'] = 'No public video was found on this X / Twitter post (it may be protected, age-restricted, deleted, or text/image only).';
        }

        return $extracted;
    }
}
