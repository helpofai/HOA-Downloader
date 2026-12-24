<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#070b14">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="index, follow">
    <meta name="description" content="{{ config('app.description') }}">
    <meta name="keywords" content="HOA Downloader, TeraBox video downloader, online video downloader, save video MP4, download MP3 audio, HelpOfAi">
    <meta name="author" content="{{ config('app.author') }}">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'HOA Downloader') }}">
    <meta property="og:title" content="{{ config('app.name', 'HOA Downloader') }} &mdash; Fast Online Video &amp; File Downloader">
    <meta property="og:description" content="{{ config('app.description') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <title>{{ config('app.name', 'HOA Downloader') }} &mdash; Multi-Platform Video Downloader &amp; API</title>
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
