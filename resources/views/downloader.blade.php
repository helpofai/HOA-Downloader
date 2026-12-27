<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    @php
        $__brandSvc = app(\App\Services\SiteBrandingService::class);
        $__b = $__brandSvc->get();
        $__canonicalBase = ! empty($__b['seo_canonical_base']) ? $__b['seo_canonical_base'] : route('home');
        $__siteName = (string) ($__b['brand_name'] ?? config('app.name', 'HOA Downloader'));
        $__seoTitle = (string) ($__b['seo_title'] ?? "{$__siteName} — Multi-Platform Video Downloader & API");
        $__seoDesc = (string) ($__b['seo_meta_description'] ?? config('app.description'));
    @endphp
    <meta name="robots" content="{{ $__b['seo_robots'] ?? 'index, follow' }}">
    <meta name="description" content="{{ $__seoDesc }}">
    <meta name="keywords" content="{{ $__b['seo_meta_keywords'] ?? 'HOA Downloader, TeraBox video downloader, online video downloader' }}">
    <meta name="author" content="{{ $__b['seo_author'] ?? config('app.author') }}">
    <link rel="canonical" href="{{ $__canonicalBase }}">
    <meta property="og:type" content="{{ $__b['og_type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $__siteName }}">
    <meta property="og:title" content="{{ $__seoTitle }}">
    <meta property="og:description" content="{{ $__seoDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="{{ $__b['twitter_card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $__seoTitle }}">
    <meta name="twitter:description" content="{{ $__seoDesc }}">
    <title>{{ $__seoTitle }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    @php
        $ldJson = [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => config('app.name', 'HOA Downloader'),
            'url' => route('home'),
            'applicationCategory' => 'MultimediaApplication',
            'operatingSystem' => 'All',
            'description' => config('app.description'),
            'author' => [
                '@type' => 'Organization',
                'name' => config('app.author', 'Rajib Adhikary and the HelpOfAi team'),
                'url' => config('app.author_uri', 'https://helpofai.com'),
            ],
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($ldJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <style>
{!! view()->file(resource_path('views/downloader/downloader.styles-layout.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.styles-components.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
{!! view()->file(resource_path('views/downloader/downloader.hero.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.studio.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.download-modal.blade.php'), $__data)->render() !!}

<script src="/js/hoa-player.js"></script>
<script>
(() => {
{!! view()->file(resource_path('views/downloader/downloader.core-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.download-manager-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.player-resolver-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.columns-history-script.blade.php'), $__data)->render() !!}
})();
</script>
</body>
</html>
