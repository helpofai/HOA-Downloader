{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YouTube Video, Shorts &amp; Music Downloader - {{ config('app.name', 'HOA Downloader') }}</title>
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
        :root {
            --bg: #050914;
            --surface: #0f172a;
            --surface-2: #162036;
            --border: rgba(148, 163, 184, 0.18);
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #ef4444;
            --accent-2: #b91c1c;
            --ok: #10b981;
            --warn: #f59e0b;
            --radius: 14px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: radial-gradient(circle at 12% 0%, rgba(239,68,68,.16), transparent 36%), var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
        }
        a { color: #fca5a5; text-decoration: none; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 20px 16px 48px; }
        .topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 12px; margin-bottom: 18px;
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1.05rem; color: var(--text); }
        .logo {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            display: inline-flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.9rem;
        }
        .nav { display: flex; flex-wrap: wrap; gap: 8px; }
        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 18px; margin-bottom: 16px;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 9px 14px; border-radius: 10px; border: 1px solid var(--border);
            background: var(--surface-2); color: var(--text); font-weight: 600; font-size: 0.86rem;
            cursor: pointer; transition: opacity .15s ease, transform .12s ease;
        }
        .btn:hover { opacity: 0.92; }
        .btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .btn-primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); border-color: transparent; color: #fff; }
        .btn-ok { background: linear-gradient(135deg, #10b981, #059669); border-color: transparent; color: #fff; }
        .btn-sm { padding: 6px 10px; font-size: 0.78rem; border-radius: 8px; }
        .hero h1 { margin: 4px 0 8px; font-size: clamp(1.35rem, 3vw, 2rem); }
        .muted { color: var(--muted); font-size: 0.88rem; }
        .pill {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
            background: rgba(239,68,68,.16); color: #fca5a5; border: 1px solid rgba(239,68,68,.3);
        }
        .pill.ok { background: rgba(16,185,129,.16); color: #6ee7b7; border-color: rgba(16,185,129,.3); }
        .pill.info { background: rgba(56,189,248,.14); color: #7dd3fc; border-color: rgba(56,189,248,.28); }
        .input-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
        .input-row input[type="text"] {
            flex: 1 1 280px; min-width: 0; padding: 12px 14px; border-radius: 10px;
            border: 1px solid var(--border); background: #070d1b; color: var(--text); font-size: 0.94rem;
        }
        .samples { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .alert { display: none; padding: 11px 14px; border-radius: 10px; font-size: 0.88rem; margin-bottom: 14px; }
        .alert.error { display: block; background: rgba(239,68,68,.14); border: 1px solid rgba(239,68,68,.35); color: #fecaca; }
        .alert.info { display: block; background: rgba(56,189,248,.12); border: 1px solid rgba(56,189,248,.3); color: #bae6fd; }
        .human-gate {
            margin-top: 12px; padding: 10px 12px; border-radius: 10px;
            background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.32);
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 0.84rem;
        }
        .human-gate.verified { background: rgba(16,185,129,.1); border-color: rgba(16,185,129,.35); color: #6ee7b7; }
        .human-gate input { width: 90px; padding: 7px 10px; border-radius: 8px; border: 1px solid var(--border); background: #070d1b; color: var(--text); }
        .progress-wrap { display: none; margin-top: 12px; }
        .progress-wrap.active { display: block; }
        .progress-track { height: 8px; border-radius: 999px; background: rgba(148,163,184,.16); overflow: hidden; margin-top: 5px; }
        .progress-fill { height: 100%; width: 0%; background: linear-gradient(90deg, var(--accent), #f97316); transition: width .2s ease; }
        .results { display: none; }
        .results.active { display: block; }
        .meta-grid { display: grid; grid-template-columns: 160px minmax(0, 1fr); gap: 14px; align-items: start; }
        .thumb { width: 100%; aspect-ratio: 16 / 9; border-radius: 10px; object-fit: cover; background: #070d1b; border: 1px solid var(--border); }
        .kv-row { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .cols { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
        .list { display: flex; flex-direction: column; gap: 8px; }
        .item-row {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 8px; padding: 10px 12px; border-radius: 10px;
            background: var(--surface-2); border: 1px solid var(--border);
        }
        .item-info { min-width: 0; flex: 1; }
        .item-title { font-weight: 700; font-size: 0.88rem; }
        .item-sub { font-size: 0.74rem; color: var(--muted); margin-top: 2px; }
        .player-box { display: none; margin-bottom: 16px; }
        .player-box.active { display: block; }
        @media (max-width: 760px) {
            .meta-grid, .cols { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="topbar">
        <a href="{{ route('home') }}" class="brand">
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 36])->render() !!}
            <span>{{ config('app.name', 'HOA Downloader') }} &mdash; YouTube</span>
        </a>
        <nav class="nav">
            {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
            <a href="{{ route('home') }}" class="btn btn-sm">All Platforms</a>
            <a href="{{ route('facebook.index') }}" class="btn btn-sm">Facebook</a>
            <a href="{{ route('docs') }}#youtube-api" class="btn btn-sm">API Docs</a>
            <a href="{{ route('pages.privacy') }}" class="btn btn-sm">Privacy</a>
            <a href="{{ route('pages.report') }}" class="btn btn-sm">Report</a>
        </nav>
    </header>

    <section class="card hero">
        <span class="pill">YouTube REST API &bull; InnerTube Multi-Client</span>
        <h1>YouTube Video, Shorts &amp; Music Downloader</h1>
        <p class="muted" style="margin:0;">
            Extract HD/4K/8K MP4 &amp; WebM video qualities, native M4A/Opus audio, and MP3 conversions from YouTube Watch, Shorts, Live, Music, and <code>youtu.be</code> links.
        </p>

        <form id="ytForm">
            <div class="input-row">
                <input type="text" id="ytUrlInput" placeholder="https://www.youtube.com/watch?v=... or https://youtu.be/... or /shorts/..." required>
                <button type="button" class="btn" id="ytPasteBtn">Paste</button>
                <button type="submit" class="btn btn-primary" id="ytResolveBtn">Resolve YouTube</button>
            </div>
        </form>

        <div class="samples">
            <button type="button" class="btn btn-sm" data-sample="https://www.youtube.com/watch?v=dQw4w9WgXcQ">Sample Watch URL</button>
            <button type="button" class="btn btn-sm" data-sample="https://youtu.be/jNQXAC9IVRw">Sample youtu.be</button>
        </div>

        @if ($requireHumanVerify && !empty($humanChallenge))
            <div class="human-gate" id="ytHumanGate">
                <span><strong>Human Check:</strong> <span id="ytHumanQ">{{ $humanChallenge['question'] }}</span></span>
                <input type="text" id="ytHumanAns" inputmode="numeric" placeholder="Answer">
                <button type="button" class="btn btn-sm btn-ok" id="ytHumanBtn">Verify</button>
            </div>
        @endif

        <div class="progress-wrap" id="ytProgress">
            <div style="display:flex; justify-content:space-between; font-size:0.8rem;">
                <span id="ytProgressStage">Connecting to YouTube extractor...</span>
                <span id="ytProgressPct">0%</span>
            </div>
            <div class="progress-track"><div class="progress-fill" id="ytProgressFill"></div></div>
        </div>
    </section>

    <div class="alert" id="ytAlert"></div>

    <div class="player-box card" id="ytPlayerBox">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
            <strong id="ytPlayerTitle">Preview</strong>
            <button type="button" class="btn btn-sm" id="ytPlayerClose">Close Player</button>
        </div>
        <div id="ytPlayerMount"></div>
    </div>

    <section class="card results" id="ytResults">
        <div class="meta-grid">
            <div id="ytThumbWrap"></div>
            <div>
                <h2 id="ytTitle" style="margin:0 0 6px; font-size:1.15rem;"></h2>
                <div class="muted" id="ytDesc"></div>
                <div class="kv-row" id="ytMetaBadges"></div>
            </div>
        </div>

        <div class="cols">
            <div>
                <h3 style="margin:0 0 8px; font-size:0.95rem;">Video Qualities (144p &ndash; 8K)</h3>
                <div class="list" id="ytVideoList"></div>
            </div>
            <div>
                <h3 style="margin:0 0 8px; font-size:0.95rem;">Audio &amp; MP3 Formats</h3>
                <div class="list" id="ytAudioList"></div>
            </div>
        </div>
    </section>
</div>

<script src="/js/hoa-player-abr.js?v=2.1.1"></script>
<script src="/js/hoa-player.js?v=2.1.1"></script>
<script>
(() => {
    const webUiToken = @json($webUiToken ?? '');
    const form = document.getElementById('ytForm');
    const urlInput = document.getElementById('ytUrlInput');
    const pasteBtn = document.getElementById('ytPasteBtn');
    const resolveBtn = document.getElementById('ytResolveBtn');
    const alertBox = document.getElementById('ytAlert');
    const progressWrap = document.getElementById('ytProgress');
    const progressStage = document.getElementById('ytProgressStage');
    const progressPct = document.getElementById('ytProgressPct');
    const progressFill = document.getElementById('ytProgressFill');
    const results = document.getElementById('ytResults');
    const thumbWrap = document.getElementById('ytThumbWrap');
    const titleEl = document.getElementById('ytTitle');
    const descEl = document.getElementById('ytDesc');
    const metaBadges = document.getElementById('ytMetaBadges');
    const videoList = document.getElementById('ytVideoList');
    const audioList = document.getElementById('ytAudioList');
    const playerBox = document.getElementById('ytPlayerBox');
    const playerTitle = document.getElementById('ytPlayerTitle');
    const playerClose = document.getElementById('ytPlayerClose');
    const playerMount = document.getElementById('ytPlayerMount');
    const humanGate = document.getElementById('ytHumanGate');
    const humanQ = document.getElementById('ytHumanQ');
    const humanAns = document.getElementById('ytHumanAns');
    const humanBtn = document.getElementById('ytHumanBtn');

    let humanToken = @json($humanChallenge['token'] ?? null);
    let humanPass = sessionStorage.getItem('terabox_human_pass') || null;
    let proPlayer = null;

    function showAlert(msg, kind = 'error') {
        alertBox.className = 'alert ' + kind;
        alertBox.textContent = msg;
    }

    document.querySelectorAll('[data-sample]').forEach((b) => {
        b.addEventListener('click', () => { urlInput.value = b.dataset.sample; });
    });

    pasteBtn.addEventListener('click', async () => {
        try {
            const t = (await navigator.clipboard.readText()).trim();
            if (t) urlInput.value = t;
        } catch {}
    });

    if (humanPass && humanGate) {
        humanGate.classList.add('verified');
        humanGate.innerHTML = '<span>&#10003; Human verified. Ready to resolve YouTube links.</span>';
    }

    if (humanBtn) {
        humanBtn.addEventListener('click', async () => {
            const r = await fetch('/api/human/verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ token: humanToken, answer: humanAns.value.trim() }),
            });
            const j = await r.json();
            if (r.ok && j.success) {
                humanPass = j.human_pass;
                sessionStorage.setItem('terabox_human_pass', humanPass);
                humanGate.classList.add('verified');
                humanGate.innerHTML = '<span>&#10003; Human verified. Ready to resolve YouTube links.</span>';
            } else {
                if (j.challenge && humanQ) {
                    humanToken = j.challenge.token;
                    humanQ.textContent = j.challenge.question;
                }
                showAlert(j.error || 'Verification failed.');
            }
        });
    }

    playerClose.addEventListener('click', () => {
        if (proPlayer) proPlayer.stop();
        playerBox.classList.remove('active');
    });

    function playUrl(title, streamUrl, downloadUrl, poster) {
        playerTitle.textContent = title;
        playerBox.classList.add('active');
        if (!proPlayer && window.HoaProPlayer) {
            proPlayer = new window.HoaProPlayer(playerMount);
        }
        if (proPlayer) {
            proPlayer.load({ title, stream_url: streamUrl, download_url: downloadUrl, poster });
        }
        playerBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.className = 'alert';
        resolveBtn.disabled = true;
        progressWrap.classList.add('active');
        progressStage.textContent = 'Extracting YouTube streams (Watch + InnerTube)...';
        progressPct.textContent = '50%';
        progressFill.style.width = '50%';

        try {
            const res = await fetch('/api/youtube/resolve', {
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
                if (json.challenge && humanQ) {
                    humanToken = json.challenge.token;
                    humanQ.textContent = json.challenge.question;
                }
                throw new Error(json.error || `HTTP ${res.status}`);
            }

            const d = json.data;
            const m = d.metadata || {};
            progressPct.textContent = '100%';
            progressFill.style.width = '100%';
            if (d.note) showAlert(d.note, 'info');

            titleEl.textContent = m.title || 'YouTube Video';
            descEl.textContent = m.description || '';
            thumbWrap.innerHTML = m.thumbnail
                ? `<img class="thumb" src="${m.thumbnail}" alt="" loading="lazy" referrerpolicy="no-referrer">`
                : '<div class="thumb"></div>';

            metaBadges.innerHTML = '';
            [
                d.content_type ? d.content_type.toUpperCase() : null,
                d.strategy ? `Via: ${d.strategy}` : null,
                m.author,
                m.duration_formatted ? `⏱ ${m.duration_formatted}` : null,
                m.views ? `👁 ${m.views}` : null,
                m.published_at ? `🕒 ${m.published_at}` : null,
            ].filter(Boolean).forEach((t) => {
                const s = document.createElement('span');
                s.className = 'pill info';
                s.textContent = t;
                metaBadges.appendChild(s);
            });

            videoList.innerHTML = '';
            const vqs = d.video_qualities || [];
            if (!vqs.length) {
                videoList.innerHTML = '<div class="muted">No direct video streams exposed for this URL.</div>';
            } else {
                vqs.forEach((q) => {
                    const row = document.createElement('div');
                    row.className = 'item-row';
                    const details = [
                        (q.format || 'mp4').toUpperCase(),
                        q.size_formatted,
                        q.width && q.height ? `${q.width}×${q.height}` : null,
                        q.fps ? `${q.fps}fps` : null,
                        q.codec ? String(q.codec).toUpperCase() : null,
                        q.has_audio === false ? 'Video Only' : 'Audio+Video',
                    ].filter(Boolean).join(' • ');
                    row.innerHTML = `<div class="item-info"><div class="item-title"></div><div class="item-sub"></div></div><div style="display:flex;gap:6px;"></div>`;
                    row.querySelector('.item-title').textContent = (q.quality || 'video').toUpperCase();
                    row.querySelector('.item-sub').textContent = details;
                    const act = row.lastElementChild;
                    if (q.stream_url) {
                        const pb = document.createElement('button');
                        pb.type = 'button';
                        pb.className = 'btn btn-sm';
                        pb.textContent = 'Play';
                        pb.onclick = () => playUrl(m.title || 'YouTube Video', q.stream_url, q.download_url, m.thumbnail);
                        act.appendChild(pb);
                    }
                    if (q.download_url) {
                        const dl = document.createElement('a');
                        dl.className = 'btn btn-ok btn-sm';
                        dl.href = q.download_url;
                        dl.textContent = 'Download';
                        act.appendChild(dl);
                    }
                    videoList.appendChild(row);
                });
            }

            audioList.innerHTML = '';
            (d.audio_formats || []).forEach((a) => {
                const row = document.createElement('div');
                row.className = 'item-row';
                const details = [
                    (a.format || 'audio').toUpperCase(),
                    a.size_formatted,
                    a.duration_formatted ? `⏱ ${a.duration_formatted}` : null,
                    a.bitrate_kbps ? `${a.bitrate_kbps} kbps` : a.bitrate,
                    a.native ? 'Native' : (a.transcode_mode === 'server' ? 'Server FFmpeg' : (a.transcode_mode === 'browser_wasm' ? 'Browser WASM' : 'Needs FFmpeg')),
                ].filter(Boolean).join(' • ');
                row.innerHTML = `<div class="item-info"><div class="item-title"></div><div class="item-sub"></div></div><div></div>`;
                row.querySelector('.item-title').textContent = a.label || a.format;
                row.querySelector('.item-sub').textContent = details;
                if (a.download_url) {
                    const dl = document.createElement('a');
                    dl.className = 'btn btn-ok btn-sm';
                    dl.href = a.download_url;
                    dl.textContent = a.requires_ffmpeg ? 'Convert' : 'Download';
                    row.lastElementChild.appendChild(dl);
                }
                audioList.appendChild(row);
            });

            results.classList.add('active');
            results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showAlert(err?.message || 'Unable to resolve YouTube URL.');
        } finally {
            resolveBtn.disabled = false;
            setTimeout(() => progressWrap.classList.remove('active'), 900);
        }
    });
})();
</script>
</body>
</html>
