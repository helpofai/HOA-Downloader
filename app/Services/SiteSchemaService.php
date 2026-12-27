<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

/**
 * ============================================================================
 * HOA Downloader — Advanced Schema.org JSON-LD `@graph` Generator
 * ============================================================================
 * Purpose:
 *   Produces a single, unified, Google Rich-Results-compliant JSON-LD `@graph`
 *   with stable cross-linked `@id` references instead of disconnected snippets:
 *     - Organization (`#organization`) + ImageObject logo + ContactPoint + sameAs
 *     - WebSite (`#website`) + SearchAction
 *     - WebApplication (`#webapp`) + Free Offer + featureList
 *     - WebPage (`#webpage`) linked to WebSite, Organization & BreadcrumbList
 *     - BreadcrumbList (`#breadcrumb`) for inner pages
 *     - FAQPage (`#faq`) for Welcome / FAQ pages
 *
 * Security / Key Invariants:
 *   - All text values come from validated branding/page settings.
 *   - Zero DB migrations (reuses `SiteBrandingService` & `SitePagesService`).
 *   - Encoded with `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG`
 *     so user text can never break out of `<script type="application/ld+json">`.
 * ============================================================================
 */
class SiteSchemaService
{
    public function __construct(
        private readonly SiteBrandingService $branding,
        private readonly SitePagesService $pages,
    ) {}

