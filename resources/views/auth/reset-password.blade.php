{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - {{ config('app.name') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: radial-gradient(circle at top, #152042 0%, #0b1020 55%);
            color: #e6ecf8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .card {
            width: 100%; max-width: 440px; background: rgba(19, 26, 46, 0.95);
            border: 1px solid #263354; border-radius: 14px; padding: 26px;
            box-shadow: 0 12px 35px rgba(0,0,0,.35);
        }
        .brand-wrap { display: flex; justify-content: center; margin: 0 0 18px; }
        h1 { margin: 0 0 6px; font-size: 1.35rem; }
        p { margin: 0 0 18px; color: #93a4c8; font-size: 0.9rem; line-height: 1.5; }
        label { display: block; font-size: 0.82rem; color: #93a4c8; margin-bottom: 6px; }
        .pw-wrap { position: relative; margin-bottom: 14px; }
        input {
            width: 100%; box-sizing: border-box; background: #0d1426; border: 1px solid #263354;
            color: #e6ecf8; border-radius: 10px; padding: 11px 13px; font-size: 0.95rem;
        }
        input[type="email"] { margin-bottom: 14px; }
        .pw-wrap input { padding-right: 60px; }
        input:focus { outline: none; border-color: #3b82f6; }
        .pw-toggle {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            background: rgba(30, 41, 59, 0.8); border: 1px solid #334155; color: #cbd5e1;
            border-radius: 7px; padding: 4px 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;
        }
        button[type="submit"] {
            width: 100%; background: linear-gradient(135deg, #059669, #10b981); color: #fff; border: none; border-radius: 10px;
            padding: 11px 16px; font-size: 0.95rem; font-weight: 600; cursor: pointer;
        }
        button[type="submit"]:hover { filter: brightness(1.06); }
        .alert {
            padding: 10px 12px; border-radius: 9px; margin-bottom: 14px; font-size: 0.88rem; line-height: 1.45;
            background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.4); color: #fecaca;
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
    <h1>Reset Password</h1>
    <p>Choose a strong new password (at least 8 characters with letters and numbers).</p>

    @if ($errors->any())
        <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autofocus placeholder="you@example.com">

        <label for="password">New Password</label>
        <div class="pw-wrap">
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw-toggle" data-pw-target="password">Show</button>
        </div>

        <label for="password_confirmation">Confirm New Password</label>
        <div class="pw-wrap">
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw-toggle" data-pw-target="password_confirmation">Show</button>
        </div>

        <button type="submit">Update Password</button>
    </form>

    <div class="links">
        <a href="{{ route('auth.login') }}">&larr; Back to Sign In</a>
        <a href="{{ route('password.request') }}">Request new link</a>
    </div>
</div>
<script>
document.querySelectorAll('.pw-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.pwTarget);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
    });
});
</script>
</body>
</html>
