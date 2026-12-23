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
    <style>
        :root {
            --bg: #070b14;
            --surface: #11192e;
            --surface-2: #17223d;
            --surface-3: #1e2d50;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(96, 165, 250, 0.38);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #6366f1;
            --ok: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 268px;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100dvh;
            line-height: 1.58;
            overflow-x: clip;
        }
        a, button, input, select { touch-action: manipulation; }

        .layout { display: flex; min-height: 100dvh; }

        /* Sidebar Navigation */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: rgba(10, 15, 29, 0.97);
            border-right: 1px solid var(--border);
            position: sticky;
            top: 0;
            height: 100dvh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            z-index: 40;
            transition: transform .2s ease;
        }
        .sb-head {
            display: flex; align-items: center; gap: 10px;
            padding: 15px 16px; border-bottom: 1px solid var(--border);
            text-decoration: none; color: var(--text); font-weight: 800; font-size: 0.96rem;
        }
        .sb-logo {
            width: 34px; height: 34px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.78rem; font-weight: 800; color: #fff; flex-shrink: 0;
        }
        .sb-nav { padding: 12px 10px 24px; display: flex; flex-direction: column; gap: 3px; flex: 1; }
        .sb-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--muted); padding: 10px 10px 4px;
        }
        .toc-link {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 8px 10px; border-radius: 9px; font-size: 0.84rem; font-weight: 500;
            color: var(--muted); text-decoration: none; border: 1px solid transparent;
        }
        .toc-link:hover { background: var(--surface-2); color: #fff; border-color: var(--border); }
        .level-tag {
            font-size: 0.65rem; font-weight: 700; padding: 1px 6px; border-radius: 999px;
            background: var(--surface-2); color: #93c5fd; border: 1px solid var(--border);
        }
        .level-tag.adv { color: #fcd34d; }

        /* Main Area */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            padding: 12px 24px; border-bottom: 1px solid var(--border);
            background: rgba(9, 14, 27, 0.94); position: sticky; top: 0; z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mobile-menu-btn {
            display: none; background: var(--surface-2); border: 1px solid var(--border);
            color: var(--text); border-radius: 9px; min-width: 40px; min-height: 40px; cursor: pointer;
        }
        .topbar-title { margin: 0; font-size: 1.08rem; font-weight: 800; }
        .sub { color: var(--muted); font-size: 0.85rem; }
        .nav-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 7px 13px; border-radius: 9px; font-size: 0.8rem; font-weight: 600;
            text-decoration: none; border: 1px solid var(--border); background: var(--surface-2);
            color: var(--text); cursor: pointer; min-height: 36px; line-height: 1.2;
        }
        .btn:hover { background: var(--surface-3); border-color: var(--border-strong); }
        .btn-primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); border-color: transparent; color: #fff; }
        .btn-ok { background: #059669; border-color: transparent; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 0.74rem; min-height: 30px; }

        .content { padding: 24px 26px 64px; max-width: 1120px; width: 100%; margin: 0 auto; }

        .hero-box {
            background: linear-gradient(155deg, #162241, #0e162b);
            border: 1px solid var(--border-strong);
            border-radius: 16px; padding: 22px 24px; margin-bottom: 22px;
        }
        .eyebrow {
            display: inline-block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.06em; color: #93c5fd; background: rgba(59, 130, 246, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.35); padding: 3px 10px; border-radius: 999px; margin-bottom: 10px;
        }
        h1 { margin: 0 0 8px; font-size: clamp(1.4rem, 3vw, 1.95rem); line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.18rem; }
        h3 { margin: 14px 0 6px; font-size: 0.96rem; color: #e2e8f0; }

        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 20px; margin-bottom: 18px; min-width: 0;
            scroll-margin-top: 76px;
        }
        .card-head {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            gap: 10px; margin-bottom: 10px;
        }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .tile {
            background: var(--surface-2); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px; min-width: 0;
        }
        .step-badge {
            display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center;
            border-radius: 7px; background: rgba(16, 185, 129, 0.16); color: #6ee7b7;
            font-weight: 800; font-size: 0.78rem; margin-bottom: 6px;
        }

        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .pill.get { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
        .pill.post { background: rgba(59, 130, 246, 0.18); color: #93c5fd; }
        .pill.warn { background: rgba(245, 158, 11, 0.16); color: #fcd34d; }
        .pill.err { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 0.84rem; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--muted); font-size: 0.73rem; text-transform: uppercase; letter-spacing: 0.04em; }

        code, pre {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: #080d1a; border: 1px solid var(--border); border-radius: 8px;
        }
        code { padding: 2px 6px; font-size: 0.8rem; color: #cbd5e1; }
        .code-wrap { position: relative; margin-top: 8px; }
        pre { padding: 13px 14px; overflow-x: auto; font-size: 0.78rem; color: #e2e8f0; margin: 0; line-height: 1.5; }
        .copy-btn {
            position: absolute; top: 8px; right: 8px;
            background: var(--surface-2); border: 1px solid var(--border); color: #cbd5e1;
            border-radius: 7px; padding: 4px 8px; font-size: 0.7rem; font-weight: 600; cursor: pointer;
        }
        .copy-btn:hover { background: var(--surface-3); color: #fff; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
        label { display: block; font-size: 0.76rem; color: var(--muted); margin-bottom: 4px; }
        input[type="text"], select {
            width: 100%; background: #080d1a; border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 9px 12px; font-size: 0.88rem; outline: none;
        }
        input:focus, select:focus { border-color: var(--accent); }

        .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .tab-btn.active { background: var(--accent); border-color: transparent; color: #fff; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .sidebar-backdrop { display: none; }
        @media (max-width: 960px) {
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); visibility: hidden; }
            .sidebar.open { transform: translateX(0); visibility: visible; }
            .sidebar-backdrop.open { display: block; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 35; }
            .mobile-menu-btn { display: inline-flex; align-items: center; justify-content: center; }
            .grid-3, .grid-4, .grid-2 { grid-template-columns: 1fr; }
            .content { padding: 16px 14px 48px; }
            .topbar { padding: 11px 14px; }
        }
        @media (max-width: 640px) {
            input[type="text"], select { font-size: 16px; min-height: 44px; }
        }
    </style>
</head>
<body>
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    <aside class="sidebar" id="docsSidebar">
        <a href="{{ route('home') }}" class="sb-head">
            <span class="sb-logo">HOA</span>
            <span>API Reference</span>
        </a>
        <nav class="sb-nav" aria-label="Documentation Sections">
            <div class="sb-label">For Beginners</div>
            <a href="#quick-start" class="toc-link"><span>Quick Start (4 Steps)</span><span class="level-tag">Easy</span></a>
            <a href="#playground" class="toc-link"><span>Live API Playground</span><span class="level-tag">Try</span></a>
            <a href="#authentication" class="toc-link"><span>API Keys &amp; Scopes</span><span class="level-tag">Auth</span></a>

            <div class="sb-label">Endpoints &amp; Payloads</div>
            <a href="#multi-platform" class="toc-link"><span>Multi-Platform Resolve</span><span class="level-tag">Core</span></a>
            <a href="#terabox-endpoints" class="toc-link"><span>TeraBox, Batch &amp; Stream</span><span class="level-tag adv">Pro</span></a>
            <a href="#facebook-api" class="toc-link"><span>Facebook Video &amp; Reels</span><span class="level-tag">FB</span></a>
            <a href="#xhamster-api" class="toc-link"><span>xHamster Hybrid API</span><span class="level-tag">XH</span></a>
            <a href="#embed-player" class="toc-link"><span>Embed Pro Player</span><span class="level-tag">New</span></a>
            <a href="#hls-transcode" class="toc-link"><span>HLS &amp; Hybrid FFmpeg</span><span class="level-tag adv">Pro</span></a>
            <a href="#activity-bot" class="toc-link"><span>Human Check &amp; History</span><span class="level-tag">Web</span></a>
            <a href="#cookie-api" class="toc-link"><span>Admin Cookie Pool API</span><span class="level-tag adv">Admin</span></a>

            <div class="sb-label">Integration</div>
            <a href="#code-examples" class="toc-link"><span>cURL / JS / PHP / Python</span><span class="level-tag">SDK</span></a>
            <a href="#errors" class="toc-link"><span>Error Codes &amp; Fixes</span><span class="level-tag">Docs</span></a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">&#9776;</button>
                <div>
                    <div class="topbar-title">{{ config('app.name', 'HOA Downloader') }} &mdash; Developer API Docs</div>
                    <div class="sub">Plain-English guide for beginners + full technical reference with example JSON payloads</div>
                </div>
            </div>
            <nav class="nav-bar" aria-label="Header Navigation">
                <a href="{{ route('home') }}" class="btn">Open Downloader</a>
                <a href="{{ route('welcome') }}" class="btn">Guide</a>
                <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn">OpenAPI 3.1</a>
                @auth
                    @if (auth()->user()->isActive())
                        <a href="{{ route('portal.index') }}" class="btn btn-primary">My Account &amp; Keys</a>
                    @else
                        <a href="{{ route('auth.pending') }}" class="btn">Account Pending</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn">Admin</a>
                    @endif
                @else
                    <a href="{{ route('auth.login') }}" class="btn">Sign In</a>
                    <a href="{{ route('auth.register') }}" class="btn btn-primary">Register Free</a>
                @endauth
            </nav>
        </header>

        <div class="content">
            {{-- HERO --}}
            <section class="hero-box">
                <span class="eyebrow">REST API v2.1 &bull; OpenAPI 3.1.0</span>
                <h1>Complete Developer API Documentation</h1>
                <p class="sub" style="color:#cbd5e1; max-width:74ch; margin:0 0 14px;">
                    Whether you are connecting a simple Telegram bot or building a full production video app, use this API to extract direct links, metadata, qualities, audio tracks, Range-seekable video streams, and HLS playlists from TeraBox, YouTube, Facebook, Instagram, TikTok, and X.
                </p>
                <div class="grid-4">
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">BASE URL</div>
                        <code>{{ url('/api') }}</code>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">API KEY ENFORCEMENT</div>
                        <strong>{{ $apiKeyRequired ? 'Required' : 'Optional (Open)' }}</strong>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">GLOBAL RATE LIMIT</div>
                        <strong>{{ $rateLimitPerMinute }} req / min</strong>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">DEFAULT APP QUOTA</div>
                        <strong>{{ $defaultDailyQuota > 0 ? number_format($defaultDailyQuota).' / day' : 'Unlimited' }}</strong>
                    </div>
                </div>
            </section>

            {{-- 1. QUICK START (BEGINNER FRIENDLY) --}}
            <section class="card" id="quick-start">
                <h2>1. Quick Start for Beginners (No Experience Needed)</h2>
                <p class="sub">Follow these 4 simple steps to test your first request in under 2 minutes:</p>
                <div class="grid-4" style="margin-top:12px;">
                    <div class="tile">
                        <span class="step-badge">1</span>
                        <h3 style="margin-top:2px;">Create an Account</h3>
                        <p class="sub" style="margin:0;">Register at <a href="{{ route('auth.register') }}" style="color:#93c5fd;">/register</a> and sign in to your <a href="{{ route('portal.index') }}" style="color:#93c5fd;">Developer Portal</a>.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">2</span>
                        <h3 style="margin-top:2px;">Create an App &amp; Key</h3>
                        <p class="sub" style="margin:0;">Inside <code>/portal#apps</code>, create an app with <code>resolve</code>, <code>stream</code>, and <code>download</code> scopes and copy your <code>tbx_live_...</code> token.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">3</span>
                        <h3 style="margin-top:2px;">Send Any Video URL</h3>
                        <p class="sub" style="margin:0;">Send a <code>POST</code> request to <code>/api/media/resolve</code> with <code>{"url": "..."}</code> and your <code>X-API-Key</code> header.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">4</span>
                        <h3 style="margin-top:2px;">Use Proxy URLs</h3>
                        <p class="sub" style="margin:0;">Play the returned <code>stream_url</code> inside <code>&lt;video&gt;</code> or save the file via <code>download_url</code>.</p>
                    </div>
                </div>
            </section>

            {{-- 2. INTERACTIVE PLAYGROUND --}}
            <section class="card" id="playground">
                <div class="card-head">
                    <div>
                        <h2>2. Live Interactive API Playground</h2>
                        <div class="sub">Test real endpoints on this server right from your browser and copy the auto-generated cURL command.</div>
                    </div>
                    <span class="pill get">Live Tester</span>
                </div>

                <form id="apiPlaygroundForm">
                    <div class="form-grid">
                        <div>
                            <label for="pgEndpoint">Endpoint</label>
                            <select id="pgEndpoint">
                                <option value="health">GET /api/health (Public Server Health)</option>
                                <option value="media_resolve">POST /api/media/resolve (Multi-Platform)</option>
                                <option value="fb_resolve">POST /api/facebook/resolve (Facebook Video &amp; Reels)</option>
                                <option value="xh_resolve">POST /api/xhamster/resolve (xHamster Hybrid MP4 + HLS)</option>
                                <option value="tb_resolve">POST /api/resolve (TeraBox Direct)</option>
                                <option value="cookies_status">GET /api/cookies/status (Admin Scope)</option>
                            </select>
                        </div>
                        <div>
                            <label for="pgApiKey">API Key (optional unless required)</label>
                            <input type="text" id="pgApiKey" placeholder="tbx_live_... or master key">
                        </div>
                        <div id="pgUrlWrap" style="display:none;">
                            <label for="pgUrl">Share / Video URL</label>
                            <input type="text" id="pgUrl" value="https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA" placeholder="https://...">
                        </div>
                        <div id="pgPwdWrap" style="display:none;">
                            <label for="pgPwd">Passcode (optional)</label>
                            <input type="text" id="pgPwd" placeholder="4-digit passcode if protected">
                        </div>
                    </div>
                    <div style="margin-top:12px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <button type="submit" class="btn btn-ok" id="pgRunBtn">Send Request</button>
                        <span class="sub" id="pgStatusText">Ready. Click Send Request to run.</span>
                    </div>
                </form>

                <h3>Generated cURL Request</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="pgCurlOut">Copy</button>
                    <pre id="pgCurlOut">curl {{ url('/api/health') }}</pre>
                </div>

                <h3>Live JSON Response</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="pgJsonOut">Copy</button>
                    <pre id="pgJsonOut">// Click "Send Request" above to inspect the live response</pre>
                </div>
            </section>

            {{-- 3. AUTHENTICATION & SCOPES --}}
            <section class="card" id="authentication">
                <h2>3. Authentication, Token Scopes &amp; Rate Limits</h2>
                <p class="sub">
                    Every protected endpoint accepts credentials in three ways. Tokens generated from <a href="{{ route('portal.index') }}" style="color:#93c5fd;">/portal</a> start with <code>tbx_live_</code> and are stored as SHA-256 hashes.
                </p>

                <div class="grid-3" style="margin:12px 0;">
                    <div class="tile">
                        <strong>Option A: Header (Recommended)</strong>
                        <div class="code-wrap"><pre>X-API-Key: tbx_live_xxxxxxxx</pre></div>
                    </div>
                    <div class="tile">
                        <strong>Option B: Bearer Auth</strong>
                        <div class="code-wrap"><pre>Authorization: Bearer tbx_live_xxxxxxxx</pre></div>
                    </div>
                    <div class="tile">
                        <strong>Option C: Query Parameter</strong>
                        <div class="code-wrap"><pre>?api_key=tbx_live_xxxxxxxx</pre></div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Scope Name</th>
                            <th>Allowed Endpoints</th>
                            <th>Recommended For</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>resolve</code></td>
                            <td><code>/api/media/resolve</code>, <code>/api/facebook/resolve</code>, <code>/api/xhamster/resolve</code>, <code>/api/resolve</code>, <code>/api/batch</code></td>
                            <td class="sub">Metadata lookup, quality/format listing, bot link previews</td>
                        </tr>
                        <tr>
                            <td><code>stream</code></td>
                            <td><code>/api/stream</code>, <code>/api/media/stream</code>, <code>/api/facebook/stream</code>, <code>/api/xhamster/stream</code>, <code>/api/xhamster/hls</code>, <code>/api/hls</code></td>
                            <td class="sub">HTML5 video players and HTTP Range byte streaming</td>
                        </tr>
                        <tr>
                            <td><code>download</code></td>
                            <td><code>/api/download</code>, <code>/api/media/download</code>, <code>/api/facebook/download</code>, <code>/api/xhamster/download</code>, <code>/api/media/transcode</code></td>
                            <td class="sub">Direct attachment saving &amp; server FFmpeg audio/container conversion</td>
                        </tr>
                        <tr>
                            <td><code>admin</code></td>
                            <td><code>/api/cookies/status</code>, <code>/api/cookies/reset</code></td>
                            <td class="sub">Monitoring cookie pool health &amp; resetting cooldowns remotely</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <p class="sub" style="margin:10px 0 0;">
                    <strong>Facebook Policy Note:</strong> <code>/api/facebook/*</code> also respects independent Admin controls in <code>/admin#facebook</code> &mdash; currently <strong>{{ $facebookEnabled ? 'Enabled' : 'Disabled' }}</strong>, Reels <strong>{{ $facebookReelsEnabled ? 'Allowed' : 'Blocked' }}</strong>, Facebook API Key <strong>{{ $facebookRequireApiKey ? 'Required' : 'Follows Global' }}</strong>, Rate Limit <strong>{{ $facebookRateLimit }} req/min</strong>.
                </p>
            </section>

            {{-- 4. MULTI-PLATFORM RESOLVE ENDPOINT --}}
            <section class="card" id="multi-platform">
                <div class="card-head">
                    <div>
                        <h2>4. Multi-Platform Resolve Endpoint (<code>/api/media/resolve</code>)</h2>
                        <div class="sub">Single unified endpoint for TeraBox, YouTube, Facebook, Instagram, TikTok, and X.</div>
                    </div>
                    <div>
                        <span class="pill post">POST / GET</span>
                        <span class="pill warn">Scope: resolve</span>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Parameter</th>
                            <th>Type</th>
                            <th>Required</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr><td><code>url</code></td><td>string</td><td>Yes</td><td class="sub">Full share or video URL from any supported platform.</td></tr>
                        <tr><td><code>platform</code></td><td>string</td><td>No</td><td class="sub"><code>auto</code> (default), <code>terabox</code>, <code>youtube</code>, <code>facebook</code>, <code>instagram</code>, <code>tiktok</code>, or <code>twitter</code>.</td></tr>
                        <tr><td><code>pwd</code></td><td>string</td><td>No</td><td class="sub">Share passcode for password-protected TeraBox links.</td></tr>
                        <tr><td><code>dir</code></td><td>string</td><td>No</td><td class="sub">Folder path inside a multi-file TeraBox share (default <code>/</code>).</td></tr>
                        <tr><td><code>human_pass</code></td><td>string</td><td>Guest only</td><td class="sub">Pass token from <code>POST /api/human/verify</code> when guest CAPTCHA protection is active (bypassed when using an API key or logged-in user session).</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid-2" style="margin-top:14px;">
                    <div>
                        <h3>Example Request Body</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exMediaReq">Copy</button>
                            <pre id="exMediaReq">{
  "url": "https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA",
  "platform": "auto",
  "dir": "/"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Example Health Check Response (<code>GET /api/health</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exHealthRes">Copy</button>
                            <pre id="exHealthRes">{
  "success": true,
  "status": "ok",
  "request_id": "4e19c88a-9c5b-4a34-bc12-8b91e044110f",
  "service": "HOA Downloader",
  "api_key_required": false,
  "allow_custom_cookie": true,
  "cookies_configured": 2,
  "rate_limit_per_minute": 60
}</pre>
                        </div>
                    </div>
                </div>

                <h3>Complete Sample Response (<code>POST /api/media/resolve</code>)</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="exMediaRes">Copy</button>
                    <pre id="exMediaRes">{
  "success": true,
  "data": {
    "platform": "terabox",
    "platform_label": "TeraBox",
    "url": "https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA",
    "dir": "/",
    "strategy": "signed_api",
    "cached": false,
    "ffmpeg_available": false,
    "ffmpeg_status": {
      "server_ready": false,
      "binary_path": null,
      "proc_open_available": true,
      "browser_wasm_ready": true,
      "mode": "browser_wasm"
    },
    "metadata": {
      "title": "sample-video-1080p.mp4",
      "author": "UK 43990123",
      "thumbnail": "https://data.1024terabox.com/thumb/example.jpg",
      "size_formatted": "33.72 MB",
      "mime_type": "video/mp4",
      "share_id": "1098451234",
      "file_count": 1
    },
    "video_qualities": [
      {
        "quality": "original",
        "label": "Original (33.72 MB)",
        "format": "mp4",
        "size_bytes": 35362412,
        "size_formatted": "33.72 MB",
        "source_type": "terabox_direct",
        "stream_url": "{{ url('/api/stream') }}?url=...&fs_id=338905612831670",
        "download_url": "{{ url('/api/download') }}?url=...&fs_id=338905612831670"
      },
      {
        "quality": "720p",
        "label": "720p (HLS Adaptive)",
        "format": "m3u8",
        "source_type": "terabox_hls",
        "stream_url": "{{ url('/api/hls') }}?url=...&fs_id=338905612831670&quality=720",
        "download_url": "{{ url('/api/hls') }}?url=...&fs_id=338905612831670&quality=720"
      }
    ],
    "audio_formats": [
      {
        "format": "mp3",
        "bitrate": "192kbps",
        "label": "MP3 (192 kbps)",
        "transcode_mode": "browser_wasm",
        "available": true,
        "source_download_url": "{{ url('/api/download') }}?url=...&fs_id=338905612831670",
        "filename": "sample-video-1080p_192kbps.mp3"
      }
    ],
    "video_containers": [
      { "format": "mp4", "label": "MP4 (Native)", "native": true, "available": true },
      { "format": "mkv", "label": "MKV (Browser FFmpeg)", "native": false, "transcode_mode": "browser_wasm", "available": true }
    ]
  }
}</pre>
                </div>
            </section>

            {{-- 5. TERABOX DIRECT, BATCH & STREAMING --}}
            <section class="card" id="terabox-endpoints">
                <h2>5. TeraBox Direct, Batch &amp; Streaming Proxy Endpoints</h2>
                <p class="sub">High-level endpoints for folder browsing, bulk bots, and byte-range video playback.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Method &amp; Scope</th>
                            <th>Key Parameters / Headers</th>
                            <th>Behavior</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>/api/resolve</code></td>
                            <td><span class="pill post">GET|POST</span> <code>resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), <code>dir</code>, <code>pwd</code> (or <code>password</code>), <code>fs_id</code>, <code>page</code>, <code>limit</code>, <code>cookie</code>, <code>bypass_cache</code></td>
                            <td class="sub">Resolves TeraBox share directory &amp; files and enriches each file with <code>stream_url</code>, <code>download_url</code>, and <code>hls_url</code>. Accepts <code>X-Terabox-Cookie</code> when <code>allow_custom_cookie=true</code>.</td>
                        </tr>
                        <tr>
                            <td><code>/api/batch</code></td>
                            <td><span class="pill post">POST</span> <code>resolve</code></td>
                            <td><code>links[]</code> (1–8 items), optional <code>pwd</code>, <code>cookie</code></td>
                            <td class="sub">Resolves up to 8 TeraBox share links in one call, returning per-item <code>status: "success" | "error"</code> without failing the whole batch if one link is dead.</td>
                        </tr>
                        <tr>
                            <td><code>/api/stream</code> &amp; <code>/api/media/stream</code></td>
                            <td><span class="pill get">GET|HEAD</span> <code>stream</code></td>
                            <td><code>url</code> + <code>fs_id</code> (or signed <code>token</code>), HTTP <code>Range</code> header</td>
                            <td class="sub">Returns <code>200</code> or <code>206 Partial Content</code>, <code>X-Total-Bytes</code>, <code>Accept-Ranges: bytes</code>, and auto-retries expired CDN links on <code>403`/`404`/`410</code>. Add <code>&amp;download=1</code> to force download.</td>
                        </tr>
                        <tr>
                            <td><code>/api/download</code> &amp; <code>/api/media/download</code></td>
                            <td><span class="pill get">GET|HEAD</span> <code>download</code></td>
                            <td><code>url</code> + <code>fs_id</code> (or signed <code>token</code>)</td>
                            <td class="sub">Forces <code>Content-Disposition: attachment</code> with <code>X-Total-Bytes</code> header so progress bars know exact byte size immediately.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid-2" style="margin-top:14px;">
                    <div>
                        <h3>Sample Batch Request (<code>POST /api/batch</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exBatchReq">Copy</button>
                            <pre id="exBatchReq">{
  "links": [
    "https://terabox.com/s/1ExampleShareA",
    "https://dm.1024terabox.com/sharing/link?surl=ExampleB"
  ],
  "pwd": "optional_passcode"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Sample Batch Response (<code>POST /api/batch</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exBatchRes">Copy</button>
                            <pre id="exBatchRes">{
  "success": true,
  "status": "success",
  "request_id": "1d4c9a12-71ab-42b0-9f5c-34b8a7712e90",
  "total": 2,
  "succeeded": 1,
  "failed": 1,
  "results": [
    {
      "status": "success",
      "url": "https://terabox.com/s/1ExampleShareA",
      "strategy": "signed_api",
      "files": [ { "fs_id": "12345", "filename": "clip.mp4", "size": 10485760 } ]
    },
    {
      "status": "error",
      "url": "https://dm.1024terabox.com/sharing/link?surl=ExampleB",
      "error": { "code": "not_found", "message": "Share link is expired, deleted, or not found.", "errno": -7 }
    }
  ]
}</pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5B. DEDICATED FACEBOOK VIDEO & REELS API --}}
            <section class="card" id="facebook-api">
                <div class="card-head">
                    <div>
                        <h2>Dedicated Facebook Video &amp; Reels API (<code>/api/facebook/*</code>)</h2>
                        <div class="sub">Supports Watch videos, Facebook Reels (<code>/reel/</code>, <code>/share/r/</code>), <code>fb.watch</code> short links, and desktop/mobile URLs. Dedicated Studio UI: <a href="{{ route('facebook.index') }}" style="color:#93c5fd;">/facebook</a>.</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="pill {{ $facebookEnabled ? 'get' : 'err' }}">{{ $facebookEnabled ? 'Facebook API: ON' : 'Facebook API: OFF' }}</span>
                        <span class="pill {{ $facebookReelsEnabled ? 'get' : 'warn' }}">Reels: {{ $facebookReelsEnabled ? 'Allowed' : 'Blocked' }}</span>
                        <span class="pill post">Limit: {{ $facebookRateLimit }}/min</span>
                        <span class="pill warn">Scopes: resolve / stream / download</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Parameters</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>POST|GET /api/facebook/resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), optional <code>human_pass</code></td>
                            <td class="sub">Extracts HD (<code>1080p</code>), SD (<code>360p</code>), DASH, and MP3/audio options and mints signed Facebook stream/download tokens. Allowed hosts: <code>{{ implode(', ', array_slice($facebookAllowedHosts, 0, 5)) }}{{ count($facebookAllowedHosts) > 5 ? ' (+'.(count($facebookAllowedHosts) - 5).' more)' : '' }}</code>.</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/facebook/stream</code></td>
                            <td><code>token</code> (optional <code>&amp;download=1</code>)</td>
                            <td class="sub">Range-seekable video stream proxy (<code>206 Partial Content</code>, <code>X-Total-Bytes</code>).</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/facebook/download</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Attachment download proxy for Facebook HD/SD MP4 &amp; native DASH audio files.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <h3>Supported URL Formats</h3>
                <p class="sub" style="margin:0 0 8px;">
                    <code>https://www.facebook.com/reel/987654321098765</code> &bull;
                    <code>https://www.facebook.com/share/r/1AbCdEfGhI/</code> &bull;
                    <code>https://www.facebook.com/watch/?v=123456789012345</code> &bull;
                    <code>https://www.facebook.com/NASA/videos/123456789012345/</code> &bull;
                    <code>https://fb.watch/demoVideo12/</code>
                </p>

                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <h3>Example Request (<code>POST /api/facebook/resolve</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exFbReq">Copy</button>
                            <pre id="exFbReq">{
  "url": "https://www.facebook.com/reel/987654321098765"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Example JSON Response</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exFbRes">Copy</button>
                            <pre id="exFbRes">{
  "success": true,
  "data": {
    "platform": "facebook",
    "platform_label": "Facebook",
    "strategy": "facebook_desktop_html",
    "metadata": {
      "title": "Sunset Ocean Timelapse Reel",
      "author": "NatureClips",
      "duration_formatted": "0:38",
      "content_type": "reel"
    },
    "video_qualities": [
      {
        "quality": "1080p HD",
        "format": "mp4",
        "stream_url": "{{ url('/api/facebook/stream') }}?token=fb_tok_hd",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_tok_hd"
      }
    ],
    "audio_formats": [
      {
        "bitrate": "128kbps",
        "format": "m4a",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_tok_m4a"
      }
    ]
  }
}</pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5C. XHAMSTER HYBRID VIDEO & HLS API --}}
            <section class="card" id="xhamster-api">
                <div class="card-head">
                    <div>
                        <h2>Dedicated xHamster Hybrid Video &amp; HLS API (<code>/api/xhamster/*</code>)</h2>
                        <div class="sub">Extracts MP4 qualities (<code>2160p</code>–<code>240p</code>), adaptive HLS M3U8 variants, embed fallbacks, and mirror domains (<code>xhamster.com</code>, <code>xhamster19.com</code>). Studio UI: <a href="{{ route('xhamster.index') }}" style="color:#93c5fd;">/xhamster</a>.</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="pill {{ $xhamsterEnabled ? 'get' : 'err' }}">{{ $xhamsterEnabled ? 'xHamster API: ON' : 'xHamster API: OFF' }}</span>
                        <span class="pill {{ $xhamsterHlsEnabled ? 'get' : 'warn' }}">HLS: {{ $xhamsterHlsEnabled ? 'On' : 'Off' }}</span>
                        <span class="pill post">Limit: {{ $xhamsterRateLimit }}/min</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Parameters</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>POST|GET /api/xhamster/resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), optional <code>human_pass</code></td>
                            <td class="sub">Runs multi-strategy extraction (<code>window.initials</code> JSON, <code>/embed/&lt;id&gt;</code>, mirrors) and returns signed MP4 + HLS M3U8 + Hybrid FFmpeg conversion options.</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xhamster/stream</code></td>
                            <td><code>token</code> (optional <code>&amp;download=1</code>)</td>
                            <td class="sub">Range-seekable MP4 stream proxy (<code>206 Partial Content</code>).</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xhamster/download</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Attachment download proxy for direct MP4 streams.</td>
                        </tr>
                        <tr>
                            <td><code>GET /api/xhamster/hls</code> &amp; <code>/segment</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Rewrites master/media HLS M3U8 playlists so every segment routes through signed <code>/api/xhamster/segment?token=...</code> URLs.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exXhReq">Copy</button>
                    <pre id="exXhReq">curl -X POST "{{ url('/api/xhamster/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tbx_live_YOUR_TOKEN" \
  -d '{"url":"https://xhamster19.com/videos/sample-clip-xh12345"}'</pre>
                </div>
            </section>

            {{-- 5D. EMBEDDABLE PRO VIDEO PLAYER --}}
            <section class="card" id="embed-player">
                <div class="card-head">
                    <div>
                        <h2>Embeddable Pro HLS / MP4 Video Player (<code>/player</code> &amp; <code>/embed</code>)</h2>
                        <div class="sub">Every resolve endpoint returns a signed <code>data.player</code> object with a ready-to-use <code>embed_url</code> and <code>iframe_html</code> powered by our self-hosted <code>hls.js</code> + MP4 Range player.</div>
                    </div>
                    <span class="pill get">iframe Ready</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Query Parameter</th>
                            <th>Default</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>token</code></td>
                            <td>Required</td>
                            <td class="sub">HMAC-SHA256 signed player token returned by <code>/api/resolve</code>, <code>/api/media/resolve</code>, <code>/api/facebook/resolve</code>, or <code>/api/xhamster/resolve</code> (60-minute TTL).</td>
                        </tr>
                        <tr>
                            <td><code>autoplay</code></td>
                            <td><code>0</code></td>
                            <td class="sub">Set <code>autoplay=1</code> to start playback immediately when the iframe opens.</td>
                        </tr>
                        <tr>
                            <td><code>download</code></td>
                            <td><code>1</code></td>
                            <td class="sub">Set <code>download=0</code> to hide the in-player Download button for view-only embeds.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exPlayerEmbed">Copy</button>
                    <pre id="exPlayerEmbed">// Returned automatically inside data.player on every resolve response
{
  "embed_url": "{{ url('/player') }}?token=SIGNED_PLAYER_TOKEN",
  "iframe_html": "&lt;iframe src=\"{{ url('/player') }}?token=SIGNED_PLAYER_TOKEN\" width=\"100%\" height=\"420\" frameborder=\"0\" allowfullscreen allow=\"autoplay; fullscreen; picture-in-picture\"&gt;&lt;/iframe&gt;"
}</pre>
                </div>
            </section>

            {{-- 6. HLS & HYBRID FFMPEG TRANSCODE --}}
            <section class="card" id="hls-transcode">
                <h2>6. HLS Adaptive Streaming &amp; Hybrid FFmpeg Transcoding</h2>
                <div class="grid-2">
                    <div>
                        <h3>HLS Playlist &amp; Segment Proxy</h3>
                        <p class="sub">
                            <code>GET /api/hls?url=...&amp;fs_id=...&amp;quality=720</code> rewrites upstream M3U8 playlists so every video chunk routes securely through signed <code>GET /api/segment?token=...</code> URLs (HMAC-SHA256 verified, 60-minute TTL).
                        </p>
                        <div class="code-wrap">
                            <pre>#EXTM3U
#EXT-X-VERSION:3
#EXT-X-TARGETDURATION:10
#EXTINF:10.000,
{{ url('/api/segment') }}?token=abcd1234.hmac_signature_here</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Server Transcode (<code>GET /api/media/transcode</code>)</h3>
                        <p class="sub">
                            Available when server FFmpeg + <code>proc_open()</code> are active (<code>ffmpeg_status.server_ready = true</code>). Supported target formats: <code>mp3</code> (<code>128</code>–<code>360</code> kbps), <code>m4a</code>, <code>opus</code>, <code>wav</code>, <code>mp4</code>, <code>mkv</code>, <code>webm</code>, <code>avi</code>, <code>mov</code>. On shared hosting without FFmpeg, the client converts via <code>public/vendor/ffmpeg/</code> WASM automatically.
                        </p>
                    </div>
                </div>
            </section>

            {{-- 7. BOT PROTECTION & HISTORY API --}}
            <section class="card" id="activity-bot">
                <h2>7. Guest Human Verification &amp; Activity History API</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Method &amp; Path</th>
                            <th>Payload / Params</th>
                            <th>Sample Output / Purpose</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>GET /api/human/challenge</code></td>
                            <td>Session cookie</td>
                            <td class="sub">Returns <code>{"challenge": {"token": "...", "question": "What is 6 + 3?"}}</code></td>
                        </tr>
                        <tr>
                            <td><code>POST /api/human/verify</code></td>
                            <td><code>{"token": "...", "answer": "9"}</code></td>
                            <td class="sub">Returns <code>{"success": true, "human_pass": "..."}</code> valid for unauthenticated web resolve requests</td>
                        </tr>
                        <tr>
                            <td><code>GET /api/media/history</code></td>
                            <td>Session cookie</td>
                            <td class="sub">Returns scoped <code>recent_played</code>, <code>recent_downloaded</code>, and clickable <code>platforms</code> counts</td>
                        </tr>
                        <tr>
                            <td><code>POST /api/media/activity</code></td>
                            <td><code>platform</code>, <code>action_type</code> (<code>played|downloaded</code>), <code>title</code>, <code>source_url</code></td>
                            <td class="sub">Logs playback or client-side Blob download completion and returns updated <code>history</code></td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 8. ADMIN COOKIE POOL API --}}
            <section class="card" id="cookie-api">
                <div class="card-head">
                    <div>
                        <h2>8. Admin Cookie Pool Monitoring API</h2>
                        <div class="sub">Requires a master API key or developer token holding the <code>admin</code> scope.</div>
                    </div>
                    <span class="pill warn">Scope: admin</span>
                </div>
                <div class="grid-2">
                    <div>
                        <h3>Inspect Pool (<code>GET /api/cookies/status</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exCookieRes">Copy</button>
                            <pre id="exCookieRes">{
  "success": true,
  "request_id": "77fa1021-e0d1-4a4e-8f2a-9a10c11b2099",
  "cookies": {
    "total": 2,
    "healthy": 1,
    "in_cooldown": 1,
    "strategy": "round_robin",
    "entries": [
      { "masked": "ndus=YTFg...XXcV", "status": "healthy", "hits": 18, "reason": null },
      { "masked": "ndus=Qm9w...kP21", "status": "cooldown", "hits": 42, "reason": "captcha_400210" }
    ]
  }
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Reset Cooldowns (<code>POST /api/cookies/reset</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exCookieReset">Copy</button>
                            <pre id="exCookieReset">curl -X POST {{ url('/api/cookies/reset') }} \
  -H "X-API-Key: YOUR_ADMIN_OR_MASTER_KEY"</pre>
                        </div>
                        <p class="sub" style="margin-top:10px;">
                            Clears all cached cooldown timers and usage hit counters across the configured TeraBox cookie pool immediately.
                        </p>
                    </div>
                </div>
            </section>

            {{-- 9. MULTI-LANGUAGE CODE EXAMPLES --}}
            <section class="card" id="code-examples">
                <h2>9. Multi-Language Code Examples</h2>
                <p class="sub">Copy and paste any snippet below into your project and swap in your API key.</p>

                <div class="tabs" id="sdkTabs">
                    <button type="button" class="btn tab-btn active" data-tab="curl">cURL</button>
                    <button type="button" class="btn tab-btn" data-tab="js">JavaScript (Fetch)</button>
                    <button type="button" class="btn tab-btn" data-tab="php">PHP (Laravel / cURL)</button>
                    <button type="button" class="btn tab-btn" data-tab="python">Python (Requests)</button>
                </div>

                <div class="tab-panel active" data-tab-panel="curl">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codeCurl">Copy</button>
                        <pre id="codeCurl"># 1. Resolve video metadata and download links
curl -X POST "{{ url('/api/media/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tbx_live_YOUR_TOKEN" \
  -d '{"url":"https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA","platform":"auto"}'

# 2. Download file via proxy (follows Range requests automatically)
curl -L -o "video.mp4" \
  -H "X-API-Key: tbx_live_YOUR_TOKEN" \
  "{{ url('/api/download') }}?url=https%3A%2F%2Fterabox.com%2Fs%2F1xxxx&fs_id=123456"</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="js">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codeJs">Copy</button>
                        <pre id="codeJs">async function resolveVideo(shareUrl, apiKey) {
  const response = await fetch('{{ url('/api/media/resolve') }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(apiKey ? { 'X-API-Key': apiKey } : {}),
    },
    body: JSON.stringify({ url: shareUrl, platform: 'auto' }),
  });

  const payload = await response.json();
  if (!response.ok || !payload.success) {
    throw new Error(`[${payload.error_code || response.status}] ${payload.error}`);
  }

  console.log('Title:', payload.data.metadata.title);
  console.log('Download URL:', payload.data.video_qualities[0]?.download_url);
  return payload.data;
}</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="php">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codePhp">Copy</button>
                        <pre id="codePhp">&lt;?php

use Illuminate\Support\Facades\Http;

$response = Http::withHeaders([
    'X-API-Key' => 'tbx_live_YOUR_TOKEN',
    'Accept' => 'application/json',
])->post('{{ url('/api/media/resolve') }}', [
    'url' => 'https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA',
    'platform' => 'auto',
]);

$result = $response->throw()->json('data');
$downloadUrl = $result['video_qualities'][0]['download_url'] ?? null;</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="python">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codePython">Copy</button>
                        <pre id="codePython">import requests

API_BASE = "{{ url('/api') }}"
HEADERS = {"X-API-Key": "tbx_live_YOUR_TOKEN"}

res = requests.post(
    f"{API_BASE}/media/resolve",
    headers=HEADERS,
    json={"url": "https://terabox.com/s/1xxxx", "platform": "auto"},
    timeout=30,
)
res.raise_for_status()
data = res.json()["data"]

dl_url = data["video_qualities"][0]["download_url"]
with requests.get(dl_url, headers=HEADERS, stream=True, timeout=120) as r:
    r.raise_for_status()
    with open("video.mp4", "wb") as f:
        for chunk in r.iter_content(chunk_size=65536):
            if chunk:
                f.write(chunk)</pre>
                    </div>
                </div>
            </section>

            {{-- 10. ERROR CODES --}}
            <section class="card" id="errors">
                <h2>10. Complete Error Codes &amp; Troubleshooting</h2>
                <p class="sub">Every failed API call returns structured JSON containing <code>success: false</code>, <code>error_code</code>, <code>error</code>, optional upstream <code>errno</code>, and <code>request_id</code>.</p>

                <div class="code-wrap" style="margin-bottom:14px;">
                    <pre>{
  "success": false,
  "status": "error",
  "error_code": "verification_required",
  "error": "TeraBox is requesting CAPTCHA verification on this request.",
  "error_detail": {
    "code": "verification_required",
    "message": "TeraBox is requesting CAPTCHA verification on this request.",
    "errno": 400210
  },
  "errno": 400210,
  "request_id": "92c11d65-f446-45c9-8066-2b34946335f0"
}</pre>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>HTTP</th>
                            <th><code>error_code</code></th>
                            <th>TeraBox <code>errno</code></th>
                            <th>Cause &amp; Recommended Fix</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>400 / 422</code></td>
                            <td><code>missing_parameter</code> / <code>invalid_url</code></td>
                            <td>—</td>
                            <td class="sub">Ensure <code>url</code> is provided and its host matches <code>supported_domains</code> in <code>/admin#domains</code>.</td>
                        </tr>
                        <tr>
                            <td><code>401</code></td>
                            <td><code>unauthorized</code></td>
                            <td>—</td>
                            <td class="sub">Missing, invalid, revoked, or expired key. Check your key inside <code>/portal#apps</code>.</td>
                        </tr>
                        <tr>
                            <td><code>401</code></td>
                            <td><code>password_required</code></td>
                            <td><code>-9</code>, <code>-12</code></td>
                            <td class="sub">Share requires a valid passcode; resend request with <code>pwd</code> set.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>forbidden</code></td>
                            <td>—</td>
                            <td class="sub">App awaiting admin approval, token missing scope (<code>resolve</code>/<code>stream</code>/<code>download</code>), or IP/Origin blocked by allowlist.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>human_verification_required</code></td>
                            <td>—</td>
                            <td class="sub">Guest user hasn't solved the human check. Use an API key, sign in, or verify via <code>POST /api/human/verify</code>.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>facebook_reels_disabled</code></td>
                            <td>—</td>
                            <td class="sub">Facebook Reels extraction is disabled in <code>/admin#facebook</code> (<code>FB_ENABLE_REELS=false</code>). Enable Reels or submit a standard Watch video URL.</td>
                        </tr>
                        <tr>
                            <td><code>404</code></td>
                            <td><code>not_found</code></td>
                            <td><code>-7</code>, <code>-10</code>, <code>105</code>, <code>31066</code></td>
                            <td class="sub">Link expired, deleted, or file doesn't exist in that folder path.</td>
                        </tr>
                        <tr>
                            <td><code>429</code></td>
                            <td><code>rate_limited</code> / Quota Exceeded</td>
                            <td>—</td>
                            <td class="sub">Per-minute limit or daily quota reached. Honor the <code>Retry-After</code> HTTP response header.</td>
                        </tr>
                        <tr>
                            <td><code>502</code></td>
                            <td><code>cookie_invalid</code> / <code>upstream_unexpected</code> / <code>upstream_unavailable</code></td>
                            <td><code>-6</code>, <code>400141</code></td>
                            <td class="sub">TeraBox cookie rejected/expired (refresh in <code>/admin#cookies</code>) or public Facebook video blocked/private (enable Embed/mbasic fallbacks or optional <code>FB_COOKIE</code> in <code>/admin#facebook</code>).</td>
                        </tr>
                        <tr>
                            <td><code>503</code></td>
                            <td><code>verification_required</code> / <code>ffmpeg_unavailable</code> / <code>facebook_disabled</code> / <code>xhamster_disabled</code></td>
                            <td><code>400210</code>, <code>400310</code></td>
                            <td class="sub">Upstream CAPTCHA challenge (enable Cloudflare Worker relay in <code>/admin#domains</code>), server FFmpeg unavailable (use browser WASM), or platform API kill-switch disabled in Admin.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <footer class="card" style="padding:14px 18px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:0.8rem; color:var(--muted);">
                <div>
                    <strong style="color:var(--text);">{{ config('app.name', 'HOA Downloader') }}</strong>
                    &mdash; {{ config('app.description') }}
                </div>
                <div>
                    By <a href="{{ config('app.author_uri', 'https://helpofai.com') }}" target="_blank" rel="noopener" style="color:#93c5fd; text-decoration:none; font-weight:600;">{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}</a>
                    &bull; Text Domain: {{ config('app.text_domain', 'helpofai') }}
                </div>
            </footer>
        </div>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('docsSidebar');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');

    function closeMobile() {
        sidebar.classList.remove('open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    }
    mobileMenuBtn.addEventListener('click', () => {
        const open = sidebar.classList.toggle('open');
        sbBackdrop.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', closeMobile);
    document.querySelectorAll('.toc-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 960) closeMobile();
        });
    });

    // Copy buttons
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = document.getElementById(btn.dataset.copyTarget);
            if (!target) return;
            try {
                await navigator.clipboard.writeText(target.textContent);
                const orig = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = orig; }, 1400);
            } catch {}
        });
    });

    // Multi-language SDK tabs
    const tabBtns = document.querySelectorAll('#sdkTabs [data-tab]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const name = btn.dataset.tab;
            tabBtns.forEach((b) => b.classList.toggle('active', b === btn));
            tabPanels.forEach((p) => p.classList.toggle('active', p.dataset.tabPanel === name));
        });
    });

    // Interactive Live API Playground
    const pgEndpoint = document.getElementById('pgEndpoint');
    const pgApiKey = document.getElementById('pgApiKey');
    const pgUrlWrap = document.getElementById('pgUrlWrap');
    const pgPwdWrap = document.getElementById('pgPwdWrap');
    const pgUrl = document.getElementById('pgUrl');
    const pgPwd = document.getElementById('pgPwd');
    const pgCurlOut = document.getElementById('pgCurlOut');
    const pgJsonOut = document.getElementById('pgJsonOut');
    const pgStatusText = document.getElementById('pgStatusText');
    const pgRunBtn = document.getElementById('pgRunBtn');
    const pgForm = document.getElementById('apiPlaygroundForm');
    const apiBase = @json(url('/api'));
    const defaultTbUrl = 'https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA';
    const defaultFbUrl = 'https://www.facebook.com/reel/987654321098765';
    const defaultXhUrl = 'https://xhamster.com/videos/sample-clip-xh12345';

    function buildPlaygroundConfig() {
        const mode = pgEndpoint.value;
        const key = pgApiKey.value.trim();
        let urlVal = pgUrl.value.trim();
        if (mode === 'fb_resolve' && (urlVal === '' || urlVal === defaultTbUrl || urlVal === defaultXhUrl)) {
            pgUrl.value = defaultFbUrl;
            urlVal = defaultFbUrl;
        } else if (mode === 'xh_resolve' && (urlVal === '' || urlVal === defaultTbUrl || urlVal === defaultFbUrl)) {
            pgUrl.value = defaultXhUrl;
            urlVal = defaultXhUrl;
        } else if ((mode === 'media_resolve' || mode === 'tb_resolve') && (urlVal === '' || urlVal === defaultFbUrl || urlVal === defaultXhUrl)) {
            pgUrl.value = defaultTbUrl;
            urlVal = defaultTbUrl;
        }
        const pwdVal = pgPwd.value.trim();
        const isResolve = mode === 'media_resolve' || mode === 'fb_resolve' || mode === 'xh_resolve' || mode === 'tb_resolve';

        pgUrlWrap.style.display = isResolve ? '' : 'none';
        pgPwdWrap.style.display = (mode === 'media_resolve' || mode === 'tb_resolve') ? '' : 'none';

        let endpointUrl = `${apiBase}/health`;
        let method = 'GET';
        let body = null;

        if (mode === 'cookies_status') {
            endpointUrl = `${apiBase}/cookies/status`;
        } else if (mode === 'media_resolve') {
            endpointUrl = `${apiBase}/media/resolve`;
            method = 'POST';
            body = { url: urlVal, platform: 'auto', ...(pwdVal ? { pwd: pwdVal } : {}) };
        } else if (mode === 'fb_resolve') {
            endpointUrl = `${apiBase}/facebook/resolve`;
            method = 'POST';
            body = { url: urlVal };
        } else if (mode === 'xh_resolve') {
            endpointUrl = `${apiBase}/xhamster/resolve`;
            method = 'POST';
            body = { url: urlVal };
        } else if (mode === 'tb_resolve') {
            endpointUrl = `${apiBase}/resolve`;
            method = 'POST';
            body = { url: urlVal, ...(pwdVal ? { pwd: pwdVal } : {}) };
        }

        const curlParts = [method === 'POST' ? `curl -X POST "${endpointUrl}"` : `curl "${endpointUrl}"`];
        if (key) curlParts.push(`  -H "X-API-Key: ${key}"`);
        if (body) {
            curlParts.push('  -H "Content-Type: application/json"');
            curlParts.push(`  -d '${JSON.stringify(body)}'`);
        }
        pgCurlOut.textContent = curlParts.join(' \\\n');

        return { endpointUrl, method, key, body };
    }

    pgEndpoint.addEventListener('change', buildPlaygroundConfig);
    pgApiKey.addEventListener('input', buildPlaygroundConfig);
    pgUrl.addEventListener('input', buildPlaygroundConfig);
    pgPwd.addEventListener('input', buildPlaygroundConfig);
    buildPlaygroundConfig();

    pgForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const cfg = buildPlaygroundConfig();
        pgRunBtn.disabled = true;
        pgStatusText.textContent = 'Sending request...';
        const started = performance.now();

        try {
            const headers = { Accept: 'application/json' };
            if (cfg.key) headers['X-API-Key'] = cfg.key;
            if (cfg.body) headers['Content-Type'] = 'application/json';

            const res = await fetch(cfg.endpointUrl, {
                method: cfg.method,
                headers,
                body: cfg.body ? JSON.stringify(cfg.body) : undefined,
            });
            const elapsed = Math.round(performance.now() - started);
            const text = await res.text();
            try {
                pgJsonOut.textContent = JSON.stringify(JSON.parse(text), null, 2);
            } catch {
                pgJsonOut.textContent = text;
            }
            pgStatusText.textContent = `HTTP ${res.status} in ${elapsed} ms`;
        } catch (err) {
            pgStatusText.textContent = 'Request failed';
            pgJsonOut.textContent = JSON.stringify({ error: err?.message || 'Network error' }, null, 2);
        } finally {
            pgRunBtn.disabled = false;
        }
    });
})();
</script>
</body>
</html>
