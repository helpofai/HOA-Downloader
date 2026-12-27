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
    <meta name="robots" content="index, follow">
    <title>Developer API Docs - {{ config('app.name', 'HOA Downloader') }}</title>
    <meta name="description" content="Complete REST API documentation, live API playground, beginner guide, and SDK examples in cURL, JavaScript, PHP, and Python for HOA Downloader.">
    <meta name="author" content="{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ route('docs') }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
{!! view()->file(resource_path('views/docs/api.styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
{!! view()->file(resource_path('views/docs/api.layout-intro.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/docs/api.endpoints.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/docs/api.examples-errors.blade.php'), $__data)->render() !!}
        </div>
    </div>
</div>

<script>
{!! view()->file(resource_path('views/docs/api.scripts.blade.php'), $__data)->render() !!}
</script>
</body>
</html>

