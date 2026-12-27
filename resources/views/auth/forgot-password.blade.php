{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - {{ config('app.name') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: radial-gradient(circle at top, #152042 0%, #0b1020 55%);
            color: #e6ecf8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .card {
            width: 100%; max-width: 430px; background: rgba(19, 26, 46, 0.95);
            border: 1px solid #263354; border-radius: 14px; padding: 26px;
            box-shadow: 0 12px 35px rgba(0,0,0,.35);
        }
        .brand-wrap { display: flex; justify-content: center; margin: 0 0 18px; }
        h1 { margin: 0 0 6px; font-size: 1.35rem; }
        p { margin: 0 0 18px; color: #93a4c8; font-size: 0.9rem; line-height: 1.5; }
        label { display: block; font-size: 0.82rem; color: #93a4c8; margin-bottom: 6px; }
        input[type="email"] {
            width: 100%; box-sizing: border-box; background: #0d1426; border: 1px solid #263354;
            color: #e6ecf8; border-radius: 10px; padding: 11px 13px; font-size: 0.95rem; margin-bottom: 14px;
        }
        input:focus { outline: none; border-color: #3b82f6; }
        button {
            width: 100%; background: linear-gradient(135deg, #2563eb, #0ea5e9); color: #fff; border: none; border-radius: 10px;
            padding: 11px 16px; font-size: 0.95rem; font-weight: 600; cursor: pointer;
        }
        button:hover { filter: brightness(1.06); }
        .alert {
            padding: 10px 12px; border-radius: 9px; margin-bottom: 14px; font-size: 0.88rem; line-height: 1.45;
            background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.4); color: #fecaca;
        }
        .alert.ok { background: rgba(16,185,129,.12); border-color: rgba(16,185,129,.42); color: #a7f3d0; }
        .hint {
            margin-top: 14px; padding: 10px 12px; border-radius: 9px; font-size: 0.8rem; color: #93a4c8;
            background: rgba(15, 23, 42, 0.72); border: 1px solid rgba(148, 163, 184, 0.16); line-height: 1.45;
        }
        .links { display: flex; justify-content: space-between; margin-top: 14px; font-size: 0.85rem; }
        a { color: #93c5fd; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <a href="{{ route('home') }}" class="brand-wrap" aria-label="{{ config('app.name') }}">
        {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 48, 'maxWidth' => '240px'])->render() !!}
    </a>
    <h1>Forgot Password</h1>
    <p>Enter your account email address and we&rsquo;ll send you a secure link to reset your password. Links expire in 60 minutes.</p>

    @if (session('status'))
        <div class="alert ok">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com">

        <button type="submit">Send Reset Link</button>
    </form>

    <div class="hint">
        Don&rsquo;t see the email after 2 minutes? Check your spam/junk folder, or request a fresh link after 60 seconds.
    </div>

    <div class="links">
        <a href="{{ route('auth.login') }}">&larr; Back to Sign In</a>
        <a href="{{ route('auth.register') }}">Create an account</a>
    </div>
</div>
</body>
</html>
