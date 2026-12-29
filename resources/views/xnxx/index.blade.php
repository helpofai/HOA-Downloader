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
    <meta name="robots" content="noindex, nofollow">
    <title>XNXX Multi-Domain Video &amp; HLS Downloader - {{ config('app.name', 'HOA Downloader') }}</title>
    <meta name="description" content="Self-hosted multi-domain XNXX video &amp; HLS downloader with automatic mirror failover, Range-seekable MP4 streaming, and Hybrid FFmpeg conversion.">
    <meta name="author" content="{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ route('xnxx.index') }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
        :root {
            --bg: #070b14;
            --surface: #11192e;
            --surface-2: #17223d;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(56, 189, 248, 0.42);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --accent-2: #2563eb;
            --ok: #10b981;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg); color: var(--text); min-height: 100dvh; line-height: 1.55; overflow-x: clip;
        }
        a, button, input { touch-action: manipulation; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 16px 18px 56px; }
        header.topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            padding: 12px 0 16px; border-bottom: 1px solid var(--border); margin-bottom: 20px;
        }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-weight: 800; }
        .nav-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 14px; border-radius: 9px; font-size: 0.84rem; font-weight: 600;
            text-decoration: none; border: 1px solid var(--border); background: var(--surface-2);
            color: var(--text); cursor: pointer; min-height: 38px;
        }
        .btn-primary { background: linear-gradient(135deg, #2563eb, #38bdf8); border-color: transparent; color: #fff; }
        .btn-ok { background: linear-gradient(135deg, #059669, #10b981); border-color: transparent; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 0.77rem; min-height: 32px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 15px; padding: 20px; margin-bottom: 18px; min-width: 0; }
        .hero { background: linear-gradient(155deg, #0c2240, #0e172c); border: 1px solid var(--border-strong); }
        .badge {
            display: inline-block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            color: #7dd3fc; background: rgba(56, 189, 248, 0.14); border: 1px solid rgba(56, 189, 248, 0.35);
            padding: 3px 10px; border-radius: 999px; margin-bottom: 10px;
        }
        h1 { margin: 0 0 8px; font-size: clamp(1.4rem, 3vw, 1.95rem); line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.12rem; }
        h3 { margin: 0 0 8px; font-size: 0.98rem; }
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
            border-radius: 10px; padding: 12px 76px 12px 14px; font-size: 0.95rem; outline: none; min-height: 46px;
        }
        input[type="text"]:focus { border-color: var(--accent); }
        .paste-btn { position: absolute; right: 7px; }
        .progress-wrap { margin-top: 12px; display: none; }
        .progress-wrap.active { display: block; }
        .progress-track { height: 7px; background: #080d1a; border-radius: 999px; overflow: hidden; margin-top: 6px; }
        .progress-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #2563eb, #38bdf8, #10b981); transition: width .25s ease; }
        .human-gate {
            margin-top: 12px; padding: 10px 12px; border-radius: 10px;
            background: var(--surface-2); border: 1px solid var(--border);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-size: 0.84rem;
        }
        .human-gate.verified { border-color: rgba(16, 185, 129, 0.45); color: #6ee7b7; }
        .alert { padding: 11px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 0.86rem; display: none; }
        .alert.err { display: block; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.4); color: #fecaca; }
        .alert.info { display: block; background: rgba(59, 130, 246, 0.14); border: 1px solid rgba(59, 130, 246, 0.4); color: #bfdbfe; }
        .studio { display: none; }
        .studio.active { display: block; }
        .meta-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 16px; }
        .thumb { width: 170px; height: 96px; border-radius: 10px; object-fit: cover; background: #080d1a; border: 1px solid var(--border); flex-shrink: 0; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: var(--surface-2); border: 1px solid var(--border); color: #93c5fd; }
        .pill.ok { color: #6ee7b7; background: rgba(16, 185, 129, 0.14); }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .dl-list { display: flex; flex-direction: column; gap: 8px; }
        .dl-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 10px 12px; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border);
        }
        @media (max-width: 760px) {
            .input-row, .grid-3 { grid-template-columns: 1fr; }
            input[type="text"] { font-size: 16px; }
            .thumb { width: 100%; height: 170px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="topbar">
        <a href="{{ route('xnxx.index') }}" class="brand">
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 36])->render() !!}
            <span>XNXX Multi-Domain Downloader</span>
        </a>
        <nav class="nav-bar" aria-label="XNXX Navigation">
            {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
            <a href="{{ route('home') }}" class="btn btn-sm">All Platforms</a>
            <a href="{{ route('docs') }}" class="btn btn-sm">API Docs</a>
            <a href="{{ route('pages.privacy') }}" class="btn btn-sm">Privacy</a>
            <a href="{{ route('pages.report') }}" class="btn btn-sm">Report</a>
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
        <span class="badge">Multi-Domain Failover &bull; MP4 + Adaptive HLS + Live FFmpeg</span>
        <h1>Download XNXX Videos Across Multiple Domains</h1>
        <p class="sub" style="margin:0 0 12px;">
            Self-hosted extractor supporting <code>{{ implode('</code>, <code>', array_slice($xnxxAllowedHosts ?? ['xnxx.com', 'xnxx2.com', 'xnxx.tv'], 0, 5)) }}</code>
            {{ count($xnxxAllowedHosts ?? []) > 5 ? '+ '.(count($xnxxAllowedHosts) - 5).' more mirror(s)' : '' }},
            embed fallback, adaptive <code>.m3u8</code> HLS playlists, and Hybrid FFmpeg (Mode: <strong>{{ $ffmpegStatus['mode'] ?? 'browser_wasm' }}</strong>) via <code>POST /api/xnxx/resolve</code>.
        </p>

        <div class="chips">
            <button type="button" class="chip" data-sample="https://www.xnxx.com/video-abc123/example-video">xnxx.com Video</button>
            <button type="button" class="chip" data-sample="https://www.xnxx2.com/video-abc123/example-video">xnxx2.com Mirror</button>
            <button type="button" class="chip" data-sample="https://www.xnxx.tv/video-abc123/example-video">xnxx.tv Mirror</button>
            <button type="button" class="chip" data-sample="https://www.xnxx.com/embedframe/abc123">Embedframe URL</button>
        </div>

        <form id="xnxxResolveForm">
            <div class="input-row">
                <div class="url-wrap">
                    <input type="text" id="xnxxUrlInput" inputmode="url" autocomplete="url" placeholder="Paste any XNXX video, mirror, or embedframe URL..." required>
                    <button type="button" class="btn btn-sm paste-btn" id="xnxxPasteBtn">Paste</button>
                </div>
                <button type="submit" class="btn btn-primary" id="xnxxResolveBtn">Extract Streams</button>
            </div>

            <div class="progress-wrap" id="xnxxProgressWrap">
                <div style="display:flex; justify-content:space-between; font-size:0.78rem; color:var(--muted);">
                    <span id="xnxxProgressStage">Extracting XNXX streams &amp; checking mirrors...</span>
                    <strong id="xnxxProgressPct">0%</strong>
                </div>
                <div class="progress-track"><div class="progress-fill" id="xnxxProgressFill"></div></div>
            </div>

            @auth
                <div class="human-gate verified">
                    <span>&#10003; Signed in as <strong>{{ auth()->user()->name }}</strong> &mdash; Human verification bypassed.</span>
                </div>
            @elseif ($requireHumanVerify && is_array($humanChallenge))
                <div class="human-gate" id="xnxxHumanGate">
                    <div>
                        <strong>Human Check:</strong>
                        <span id="xnxxHumanQuestion">{{ $humanChallenge['question'] }}</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="text" id="xnxxHumanAnswer" inputmode="numeric" placeholder="Answer" style="width:92px; padding:6px 10px;">
                        <button type="button" class="btn btn-ok btn-sm" id="xnxxHumanVerifyBtn">Verify</button>
                    </div>
                </div>
            @endauth
        </form>
    </section>

    <div id="xnxxAlertBox" class="alert"></div>

    <section class="studio" id="xnxxStudio">
        <div class="card">
            <div id="xnxxProPlayer" style="margin-bottom:14px; display:none;"></div>
            <div class="meta-head">
                <div id="xnxxThumbWrap"></div>
                <div style="min-width:0; flex:1;">
                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:6px;" id="xnxxMetaTags"></div>
                    <h2 id="xnxxTitle" style="margin:0 0 6px;">-</h2>
                    <div class="sub" id="xnxxDesc"></div>
                </div>
            </div>

            <div class="grid-3">
                <div>
                    <h3>Video Qualities (MP4 &amp; HLS)</h3>
                    <div class="dl-list" id="xnxxQualityList"></div>
                </div>
                <div>
                    <h3>Audio Formats (MP3 / M4A)</h3>
                    <div class="dl-list" id="xnxxAudioList"></div>
                </div>
                <div>
                    <h3>Containers (MKV / WEBM / AVI)</h3>
                    <div class="dl-list" id="xnxxContainerList"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="grid-3">
            <div>
                <h3>Multi-Domain API</h3>
                <p class="sub"><code>POST {{ url('/api/xnxx/resolve') }}</code> resolves across configured domains with automatic mirror and embed failover.</p>
            </div>
            <div>
                <h3>MP4 Range &amp; Rewritten HLS</h3>
                <p class="sub"><code>GET {{ url('/api/xnxx/stream') }}</code>, <code>/api/xnxx/download</code>, and signed <code>/api/xnxx/hls</code> playlists.</p>
            </div>
            <div>
                <h3>Admin Managed</h3>
                <p class="sub">Add or remove mirror domains, proxies, cookies, and rate limits anytime from <code>/admin#xnxx</code>.</p>
            </div>
        </div>
    </section>
</div>

{!! view()->file(resource_path('views/partials/site-footer.blade.php'))->render() !!}

<script src="/js/hoa-player-abr.js?v=2.1.1"></script>
<script src="/js/hoa-player.js?v=2.1.1"></script>
<script>
(() => {
    const form = document.getElementById('xnxxResolveForm');
    const urlInput = document.getElementById('xnxxUrlInput');
    const pasteBtn = document.getElementById('xnxxPasteBtn');
    const resolveBtn = document.getElementById('xnxxResolveBtn');
    const progressWrap = document.getElementById('xnxxProgressWrap');
    const progressPct = document.getElementById('xnxxProgressPct');
    const progressFill = document.getElementById('xnxxProgressFill');
    const alertBox = document.getElementById('xnxxAlertBox');
    const studio = document.getElementById('xnxxStudio');
    const playerEl = document.getElementById('xnxxProPlayer');
    const thumbWrap = document.getElementById('xnxxThumbWrap');
    const metaTags = document.getElementById('xnxxMetaTags');
    const titleEl = document.getElementById('xnxxTitle');
    const descEl = document.getElementById('xnxxDesc');
    const qualityList = document.getElementById('xnxxQualityList');
    const audioList = document.getElementById('xnxxAudioList');
    const containerList = document.getElementById('xnxxContainerList');

    let proPlayer = null;
    let humanToken = @json($humanChallenge['token'] ?? null);
    let humanPass = sessionStorage.getItem('terabox_human_pass') || null;
    const humanAnswer = document.getElementById('xnxxHumanAnswer');
    const humanVerifyBtn = document.getElementById('xnxxHumanVerifyBtn');
    const humanGate = document.getElementById('xnxxHumanGate');
    const humanQuestion = document.getElementById('xnxxHumanQuestion');
    const webUiToken = @json($webUiToken ?? '');

    function showAlert(msg, type = 'err') {
        alertBox.className = 'alert ' + type;
        alertBox.textContent = msg;
    }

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
                pasteBtn.textContent = 'Pasted';
                setTimeout(() => { pasteBtn.textContent = 'Paste'; }, 1200);
                return;
            }
        } catch {}
        urlInput.focus();
    });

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
                humanGate.innerHTML = '<span>&#10003; Human verified. You can now extract &amp; download videos.</span>';
            } else {
                if (json.challenge) {
                    humanToken = json.challenge.token;
                    humanQuestion.textContent = json.challenge.question;
                }
                showAlert(json.error || 'Incorrect answer.', 'err');
            }
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.className = 'alert';
        resolveBtn.disabled = true;
        progressWrap.classList.add('active');
        progressPct.textContent = '45%';
        progressFill.style.width = '45%';

        try {
            const res = await fetch('/api/xnxx/resolve', {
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
            titleEl.textContent = d.metadata?.title || 'XNXX Video';
            descEl.textContent = d.metadata?.description || '';
            thumbWrap.innerHTML = d.metadata?.thumbnail
                ? `<img class="thumb" src="${d.metadata.thumbnail}" alt="" loading="lazy" referrerpolicy="no-referrer">`
                : '';

            metaTags.innerHTML = '';
            [d.content_type?.toUpperCase() || 'VIDEO', d.strategy, d.metadata?.duration_formatted, d.metadata?.author]
                .filter(Boolean)
                .forEach((t) => {
                    const s = document.createElement('span');
                    s.className = 'pill ok';
                    s.textContent = t;
                    metaTags.appendChild(s);
                });

            qualityList.innerHTML = '';
            (d.video_qualities || []).forEach((q, qIdx) => {
                const row = document.createElement('div');
                row.className = 'dl-row';
                row.innerHTML = `<div><strong>${q.label || q.quality}</strong><div class="sub">${q.size_formatted || 'MP4'}</div></div><div style="display:flex;gap:6px;"></div>`;
                const act = row.lastElementChild;
                if (q.hls_url || q.stream_url) {
                    const p = document.createElement('button');
                    p.type = 'button'; p.className = 'btn btn-sm'; p.textContent = 'Play';
                    p.onclick = () => {
                        if (!proPlayer && typeof window.HoaProPlayer === 'function') {
                            proPlayer = new window.HoaProPlayer(playerEl, {});
                        }
                        playerEl.style.display = 'block';
                        if (proPlayer) {
                            proPlayer.load({
                                title: d.metadata?.title || 'XNXX Video',
                                platform: 'XNXX',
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
                    const a = document.createElement('a');
                    a.className = 'btn btn-ok btn-sm';
                    a.href = q.download_url;
                    a.textContent = 'Download MP4';
                    act.appendChild(a);
                }
                qualityList.appendChild(row);
            });

            audioList.innerHTML = '';
            (d.audio_formats || []).forEach((a) => {
                const row = document.createElement('div');
                row.className = 'dl-row';
                row.innerHTML = `<div><strong>${a.label}</strong><div class="sub">${a.size_formatted || ''}</div></div>`;
                if (a.download_url) {
                    const link = document.createElement('a');
                    link.className = 'btn btn-ok btn-sm';
                    link.href = a.download_url;
                    link.textContent = 'Download';
                    row.appendChild(link);
                }
                audioList.appendChild(row);
            });

            containerList.innerHTML = '';
            (d.video_containers || []).forEach((c) => {
                const row = document.createElement('div');
                row.className = 'dl-row';
                row.innerHTML = `<div><strong>${c.label || c.format}</strong><div class="sub">${c.transcode_mode || (c.native ? 'Native' : 'FFmpeg')}</div></div>`;
                if (c.download_url) {
                    const link = document.createElement('a');
                    link.className = 'btn btn-ok btn-sm';
                    link.href = c.download_url;
                    link.textContent = 'Download';
                    row.appendChild(link);
                }
                containerList.appendChild(row);
            });

            if (d.note) showAlert(d.note, 'info');
            studio.classList.add('active');
        } catch (err) {
            showAlert(err.message || 'Unable to resolve XNXX URL.', 'err');
        } finally {
            resolveBtn.disabled = false;
        }
    });
})();
</script>
</body>
</html>
