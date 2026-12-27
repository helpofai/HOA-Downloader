{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    /**
     * Shared `<head>` branding, SEO & unified Schema.org `@graph` partial.
     *
     * Optional flags/context passed via `$__data`:
     *   - `$brandingIncludeOgImage` (bool, default true)
     *   - `$brandingIncludeSchema`  (bool, default true)
     *   - `$schemaContext`          (array passed to `SiteSchemaService::buildGraph()`)
     */
    $__brandSvc = app(\App\Services\SiteBrandingService::class);
    $__brand = $__brandSvc->get();
    $__favUrl = $__brandSvc->effectiveAssetUrl('favicon');
    $__favMime = $__brandSvc->effectiveAssetMime('favicon');
    $__appleUrl = $__brandSvc->effectiveAssetUrl('apple_touch_icon') ?? $__favUrl;
    $__ogImgUrl = $__brandSvc->assetUrl('og_image') ? $__brandSvc->assetAbsoluteUrl('og_image') : null;
    $__themeColor = (string) ($__brand['theme_color'] ?? '#070b14');
    $__includeOgImg = $brandingIncludeOgImage ?? true;
    $__includeSchema = $brandingIncludeSchema ?? true;
    $__gaId = trim((string) ($__brand['ga_measurement_id'] ?? ''));
    $__twHandle = trim((string) ($__brand['twitter_handle'] ?? ''));
@endphp
<meta name="theme-color" content="{{ $__themeColor }}">
@if ($__favUrl)
    <link rel="icon" href="{{ $__favUrl }}" type="{{ $__favMime }}">
    <link rel="shortcut icon" href="{{ $__favUrl }}">
@endif
@if ($__appleUrl)
    <link rel="apple-touch-icon" href="{{ $__appleUrl }}">
@endif
@if (! empty($__brand['pwa_enabled']))
    <link rel="manifest" href="{{ route('manifest') }}">
@endif
@if (! empty($__brand['verify_google']))
    <meta name="google-site-verification" content="{{ $__brand['verify_google'] }}">
@endif
@if (! empty($__brand['verify_bing']))
    <meta name="msvalidate.01" content="{{ $__brand['verify_bing'] }}">
@endif
@if (! empty($__brand['verify_yandex']))
    <meta name="yandex-verification" content="{{ $__brand['verify_yandex'] }}">
@endif
@if (! empty($__brand['verify_pinterest']))
    <meta name="p:domain_verify" content="{{ $__brand['verify_pinterest'] }}">
@endif
@if ($__includeOgImg && $__ogImgUrl)
    <meta property="og:image" content="{{ $__ogImgUrl }}">
    <meta name="twitter:image" content="{{ $__ogImgUrl }}">
@endif
@if ($__twHandle !== '')
    <meta name="twitter:site" content="{{ $__twHandle }}">
@endif
@if ($__includeSchema)
    @php
        $__schemaSvc = app(\App\Services\SiteSchemaService::class);
        $__graph = $__schemaSvc->buildGraph(is_array($schemaContext ?? null) ? $schemaContext : []);
    @endphp
    @if ($__graph !== null)
        <script type="application/ld+json">{!! $__schemaSvc->encode($__graph) !!}</script>
    @endif
@endif
@if ($__gaId !== '' && preg_match('/^G-[A-Z0-9]+$/i', $__gaId) === 1)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $__gaId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($__gaId));
    </script>
@endif
