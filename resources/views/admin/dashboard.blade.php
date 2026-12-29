{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Center - {{ config('app.name') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
{!! view()->file(resource_path('views/admin/dashboard.styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
{!! view()->file(resource_path('views/admin/dashboard.layout.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.overview-cookies.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.runtime-domains.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.facebook.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.instagram.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.twitter.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.xhamster-tester.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.xnxx.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.youtube.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.proxies.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.ytdlp.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.users-apps-keys.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.pages.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.branding.blade.php'), $__data)->render() !!}
{!! view()->file(resource_path('views/admin/dashboard.updater-logs.blade.php'), $__data)->render() !!}
        </div>
    </div>
</div>

<script>
{!! view()->file(resource_path('views/admin/dashboard.scripts.blade.php'), $__data)->render() !!}
</script>
</body>
</html>

