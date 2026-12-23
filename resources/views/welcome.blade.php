<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#070b14">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="index, follow">
    <title>{{ config('app.name', 'HOA Downloader') }} &mdash; Free Online Video &amp; Audio Downloader</title>
    <meta name="description" content="Download videos, MP3 audio, and shared files from TeraBox, YouTube, Facebook, Instagram, TikTok, and X in HD or 4K. Fast, mobile-friendly, and free with HOA Downloader.">
    <meta name="keywords" content="HOA Downloader, TeraBox video downloader, online video downloader, save video MP4, download MP3 audio, HelpOfAi">
    <meta name="author" content="{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ route('home') }}">

    {{-- Open Graph & Social Sharing --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'HOA Downloader') }}">
    <meta property="og:title" content="{{ config('app.name', 'HOA Downloader') }} — Fast Video &amp; File Downloader">
    <meta property="og:description" content="Paste any video link and save it in HD, 4K, MP4, or MP3 in seconds. Works smoothly on mobile and desktop.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ config('app.name', 'HOA Downloader') }} — Fast Video &amp; File Downloader">
    <meta name="twitter:description" content="Simple, fast online downloader for TeraBox, YouTube, Facebook, Instagram, TikTok, and X.">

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
            --surface: #11192e;
            --surface-2: #17223d;
            --border: rgba(148, 163, 184, 0.18);
            --border-strong: rgba(96, 165, 250, 0.42);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #6366f1;
            --ok: #10b981;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100dvh;
        }
        a, button { touch-action: manipulation; }
        .wrap { max-width: 1040px; margin: 0 auto; padding: 20px 18px 48px; }
        header.nav {
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            padding-bottom: 18px; border-bottom: 1px solid var(--border); margin-bottom: 26px;
        }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-weight: 800; font-size: 1.05rem; }
        .logo {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center; font-size: 0.82rem; font-weight: 800; color: #fff;
        }
        .nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .user-pill {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 5px 12px 5px 6px; border-radius: 999px;
            background: var(--surface-2); border: 1px solid var(--border-strong);
            font-size: 0.85rem; font-weight: 600; color: var(--text);
        }
        .user-avatar {
            width: 24px; height: 24px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.75rem; font-weight: 800; color: #fff;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 16px; border-radius: 10px; font-size: 0.9rem; font-weight: 600;
            text-decoration: none; color: #fff; background: linear-gradient(135deg, var(--accent), var(--accent-2));
            border: 1px solid transparent; min-height: 42px; cursor: pointer;
        }
        .btn-outline { background: var(--surface-2); border-color: var(--border); color: var(--text); }
        .hero {
            background: linear-gradient(160deg, #15213e, #0f172b);
            border: 1px solid var(--border-strong);
            border-radius: 18px; padding: 28px 24px; margin-bottom: 24px;
        }
        .badge {
            display: inline-block; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em;
            color: #93c5fd; background: rgba(59, 130, 246, 0.16); border: 1px solid rgba(96, 165, 250, 0.35);
            padding: 4px 10px; border-radius: 999px; margin-bottom: 12px;
        }
        h1 { margin: 0 0 10px; font-size: clamp(1.5rem, 3.5vw, 2.2rem); line-height: 1.22; }
        .lead { margin: 0 0 20px; color: #cbd5e1; font-size: 1rem; max-width: 68ch; }
        .cta-row { display: flex; flex-wrap: wrap; gap: 10px; }
        .section { margin-bottom: 26px; }
        h2 { margin: 0 0 12px; font-size: 1.25rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px; min-width: 0;
        }
        .card h3 { margin: 0 0 6px; font-size: 1rem; }
        .card p, .faq p { margin: 0; color: var(--muted); font-size: 0.92rem; }
        .step-num {
            display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center;
            border-radius: 8px; background: rgba(16, 185, 129, 0.16); color: #6ee7b7;
            font-weight: 800; font-size: 0.85rem; margin-bottom: 8px;
        }
        .faq details {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px 16px; margin-bottom: 10px;
        }
        .faq summary { cursor: pointer; font-weight: 700; font-size: 0.95rem; }
        .faq details p { margin-top: 8px; }
        .player-meta-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
            gap: 18px;
            background: var(--surface);
            border: 1px solid rgba(96, 165, 250, 0.28);
            border-radius: 16px;
            padding: 18px;
            align-items: center;
        }
        .vp-preview {
            aspect-ratio: 16 / 9;
            border-radius: 12px;
            background: radial-gradient(480px 240px at 70% 25%, rgba(59, 130, 246, 0.28), transparent 65%), linear-gradient(155deg, #091227, #040812);
            border: 1px solid var(--border);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 14px;
            overflow: hidden;
        }
        .vp-preview-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .vp-chip { font-size: 0.7rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.35); }
        .vp-preview-center { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; }
        .vp-play-orb {
            width: 56px; height: 56px; border-radius: 999px;
            background: linear-gradient(135deg, #3b82f6, #10b981);
            display: flex; align-items: center; justify-content: center;
            color: #fff; box-shadow: 0 12px 30px rgba(37, 99, 235, 0.45);
        }
        .vp-preview-bar { display: flex; flex-direction: column; gap: 6px; }
        .vp-bar-line { height: 5px; border-radius: 999px; background: rgba(255, 255, 255, 0.16); overflow: hidden; }
        .vp-bar-fill { width: 62%; height: 100%; background: linear-gradient(90deg, #3b82f6, #10b981); }
        .vp-bar-meta { display: flex; justify-content: space-between; font-size: 0.72rem; color: #cbd5e1; }
        .vp-meta-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 12px 0; }
        .vp-meta-item { background: rgba(15, 23, 42, 0.72); border: 1px solid var(--border); border-radius: 10px; padding: 10px; font-size: 0.82rem; }
        .vp-meta-item strong { display: block; font-size: 0.85rem; margin-bottom: 2px; color: #f8fafc; }
        .vp-meta-item span { color: var(--muted); font-size: 0.78rem; }
        footer {
            margin-top: 28px; padding-top: 18px; border-top: 1px solid var(--border);
            display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px;
            font-size: 0.84rem; color: var(--muted);
        }
        footer a { color: #93c5fd; text-decoration: none; font-weight: 600; }
        @media (max-width: 768px) {
            .grid-3, .grid-2, .player-meta-grid, .vp-meta-list { grid-template-columns: 1fr; }
            .hero { padding: 20px 16px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="nav">
        <a href="{{ route('home') }}" class="brand">
            <span class="logo">HOA</span>
            <span>{{ config('app.name', 'HOA Downloader') }}</span>
        </a>
        <nav class="nav-links" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="btn">Open Downloader</a>
            @auth
                <span class="user-pill">
                    <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                </span>
                @if (auth()->user()->isActive())
                    <a href="{{ route('portal.index') }}" class="btn btn-outline">My Account</a>
                    <a href="{{ route('portal.index') }}#history" class="btn btn-outline">History</a>
                @else
                    <a href="{{ route('auth.pending') }}" class="btn btn-outline">Account Pending</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">Admin</a>
                @endif
                <form method="POST" action="{{ route('auth.logout') }}" style="display:inline-flex; margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-outline">Log Out</button>
                </form>
            @else
                <a href="{{ route('auth.login') }}" class="btn btn-outline">Sign In</a>
                <a href="{{ route('auth.register') }}" class="btn btn-outline">Register Free</a>
            @endauth
        </nav>
    </header>

    <main>
        <section class="hero">
            <span class="badge">Free &bull; Fast &bull; Mobile Ready</span>
            <h1>Save Any Video or File in Seconds</h1>
            <p class="lead">
                {{ config('app.name', 'HOA Downloader') }} helps you watch and download videos, music, and shared files in clear quality &mdash; without confusing menus or heavy pages. Just paste a link, pick your video size or MP3 audio, and save it straight to your phone or computer.
            </p>
            <div class="cta-row">
                <a href="{{ route('home') }}" class="btn">Start Downloading Now</a>
                <a href="{{ route('docs') }}" class="btn btn-outline">Developer API Docs</a>
                <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn btn-outline">OpenAPI JSON</a>
            </div>
        </section>

        <section class="section" aria-labelledby="how-title">
            <h2 id="how-title">How It Works in 3 Easy Steps</h2>
            <div class="grid-3">
                <article class="card">
                    <span class="step-num">1</span>
                    <h3>Copy Your Link</h3>
                    <p>Copy any public share link from TeraBox, YouTube, Facebook, Instagram, TikTok, or X.</p>
                </article>
                <article class="card">
                    <span class="step-num">2</span>
                    <h3>Choose Quality or Audio</h3>
                    <p>Pick the video size you want (from 360p data-saver up to HD, 4K, or original file) or save MP3 audio.</p>
                </article>
                <article class="card">
                    <span class="step-num">3</span>
                    <h3>Watch Live Progress</h3>
                    <p>Track real-time download speed, file size, and time left in a simple floating box on your screen.</p>
                </article>
            </div>
        </section>

        <section class="section" aria-labelledby="features-title">
            <h2 id="features-title">Why People Choose {{ config('app.name', 'HOA Downloader') }}</h2>
            <div class="grid-2">
                <article class="card">
                    <h3>Simple Language &amp; Clean Layout</h3>
                    <p>No clutter or pop-up traps. Every button clearly tells you whether it plays the video or saves it to your device.</p>
                </article>
                <article class="card">
                    <h3>Built for Fast Mobile Browsing</h3>
                    <p>Lightweight page design loads quickly on 3G/4G connections, with one-tap link paste and large buttons for thumbs.</p>
                </article>
                <article class="card">
                    <h3>Play Before You Download</h3>
                    <p>Preview videos right in your browser so you know it is the exact clip you need before saving it.</p>
                </article>
                <article class="card">
                    <h3>Your Recent List</h3>
                    <p>Quickly revisit your recently played or downloaded videos without searching for the link again.</p>
                </article>
            </div>
        </section>

        <section class="section" aria-labelledby="player-showcase-title">
            <h2 id="player-showcase-title">Built-in Pro Video Player &amp; Developer Embed</h2>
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
                    <h3 style="margin:0 0 6px; font-size:1.12rem;">Ready for Visitors &amp; API Developers</h3>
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
            <h2 id="faq-title">Common Questions</h2>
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

    <footer>
        <div>
            <strong>{{ config('app.name', 'HOA Downloader') }}</strong> &mdash; Simple video &amp; file downloader.
        </div>
        <div>
            By <a href="{{ config('app.author_uri', 'https://helpofai.com') }}" target="_blank" rel="noopener">{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}</a>
            &bull; Text Domain: {{ config('app.text_domain', 'helpofai') }}
        </div>
    </footer>
</div>
</body>
</html>
