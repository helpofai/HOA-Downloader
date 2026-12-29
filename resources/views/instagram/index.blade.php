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
    <title>Instagram Reels &amp; Video Downloader - {{ config('app.name', 'HOA Downloader') }}</title>
    <meta name="description" content="Download public Instagram Reels, Posts, IGTV &amp; Stories in HD MP4 or MP3 audio with live preview and fast downloads.">
    <link rel="canonical" href="{{ route('instagram.index') }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
        :root { --bg:#070b14; --surface:#11192e; --surface-2:#17223d; --border:rgba(148,163,184,.16); --text:#f1f5f9; --muted:#94a3b8; --accent:#e1306c; --accent-2:#f97316; --ok:#10b981; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif; background:var(--bg); color:var(--text); min-height:100dvh; line-height:1.55; }
        .wrap { max-width:1080px; margin:0 auto; padding:16px 18px 56px; }
        header.topbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:12px 0 16px; border-bottom:1px solid var(--border); margin-bottom:20px; }
        .brand { display:flex; align-items:center; gap:10px; text-decoration:none; color:var(--text); font-weight:800; }
        .nav-bar { display:flex; flex-wrap:wrap; gap:7px; }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 14px; border-radius:9px; font-size:.84rem; font-weight:600; text-decoration:none; border:1px solid var(--border); background:var(--surface-2); color:var(--text); cursor:pointer; min-height:38px; }
        .btn-primary { background:linear-gradient(135deg,#e1306c,#f97316); border-color:transparent; color:#fff; }
        .btn-ok { background:linear-gradient(135deg,#059669,#10b981); border-color:transparent; color:#fff; }
        .btn-sm { padding:5px 10px; font-size:.77rem; min-height:32px; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:15px; padding:20px; margin-bottom:18px; }
        .hero { background:linear-gradient(155deg,#2a1230,#0e172c); border-color:rgba(225,48,108,.42); }
        .badge { display:inline-block; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#fda4af; background:rgba(225,48,108,.18); border:1px solid rgba(251,113,133,.35); padding:3px 10px; border-radius:999px; margin-bottom:10px; }
        h1 { margin:0 0 8px; font-size:clamp(1.4rem,3vw,1.95rem); }
        .sub { color:var(--muted); font-size:.88rem; }
        .input-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:10px; margin-top:14px; }
        input[type="text"] { width:100%; background:#080d1a; border:1px solid var(--border); color:var(--text); border-radius:10px; padding:12px 14px; font-size:.94rem; outline:none; }
        input:focus { border-color:var(--accent); }
        .alert { display:none; padding:12px 14px; border-radius:10px; margin-bottom:16px; font-size:.9rem; }
        .alert.err { display:block; background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.4); color:#fecaca; }
        .alert.info { display:block; background:rgba(59,130,246,.14); border:1px solid rgba(59,130,246,.4); color:#bfdbfe; }
        .studio { display:none; }
        .studio.active { display:block; }
        .meta { display:grid; grid-template-columns:180px minmax(0,1fr); gap:16px; align-items:start; }
        .thumb { width:100%; border-radius:10px; background:#080d1a; object-fit:cover; max-height:240px; }
        .q-list { display:grid; gap:8px; margin-top:12px; }
        .q-row { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; background:#0c1428; border:1px solid var(--border); border-radius:10px; padding:10px 12px; }
        .human-gate { margin-top:12px; padding:10px 12px; border-radius:10px; background:rgba(245,158,11,.08); border:1px solid rgba(245,158,11,.35); display:flex; flex-wrap:wrap; align-items:center; gap:10px; font-size:.84rem; }
        @media (max-width:680px) { .input-row, .meta { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="wrap">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 34])->render() !!}
        </a>
        <nav class="nav-bar">
            <a class="btn btn-sm" href="{{ route('home') }}">All Platforms</a>
            <a class="btn btn-sm" href="{{ route('youtube.index') }}">YouTube</a>
            <a class="btn btn-sm" href="{{ route('facebook.index') }}">Facebook</a>
            <a class="btn btn-sm" href="{{ route('twitter.index') }}">X / Twitter</a>
            <a class="btn btn-sm" href="{{ route('docs') }}">API Docs</a>
        </nav>
    </header>

    <section class="card hero">
        <span class="badge">Instagram Reels &amp; Posts API</span>
        <h1>Instagram Video &amp; Reel Downloader</h1>
        <p class="sub">Paste any public Instagram Reel, Post, IGTV, or <code>instagr.am</code> link to extract direct HD MP4 streams, audio options, and preview links.</p>

        <div class="input-row">
            <input type="text" id="igUrl" placeholder="https://www.instagram.com/reel/EXAMPLE_CODE/" autocomplete="off">
            <button type="button" class="btn btn-primary" id="igFetchBtn">Fetch Video</button>
        </div>

        @if (!empty($requireHumanVerify) && !empty($humanChallenge))
            <div class="human-gate" id="igHumanGate">
                <span>Verify: <strong id="igQ">{{ $humanChallenge['question'] ?? '' }}</strong></span>
                <input type="text" id="igAns" placeholder="Answer" style="width:90px; padding:6px 10px;">
                <button type="button" class="btn btn-ok btn-sm" id="igVerifyBtn">Verify</button>
            </div>
        @endif
    </section>

    <div class="alert" id="igAlert"></div>

    <section class="card studio" id="igStudio">
        <div class="meta">
            <img class="thumb" id="igThumb" alt="Instagram thumbnail" src="">
            <div>
                <h2 id="igTitle">Instagram Video</h2>
                <div class="sub" id="igMeta"></div>
                <div class="sub" id="igNote" style="color:#fcd34d; margin-top:6px;"></div>
            </div>
        </div>
        <h3 style="margin:18px 0 6px; font-size:.98rem;">Video Qualities</h3>
        <div class="q-list" id="igQualities"></div>
        <h3 style="margin:18px 0 6px; font-size:.98rem;">Audio Options</h3>
        <div class="q-list" id="igAudio"></div>
    </section>

    <p class="sub" style="text-align:center;">Need TeraBox, YouTube, Facebook, X/Twitter, xHamster, or XNXX? <a href="{{ route('home') }}" style="color:#93c5fd;">Open Full Multi-Platform Downloader</a>.</p>
</div>
<script>
(() => {
    const webUiToken = @json($webUiToken ?? '');
    let challengeToken = @json($humanChallenge['token'] ?? '');
    let humanPass = '';
    const el = (id) => document.getElementById(id);
    const showAlert = (msg, kind = 'err') => { const a = el('igAlert'); a.className = 'alert ' + kind; a.textContent = msg; };
    const clearAlert = () => { const a = el('igAlert'); a.className = 'alert'; a.textContent = ''; };
    const headers = () => {
        const h = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
        if (webUiToken) h['X-HOA-Web-Token'] = webUiToken;
        if (humanPass) h['X-Human-Pass'] = humanPass;
        return h;
    };

    const verifyBtn = el('igVerifyBtn');
    if (verifyBtn) {
        verifyBtn.addEventListener('click', async () => {
            const resp = await fetch('/api/human/verify', {
                method: 'POST', headers: headers(),
                body: JSON.stringify({ token: challengeToken, answer: el('igAns').value.trim() }),
            });
            const data = await resp.json();
            if (resp.ok && data.human_pass) {
                humanPass = data.human_pass;
                el('igHumanGate').style.display = 'none';
                clearAlert();
            } else {
                if (data.challenge) { challengeToken = data.challenge.token; el('igQ').textContent = data.challenge.question; }
                showAlert(data.error || 'Verification failed.');
            }
        });
    }

    el('igFetchBtn').addEventListener('click', async () => {
        const url = el('igUrl').value.trim();
        if (!url) return showAlert('Please paste an Instagram URL.');
        clearAlert();
        el('igFetchBtn').disabled = true;
        el('igFetchBtn').textContent = 'Fetching...';
        try {
            const resp = await fetch('/api/instagram/resolve', { method: 'POST', headers: headers(), body: JSON.stringify({ url }) });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                if (json.challenge) { challengeToken = json.challenge.token; if (el('igQ')) el('igQ').textContent = json.challenge.question; }
                return showAlert(json.error || 'Failed to resolve Instagram URL.');
            }
            const d = json.data;
            el('igTitle').textContent = d.metadata?.title || 'Instagram Video';
            el('igMeta').textContent = [d.metadata?.author, d.metadata?.duration_formatted, d.strategy].filter(Boolean).join(' • ');
            el('igNote').textContent = d.note || '';
            const t = el('igThumb');
            t.style.display = d.metadata?.thumbnail ? 'block' : 'none';
            if (d.metadata?.thumbnail) t.src = d.metadata.thumbnail;

            const ql = el('igQualities'); ql.innerHTML = '';
            (d.video_qualities || []).forEach((q) => {
                const row = document.createElement('div'); row.className = 'q-row';
                row.innerHTML = `<div><strong>${q.label || q.quality}</strong> <span class="sub">${(q.format || 'mp4').toUpperCase()} • ${q.size_formatted || ''}</span></div>`;
                const btns = document.createElement('div'); btns.style.display = 'flex'; btns.style.gap = '6px';
                if (q.download_url) {
                    const a = document.createElement('a'); a.className = 'btn btn-ok btn-sm'; a.href = q.download_url; a.textContent = 'Download'; btns.appendChild(a);
                }
                row.appendChild(btns); ql.appendChild(row);
            });
            if (!(d.video_qualities || []).length) ql.innerHTML = '<div class="sub">No direct video stream found.</div>';

            const al = el('igAudio'); al.innerHTML = '';
            (d.audio_formats || []).filter((a) => a.download_url).forEach((a) => {
                const row = document.createElement('div'); row.className = 'q-row';
                row.innerHTML = `<div><strong>${a.label || a.format}</strong> <span class="sub">${a.size_formatted || ''}</span></div>`;
                const btn = document.createElement('a'); btn.className = 'btn btn-sm'; btn.href = a.download_url; btn.textContent = 'Download';
                row.appendChild(btn); al.appendChild(row);
            });
            el('igStudio').classList.add('active');
        } catch (e) {
            showAlert('Network error: ' + e.message);
        } finally {
            el('igFetchBtn').disabled = false;
            el('igFetchBtn').textContent = 'Fetch Video';
        }
    });
})();
</script>
</body>
</html>
