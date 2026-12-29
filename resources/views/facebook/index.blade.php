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
    <title>Facebook Video &amp; Reels Downloader - {{ config('app.name', 'HOA Downloader') }}</title>
    <meta name="description" content="Download public Facebook Videos, Watch clips, Facebook Reels, and fb.watch links in 1080p HD MP4, SD MP4, or MP3 audio with live speed progress.">
    <meta name="author" content="{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ route('facebook.index') }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
        :root {
            --bg: #070b14;
            --surface: #11192e;
            --surface-2: #17223d;
            --surface-3: #1e2d50;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(59, 130, 246, 0.42);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #1877f2;
            --accent-2: #3b82f6;
            --ok: #10b981;
            --warn: #f59e0b;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100dvh;
            line-height: 1.55;
            overflow-x: clip;
        }
        a, button, input { touch-action: manipulation; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 16px 18px 56px; }

        header.topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            padding: 12px 0 16px; border-bottom: 1px solid var(--border); margin-bottom: 20px;
        }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-weight: 800; }
        .logo {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, #1877f2, #0ea5e9);
            display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 800; color: #fff;
        }
        .nav-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 14px; border-radius: 9px; font-size: 0.84rem; font-weight: 600;
            text-decoration: none; border: 1px solid var(--border); background: var(--surface-2);
            color: var(--text); cursor: pointer; min-height: 38px;
        }
        .btn-primary { background: linear-gradient(135deg, #1877f2, #2563eb); border-color: transparent; color: #fff; }
        .btn-ok { background: linear-gradient(135deg, #059669, #10b981); border-color: transparent; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 0.77rem; min-height: 32px; }

        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 15px; padding: 20px; margin-bottom: 18px; min-width: 0;
        }
        .hero {
            background: linear-gradient(155deg, #132245, #0e172c);
            border: 1px solid var(--border-strong);
        }
        .badge {
            display: inline-block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            color: #93c5fd; background: rgba(24, 119, 242, 0.18); border: 1px solid rgba(96, 165, 250, 0.35);
            padding: 3px 10px; border-radius: 999px; margin-bottom: 10px;
        }
        h1 { margin: 0 0 8px; font-size: clamp(1.4rem, 3vw, 1.95rem); line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.12rem; }
        .sub { color: var(--muted); font-size: 0.88rem; }

        .chips { display: flex; flex-wrap: wrap; gap: 7px; margin: 14px 0; }
        .chip {
            padding: 5px 11px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;
            background: var(--surface-2); border: 1px solid var(--border); color: #cbd5e1; cursor: pointer;
        }
        .chip:hover { border-color: var(--border-strong); color: #fff; }

        .input-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; }
        .url-wrap { position: relative; display: flex; align-items: center; min-width: 0; }
        input[type="text"] {
            width: 100%; background: #080d1a; border: 1px solid var(--border); color: var(--text);
            border-radius: 10px; padding: 12px 74px 12px 14px; font-size: 0.94rem; outline: none;
        }
        input:focus { border-color: var(--accent); }
        .paste-btn { position: absolute; right: 6px; padding: 6px 10px; min-height: 32px; font-size: 0.74rem; }

        .progress-wrap {
            display: none; margin-top: 12px; background: #080d1a;
            border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px;
        }
        .progress-wrap.active { display: block; }
        .progress-track { width: 100%; height: 8px; border-radius: 999px; background: var(--surface-2); overflow: hidden; margin-top: 6px; }
        .progress-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #1877f2, #10b981); transition: width .2s ease; }

        .human-gate {
            margin-top: 12px; padding: 10px 12px; border-radius: 10px;
            background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.35);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-size: 0.84rem;
        }
        .human-gate.verified { background: rgba(16, 185, 129, 0.09); border-color: rgba(16, 185, 129, 0.35); }
        .alert { display: none; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 0.9rem; }
        .alert.err { display: block; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.4); color: #fecaca; }
        .alert.info { display: block; background: rgba(59, 130, 246, 0.14); border: 1px solid rgba(59, 130, 246, 0.4); color: #bfdbfe; }

        .studio { display: none; }
        .studio.active { display: block; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .meta-head { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 14px; }
        .thumb { width: 160px; aspect-ratio: 16/9; border-radius: 10px; object-fit: cover; background: #080d1a; border: 1px solid var(--border); flex-shrink: 0; }
        video { width: 100%; max-height: 360px; border-radius: 12px; background: #000; border: 1px solid var(--border); display: none; margin-bottom: 12px; }
        video.active { display: block; }

        .dl-list { display: flex; flex-direction: column; gap: 8px; }
        .dl-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
            padding: 10px 12px; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border);
        }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .pill.ok { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
        .pill.info { background: rgba(59, 130, 246, 0.16); color: #93c5fd; }

        .dl-popup {
            position: fixed; right: 18px; bottom: 18px; width: 390px; max-width: calc(100vw - 20px);
            background: #10192e; border: 1px solid var(--border-strong); border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.65); z-index: 90; display: none; flex-direction: column; overflow: hidden;
        }
        .dl-popup.active { display: flex; }
        .dl-popup-head {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 11px 13px; background: rgba(24, 119, 242, 0.16); border-bottom: 1px solid var(--border);
            cursor: grab; user-select: none; touch-action: none;
        }
        .dl-popup-body { padding: 11px 13px; display: flex; flex-direction: column; gap: 8px; max-height: 260px; overflow-y: auto; }
        .dl-job { background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 9px 11px; font-size: 0.8rem; display: flex; flex-direction: column; gap: 6px; }
        .dl-bar-track { width: 100%; height: 7px; border-radius: 999px; background: #080d1a; border: 1px solid var(--border); overflow: hidden; }
        .dl-bar-fill { height: 100%; width: 0%; border-radius: 999px; background: linear-gradient(90deg, #3b82f6, #10b981); transition: width 0.15s ease; }
        .dl-ff-box { display: none; flex-direction: column; gap: 4px; padding: 6px 8px; border-radius: 7px; background: rgba(15, 23, 42, 0.75); border: 1px solid rgba(168, 85, 247, 0.3); }
        .dl-ff-box.active { display: flex; }
        .dl-ff-head { display: flex; justify-content: space-between; font-size: 0.72rem; color: #d8b4fe; }
        .dl-ff-track { width: 100%; height: 6px; border-radius: 999px; background: #080d1a; overflow: hidden; }
        .dl-ff-fill { height: 100%; width: 0%; border-radius: 999px; background: linear-gradient(90deg, #f59e0b, #a855f7, #10b981); transition: width 0.15s ease; }

        @media (max-width: 820px) {
            .grid-2, .grid-3, .input-row { grid-template-columns: 1fr; }
            .meta-head { flex-direction: column; }
            .thumb { width: 100%; max-width: 280px; }
        }
        @media (max-width: 640px) {
            input[type="text"] { font-size: 16px; min-height: 44px; }
            .dl-popup { left: 10px; right: 10px; bottom: 10px; width: auto; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="topbar">
        <a href="{{ route('facebook.index') }}" class="brand">
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 36])->render() !!}
            <span>Facebook Video &amp; Reels Downloader</span>
        </a>
        <nav class="nav-bar" aria-label="Facebook Navigation">
            {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
            <a href="{{ route('home') }}" class="btn btn-sm">All Platforms</a>
            <a href="{{ route('docs') }}" class="btn btn-sm">API Docs</a>
            @auth
                @if (auth()->user()->isActive())
                    <a href="{{ route('portal.index') }}" class="btn btn-primary btn-sm">My Account</a>
                @else
                    <a href="{{ route('auth.pending') }}" class="btn btn-sm">Pending</a>
                @endif
            @else
                <a href="{{ route('auth.login') }}" class="btn btn-sm">Sign In</a>
                <a href="{{ route('auth.register') }}" class="btn btn-primary btn-sm">Register Free</a>
            @endauth
        </nav>
    </header>

    <section class="card hero">
        <span class="badge">Dedicated Facebook &amp; Reels Engine</span>
        <h1>Download Facebook Videos &amp; Reels in HD MP4</h1>
        <p class="sub" style="margin:0 0 12px;">
            Supports public Facebook Watch videos, Facebook Reels (<code>/reel/</code>, <code>/share/r/</code>), <code>fb.watch</code> short links, and desktop/mobile URLs cleanly via <code>POST /api/facebook/resolve</code>.
        </p>

        <div class="chips">
            <button type="button" class="chip" data-sample="https://www.facebook.com/watch/?v=1234567890">Sample Watch Video</button>
            <button type="button" class="chip" data-sample="https://www.facebook.com/reel/9876543210">Sample Facebook Reel</button>
            <button type="button" class="chip" data-sample="https://www.facebook.com/share/r/ExampleToken">Sample /share/r/ Link</button>
            <button type="button" class="chip" data-sample="https://fb.watch/ExampleSlug/">Sample fb.watch Link</button>
        </div>

        <form id="fbResolveForm">
            <div class="input-row">
                <div class="url-wrap">
                    <input type="text" id="fbUrlInput" inputmode="url" autocomplete="url" placeholder="Paste Facebook Video, Watch, Reel, or fb.watch URL..." required>
                    <button type="button" class="btn btn-sm paste-btn" id="fbPasteBtn">Paste</button>
                </div>
                <button type="submit" class="btn btn-primary" id="fbResolveBtn">Fetch Video / Reel</button>
            </div>

            <div class="progress-wrap" id="fbProgressWrap">
                <div style="display:flex; justify-content:space-between; font-size:0.78rem; color:var(--muted);">
                    <span id="fbProgressStage">Inspecting Facebook link...</span>
                    <strong id="fbProgressPct">0%</strong>
                </div>
                <div class="progress-track"><div class="progress-fill" id="fbProgressFill"></div></div>
            </div>

            @auth
                <div class="human-gate verified">
                    <span>&#10003; Signed in as <strong>{{ auth()->user()->name }}</strong> &mdash; Human verification bypassed.</span>
                </div>
            @elseif ($requireHumanVerify && is_array($humanChallenge))
                <div class="human-gate" id="fbHumanGate">
                    <div>
                        <strong>Human Check:</strong>
                        <span id="fbHumanQuestion">{{ $humanChallenge['question'] }}</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="text" id="fbHumanAnswer" inputmode="numeric" placeholder="Answer" style="width:92px; padding:6px 10px;">
                        <button type="button" class="btn btn-ok btn-sm" id="fbHumanVerifyBtn">Verify</button>
                    </div>
                </div>
            @endauth
        </form>
    </section>

    <div id="fbAlertBox" class="alert"></div>

    <section class="studio" id="fbStudio">
        <div class="card">
            <div id="fbProPlayer" style="margin-bottom:14px; display:none;"></div>
            <div id="fbEmbedBox" style="display:none; background:#080d1a; border:1px solid rgba(99,102,241,0.35); border-radius:10px; padding:10px 12px; margin-bottom:14px; gap:8px; flex-direction:column;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                    <strong style="font-size:0.8rem; color:#c7d2fe;">Embed Player (<code>&lt;iframe&gt;</code>)</strong>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="btn btn-sm" id="fbCopyEmbedBtn">Copy Iframe</button>
                        <a href="#" target="_blank" rel="noopener" class="btn btn-sm" id="fbOpenEmbedLink">Open Player</a>
                    </div>
                </div>
                <code id="fbEmbedCode" style="display:block; font-size:0.72rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:#93c5fd;"></code>
            </div>
            <div class="meta-head">
                <div id="fbThumbWrap"></div>
                <div style="min-width:0; flex:1;">
                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:6px;" id="fbMetaTags"></div>
                    <h2 id="fbTitle" style="margin:0 0 6px;">-</h2>
                    <div class="sub" id="fbDesc"></div>
                </div>
            </div>

            <div class="grid-3">
                <div>
                    <h3>Video Qualities (HD / SD MP4)</h3>
                    <div class="dl-list" id="fbQualityList"></div>
                </div>
                <div>
                    <h3>Audio Tracks (M4A / MP3 FFmpeg)</h3>
                    <div class="dl-list" id="fbAudioList"></div>
                </div>
                <div>
                    <h3>Hybrid Containers (MKV / WEBM / AVI)</h3>
                    <div class="dl-list" id="fbContainerList"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="grid-3">
            <div>
                <h3>Dedicated API Endpoint</h3>
                <p class="sub"><code>POST {{ url('/api/facebook/resolve') }}</code> resolves Watch, Reels, <code>/share/r/</code>, and <code>fb.watch</code> links into signed stream/download URLs.</p>
            </div>
            <div>
                <h3>Live Range Proxy</h3>
                <p class="sub"><code>GET {{ url('/api/facebook/stream') }}</code> &amp; <code>/api/facebook/download</code> forward <code>Range</code> bytes with <code>X-Total-Bytes</code>.</p>
            </div>
            <div>
                <h3>More Formats</h3>
                <p class="sub">Need TeraBox, YouTube, Instagram, X/Twitter, or browser FFmpeg WASM? <a href="{{ route('home') }}" style="color:#93c5fd;">Open Full Multi-Platform Downloader</a>.</p>
            </div>
        </div>
    </section>
</div>

<div class="dl-popup" id="fbDlPopup">
    <div class="dl-popup-head" id="fbDlPopupHead">
        <strong style="font-size:0.86rem;">Facebook Downloads</strong>
        <button type="button" class="btn btn-sm" id="fbDlCloseBtn">✕</button>
    </div>
    <div class="dl-popup-body" id="fbDlList"></div>
</div>

<script src="/js/hoa-player-abr.js?v=2.1.1"></script>
<script src="/js/hoa-player.js?v=2.1.1"></script>
<script>
(() => {
    const form = document.getElementById('fbResolveForm');
    const urlInput = document.getElementById('fbUrlInput');
    const pasteBtn = document.getElementById('fbPasteBtn');
    const resolveBtn = document.getElementById('fbResolveBtn');
    const progressWrap = document.getElementById('fbProgressWrap');
    const progressStage = document.getElementById('fbProgressStage');
    const progressPct = document.getElementById('fbProgressPct');
    const progressFill = document.getElementById('fbProgressFill');
    const alertBox = document.getElementById('fbAlertBox');
    const studio = document.getElementById('fbStudio');
    const playerEl = document.getElementById('fbProPlayer');
    const fbEmbedBox = document.getElementById('fbEmbedBox');
    const fbEmbedCode = document.getElementById('fbEmbedCode');
    const fbCopyEmbedBtn = document.getElementById('fbCopyEmbedBtn');
    const fbOpenEmbedLink = document.getElementById('fbOpenEmbedLink');
    let fbProPlayer = null;
    let fbEmbedHtml = '';
    if (fbCopyEmbedBtn) {
        fbCopyEmbedBtn.addEventListener('click', async () => {
            if (!fbEmbedHtml) return;
            try { await navigator.clipboard.writeText(fbEmbedHtml); fbCopyEmbedBtn.textContent = 'Copied!'; setTimeout(() => { fbCopyEmbedBtn.textContent = 'Copy Iframe'; }, 1300); } catch {}
        });
    }
    const thumbWrap = document.getElementById('fbThumbWrap');
    const metaTags = document.getElementById('fbMetaTags');
    const titleEl = document.getElementById('fbTitle');
    const descEl = document.getElementById('fbDesc');
    const qualityList = document.getElementById('fbQualityList');
    const audioList = document.getElementById('fbAudioList');
    const containerList = document.getElementById('fbContainerList');

    const dlPopup = document.getElementById('fbDlPopup');
    const dlPopupHead = document.getElementById('fbDlPopupHead');
    const dlList = document.getElementById('fbDlList');
    const dlCloseBtn = document.getElementById('fbDlCloseBtn');

    let humanToken = @json($humanChallenge['token'] ?? null);
    let humanPass = sessionStorage.getItem('terabox_human_pass') || null;
    const humanAnswer = document.getElementById('fbHumanAnswer');
    const humanVerifyBtn = document.getElementById('fbHumanVerifyBtn');
    const humanGate = document.getElementById('fbHumanGate');
    const humanQuestion = document.getElementById('fbHumanQuestion');

    document.querySelectorAll('[data-sample]').forEach((btn) => {
        btn.addEventListener('click', () => {
            urlInput.value = btn.dataset.sample;
            urlInput.focus();
        });
    });

    pasteBtn.addEventListener('click', async () => {
        try {
            const txt = (await navigator.clipboard.readText()).trim();
            if (txt) {
                urlInput.value = txt;
                pasteBtn.textContent = 'Pasted ✓';
                setTimeout(() => { pasteBtn.textContent = 'Paste'; }, 1200);
                return;
            }
        } catch {}
        urlInput.focus();
    });

    const webUiToken = @json($webUiToken ?? '');
    if (humanVerifyBtn) {
        humanVerifyBtn.addEventListener('click', async () => {
            const res = await fetch('/api/human/verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ token: humanToken, answer: humanAnswer.value.trim() }),
            });
            const json = await res.json();
            if (res.ok && json.success) {
                humanPass = json.human_pass;
                sessionStorage.setItem('terabox_human_pass', humanPass);
                humanGate.classList.add('verified');
                humanGate.innerHTML = '<span>&#10003; Human verified. You can now download Facebook videos &amp; reels.</span>';
            } else {
                if (json.challenge) {
                    humanToken = json.challenge.token;
                    humanQuestion.textContent = json.challenge.question;
                }
                showAlert(json.error || 'Incorrect answer.', 'err');
            }
        });
    }

    function showAlert(msg, type = 'err') {
        alertBox.className = 'alert ' + type;
        alertBox.textContent = msg;
    }

    function formatBytes(b) {
        const n = Number(b);
        if (!Number.isFinite(n) || n <= 0) return '0 B';
        const u = ['B', 'KB', 'MB', 'GB'];
        let i = 0; let v = n;
        while (v >= 1024 && i < u.length - 1) { v /= 1024; i++; }
        return (i === 0 ? v.toFixed(0) : v.toFixed(2)) + ' ' + u[i];
    }

    // Moveable popup drag
    (function enableDrag() {
        let dragging = false, ox = 0, oy = 0;
        dlPopupHead.addEventListener('mousedown', (e) => {
            if (e.target.closest('button')) return;
            const r = dlPopup.getBoundingClientRect();
            dlPopup.style.right = 'auto'; dlPopup.style.bottom = 'auto';
            dlPopup.style.left = r.left + 'px'; dlPopup.style.top = r.top + 'px';
            ox = e.clientX - r.left; oy = e.clientY - r.top; dragging = true;
        });
        document.addEventListener('mousemove', (e) => {
            if (!dragging) return;
            dlPopup.style.left = Math.max(8, Math.min(window.innerWidth - dlPopup.offsetWidth - 8, e.clientX - ox)) + 'px';
            dlPopup.style.top = Math.max(8, Math.min(window.innerHeight - dlPopup.offsetHeight - 8, e.clientY - oy)) + 'px';
        });
        document.addEventListener('mouseup', () => { dragging = false; });
    })();
    dlCloseBtn.addEventListener('click', () => dlPopup.classList.remove('active'));

    let fbFfmpegPromise = null;
    async function loadFbFfmpeg() {
        if (!fbFfmpegPromise) {
            fbFfmpegPromise = (async () => {
                if (!window.FFmpegWASM) {
                    await new Promise((res, rej) => {
                        const s = document.createElement('script');
                        s.src = '/vendor/ffmpeg/ffmpeg.js';
                        s.async = true;
                        s.onload = res;
                        s.onerror = () => rej(new Error('Failed to load browser FFmpeg WASM.'));
                        document.head.appendChild(s);
                    });
                }
                const instance = new window.FFmpegWASM.FFmpeg();
                await instance.load({
                    coreURL: '/vendor/ffmpeg/ffmpeg-core.js',
                    wasmURL: '/vendor/ffmpeg/ffmpeg-core.wasm',
                });
                return instance;
            })().catch((e) => { fbFfmpegPromise = null; throw e; });
        }
        return fbFfmpegPromise;
    }

    async function startFbDownload(url, filename, options = {}) {
        const job = document.createElement('div');
        job.className = 'dl-job';
        job.innerHTML = `
            <div style="font-weight:700; word-break:break-all;"></div>
            <div class="sub" data-info>Starting...</div>
            <div class="dl-bar-track"><div class="dl-bar-fill" data-dl-fill></div></div>
            <div class="dl-ff-box" data-ff-box>
                <div class="dl-ff-head"><span data-ff-label>FFmpeg: Waiting...</span><strong data-ff-pct>0%</strong></div>
                <div class="dl-ff-track"><div class="dl-ff-fill" data-ff-fill></div></div>
            </div>
        `;
        job.querySelector('div').textContent = filename;
        const info = job.querySelector('[data-info]');
        const dlFill = job.querySelector('[data-dl-fill]');
        const ffBox = job.querySelector('[data-ff-box]');
        const ffLabel = job.querySelector('[data-ff-label]');
        const ffPct = job.querySelector('[data-ff-pct]');
        const ffFill = job.querySelector('[data-ff-fill]');
        if (options.sourceWasm) ffBox.classList.add('active');
        dlList.prepend(job);
        dlPopup.classList.add('active');

        try {
            const res = await fetch(url);
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const total = Number(res.headers.get('x-total-bytes') || res.headers.get('content-length') || 0);
            const reader = res.body.getReader();
            const chunks = [];
            let received = 0;
            const t0 = performance.now();
            while (true) {
                const { done, value } = await reader.read();
                if (done) break;
                chunks.push(value);
                received += value.byteLength;
                const sec = Math.max((performance.now() - t0) / 1000, 0.1);
                const effTotal = total > 0 ? Math.max(total, received) : 0;
                const pctNum = effTotal > 0 ? Math.min(99, (received / effTotal) * 100) : 0;
                const pct = effTotal > 0 ? pctNum.toFixed(1) + '%' : formatBytes(received);
                const totalLabel = effTotal > 0 ? ((received > total ? '~' : '') + formatBytes(effTotal)) : 'Streaming';
                if (effTotal > 0) dlFill.style.width = `${pctNum.toFixed(1)}%`;
                info.textContent = `Download: ${pct} • ${formatBytes(received)} / ${totalLabel} • ${formatBytes(received / sec)}/s`;
            }

            dlFill.style.width = '100%';
            info.textContent = `Downloaded ${formatBytes(received)} (100%)`;

            if (options.sourceWasm && options.targetFormat) {
                const merged = new Uint8Array(received);
                let off = 0;
                for (const c of chunks) { merged.set(c, off); off += c.byteLength; }
                ffBox.classList.add('active');
                ffLabel.textContent = 'FFmpeg: Loading WASM...';
                ffPct.textContent = '...';
                const ffmpeg = await loadFbFfmpeg();
                const id = Date.now();
                const outFmt = String(options.targetFormat).toLowerCase();
                const inName = `in_${id}.mp4`;
                const outName = `out_${id}.${outFmt}`;
                const onProgress = ({ progress }) => {
                    const p = Math.max(0, Math.min(100, (Number(progress) || 0) * 100));
                    ffFill.style.width = `${p.toFixed(1)}%`;
                    ffPct.textContent = `${Math.round(p)}%`;
                    ffLabel.textContent = `FFmpeg ${outFmt.toUpperCase()}: Processing...`;
                };
                ffmpeg.on('progress', onProgress);
                try {
                    await ffmpeg.writeFile(inName, merged);
                    let args = ['-y', '-i', inName, '-c', 'copy', outName];
                    if (outFmt === 'mp3') {
                        const kbps = String(options.bitrate || '192').replace(/\D+/g, '') || '192';
                        args = ['-y', '-i', inName, '-vn', '-c:a', 'libmp3lame', '-b:a', `${kbps}k`, outName];
                    } else if (outFmt === 'm4a') {
                        args = ['-y', '-i', inName, '-vn', '-c:a', 'aac', '-b:a', '192k', outName];
                    } else if (outFmt === 'opus') {
                        args = ['-y', '-i', inName, '-vn', '-c:a', 'libopus', '-b:a', '160k', outName];
                    } else if (outFmt === 'wav') {
                        args = ['-y', '-i', inName, '-vn', '-c:a', 'pcm_s16le', outName];
                    } else if (outFmt === 'webm') {
                        args = ['-y', '-i', inName, '-c:v', 'libvpx', '-crf', '26', '-b:v', '1M', '-c:a', 'libvorbis', outName];
                    } else if (outFmt === 'avi') {
                        args = ['-y', '-i', inName, '-c:v', 'mpeg4', '-q:v', '5', '-c:a', 'libmp3lame', outName];
                    }
                    const code = await ffmpeg.exec(args);
                    if (code !== 0) throw new Error(`FFmpeg WASM exited with ${code}`);
                    const outBytes = await ffmpeg.readFile(outName);
                    ffFill.style.width = '100%';
                    ffPct.textContent = '100%';
                    ffLabel.textContent = `FFmpeg ${outFmt.toUpperCase()}: Completed (${formatBytes(outBytes.byteLength)})`;
                    const outBlobUrl = URL.createObjectURL(new Blob([outBytes.buffer]));
                    const a = document.createElement('a');
                    a.href = outBlobUrl; a.download = filename; a.style.display = 'none';
                    document.body.appendChild(a); a.click(); a.remove();
                } finally {
                    if (typeof ffmpeg.off === 'function') ffmpeg.off('progress', onProgress);
                }
                return;
            }

            const blobUrl = URL.createObjectURL(new Blob(chunks, { type: res.headers.get('content-type') || 'video/mp4' }));
            const a = document.createElement('a');
            a.href = blobUrl; a.download = filename; a.style.display = 'none';
            document.body.appendChild(a); a.click(); a.remove();
            info.textContent = `Completed (${formatBytes(received)})`;
        } catch (err) {
            info.textContent = 'Failed: ' + (err?.message || 'Error');
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.className = 'alert';
        resolveBtn.disabled = true;
        progressWrap.classList.add('active');
        progressStage.textContent = 'Extracting Facebook Video / Reel streams...';
        progressPct.textContent = '45%';
        progressFill.style.width = '45%';

        try {
            const res = await fetch('/api/facebook/resolve', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...(webUiToken ? { 'X-HOA-Web-Token': webUiToken } : {}),
                },
                body: JSON.stringify({
                    url: urlInput.value.trim(),
                    ...(humanPass ? { human_pass: humanPass } : {}),
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                if (json.error_code === 'human_verification_required' && json.challenge && humanQuestion) {
                    humanToken = json.challenge.token;
                    humanQuestion.textContent = json.challenge.question;
                }
                throw new Error(json.error || `HTTP ${res.status}`);
            }

            progressPct.textContent = '100%';
            progressFill.style.width = '100%';

            const d = json.data;
            titleEl.textContent = d.metadata?.title || 'Facebook Video';
            descEl.textContent = d.metadata?.description || '';
            thumbWrap.innerHTML = d.metadata?.thumbnail
                ? `<img class="thumb" src="${d.metadata.thumbnail}" alt="" loading="lazy" referrerpolicy="no-referrer">`
                : '';

            metaTags.innerHTML = '';
            [
                d.content_type ? d.content_type.toUpperCase() : 'VIDEO',
                d.strategy,
                d.metadata?.duration_formatted,
                d.metadata?.author,
            ].filter(Boolean).forEach((t) => {
                const s = document.createElement('span');
                s.className = 'pill ok';
                s.textContent = t;
                metaTags.appendChild(s);
            });

            if (fbEmbedBox) {
                if (d.player?.iframe_html && d.player?.embed_url) {
                    fbEmbedHtml = d.player.iframe_html;
                    fbEmbedCode.textContent = d.player.iframe_html;
                    fbOpenEmbedLink.href = d.player.embed_url;
                    fbEmbedBox.style.display = 'flex';
                } else {
                    fbEmbedHtml = '';
                    fbEmbedBox.style.display = 'none';
                }
            }

            qualityList.innerHTML = '';
            (d.video_qualities || []).forEach((q, qIdx) => {
                const row = document.createElement('div');
                row.className = 'dl-row';
                row.innerHTML = `<div><strong>${q.label || q.quality}</strong><div class="sub">${q.size_formatted || 'MP4'}</div></div><div style="display:flex;gap:6px;"></div>`;
                const act = row.lastElementChild;
                if (q.stream_url) {
                    const p = document.createElement('button');
                    p.type = 'button'; p.className = 'btn btn-sm'; p.textContent = 'Play';
                    p.onclick = () => {
                        if (!fbProPlayer && typeof window.HoaProPlayer === 'function') {
                            fbProPlayer = new window.HoaProPlayer(playerEl, {
                                onDownload: (active) => {
                                    const fname = (d.metadata?.title || 'facebook_video').replace(/[^A-Za-z0-9._-]+/g, '_') + '_' + (active.quality || 'hd') + '.mp4';
                                    if (active.download_url) startFbDownload(active.download_url, fname);
                                },
                            });
                        }
                        playerEl.style.display = 'block';
                        if (fbProPlayer) {
                            fbProPlayer.load({
                                title: d.metadata?.title || 'Facebook Video',
                                platform: 'Facebook',
                                poster: d.metadata?.thumbnail,
                                qualities: d.video_qualities,
                                preferredIndex: qIdx,
                                autoplay: true,
                                showDownload: true,
                            });
                        }
                    };
                    act.appendChild(p);
                }
                if (q.download_url) {
                    const dl = document.createElement('button');
                    dl.type = 'button'; dl.className = 'btn btn-ok btn-sm'; dl.textContent = 'Download';
                    const fname = (d.metadata?.title || 'facebook_video').replace(/[^A-Za-z0-9._-]+/g, '_') + '_' + (q.quality || 'hd') + '.mp4';
                    dl.onclick = () => startFbDownload(q.download_url, fname);
                    act.appendChild(dl);
                }
                qualityList.appendChild(row);
            });

            audioList.innerHTML = '';
            (d.audio_formats || []).forEach((a) => {
                const row = document.createElement('div');
                row.className = 'dl-row';
                row.innerHTML = `<div><strong>${a.label}</strong><div class="sub">${a.size_formatted || ''}</div></div>`;
                if (a.download_url) {
                    const dl = document.createElement('button');
                    dl.type = 'button'; dl.className = 'btn btn-ok btn-sm'; dl.textContent = 'Download';
                    dl.onclick = () => startFbDownload(a.download_url, `facebook_audio_${a.bitrate || '192kbps'}.${a.format || 'm4a'}`);
                    row.appendChild(dl);
                } else if (a.transcode_mode === 'browser_wasm' && a.source_download_url) {
                    const dl = document.createElement('button');
                    dl.type = 'button'; dl.className = 'btn btn-ok btn-sm'; dl.textContent = 'Convert (WASM)';
                    dl.onclick = () => startFbDownload(a.source_download_url, `facebook_${a.bitrate || '192kbps'}.${a.format || 'mp3'}`, {
                        sourceWasm: true,
                        targetFormat: a.format || 'mp3',
                        bitrate: a.bitrate || '192kbps',
                    });
                    row.appendChild(dl);
                }
                audioList.appendChild(row);
            });
            if (!audioList.children.length) {
                audioList.innerHTML = '<div class="sub">No audio conversions available for this stream.</div>';
            }

            if (containerList) {
                containerList.innerHTML = '';
                (d.video_containers || []).forEach((c) => {
                    const row = document.createElement('div');
                    row.className = 'dl-row';
                    row.innerHTML = `<div><strong>${c.label || c.format}</strong><div class="sub">${c.transcode_mode || (c.native ? 'Native' : 'FFmpeg')}</div></div>`;
                    if (c.download_url) {
                        const dl = document.createElement('button');
                        dl.type = 'button'; dl.className = 'btn btn-ok btn-sm'; dl.textContent = 'Download';
                        dl.onclick = () => startFbDownload(c.download_url, `facebook_video.${c.format || 'mkv'}`);
                        row.appendChild(dl);
                    } else if (c.transcode_mode === 'browser_wasm' && c.source_download_url) {
                        const dl = document.createElement('button');
                        dl.type = 'button'; dl.className = 'btn btn-ok btn-sm'; dl.textContent = 'Convert (WASM)';
                        dl.onclick = () => startFbDownload(c.source_download_url, `facebook_video.${c.format || 'mkv'}`, {
                            sourceWasm: true,
                            targetFormat: c.format || 'mkv',
                        });
                        row.appendChild(dl);
                    }
                    containerList.appendChild(row);
                });
            }

            if (d.note) showAlert(d.note, 'info');
            studio.classList.add('active');
        } catch (err) {
            showAlert(err.message || 'Unable to resolve Facebook URL.', 'err');
        } finally {
            resolveBtn.disabled = false;
        }
    });
})();
</script>
</body>
</html>