    /**
     * Build a complete Schema.org `@graph` payload for the current page.
     *
     * @param  array{
     *     page_url?: string,
     *     page_title?: string,
     *     page_description?: string,
     *     include_webapp?: bool,
     *     breadcrumbs?: list<array{name: string, url: string}>,
     *     faqs?: list<array{q: string, a: string}>,
     *     date_modified?: string|null
     * }  $ctx
     * @return array<string, mixed>|null
     */
    public function buildGraph(array $ctx = []): ?array
    {
        $b = $this->branding->get();
        $siteCfg = $this->pages->getConfig();
        $baseUrl = rtrim((string) (! empty($b['seo_canonical_base']) ? $b['seo_canonical_base'] : url('/')), '/');
        $siteName = (string) ($b['brand_name'] ?? config('app.name', 'HOA Downloader'));
        $shortName = trim((string) ($b['brand_short_name'] ?? ''));
        $description = (string) ($ctx['page_description'] ?? $b['seo_meta_description'] ?? $b['brand_tagline'] ?? '');
        $pageUrl = (string) ($ctx['page_url'] ?? url()->current());
        $pageTitle = (string) ($ctx['page_title'] ?? $b['seo_title'] ?? $siteName);
        $lang = str_replace('_', '-', app()->getLocale() ?: 'en');

        $orgId = $baseUrl.'/#organization';
        $webSiteId = $baseUrl.'/#website';
        $webAppId = $baseUrl.'/#webapp';
        $webPageId = $pageUrl.'#webpage';
        $breadcrumbId = $pageUrl.'#breadcrumb';
        $faqId = $pageUrl.'#faq';

        $graph = [];

        // 1. Organization
        $hasOrg = ! empty($b['organization_jsonld']);
        if ($hasOrg) {
            $org = [
                '@type' => 'Organization',
                '@id' => $orgId,
                'name' => $siteName,
                'url' => $baseUrl,
            ];
            if ($shortName !== '' && $shortName !== $siteName) {
                $org['alternateName'] = $shortName;
            }
            if (! empty($b['brand_tagline'])) {
                $org['description'] = (string) $b['brand_tagline'];
            }
            $logoUrl = $this->branding->assetAbsoluteUrl('logo') ?? $this->branding->assetAbsoluteUrl('favicon');
            if ($logoUrl !== null) {
                $logoMeta = $this->branding->assetMeta('logo');
                $logoObj = [
                    '@type' => 'ImageObject',
                    '@id' => $baseUrl.'/#logo',
                    'url' => $logoUrl,
                    'contentUrl' => $logoUrl,
                    'caption' => $siteName,
                ];
                if (! empty($logoMeta['width']) && ! empty($logoMeta['height'])) {
                    $logoObj['width'] = (int) $logoMeta['width'];
                    $logoObj['height'] = (int) $logoMeta['height'];
                }
                $org['logo'] = $logoObj;
                $org['image'] = ['@id' => $baseUrl.'/#logo'];
            }
            $contactEmail = trim((string) ($siteCfg['contact_email'] ?? ''));
            if ($contactEmail !== '' && str_contains($contactEmail, '@')) {
                $org['contactPoint'] = [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'email' => $contactEmail,
                    'availableLanguage' => ['English'],
                ];
            }
            $socials = $this->branding->socialUrls();
            if ($socials !== []) {
                $org['sameAs'] = $socials;
            }
            $authorName = trim((string) ($b['seo_author'] ?? config('app.author', '')));
            $authorUri = trim((string) config('app.author_uri', ''));
            if ($authorName !== '') {
                $creator = [
                    '@type' => 'Organization',
                    'name' => $authorName,
                ];
                if ($authorUri !== '') {
                    $creator['url'] = $authorUri;
                }
                $org['founder'] = $creator;
            }
            $graph[] = $org;
        }

        // 2. WebSite + SearchAction
        $hasWebSite = ! empty($b['schema_website']);
        if ($hasWebSite) {
            $ws = [
                '@type' => 'WebSite',
                '@id' => $webSiteId,
                'url' => $baseUrl,
                'name' => $siteName,
                'description' => (string) ($b['seo_meta_description'] ?? ''),
                'inLanguage' => $lang,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => $baseUrl.'/?url={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ];
            if ($shortName !== '' && $shortName !== $siteName) {
                $ws['alternateName'] = $shortName;
            }
            if ($hasOrg) {
                $ws['publisher'] = ['@id' => $orgId];
            }
            $graph[] = $ws;
        }

        // 3. BreadcrumbList (inner pages)
        $crumbs = $ctx['breadcrumbs'] ?? [];
        $hasBreadcrumbs = ! empty($b['schema_breadcrumbs']) && is_array($crumbs) && count($crumbs) >= 2;
        if ($hasBreadcrumbs) {
            $items = [];
            foreach (array_values($crumbs) as $idx => $crumb) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'name' => (string) ($crumb['name'] ?? ''),
                    'item' => (string) ($crumb['url'] ?? $pageUrl),
                ];
            }
            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $breadcrumbId,
                'itemListElement' => $items,
            ];
        }

        // 4. WebPage
        $webPage = [
            '@type' => 'WebPage',
            '@id' => $webPageId,
            'url' => $pageUrl,
            'name' => $pageTitle,
            'description' => $description,
            'inLanguage' => $lang,
        ];
        if ($hasWebSite) {
            $webPage['isPartOf'] = ['@id' => $webSiteId];
        }
        if ($hasOrg) {
            $webPage['about'] = ['@id' => $orgId];
        }
        if ($hasBreadcrumbs) {
            $webPage['breadcrumb'] = ['@id' => $breadcrumbId];
        }
        if (! empty($ctx['date_modified'])) {
            $webPage['dateModified'] = (string) $ctx['date_modified'];
        }
        $ogImg = $this->branding->assetUrl('og_image') ? $this->branding->assetAbsoluteUrl('og_image') : null;
        if ($ogImg !== null) {
            $webPage['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $ogImg];
        }
        $graph[] = $webPage;

        // 5. WebApplication (Home / Welcome / Downloader pages)
        if (! empty($b['schema_webapp']) && ! empty($ctx['include_webapp'])) {
            $app = [
                '@type' => 'WebApplication',
                '@id' => $webAppId,
                'name' => $siteName,
                'url' => $baseUrl,
                'description' => (string) ($b['seo_meta_description'] ?? $description),
                'applicationCategory' => 'MultimediaApplication',
                'operatingSystem' => 'All',
                'browserRequirements' => 'Requires JavaScript. Modern HTML5 browser.',
                'inLanguage' => $lang,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
                'featureList' => [
                    'Multi-platform video & audio downloader',
                    'HD & 4K MP4 streaming and download',
                    'MP3 & M4A audio extraction',
                    'Adaptive HLS playback with Pro Player',
                    'Pause & resume Download Manager',
                    'Developer REST API & browser extension',
                ],
            ];
            if ($ogImg !== null) {
                $app['image'] = $ogImg;
                $app['screenshot'] = $ogImg;
            }
            if ($hasOrg) {
                $app['publisher'] = ['@id' => $orgId];
                $app['author'] = ['@id' => $orgId];
            }
            $graph[] = $app;
        }

        // 6. FAQPage (Welcome / FAQ page)
        $faqs = $ctx['faqs'] ?? [];
        if (! empty($b['schema_faq']) && is_array($faqs) && $faqs !== []) {
            $entities = [];
            foreach ($faqs as $faq) {
                $q = trim((string) ($faq['q'] ?? ''));
                $a = trim((string) ($faq['a'] ?? ''));
                if ($q === '' || $a === '') {
                    continue;
                }
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $a,
                    ],
                ];
            }
            if ($entities !== []) {
                $graph[] = [
                    '@type' => 'FAQPage',
                    '@id' => $faqId,
                    'mainEntity' => $entities,
                ];
            }
        }

        if ($graph === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * Encode schema safely for embedding inside `<script type="application/ld+json">`.
     *
     * @param  array<string, mixed>  $schema
     */
    public function encode(array $schema, bool $pretty = false): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
        if ($pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }

        return (string) json_encode($schema, $flags);
    }
}
