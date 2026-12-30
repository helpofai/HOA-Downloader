{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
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
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), [
        'schemaContext' => [
            'page_url' => route('home'),
            'page_title' => $__seoTitle,
            'page_description' => $__seoDesc,
            'include_webapp' => true,
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
            ],
            'faqs' => [
                [
                    'q' => 'How do I download a video from a link?',
                    'a' => 'Copy a public link from TeraBox, YouTube, Facebook, Instagram, X (Twitter), xHamster, or XNXX, paste it in the box above, tap Resolve Link, pick your quality or MP3 audio, and tap Download.',
                ],
                [
                    'q' => 'Can I convert a video to MP3 audio?',
                    'a' => 'Yes. After resolving a video link, open the Audio & MP3 column to download native audio tracks or convert to MP3 (128 to 360 kbps), M4A, Opus, or WAV.',
                ],
                [
                    'q' => 'Does it work on Android, iPhone, and desktop?',
                    'a' => 'Yes. Every page is mobile-first and works in Chrome, Safari, Edge, and Firefox with background downloads, pause and resume, and live speed tracking.',
                ],
                [
                    'q' => 'Is there a free API or browser extension?',
                    'a' => 'Yes. Register a free account to open the Developer Portal and create API keys, or install the HOA browser extension for one-click downloads.',
                ],
                [
                    'q' => 'Can I pause and resume large downloads?',
                    'a' => 'Yes. The built-in Download Manager supports pause and resume on seekable files, keeps running when minimized, and saves very large files (over 500 MB) straight to disk.',
                ],
                [
                    'q' => 'Why did a link say private, blocked, or not found?',
                    'a' => 'Only public videos and share links can be fetched without a login. Deleted, private, region-locked, or captcha-protected links may require an optional session cookie or browser extension.',
                ],
                [
                    'q' => 'Are my links or passwords saved?',
                    'a' => 'You never enter your account password. Guest history stays lightweight and optional cookies sent to Admin are always masked in logs and dashboards.',
                ],
                [
                    'q' => 'Which video formats and qualities are supported?',
                    'a' => 'Depending on the source, you can save Original quality, 8K, 4K, 2K, 1080p HD, 720p, 480p, 360p MP4, HLS streams converted to MP4, and formats like MKV, WEBM, AVI, and MOV.',
                ],
            ],
        ],
    ])->render() !!}
    <style>
{!! view()->file(resource_path('views/downloader/downloader.styles-layout.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.styles-components.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.notifications-styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
{!! view()->file(resource_path('views/downloader/downloader.hero.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.studio.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.download-modal.blade.php'), $__data)->render() !!}

<script src="/js/hoa-player-abr.js?v=2.1.1"></script>
<script src="/js/hoa-player.js?v=2.1.1"></script>
<script>
(() => {
{!! view()->file(resource_path('views/downloader/downloader.core-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.download-manager-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.transcode-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.player-resolver-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.notifications-script.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/downloader/downloader.columns-history-script.blade.php'), $__data)->render() !!}
})();
</script>
</body>
</html>
