{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Status - {{ config('app.name') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: radial-gradient(circle at top, #152042 0%, #0b1020 55%);
            color: #e6ecf8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .card {
            width: 100%; max-width: 480px; background: rgba(19, 26, 46, 0.95);
            border: 1px solid #263354; border-radius: 14px; padding: 26px; text-align: center;
        }
        .pill {
            display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600;
            background: rgba(245,158,11,.15); color: #fcd34d; margin-bottom: 12px;
        }
        .pill.err { background: rgba(239,68,68,.15); color: #fca5a5; }
        p { color: #93a4c8; font-size: 0.92rem; line-height: 1.55; }
        .actions { display: flex; justify-content: center; gap: 10px; margin-top: 18px; }
        a, button {
            padding: 9px 16px; border-radius: 9px; font-size: 0.88rem; font-weight: 600; cursor: pointer;
            text-decoration: none; border: 1px solid #263354; background: #19233d; color: #e6ecf8;
        }
    </style>
</head>
<body>
<div class="card">
    <a href="{{ route('home') }}" style="display:flex;justify-content:center;margin:0 0 16px;" aria-label="{{ config('app.name') }}">
        {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 46, 'maxWidth' => '230px'])->render() !!}
    </a>
    <span class="pill {{ $user->isSuspended() ? 'err' : '' }}">
        {{ $user->isSuspended() ? 'Account Suspended' : 'Pending Admin Approval' }}
    </span>
    <h1 style="margin:0 0 8px; font-size:1.35rem;">Hello, {{ $user->name }}</h1>
    <p>
        @if ($user->isSuspended())
            Your account (<strong>{{ $user->email }}</strong>) has been suspended by an administrator.
        @else
            Your account (<strong>{{ $user->email }}</strong>) is waiting for administrator approval.
            Once approved, you can log in to the Developer Portal, create apps, and generate API keys.
        @endif
    </p>
    <div class="actions">
        <a href="{{ route('home') }}">Back to Downloader</a>
        <form method="POST" action="{{ route('auth.logout') }}">
            @csrf
            <button type="submit">Log Out</button>
        </form>
    </div>
</div>
</body>
</html>
