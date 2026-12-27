{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#070b14">
    <meta name="color-scheme" content="dark">
    <title>My Account &amp; Developer Portal - {{ config('app.name', 'HOA Downloader') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
{!! view()->file(resource_path('views/portal/portal.styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
{!! view()->file(resource_path('views/portal/portal.layout.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/portal/portal.history-apps.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/portal/portal.profile-docs.blade.php'), $__data)->render() !!}
        </div>
    </div>
</div>

<script>
{!! view()->file(resource_path('views/portal/portal.scripts.blade.php'), $__data)->render() !!}
</script>
</body>
</html>

