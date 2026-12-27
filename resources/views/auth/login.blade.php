<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - {{ config('app.name') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), ['brandingIncludeOgImage' => false, 'brandingIncludeSchema' => false])->render() !!}
    <style>
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: radial-gradient(circle at top, #152042 0%, #0b1020 55%);
            color: #e6ecf8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .card {
            width: 100%; max-width: 420px; background: rgba(19, 26, 46, 0.95);
            border: 1px solid #263354; border-radius: 14px; padding: 26px;
            box-shadow: 0 12px 35px rgba(0,0,0,.35);
        }
        h1 { margin: 0 0 6px; font-size: 1.35rem; }
        p { margin: 0 0 18px; color: #93a4c8; font-size: 0.9rem; }
        label { display: block; font-size: 0.82rem; color: #93a4c8; margin-bottom: 6px; }
        input[type="email"], input[type="password"] {
            width: 100%; box-sizing: border-box; background: #0d1426; border: 1px solid #263354;
            color: #e6ecf8; border-radius: 10px; padding: 11px 13px; font-size: 0.95rem; margin-bottom: 14px;
        }
        input:focus { outline: none; border-color: #3b82f6; }
        .check { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-size: 0.86rem; color: #93a4c8; }
        button {
            width: 100%; background: #3b82f6; color: #fff; border: none; border-radius: 10px;
            padding: 11px 16px; font-size: 0.95rem; font-weight: 600; cursor: pointer;
        }
        button:hover { background: #2563eb; }
        .alert {
            padding: 10px 12px; border-radius: 9px; margin-bottom: 14px; font-size: 0.88rem;
            background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.4); color: #fecaca;
        }
        .links { display: flex; justify-content: space-between; margin-top: 14px; font-size: 0.85rem; }
        a { color: #93c5fd; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <h1>Sign In</h1>
    <p>Access your Developer Portal to create apps and manage API keys.</p>

    @if ($errors->any())
        <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('auth.login.submit') }}">
        @csrf
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <label class="check">
            <input type="checkbox" name="remember" value="1">
            <span>Keep me signed in</span>
        </label>

        <button type="submit">Sign In</button>
    </form>

    <div class="links">
        <a href="{{ route('auth.register') }}">Create an account</a>
        <a href="{{ route('home') }}">&larr; Downloader</a>
    </div>
</div>
</body>
</html>
