@php
    /**
     * Shared `<head>` branding & SEO injection partial.
     *
     * Outputs uploaded favicon / Apple touch icon (falling back to the built-in
     * animated SVG favicon), dynamic theme-color, optional PWA manifest link,
     * Search Console verification meta tags, optional GA4 snippet, OG/Twitter
     * image & handle, and Organization JSON-LD.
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
    $__socials = $__brandSvc->socialUrls();
    $__orgLogo = $__brandSvc->assetAbsoluteUrl('logo') ?? $__brandSvc->assetAbsoluteUrl('favicon');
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
@if ($__includeSchema && ! empty($__brand['organization_jsonld']))
    @php
        $__orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => (string) ($__brand['brand_name'] ?? config('app.name', 'HOA Downloader')),
            'url' => ! empty($__brand['seo_canonical_base']) ? $__brand['seo_canonical_base'] : url('/'),
        ];
        if ($__orgLogo) {
            $__orgSchema['logo'] = $__orgLogo;
        }
        if ($__socials !== []) {
            $__orgSchema['sameAs'] = $__socials;
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($__orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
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
