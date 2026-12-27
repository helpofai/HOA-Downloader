<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    @php
        $__brandSvc = app(\App\Services\SiteBrandingService::class);
        $__b = $__brandSvc->get();
        $__siteName = (string) ($__b['brand_name'] ?? config('app.name', 'HOA Downloader'));
        $__seoTitle = (string) ($__b['seo_title'] ?? "{$__siteName} — Free Online Video & Audio Downloader");
        $__seoDesc = (string) ($__b['seo_meta_description'] ?? 'Download videos, MP3 audio, and shared files from TeraBox, YouTube, Facebook, Instagram, TikTok, and X in HD or 4K.');
    @endphp
    <meta name="robots" content="{{ $__b['seo_robots'] ?? 'index, follow' }}">
    <title>{{ $__seoTitle }}</title>
    <meta name="description" content="{{ $__seoDesc }}">
    <meta name="keywords" content="{{ $__b['seo_meta_keywords'] ?? 'HOA Downloader, TeraBox video downloader, online video downloader' }}">
    <meta name="author" content="{{ $__b['seo_author'] ?? config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ ! empty($__b['seo_canonical_base']) ? $__b['seo_canonical_base'] : route('home') }}">

    {{-- Open Graph & Social Sharing --}}
    <meta property="og:type" content="{{ $__b['og_type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $__siteName }}">
    <meta property="og:title" content="{{ $__seoTitle }}">
    <meta property="og:description" content="{{ $__seoDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="{{ $__b['twitter_card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $__seoTitle }}">
    <meta name="twitter:description" content="{{ $__seoDesc }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}

    {{-- Structured Data for Search Engines --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => config('app.name', 'HOA Downloader'),
        'url' => route('home'),
        'applicationCategory' => 'MultimediaApplication',
        'operatingSystem' => 'All',
        'description' => 'Simple and fast online tool to watch and download videos, audio tracks, and shared files in HD, 4K, MP4, and MP3.',
        'author' => [
            '@type' => 'Organization',
            'name' => config('app.author', 'Rajib Adhikary and the HelpOfAi team'),
            'url' => config('app.author_uri', 'https://helpofai.com'),
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => [
            [
                '@type' => 'Question',
                'name' => 'How do I download a video using HOA Downloader?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Copy your video or share link, paste it into the box on the home page, tap Get Video, choose your quality or MP3 format, and tap Download.',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'Which websites are supported?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'You can save videos and files from TeraBox, YouTube, Facebook, Instagram, TikTok, and X (Twitter).',
                ],
            ],
            [
                '@type' => 'Question',
                'name' => 'Does it work on mobile phones?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Yes. HOA Downloader is built for Android, iPhone, tablets, and desktop browsers with fast loading and live download speed tracking.',
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    <style>
        :root {
            --bg: #070b14;
            --surface: #0e1628;
            --surface-2: #141f38;
            --surface-3: #1b2847;
            --border: rgba(148, 163, 184, 0.14);
            --border-strong: rgba(56, 189, 248, 0.36);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #2563eb;
            --accent-2: #0ea5e9;
            --ok: #10b981;
            --danger: #f87171;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background:
                radial-gradient(900px 460px at 14% -4%, rgba(37, 99, 235, 0.16), transparent 60%),
                radial-gradient(760px 420px at 88% 4%, rgba(16, 185, 129, 0.12), transparent 58%),
                var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100dvh;
        }
        a, button { touch-action: manipulation; }
        .wrap { max-width: 1100px; margin: 0 auto; padding: 14px 18px 56px; }

        /* Sticky Glassmorphic Navigation Bar */
        header.nav {
            position: sticky; top: 12px; z-index: 40;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            padding: 10px 14px; margin-bottom: 28px; border-radius: 16px;
            background: rgba(10, 16, 30, 0.8);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(148, 163, 184, 0.16);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.32);
        }
        .brand {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none; color: var(--text); flex-shrink: 0;
        }
        .logo {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981);
            display: inline-flex; align-items: center; justify-content: center;
            color: #fff; flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.38);
        }
        .brand-meta { display: flex; flex-direction: column; line-height: 1.12; }
        .brand-name { font-weight: 800; font-size: 0.98rem; letter-spacing: -0.01em; color: #f8fafc; }
        .brand-sub { font-size: 0.66rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 2px; }

        .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .nav-group { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
        .nav-link {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 7px 11px; border-radius: 9px; font-size: 0.84rem; font-weight: 600;
            color: #cbd5e1; text-decoration: none; border: 1px solid transparent;
            transition: background .14s, color .14s, border-color .14s;
        }
        .nav-link:hover { background: rgba(30, 41, 59, 0.68); color: #f8fafc; border-color: rgba(148, 163, 184, 0.16); }
        .nav-divider { width: 1px; height: 22px; background: rgba(148, 163, 184, 0.18); margin: 0 2px; }

        .user-pill {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 4px 12px 4px 5px; border-radius: 999px;
            background: rgba(20, 31, 56, 0.9); border: 1px solid var(--border-strong);
            font-size: 0.82rem; font-weight: 600; color: var(--text);
        }
        .user-avatar {
            width: 24px; height: 24px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.72rem; font-weight: 800; color: #fff;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            padding: 9px 15px; border-radius: 10px; font-size: 0.86rem; font-weight: 600;
            text-decoration: none; color: #fff;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            border: 1px solid rgba(56, 189, 248, 0.35); min-height: 40px; cursor: pointer;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.28);
            transition: transform .12s, box-shadow .14s, filter .14s, border-color .14s;
        }
        .btn:hover { transform: translateY(-1px); filter: brightness(1.06); box-shadow: 0 10px 24px rgba(37, 99, 235, 0.38); }
        .btn-sm { padding: 6px 12px; font-size: 0.81rem; min-height: 34px; border-radius: 9px; }
        .btn-outline {
            background: rgba(20, 31, 56, 0.72); border-color: rgba(148, 163, 184, 0.2);
            color: #e2e8f0; box-shadow: none;
        }
        .btn-outline:hover { background: rgba(30, 41, 59, 0.92); border-color: rgba(56, 189, 248, 0.42); color: #fff; box-shadow: none; }
        .btn-logout:hover { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.38); color: #fca5a5; }

        /* Hero Section */
        .hero {
            position: relative; overflow: hidden;
            background:
                radial-gradient(520px 240px at 88% 12%, rgba(14, 165, 233, 0.18), transparent 65%),
                radial-gradient(460px 260px at 10% 90%, rgba(16, 185, 129, 0.12), transparent 68%),
                linear-gradient(160deg, #101a32 0%, #0b1224 100%);
            border: 1px solid var(--border-strong);
            border-radius: 22px; padding: 38px 32px; margin-bottom: 30px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.36);
        }
        .badge {
            display: inline-flex; align-items: center; gap: 7px;
            font-size: 0.74rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase;
            color: #bae6fd; background: rgba(14, 165, 233, 0.14);
            border: 1px solid rgba(56, 189, 248, 0.34);
            padding: 5px 12px; border-radius: 999px; margin-bottom: 16px;
        }
        .badge-dot {
            width: 7px; height: 7px; border-radius: 50%; background: #10b981;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.85);
        }
        h1 {
            margin: 0 0 14px; font-size: clamp(1.75rem, 4vw, 2.65rem); line-height: 1.15;
            letter-spacing: -0.025em; font-weight: 800;
            background: linear-gradient(135deg, #f8fafc 30%, #bae6fd 72%, #6ee7b7 100%);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .lead { margin: 0 0 24px; color: #cbd5e1; font-size: 1.02rem; max-width: 64ch; }
        .cta-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }

        .platform-strip {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
            margin-top: 24px; padding-top: 18px; border-top: 1px solid rgba(148, 163, 184, 0.12);
        }
        .platform-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; margin-right: 4px; }
        .platform-chip {
            font-size: 0.76rem; font-weight: 600; color: #cbd5e1;
            background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(148, 163, 184, 0.16);
            padding: 4px 10px; border-radius: 999px;
        }

        /* Sections & Cards */
        .section { margin-bottom: 34px; }
        .section-head { margin-bottom: 16px; }
        .section-kicker {
            display: inline-block; font-size: 0.7rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.09em; color: #38bdf8; margin-bottom: 4px;
        }
        h2 { margin: 0; font-size: 1.32rem; font-weight: 800; letter-spacing: -0.015em; color: #f8fafc; }
        .section-sub { margin: 4px 0 0; color: var(--muted); font-size: 0.9rem; }

        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .card {
            background: linear-gradient(180deg, rgba(16, 24, 44, 0.95), rgba(11, 18, 34, 0.95));
            border: 1px solid var(--border); border-radius: 16px; padding: 20px; min-width: 0;
            transition: border-color .15s, transform .15s;
        }
        .card:hover { border-color: rgba(56, 189, 248, 0.34); transform: translateY(-2px); }
        .card h3 { margin: 0 0 6px; font-size: 1rem; color: #f8fafc; }
        .card p, .faq p { margin: 0; color: var(--muted); font-size: 0.9rem; }

        .icon-box {
            width: 38px; height: 38px; border-radius: 11px; margin-bottom: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(37, 99, 235, 0.14); border: 1px solid rgba(56, 189, 248, 0.28); color: #38bdf8;
        }
        .icon-box.ok { background: rgba(16, 185, 129, 0.14); border-color: rgba(52, 211, 153, 0.3); color: #6ee7b7; }
        .step-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .step-num {
            display: inline-flex; padding: 2px 9px; align-items: center; justify-content: center;
            border-radius: 999px; background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(52, 211, 153, 0.28);
            color: #6ee7b7; font-weight: 800; font-size: 0.72rem; letter-spacing: 0.04em;
        }

        /* Player Showcase */
        .player-meta-grid {
            display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); gap: 22px;
            background: linear-gradient(160deg, rgba(16, 25, 46, 0.96), rgba(10, 16, 30, 0.96));
            border: 1px solid rgba(56, 189, 248, 0.26); border-radius: 18px; padding: 22px; align-items: center;
        }
        .vp-preview {
            aspect-ratio: 16 / 9; border-radius: 14px;
            background: radial-gradient(480px 240px at 70% 25%, rgba(14, 165, 233, 0.28), transparent 65%), linear-gradient(155deg, #091227, #040812);
            border: 1px solid rgba(148, 163, 184, 0.18); position: relative;
            display: flex; flex-direction: column; justify-content: space-between; padding: 14px; overflow: hidden;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.06), 0 16px 36px rgba(0, 0, 0, 0.4);
        }
        .vp-preview-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .vp-chip { font-size: 0.7rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.35); }
        .vp-preview-center { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; }
        .vp-play-orb {
            width: 58px; height: 58px; border-radius: 999px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981);
            display: flex; align-items: center; justify-content: center;
            color: #fff; box-shadow: 0 12px 32px rgba(14, 165, 233, 0.48);
        }
        .vp-preview-bar { display: flex; flex-direction: column; gap: 6px; }
        .vp-bar-line { height: 5px; border-radius: 999px; background: rgba(255, 255, 255, 0.14); overflow: hidden; }
        .vp-bar-fill { width: 62%; height: 100%; background: linear-gradient(90deg, #38bdf8, #10b981); }
        .vp-bar-meta { display: flex; justify-content: space-between; font-size: 0.72rem; color: #cbd5e1; }
        .vp-meta-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 14px 0 16px; }
        .vp-meta-item { background: rgba(9, 14, 26, 0.78); border: 1px solid var(--border); border-radius: 11px; padding: 11px 12px; font-size: 0.82rem; }
        .vp-meta-item strong { display: block; font-size: 0.84rem; margin-bottom: 2px; color: #f8fafc; }
        .vp-meta-item span { color: var(--muted); font-size: 0.78rem; }
        code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.82em; padding: 1px 6px; border-radius: 6px; background: rgba(15, 23, 42, 0.9); border: 1px solid rgba(148, 163, 184, 0.2); color: #7dd3fc; }

        /* FAQ Accordion */
        .faq details {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 13px; padding: 15px 18px; margin-bottom: 10px;
            transition: border-color .14s;
        }
        .faq details[open] { border-color: rgba(56, 189, 248, 0.34); }
        .faq summary {
            cursor: pointer; font-weight: 700; font-size: 0.95rem; list-style: none;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; color: #f8fafc;
        }
        .faq summary::-webkit-details-marker { display: none; }
        .faq summary::after {
            content: "+"; width: 24px; height: 24px; border-radius: 7px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(30, 41, 59, 0.8); color: #38bdf8; font-weight: 700; font-size: 1rem;
        }
        .faq details[open] summary::after { content: "−"; background: rgba(14, 165, 233, 0.16); }
        .faq details p { margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(148, 163, 184, 0.1); }

        @media (max-width: 820px) {
            .nav-divider { display: none; }
            .grid-3, .grid-2, .player-meta-grid, .vp-meta-list { grid-template-columns: 1fr; }
            .hero { padding: 24px 18px; border-radius: 18px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="nav">
        <a href="{{ route('home') }}" class="brand">
            @php $__wlHasCustomLogo = $__brandSvc->assetUrl('logo') !== null; @endphp
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 44, 'alt' => $__siteName])->render() !!}
            @if ($__wlHasCustomLogo && ! empty($__b['show_logo_text']))
                <span class="brand-meta">
                    <span class="brand-name">{{ $__siteName }}</span>
                    <span class="brand-sub">Media Engine</span>
                </span>
            @endif
        </a>
        <div class="nav-right">
            <nav class="nav-group" aria-label="Main navigation">
                @php
                    $__pagesSvc = app(\App\Services\SitePagesService::class);
                    $__headerPages = $__pagesSvc->getHeaderPages();
                @endphp
                <a href="{{ route('docs') }}" class="nav-link">API Docs</a>
                @foreach ($__headerPages as $__hp)
                    <a href="{{ $__pagesSvc->urlForSlug($__hp['slug']) }}" class="nav-link">{{ $__hp['nav_label'] }}</a>
                @endforeach
            </nav>
            <span class="nav-divider" aria-hidden="true"></span>
            <div class="nav-group">
                {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
                <a href="{{ route('home') }}" class="btn btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Open Downloader</span>
                </a>
                @auth
                    <span class="user-pill">
                        <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                        <span>{{ auth()->user()->name }}</span>
                    </span>
                    @if (auth()->user()->isActive())
                        <a href="{{ route('portal.index') }}" class="btn btn-outline btn-sm">My Account</a>
                    @else
                        <a href="{{ route('auth.pending') }}" class="btn btn-outline btn-sm">Account Pending</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('auth.logout') }}" style="display:inline-flex; margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm btn-logout">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('auth.login') }}" class="btn btn-outline btn-sm">Sign In</a>
                    <a href="{{ route('auth.register') }}" class="btn btn-outline btn-sm">Register Free</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section class="hero">
            <span class="badge"><span class="badge-dot" aria-hidden="true"></span> Free &bull; Fast &bull; Mobile Ready</span>
            <h1>Save Any Video or File in Seconds</h1>
            <p class="lead">
                {{ config('app.name', 'HOA Downloader') }} helps you watch and download videos, music, and shared files in clear quality &mdash; without confusing menus or heavy pages. Paste a link, pick your video size or MP3 audio, and save it straight to your phone or computer.
            </p>
            <div class="cta-row">
                <a href="{{ route('home') }}" class="btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Start Downloading Now</span>
                </a>
                <a href="{{ route('docs') }}" class="btn btn-outline">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    <span>Developer API Docs</span>
                </a>
                <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn btn-outline">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <span>OpenAPI JSON</span>
                </a>
            </div>
            <div class="platform-strip" aria-label="Supported platforms">
                <span class="platform-label">Supports</span>
                <span class="platform-chip">TeraBox</span>
                <span class="platform-chip">YouTube</span>
                <span class="platform-chip">Facebook</span>
                <span class="platform-chip">Instagram</span>
                <span class="platform-chip">TikTok</span>
                <span class="platform-chip">X / Twitter</span>
            </div>
        </section>

        <section class="section" aria-labelledby="how-title">
            <div class="section-head">
                <span class="section-kicker">Quick Start</span>
                <h2 id="how-title">How It Works in 3 Easy Steps</h2>
                <p class="section-sub">Go from copied link to saved video or MP3 in under a minute.</p>
            </div>
            <div class="grid-3">
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box ok" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        </span>
                        <span class="step-num">STEP 1</span>
                    </div>
                    <h3>Copy Your Link</h3>
                    <p>Copy any public share link from TeraBox, YouTube, Facebook, Instagram, TikTok, or X.</p>
                </article>
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/></svg>
                        </span>
                        <span class="step-num">STEP 2</span>
                    </div>
                    <h3>Choose Quality or Audio</h3>
                    <p>Pick the video size you want (from 360p data-saver up to HD, 4K, or original file) or save MP3 audio.</p>
                </article>
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box ok" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                        </span>
                        <span class="step-num">STEP 3</span>
                    </div>
                    <h3>Watch Live Progress</h3>
                    <p>Track real-time download speed, file size, pause/resume support, and ETA inside a clean floating box.</p>
                </article>
            </div>
        </section>

        <section class="section" aria-labelledby="features-title">
            <div class="section-head">
                <span class="section-kicker">Features</span>
                <h2 id="features-title">Why People Choose {{ config('app.name', 'HOA Downloader') }}</h2>
                <p class="section-sub">Engineered for speed, clarity, and low-network reliability on every device.</p>
            </div>
            <div class="grid-2">
                <article class="card">
                    <span class="icon-box" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 9h6"/><path d="M9 15h4"/></svg>
                    </span>
                    <h3>Simple Language &amp; Clean Layout</h3>
                    <p>No clutter or pop-up traps. Every button clearly tells you whether it plays the video or saves it to your device.</p>
                </article>
                <article class="card">
                    <span class="icon-box ok" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </span>
                    <h3>Built for Fast Mobile Browsing</h3>
                    <p>Lightweight page design loads quickly on 3G/4G connections, with one-tap link paste and thumb-friendly controls.</p>
                </article>
                <article class="card">
                    <span class="icon-box" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    </span>
                    <h3>Play Before You Download</h3>
                    <p>Preview videos right in your browser with adaptive buffering so you know it is the exact clip you need first.</p>
                </article>
                <article class="card">
                    <span class="icon-box ok" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <h3>Your Recent List</h3>
                    <p>Quickly revisit your recently played or downloaded videos inside your account without hunting for the link again.</p>
                </article>
            </div>
        </section>

        <section class="section" aria-labelledby="player-showcase-title">
            <div class="section-head">
                <span class="section-kicker">Embed &amp; Playback</span>
                <h2 id="player-showcase-title">Built-in Pro Video Player &amp; Developer Embed</h2>
            </div>
            <div class="player-meta-grid">
                <div class="vp-preview">
                    <div class="vp-preview-top">
                        <span style="font-size:0.78rem; font-weight:700; color:#e2e8f0;">HOA Pro Player</span>
                        <span class="vp-chip">HLS.js + MP4 Range</span>
                    </div>
                    <div class="vp-preview-center">
                        <div class="vp-play-orb" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                        </div>
                        <div style="font-size:0.82rem; color:#e2e8f0; font-weight:600;">Adaptive Playback in Every Browser</div>
                    </div>
                    <div class="vp-preview-bar">
                        <div class="vp-bar-line"><div class="vp-bar-fill"></div></div>
                        <div class="vp-bar-meta">
                            <span>01:42 / 02:48 &bull; 1x</span>
                            <span>1080p HD &bull; PiP &bull; Fullscreen</span>
                        </div>
                    </div>
                </div>
                <div>
                    <h3 style="margin:0 0 6px; font-size:1.12rem; color:#f8fafc;">Ready for Visitors &amp; API Developers</h3>
                    <p style="margin:0; color:var(--muted); font-size:0.9rem;">
                        Every resolve API call returns a signed, iframe-ready <code>embed_url</code> powered by our self-hosted HLS &amp; MP4 player &mdash; no external CDN player scripts needed.
                    </p>
                    <div class="vp-meta-list">
                        <div class="vp-meta-item">
                            <strong>Quality Switcher</strong>
                            <span>Switch MP4 &amp; HLS levels seamlessly.</span>
                        </div>
                        <div class="vp-meta-item">
                            <strong>Pro Controls</strong>
                            <span>Speed (0.5x–2x), &plusmn;10s skip, PiP &amp; shortcuts.</span>
                        </div>
                        <div class="vp-meta-item">
                            <strong>Plug-and-Play Iframe</strong>
                            <span>Embed via <code>/player?token=...</code></span>
                        </div>
                        <div class="vp-meta-item">
                            <strong>Direct Download Sync</strong>
                            <span>Saves the active quality with live progress.</span>
                        </div>
                    </div>
                    <div class="cta-row">
                        <a href="{{ route('home') }}" class="btn">Try Pro Player</a>
                        <a href="{{ route('docs') }}#embed-player" class="btn btn-outline">Embed API Docs</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="section faq" aria-labelledby="faq-title">
            <div class="section-head">
                <span class="section-kicker">Help</span>
                <h2 id="faq-title">Common Questions</h2>
            </div>
            <details open>
                <summary>Is HOA Downloader free to use?</summary>
                <p>Yes. You can paste a link and download videos or files right away on the home page.</p>
            </details>
            <details>
                <summary>Which video qualities and formats can I save?</summary>
                <p>Depending on the video, you can save Original quality, 4K, 1080p HD, 720p, 480p, or audio-only files like MP3 and M4A.</p>
            </details>
            <details>
                <summary>Can developers connect an app or bot?</summary>
                <p>Yes. Create an account to access the Developer Portal, request an API key, and connect your own apps safely.</p>
            </details>
        </section>
    </main>

    {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
</div>
</body>
</html>
