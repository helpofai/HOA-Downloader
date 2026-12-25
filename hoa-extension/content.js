/**
 * ============================================================================
 * HOA Downloader Extension — Moveable Pro Shadow DOM Popup (content.js)
 * ============================================================================
 * Features:
 *   - Draggable / moveable floating pill AND draggable popup drawer window
 *     (remembers position across tabs, clamped safely inside viewport, with Reset)
 *   - Complete Video Quality Ladder (8K, 4K, 2K, 1080p, 720p, 480p, 360p, 240p, 144p)
 *   - Video Container Formats (MP4, MKV, AVI, WEBM, MOV)
 *   - Complete Audio & MP3 Quality Ladder (MP3 320/256/192/128 kbps + M4A/OPUS/WAV)
 *     with live estimated file sizes computed from video duration
 *   - Live Sniffed Streams + Hybrid HOA Server Resolve/Convert fallback
 *   - Isolated closed Shadow DOM + strict XSS-safe textContent rendering
 * ============================================================================
 */
(() => {
    if (window.__HOA_CONTENT_LOADED__) return;
    window.__HOA_CONTENT_LOADED__ = true;

    const ext = globalThis.browser ?? globalThis.chrome;
    const MSG_FROM_PAGE = 'HOA_EXT_PAGE_MEDIA';
    const MSG_TO_PAGE = 'HOA_EXT_REQUEST_EXTRACT';

    const QUALITY_TIERS = ['ALL', '8K', '4K', '2K', '1080p', '720p', '480p', '360p', '240p'];
    const VIDEO_CONTAINERS = [
        { format: 'mp4', desc: 'Universal H.264/AAC (Fastest, All Devices)' },
        { format: 'mkv', desc: 'Lossless Matroska Container (Stream Copy)' },
        { format: 'webm', desc: 'Modern VP9/AV1 Web Video Container' },
        { format: 'avi', desc: 'Classic Desktop & Legacy Player Container' },
        { format: 'mov', desc: 'Apple QuickTime / Final Cut Compatible' },
    ];
    const MP3_BITRATES = [
        { kbps: 320, label: 'MP3 320 kbps', tag: 'Studio / Max' },
        { kbps: 256, label: 'MP3 256 kbps', tag: 'High Quality' },
        { kbps: 192, label: 'MP3 192 kbps', tag: 'Balanced' },
        { kbps: 128, label: 'MP3 128 kbps', tag: 'Compact' },
    ];

    const PLATFORM_LABELS = {
        youtube: 'YouTube', xhamster: 'xHamster', terabox: 'TeraBox', facebook: 'Facebook',
        instagram: 'Instagram', tiktok: 'TikTok', twitter: 'X / Twitter', generic: 'Web Video',
    };
    const SUPPORTED_HOSTS_RE = /(youtube\.com|youtu\.be|xhamster\d*\.(?:com|desi|name|tv|pro)|xh\.video|terabox|1024tera|4funbox|mirrobox|nephobox|dubox|freeterabox|gibibox|terashare|facebook\.com|fb\.watch|instagram\.com|instagr\.am|tiktok\.com|twitter\.com|x\.com)/i;

    const state = {
        platform: 'generic',
        pageUrl: location.href,
        meta: { title: document.title, thumbnail: '', duration: null, durationSeconds: null, author: '' },
        pageItems: [],
        sniffedItems: [],
        serverItems: [],
        activeTab: 'video',
        qualityFilter: 'ALL',
        isOpen: false,
        settings: { serverUrl: 'https://downloader.helpofai.com', showFloatingButton: true },
        forwardCookie: false,
        notice: null,
        busy: false,
        drawerPos: null, // { left, top } when dragged
        updateInfo: null,
    };

    function sendBg(payload) {
        return new Promise((resolve) => {
            try {
                const ret = ext.runtime.sendMessage(payload, (res) => resolve(res || { ok: false }));
                if (ret && typeof ret.then === 'function') ret.then((r) => resolve(r || { ok: false })).catch(() => resolve({ ok: false }));
            } catch {
                resolve({ ok: false });
            }
        });
    }

    function fmtBytes(bytes) {
        const n = Number(bytes) || 0;
        if (n <= 0) return null;
        const u = ['B', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.min(Math.floor(Math.log(n) / Math.log(1024)), u.length - 1);
        return `${(n / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${u[i]}`;
    }

    function estimateAudioBytes(durationSec, kbps) {
        const s = Number(durationSec) || 0;
        if (s <= 0) return null;
        return Math.round((s * kbps * 1000) / 8);
    }

    function tierForItem(item) {
        if (item.qualityTier && item.qualityTier !== 'ORIG' && item.qualityTier !== 'AUDIO') return item.qualityTier;
        const h = Number(item.height) || 0;
        if (h >= 4320) return '8K';
        if (h >= 2160) return '4K';
        if (h >= 1440) return '2K';
        if (h > 0) return `${h}p`;
        const m = String(item.quality || item.label || '').match(/(8k|4k|2k|2160p|1440p|1080p|720p|480p|360p|240p|144p)/i);
        if (!m) return '';
        const tok = m[1].toUpperCase();
        if (tok === '2160P') return '4K';
        if (tok === '1440P') return '2K';
        return tok.replace(/P$/, 'p');
    }

    // ------------------------------------------------------------------------
    // 1. Isolated Shadow DOM Host & Pro Glassmorphic Theme
    // ------------------------------------------------------------------------
    const host = document.createElement('div');
    host.id = 'hoa-downloader-ext-host';
    host.style.cssText = 'all:initial; position:fixed; z-index:2147483646; right:18px; bottom:24px; font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;';
    const shadow = host.attachShadow({ mode: 'closed' });

    const style = document.createElement('style');
    style.textContent = `
        * { box-sizing: border-box; font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif; scrollbar-width: thin; scrollbar-color: rgba(148,163,184,0.3) transparent; }
        *::-webkit-scrollbar { width: 6px; height: 6px; }
        *::-webkit-scrollbar-track { background: transparent; }
        *::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.28); border-radius: 999px; }
        *::-webkit-scrollbar-thumb:hover { background: rgba(96,165,250,0.62); }

        .fab {
            display: inline-flex; align-items: center; gap: 8px; cursor: grab;
            padding: 10px 15px; border-radius: 999px;
            border: 1px solid rgba(96,165,250,0.48);
            background: linear-gradient(135deg, rgba(10,16,32,0.96), rgba(20,30,52,0.96));
            color: #f8fafc; font-size: 13px; font-weight: 700;
            box-shadow: 0 14px 34px rgba(0,0,0,0.52), 0 0 0 1px rgba(16,185,129,0.2);
            backdrop-filter: blur(14px); user-select: none; touch-action: none;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .fab:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(0,0,0,0.6), 0 0 0 2px rgba(56,189,248,0.45); }
        .fab:active { cursor: grabbing; }
        .fab-ico {
            width: 24px; height: 24px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 52%, #10b981); color: #fff; font-size: 13px; font-weight: 900;
            box-shadow: 0 4px 12px rgba(37,99,235,0.4);
        }
        .fab-count {
            min-width: 22px; height: 20px; padding: 0 6px; border-radius: 999px;
            background: #10b981; color: #022c22; font-size: 11px; font-weight: 800;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .fab-count.zero { background: rgba(148,163,184,0.28); color: #cbd5e1; }

        .drawer {
            position: fixed; right: 18px; bottom: 78px;
            width: min(460px, calc(100vw - 24px));
            max-height: min(670px, calc(100vh - 96px));
            display: none; flex-direction: column; overflow: hidden;
            border-radius: 18px;
            border: 1px solid rgba(148,163,184,0.26);
            background: linear-gradient(180deg, rgba(11,18,34,0.98), rgba(7,12,24,0.98));
            color: #e2e8f0;
            box-shadow: 0 28px 72px rgba(0,0,0,0.72), 0 0 0 1px rgba(59,130,246,0.16), inset 0 1px 0 rgba(255,255,255,0.08);
            backdrop-filter: blur(18px);
        }
        .drawer.open { display: flex; }

        .head {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 11px 14px; cursor: grab; user-select: none; touch-action: none;
            background: linear-gradient(90deg, rgba(15,23,42,0.96), rgba(14,28,48,0.96));
            border-bottom: 1px solid rgba(148,163,184,0.18);
        }
        .head.dragging { cursor: grabbing; }
        .head-left { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .grip { color: #64748b; font-size: 13px; letter-spacing: -1px; font-weight: 800; }
        .brand-txt { font-size: 13.5px; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
        .plat-pill {
            font-size: 9.5px; font-weight: 800; padding: 2px 7px; border-radius: 999px;
            background: rgba(56,189,248,0.16); color: #7dd3fc; border: 1px solid rgba(56,189,248,0.38);
            text-transform: uppercase; letter-spacing: 0.05em;
        }
        .icon-btn {
            border: 1px solid rgba(148,163,184,0.22); background: rgba(30,41,59,0.72);
            color: #cbd5e1; border-radius: 8px; padding: 4px 8px; font-size: 11.5px; font-weight: 600;
            cursor: pointer; transition: background .12s, color .12s, border-color .12s;
        }
        .icon-btn:hover { background: rgba(51,65,85,0.92); color: #fff; border-color: rgba(96,165,250,0.45); }

        .meta {
            display: flex; gap: 11px; padding: 10px 14px; align-items: center;
            border-bottom: 1px solid rgba(148,163,184,0.13);
            background: rgba(15,23,42,0.45);
        }
        .thumb-wrap { position: relative; width: 82px; height: 48px; flex-shrink: 0; border-radius: 9px; overflow: hidden; background: #1e293b; border: 1px solid rgba(148,163,184,0.2); }
        .thumb { width: 100%; height: 100%; object-fit: cover; display: block; }
        .dur-badge {
            position: absolute; right: 4px; bottom: 3px; font-size: 9.5px; font-weight: 700;
            padding: 1px 4px; border-radius: 4px; background: rgba(0,0,0,0.82); color: #fff;
        }
        .meta-info { min-width: 0; flex: 1; }
        .vid-title { font-size: 12.5px; font-weight: 700; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vid-sub { font-size: 10.8px; color: #94a3b8; margin-top: 2px; }

        .tabs {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 5px;
            padding: 8px 12px; border-bottom: 1px solid rgba(148,163,184,0.13);
            background: rgba(10,15,28,0.65);
        }
        .tab {
            border: 1px solid rgba(148,163,184,0.18); background: rgba(30,41,59,0.4); color: #94a3b8;
            border-radius: 9px; padding: 6px 4px; font-size: 10.8px; font-weight: 700; cursor: pointer;
            text-align: center; white-space: nowrap; transition: all .14s;
        }
        .tab:hover { color: #e2e8f0; border-color: rgba(148,163,184,0.35); }
        .tab.active {
            background: linear-gradient(135deg, rgba(37,99,235,0.32), rgba(16,185,129,0.22));
            color: #fff; border-color: rgba(96,165,250,0.6);
        }

        .qbar {
            display: flex; gap: 5px; padding: 8px 12px 2px; overflow-x: auto; flex-shrink: 0;
        }
        .qchip {
            border: 1px solid rgba(148,163,184,0.2); background: rgba(15,23,42,0.85); color: #94a3b8;
            border-radius: 999px; padding: 3px 9px; font-size: 10.5px; font-weight: 700; cursor: pointer; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .qchip i { width: 5px; height: 5px; border-radius: 50%; background: #334155; display: block; }
        .qchip.has i { background: #10b981; box-shadow: 0 0 6px rgba(16,185,129,0.8); }
        .qchip.active { background: rgba(59,130,246,0.26); border-color: rgba(96,165,250,0.65); color: #fff; }

        .notice {
            margin: 8px 12px 0; padding: 7px 10px; border-radius: 9px; font-size: 11.2px; line-height: 1.4;
        }
        .notice.ok { background: rgba(16,185,129,0.14); border: 1px solid rgba(16,185,129,0.42); color: #6ee7b7; }
        .notice.err { background: rgba(239,68,68,0.14); border: 1px solid rgba(239,68,68,0.42); color: #fca5a5; }
        .upd-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 8px 12px; font-size: 11px; color: #dbeafe;
            background: linear-gradient(90deg, rgba(37,99,235,0.28), rgba(16,185,129,0.22));
            border-bottom: 1px solid rgba(96,165,250,0.42);
        }
        .upd-bar-actions { display: flex; gap: 5px; flex-shrink: 0; align-items: center; }
        .upd-btn {
            border: none; border-radius: 7px; padding: 4px 9px; font-size: 10.5px; font-weight: 800;
            background: #10b981; color: #022c22; cursor: pointer;
        }
        .upd-btn:hover { filter: brightness(1.08); }

        .list { flex: 1; min-height: 0; overflow-y: auto; padding: 9px 12px; display: flex; flex-direction: column; gap: 7px; }
        .sec-lbl { flex-shrink: 0; font-size: 10px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; padding: 6px 2px 2px; }
        .item { flex-shrink: 0; display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 10px; border-radius: 11px; background: rgba(22,32,54,0.72); border: 1px solid rgba(148,163,184,0.16); transition: border-color .12s, background .12s; }
        .item:hover { border-color: rgba(96,165,250,0.45); background: rgba(30,41,69,0.8); }
        .item-left { min-width: 0; flex: 1; }
        .item-label { font-size: 12.2px; font-weight: 700; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .item-sub { font-size: 10.2px; color: #94a3b8; margin-top: 3px; display: flex; gap: 5px; flex-wrap: wrap; align-items: center; }
        .tag {
            padding: 1px 6px; border-radius: 5px; font-weight: 700; font-size: 9.8px;
            background: rgba(10,15,28,0.82); color: #cbd5e1; border: 1px solid rgba(148,163,184,0.18);
        }
        .tag.ok { color: #6ee7b7; border-color: rgba(16,185,129,0.38); }
        .tag.hls { color: #fde68a; border-color: rgba(245,158,11,0.4); }
        .tag.srv { color: #93c5fd; border-color: rgba(59,130,246,0.4); }
        .tag.hd { color: #f0abfc; border-color: rgba(217,70,239,0.35); }
        .item-actions { display: flex; gap: 5px; flex-shrink: 0; }
        .dl-btn {
            position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 5px;
            border: none; border-radius: 9px; padding: 7px 12px; font-size: 11px; font-weight: 800;
            background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 52%, #10b981 100%);
            color: #fff; cursor: pointer; white-space: nowrap;
            box-shadow: 0 6px 16px rgba(37,99,235,0.34), inset 0 1px 0 rgba(255,255,255,0.26);
            transition: transform .14s ease, box-shadow .18s ease, filter .14s ease;
        }
        .dl-btn::after {
            content: ""; position: absolute; top: 0; left: -120%; width: 65%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.28), transparent);
            transform: skewX(-22deg); transition: left .45s ease; pointer-events: none;
        }
        .dl-btn:hover::after { left: 145%; }
        .dl-btn:hover { transform: translateY(-1px); box-shadow: 0 10px 22px rgba(16,185,129,0.32); filter: brightness(1.06); }
        .dl-btn:active { transform: translateY(0) scale(0.97); }
        .dl-btn.alt {
            background: rgba(59,130,246,0.2); color: #93c5fd; border: 1px solid rgba(96,165,250,0.45);
            box-shadow: none;
        }
        .dl-btn.is-busy { opacity: 0.9; pointer-events: none; }
        .dl-btn.is-done { background: linear-gradient(135deg, #059669, #10b981); box-shadow: 0 6px 16px rgba(16,185,129,0.35); }
        .dl-spin {
            width: 11px; height: 11px; border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.35); border-top-color: #fff;
            animation: hoa-spin .65s linear infinite; display: inline-block;
        }
        @keyframes hoa-spin { to { transform: rotate(360deg); } }
        .dl-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .drawer.is-dragging { transition: none !important; will-change: transform; }
        .empty { text-align: center; padding: 18px 12px; color: #94a3b8; font-size: 11.8px; line-height: 1.5; }

        .foot {
            padding: 9px 12px 11px; border-top: 1px solid rgba(148,163,184,0.16);
            background: rgba(11,18,34,0.96); display: flex; flex-direction: column; gap: 7px;
        }
        .foot-row { display: flex; gap: 6px; flex-wrap: wrap; }
        .foot-btn {
            flex: 1; min-width: 115px; border: 1px solid rgba(148,163,184,0.24);
            background: rgba(30,41,59,0.82); color: #e2e8f0; border-radius: 8px;
            padding: 6px 8px; font-size: 10.8px; font-weight: 700; cursor: pointer;
            transition: border-color .14s, color .14s;
        }
        .foot-btn:hover { border-color: rgba(96,165,250,0.55); color: #fff; }
        .foot-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .chk { display: flex; align-items: center; gap: 6px; font-size: 10.8px; color: #94a3b8; cursor: pointer; }
        .chk input { margin: 0; }
    `;

    const fab = document.createElement('button');
    fab.type = 'button';
    fab.className = 'fab';
    const fabIco = document.createElement('span');
    fabIco.className = 'fab-ico';
    fabIco.textContent = '↓';
    const fabText = document.createElement('span');
    fabText.textContent = 'HOA Download';
    const fabCount = document.createElement('span');
    fabCount.className = 'fab-count zero';
    fabCount.textContent = '0';
    fab.append(fabIco, fabText, fabCount);

    const drawer = document.createElement('div');
    drawer.className = 'drawer';
    shadow.append(style, drawer, fab);

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function applyDrawerPosition() {
        if (!state.drawerPos) {
            drawer.style.left = '';
            drawer.style.top = '';
            drawer.style.right = '18px';
            drawer.style.bottom = '78px';
            return;
        }
        const maxL = Math.max(8, window.innerWidth - Math.min(460, window.innerWidth - 24) - 8);
        const maxT = Math.max(8, window.innerHeight - 120);
        const left = Math.max(8, Math.min(maxL, state.drawerPos.left));
        const top = Math.max(8, Math.min(maxT, state.drawerPos.top));
        drawer.style.right = 'auto';
        drawer.style.bottom = 'auto';
        drawer.style.left = `${left}px`;
        drawer.style.top = `${top}px`;
    }

    function mergedItems() {
        const seen = new Set();
        const out = [];
        for (const srcList of [state.pageItems, state.sniffedItems, state.serverItems]) {
            for (const item of srcList) {
                if (!item || !item.url || seen.has(item.url)) continue;
                seen.add(item.url);
                out.push(item);
            }
        }
        return out.sort((a, b) => {
            const rank = (x) => (x.kind === 'video' ? 3 : x.kind === 'hls' ? 2 : 1);
            const rDiff = rank(b) - rank(a);
            if (rDiff !== 0) return rDiff;
            return (Number(b.height) || 0) - (Number(a.height) || 0);
        });
    }

    function ensureMounted() {
        const isSupported = SUPPORTED_HOSTS_RE.test(location.hostname);
        const shouldShow = state.settings.showFloatingButton && (isSupported || mergedItems().length > 0 || state.isOpen);
        if (shouldShow && !host.isConnected && document.body) {
            document.body.appendChild(host);
        } else if (!shouldShow && host.isConnected) {
            host.remove();
        }
    }

    function setNotice(msg, type = 'ok') {
        state.notice = msg ? { msg, type } : null;
        if (state.isOpen) renderDrawer();
    }

    function renderFab() {
        const count = mergedItems().length;
        fabCount.textContent = count > 99 ? '99+' : String(count);
        fabCount.classList.toggle('zero', count === 0);
        ensureMounted();
    }

    function setDlBtnState(btn, mode, idleLabel) {
        if (!btn) return;
        btn.classList.remove('is-busy', 'is-done');
        btn.textContent = '';
        if (mode === 'busy') {
            btn.classList.add('is-busy');
            btn.append(el('span', 'dl-spin'), document.createTextNode(' Starting...'));
        } else if (mode === 'done') {
            btn.classList.add('is-done');
            btn.textContent = '✓ Started';
            setTimeout(() => setDlBtnState(btn, 'idle', idleLabel), 1800);
        } else {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('width', '12');
            svg.setAttribute('height', '12');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2.8');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            const p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            p.setAttribute('d', 'M12 3v12m0 0l-5-5m5 5l5-5M5 21h14');
            svg.append(p);
            btn.append(svg, document.createTextNode(` ${idleLabel}`));
        }
    }

    async function downloadDirect(url, suffix, format, btnEl, isHls = false) {
        const idleLabel = btnEl?.dataset?.idleLabel || 'Download';
        const base = (state.meta.title || 'hoa-video').slice(0, 72);
        const qPart = String(suffix || '').replace(/\s+/g, '_');
        const fname = qPart ? `${base}_${qPart}` : base;
        if ((isHls || format === 'm3u8' || /\.m3u8(?:$|\?|#)/i.test(url)) && globalThis.__HOA_HLS_GRABBER__) {
            setDlBtnState(btnEl, 'busy', idleLabel);
            setNotice('Resolving HLS playlist to save a playable video (.ts/.mp4)...', 'ok');
            try {
                const hRes = await globalThis.__HOA_HLS_GRABBER__.downloadHls({
                    url, filename: fname, sendBg,
                    onProgress: (p) => { if (btnEl) btnEl.textContent = p.pct ? `${p.pct}%` : 'Merging...'; },
                });
                if (hRes.cancelled) { setDlBtnState(btnEl, 'idle', idleLabel); setNotice('Save cancelled.', 'ok'); return; }
                setDlBtnState(btnEl, 'done', idleLabel);
                setNotice(`Saved playable video: ${hRes.filename} (${fmtBytes(hRes.totalBytes) || 'ready'})`, 'ok');
            } catch (err) {
                setDlBtnState(btnEl, 'idle', idleLabel);
                setNotice(err?.message || 'Could not merge HLS stream. Try "Resolve via HOA Server" for Direct MP4.', 'err');
            }
            return;
        }
        setDlBtnState(btnEl, 'busy', idleLabel);
        const res = await sendBg({ type: 'HOA_START_DOWNLOAD', url, filename: fname, format: format || 'mp4' });
        if (res.ok) {
            setDlBtnState(btnEl, 'done', idleLabel);
            setNotice(`Download started: ${res.filename}`, 'ok');
        } else {
            setDlBtnState(btnEl, 'idle', idleLabel);
            setNotice(res.error || 'Could not start download.', 'err');
        }
    }

    async function convertViaServer(targetFormat, bitrate, btnEl) {
        if (btnEl) btnEl.disabled = true;
        setNotice(`Requesting ${targetFormat.toUpperCase()}${bitrate ? ` ${bitrate}kbps` : ''} from HOA Server...`, 'ok');
        const res = await sendBg({
            type: 'HOA_CONVERT_VIA_SERVER',
            url: location.href,
            tabUrl: location.href,
            title: state.meta.title || 'hoa-media',
            targetFormat,
            bitrate: bitrate || '',
            forwardCookie: state.forwardCookie,
        });
        if (btnEl) btnEl.disabled = false;
        if (res.ok) {
            setNotice(`Started ${res.format?.toUpperCase() || targetFormat.toUpperCase()} download: ${res.filename}`, 'ok');
        } else if (res.wasmHandoff && res.webFallback) {
            setNotice(res.error || 'Opening HOA Web Browser WASM converter...', 'ok');
            sendBg({ type: 'HOA_OPEN_URL', url: res.webFallback });
        } else {
            setNotice(res.error || 'Conversion failed on HOA Server.', 'err');
        }
    }

    function renderStreamRow(item) {
        const row = el('div', 'item');
        const left = el('div', 'item-left');
        const tier = tierForItem(item);
        left.append(el('div', 'item-label', item.label || item.quality || 'Stream'));
        const sub = el('div', 'item-sub');
        sub.append(el('span', `tag${item.kind === 'hls' ? ' hls' : (item.kind === 'audio' ? ' ok' : '')}`, (item.format || 'mp4').toUpperCase()));
        if (tier && ['8K', '4K', '2K'].includes(tier)) sub.append(el('span', 'tag hd', tier));
        if (item.fps && item.fps >= 50) sub.append(el('span', 'tag', `${item.fps}fps`));
        if (item.codec) sub.append(el('span', 'tag', String(item.codec).split('.')[0].toUpperCase()));
        if (item.sizeFormatted) sub.append(el('span', 'tag', item.sizeFormatted));
        if (item.source === 'sniffed') sub.append(el('span', 'tag hls', 'LIVE'));
        if (item.source === 'youtube_direct' || item.source === 'terabox_direct') sub.append(el('span', 'tag ok', 'DIRECT'));
        if (item.kind === 'hls') sub.append(el('span', 'tag hls', 'HLS→TS'));
        if (item.source === 'hoa_server') sub.append(el('span', 'tag srv', 'SERVER'));
        left.append(sub);

        const actions = el('div', 'item-actions');
        const copyBtn = el('button', 'icon-btn', 'Copy');
        copyBtn.title = 'Copy direct URL';
        copyBtn.onclick = async () => {
            try {
                await navigator.clipboard.writeText(item.url);
                setNotice('Direct stream URL copied.', 'ok');
            } catch {
                setNotice('Clipboard permission denied.', 'err');
            }
        };
        const idleLabel = item.kind === 'hls' ? 'Save Video' : 'Download';
        const dlBtn = el('button', 'dl-btn');
        dlBtn.dataset.idleLabel = idleLabel;
        setDlBtnState(dlBtn, 'idle', idleLabel);
        dlBtn.onclick = () => downloadDirect(item.url, item.quality || tier, item.format || 'mp4', dlBtn, item.kind === 'hls');
        actions.append(copyBtn, dlBtn);
        row.append(left, actions);
        return row;
    }

    // Silky-smooth 60fps 2D free drag using GPU translate3d (never gets stuck)
    function attachDrawerDrag(headEl) {
        let dragging = false;
        let startX = 0;
        let startY = 0;
        let initLeft = 0;
        let initTop = 0;
        let dx = 0;
        let dy = 0;

        const onMove = (e) => {
            if (!dragging) return;
            dx = e.clientX - startX;
            dy = e.clientY - startY;
            drawer.style.transform = `translate3d(${dx}px, ${dy}px, 0)`;
        };

        const onUp = () => {
            if (!dragging) return;
            dragging = false;
            window.removeEventListener('pointermove', onMove, true);
            window.removeEventListener('pointerup', onUp, true);
            window.removeEventListener('pointercancel', onUp, true);
            headEl.classList.remove('dragging');
            drawer.classList.remove('is-dragging');
            drawer.style.transform = '';
            state.drawerPos = {
                left: initLeft + dx,
                top: initTop + dy,
            };
            applyDrawerPosition();
            try {
                ext.storage?.local?.set({ hoa_drawer_pos: state.drawerPos });
            } catch {
                // ignore
            }
        };

        headEl.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || e.target.closest('button')) return;
            e.preventDefault();
            const rect = drawer.getBoundingClientRect();
            dragging = true;
            startX = e.clientX;
            startY = e.clientY;
            initLeft = rect.left;
            initTop = rect.top;
            dx = 0;
            dy = 0;
            headEl.classList.add('dragging');
            drawer.classList.add('is-dragging');
            window.addEventListener('pointermove', onMove, true);
            window.addEventListener('pointerup', onUp, true);
            window.addEventListener('pointercancel', onUp, true);
        });
    }

    function renderDrawer() {
        drawer.classList.toggle('open', state.isOpen);
        if (!state.isOpen) return;
        const prevListTop = drawer.querySelector('.list')?.scrollTop || 0;
        const prevQLeft = drawer.querySelector('.qbar')?.scrollLeft || 0;
        applyDrawerPosition();
        drawer.textContent = '';

        const all = mergedItems();
        const videos = all.filter((i) => i.kind === 'video' || i.kind === 'hls');
        const audios = all.filter((i) => i.kind === 'audio');

        // Header (drag handle)
        const head = el('div', 'head');
        const headLeft = el('div', 'head-left');
        headLeft.append(el('span', 'grip', '⋮⋮'));
        headLeft.append(el('span', 'brand-txt', 'HOA Downloader'));
        headLeft.append(el('span', 'plat-pill', PLATFORM_LABELS[state.platform] || 'Web'));
        const headActions = el('div', 'item-actions');
        const resetPosBtn = el('button', 'icon-btn', '⌖');
        resetPosBtn.title = 'Reset popup position';
        resetPosBtn.onclick = () => {
            state.drawerPos = null;
            try { ext.storage?.local?.remove('hoa_drawer_pos'); } catch {}
            applyDrawerPosition();
        };
        const rescanBtn = el('button', 'icon-btn', '↻');
        rescanBtn.title = 'Rescan page';
        rescanBtn.onclick = () => triggerRescan();
        const optBtn = el('button', 'icon-btn', '⚙');
        optBtn.title = 'Settings';
        optBtn.onclick = () => sendBg({ type: 'HOA_OPEN_OPTIONS' });
        const closeBtn = el('button', 'icon-btn', '×');
        closeBtn.onclick = () => { state.isOpen = false; renderDrawer(); };
        headActions.append(resetPosBtn, rescanBtn, optBtn, closeBtn);
        head.append(headLeft, headActions);
        attachDrawerDrag(head);
        drawer.append(head);

        // Live Update Available Banner (pulls straight from user's HOA website, never GitHub)
        if (state.updateInfo && state.updateInfo.updateAvailable && state.updateInfo.dismissedVersion !== state.updateInfo.latestVersion) {
            const bar = el('div', 'upd-bar');
            const msgWrap = el('div', '');
            msgWrap.append(el('strong', '', `Update v${state.updateInfo.latestVersion} available`));
            if (state.updateInfo.notes) {
                msgWrap.append(document.createTextNode(' — new features & fixes'));
            }
            const uActs = el('div', 'upd-bar-actions');
            const dlUpdBtn = el('button', 'upd-btn', 'Update ZIP');
            dlUpdBtn.title = state.updateInfo.notes || 'Download latest extension ZIP from website';
            dlUpdBtn.onclick = () => sendBg({ type: 'HOA_OPEN_URL', url: state.updateInfo.downloadUrl || state.updateInfo.pageUrl });
            const guideBtn = el('button', 'icon-btn', 'Guide');
            guideBtn.onclick = () => sendBg({ type: 'HOA_OPEN_URL', url: state.updateInfo.pageUrl });
            const disBtn = el('button', 'icon-btn', '×');
            disBtn.title = 'Dismiss for this version';
            disBtn.onclick = async () => {
                await sendBg({ type: 'HOA_DISMISS_UPDATE', version: state.updateInfo.latestVersion });
                state.updateInfo.dismissedVersion = state.updateInfo.latestVersion;
                renderDrawer();
            };
            uActs.append(dlUpdBtn, guideBtn, disBtn);
            bar.append(msgWrap, uActs);
            drawer.append(bar);
        }

        // Video Meta
        const meta = el('div', 'meta');
        const thumbWrap = el('div', 'thumb-wrap');
        if (state.meta.thumbnail && /^https?:/i.test(state.meta.thumbnail)) {
            const img = el('img', 'thumb');
            img.src = state.meta.thumbnail;
            img.alt = '';
            thumbWrap.append(img);
        }
        if (state.meta.duration) thumbWrap.append(el('span', 'dur-badge', state.meta.duration));
        meta.append(thumbWrap);
        const metaInfo = el('div', 'meta-info');
        metaInfo.append(el('div', 'vid-title', state.meta.title || document.title));
        const subParts = [PLATFORM_LABELS[state.platform] || 'Web'];
        if (state.meta.author) subParts.push(state.meta.author);
        subParts.push(`${all.length} detected`);
        metaInfo.append(el('div', 'vid-sub', subParts.join(' • ')));
        meta.append(metaInfo);
        drawer.append(meta);

        // Primary Tabs
        const tabsBar = el('div', 'tabs');
        const tabDefs = [
            ['video', `Video (${videos.length})`],
            ['audio', 'Audio & MP3'],
            ['containers', 'Formats'],
            ['sniffed', `Live (${state.sniffedItems.length})`],
        ];
        for (const [key, label] of tabDefs) {
            const b = el('button', `tab${state.activeTab === key ? ' active' : ''}`, label);
            b.onclick = () => { state.activeTab = key; renderDrawer(); };
            tabsBar.append(b);
        }
        drawer.append(tabsBar);

        // Quality Ladder Chips (shown on Video tab)
        if (state.activeTab === 'video') {
            const availableTiers = new Set(videos.map(tierForItem).filter(Boolean));
            const qbar = el('div', 'qbar');
            for (const tier of QUALITY_TIERS) {
                const chip = el('button', `qchip${tier !== 'ALL' && availableTiers.has(tier) ? ' has' : ''}${state.qualityFilter === tier ? ' active' : ''}`);
                if (tier !== 'ALL') chip.append(el('i'));
                chip.append(document.createTextNode(tier === 'ALL' ? 'All' : tier));
                chip.onclick = () => { state.qualityFilter = tier; renderDrawer(); };
                qbar.append(chip);
            }
            drawer.append(qbar);
        }

        if (state.notice) drawer.append(el('div', `notice ${state.notice.type}`, state.notice.msg));

        // Tab Body
        const listEl = el('div', 'list');

        if (state.activeTab === 'video') {
            const filtered = state.qualityFilter === 'ALL'
                ? videos
                : videos.filter((v) => tierForItem(v) === state.qualityFilter);
            const srvRows = filtered.filter((v) => v.source === 'hoa_server');
            const dirRows = filtered.filter((v) => v.source !== 'hoa_server' && v.source !== 'sniffed');
            const liveRows = filtered.filter((v) => v.source === 'sniffed');
            if (filtered.length > 0) {
                if (srvRows.length) { listEl.append(el('div', 'sec-lbl', `HOA Server Streams (${srvRows.length})`)); srvRows.forEach((v) => listEl.append(renderStreamRow(v))); }
                if (dirRows.length) { listEl.append(el('div', 'sec-lbl', `Direct In-Browser (${dirRows.length})`)); dirRows.forEach((v) => listEl.append(renderStreamRow(v))); }
                if (liveRows.length) { listEl.append(el('div', 'sec-lbl', `Live Sniffed (${liveRows.length})`)); liveRows.forEach((v) => listEl.append(renderStreamRow(v))); }
            } else if (state.qualityFilter !== 'ALL') {
                listEl.append(el('div', 'empty', `No direct ${state.qualityFilter} stream exposed by this page yet. Try "Resolve via HOA Server" or pick another quality chip above.`));
            } else {
                listEl.append(el('div', 'empty', 'No direct video streams captured yet. Press Play briefly so the live sniffer detects it, or click "Resolve via HOA Server".'));
            }
        } else if (state.activeTab === 'audio') {
            listEl.append(el('div', 'sec-lbl', 'MP3 Audio Ladder (Server / Web WASM)'));
            for (const mp3 of MP3_BITRATES) {
                const estBytes = estimateAudioBytes(state.meta.durationSeconds, mp3.kbps);
                const row = el('div', 'item');
                const left = el('div', 'item-left');
                left.append(el('div', 'item-label', mp3.label));
                const sub = el('div', 'item-sub');
                sub.append(el('span', 'tag ok', 'MP3'));
                sub.append(el('span', 'tag', mp3.tag));
                if (estBytes) sub.append(el('span', 'tag', `~${fmtBytes(estBytes)}`));
                sub.append(el('span', 'tag srv', 'HOA SERVER'));
                left.append(sub);
                const btn = el('button', 'dl-btn alt', 'Convert');
                btn.onclick = () => convertViaServer('mp3', String(mp3.kbps), btn);
                row.append(left, btn);
                listEl.append(row);
            }
            if (audios.length > 0) {
                listEl.append(el('div', 'sec-lbl', 'Native Direct Audio (Instant — 5h+ Safe)'));
                for (const a of audios) listEl.append(renderStreamRow(a));
            }
        } else if (state.activeTab === 'containers') {
            listEl.append(el('div', 'sec-lbl', 'Video Container Formats'));
            for (const c of VIDEO_CONTAINERS) {
                const directMatch = all.find((i) => String(i.format || '').toLowerCase() === c.format && i.kind === 'video');
                const row = el('div', 'item');
                const left = el('div', 'item-left');
                left.append(el('div', 'item-label', `${c.format.toUpperCase()} Video Container`));
                const sub = el('div', 'item-sub');
                sub.append(el('span', `tag${directMatch ? ' ok' : ' srv'}`, directMatch ? 'DIRECT' : 'CONVERT'));
                sub.append(el('span', 'tag', c.desc));
                left.append(sub);
                const btn = el('button', `dl-btn${directMatch ? '' : ' alt'}`, directMatch ? 'Download' : `Get ${c.format.toUpperCase()}`);
                btn.onclick = () => directMatch
                    ? downloadDirect(directMatch.url, directMatch.quality || 'best', c.format, btn)
                    : convertViaServer(c.format, '', btn);
                row.append(left, btn);
                listEl.append(row);
            }
        } else if (state.activeTab === 'sniffed') {
            listEl.append(el('div', 'sec-lbl', 'Live Network Sniffed Streams'));
            if (state.sniffedItems.length === 0) {
                listEl.append(el('div', 'empty', 'No live media requests sniffed yet. Play or seek the video to trigger detection.'));
            } else {
                for (const s of state.sniffedItems) listEl.append(renderStreamRow(s));
            }
        }

        drawer.append(listEl);

        // Footer Controls
        const foot = el('div', 'foot');
        const chk = el('label', 'chk');
        const chkInput = el('input');
        chkInput.type = 'checkbox';
        chkInput.checked = state.forwardCookie;
        chkInput.onchange = () => { state.forwardCookie = chkInput.checked; };
        chk.append(chkInput, el('span', '', 'Forward this tab’s cookie on HOA Server resolve (optional)'));
        foot.append(chk);

        const row1 = el('div', 'foot-row');
        const srvBtn = el('button', 'foot-btn', state.busy ? 'Resolving...' : 'Resolve via HOA Server');
        srvBtn.disabled = state.busy;
        srvBtn.onclick = () => resolveViaServer();
        const webBtn = el('button', 'foot-btn', 'Open in HOA Web');
        webBtn.onclick = () => sendBg({ type: 'HOA_OPEN_URL', url: `${state.settings.serverUrl}/?url=${encodeURIComponent(location.href)}` });
        row1.append(srvBtn, webBtn);
        foot.append(row1);

        const row2 = el('div', 'foot-row');
        const cookieBtn = el('button', 'foot-btn', 'Send Cookie to HOA Admin');
        cookieBtn.onclick = async () => {
            cookieBtn.disabled = true;
            const res = await sendBg({ type: 'HOA_SUBMIT_COOKIE_TO_ADMIN', tabUrl: location.href });
            cookieBtn.disabled = false;
            setNotice(res.ok ? (res.result?.message || 'Cookie sent to HOA Admin queue.') : (res.error || 'Failed to send cookie.'), res.ok ? 'ok' : 'err');
        };
        row2.append(cookieBtn);
        foot.append(row2);
        drawer.append(foot);
        if (prevListTop > 0) listEl.scrollTop = prevListTop;
        const newQbar = drawer.querySelector('.qbar');
        if (newQbar && prevQLeft > 0) newQbar.scrollLeft = prevQLeft;
    }

    async function refreshSniffed() {
        const res = await sendBg({ type: 'HOA_GET_TAB_MEDIA' });
        if (res.ok && Array.isArray(res.items)) {
            const prevSig = state.sniffedItems.map((x) => x.url).join('|');
            const nextSig = res.items.map((x) => x.url).join('|');
            if (prevSig === nextSig) return;
            state.sniffedItems = res.items;
            renderFab();
            if (state.isOpen) renderDrawer();
        }
    }

    function triggerRescan() {
        window.postMessage({ source: MSG_TO_PAGE }, '*');
        refreshSniffed();
        if (/(youtube\.com|youtu\.be)/i.test(location.hostname)) {
            sendBg({ type: 'HOA_RESOLVE_YOUTUBE_DIRECT', url: location.href }).then((res) => {
                if (res.ok && Array.isArray(res.items) && res.items.length > 0) {
                    if (res.meta) state.meta = { ...state.meta, ...res.meta };
                    // Put direct non-403 InnerTube IOS/ANDROID_VR streams first
                    const existing = new Set(res.items.map((x) => x.url));
                    state.pageItems = [
                        ...res.items,
                        ...state.pageItems.filter((x) => !existing.has(x.url)),
                    ];
                    sendBg({ type: 'HOA_REPORT_MEDIA_COUNT', count: mergedItems().length });
                    renderFab();
                    if (state.isOpen) renderDrawer();
                }
            });
        }
    }

    async function resolveViaServer() {
        state.busy = true;
        setNotice('Calling HOA Downloader Server...', 'ok');
        const res = await sendBg({
            type: 'HOA_RESOLVE_VIA_SERVER',
            url: location.href,
            tabUrl: location.href,
            forwardCookie: state.forwardCookie,
        });
        state.busy = false;
        if (!res.ok) {
            setNotice(res.error || 'HOA Server resolve failed.', 'err');
            return;
        }
        const data = res.data || {};
        const added = [];
        for (const q of (data.video_qualities || [])) {
            const u = q.download_url || q.stream_url || q.hls_url;
            if (!u) continue;
            added.push({
                url: u, format: q.format || 'mp4',
                kind: (q.format === 'm3u8' || q.source_type === 'terabox_hls' || (q.hls_url && !q.download_url)) ? 'hls' : 'video',
                quality: String(q.quality || 'Original').toUpperCase(),
                label: q.label || `${String(q.quality || 'Video').toUpperCase()} ${(q.format || 'mp4').toUpperCase()}`,
                height: Number(q.height) || 0, sizeFormatted: q.size_formatted || 'HOA Server',
                source: 'hoa_server',
            });
        }
        for (const a of (data.audio_formats || [])) {
            if (!a.download_url) continue;
            added.push({
                url: a.download_url, format: a.format || 'mp3', kind: 'audio',
                quality: a.bitrate || 'Audio',
                label: a.label || `${a.bitrate || 'Audio'} ${(a.format || 'mp3').toUpperCase()}`,
                height: 0, sizeFormatted: a.size_formatted || 'HOA Server', source: 'hoa_server',
            });
        }
        state.serverItems = added;
        if (data.metadata?.title) state.meta.title = data.metadata.title;
        if (data.metadata?.thumbnail) state.meta.thumbnail = data.metadata.thumbnail;
        if (data.metadata?.duration_seconds) state.meta.durationSeconds = Number(data.metadata.duration_seconds);
        renderFab();
        setNotice(added.length > 0 ? `Loaded ${added.length} stream(s) from HOA Server.` : 'Server returned no playable streams for this URL.', added.length > 0 ? 'ok' : 'err');
    }

    // Floating button click + smooth 60fps 2D free drag
    fab.addEventListener('click', () => {
        if (fab._wasDragged) { fab._wasDragged = false; return; }
        state.isOpen = !state.isOpen;
        if (state.isOpen) triggerRescan();
        renderDrawer();
    });
    let fabDragging = false;
    let fabStartX = 0;
    let fabStartY = 0;
    let fabInitLeft = 0;
    let fabInitTop = 0;
    let fabDx = 0;
    let fabDy = 0;
    const onFabMove = (e) => {
        if (!fabDragging) return;
        fabDx = e.clientX - fabStartX;
        fabDy = e.clientY - fabStartY;
        if (Math.abs(fabDx) > 5 || Math.abs(fabDy) > 5) fab._wasDragged = true;
        host.style.transform = `translate3d(${fabDx}px, ${fabDy}px, 0)`;
    };
    const onFabUp = () => {
        if (!fabDragging) return;
        fabDragging = false;
        window.removeEventListener('pointermove', onFabMove, true);
        window.removeEventListener('pointerup', onFabUp, true);
        window.removeEventListener('pointercancel', onFabUp, true);
        host.style.transform = '';
        if (fab._wasDragged) {
            const maxL = Math.max(8, window.innerWidth - fab.offsetWidth - 8);
            const maxT = Math.max(8, window.innerHeight - fab.offsetHeight - 8);
            const left = Math.max(8, Math.min(maxL, fabInitLeft + fabDx));
            const top = Math.max(8, Math.min(maxT, fabInitTop + fabDy));
            host.style.right = 'auto';
            host.style.bottom = 'auto';
            host.style.left = `${left}px`;
            host.style.top = `${top}px`;
            try { ext.storage?.local?.set({ hoa_fab_pos: { left, top } }); } catch {}
        }
    };
    fab.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        e.preventDefault();
        const rect = host.getBoundingClientRect();
        fabDragging = true;
        fab._wasDragged = false;
        fabStartX = e.clientX;
        fabStartY = e.clientY;
        fabInitLeft = rect.left;
        fabInitTop = rect.top;
        fabDx = 0;
        fabDy = 0;
        window.addEventListener('pointermove', onFabMove, true);
        window.addEventListener('pointerup', onFabUp, true);
        window.addEventListener('pointercancel', onFabUp, true);
    });

    window.addEventListener('message', (event) => {
        if (event.source !== window) return;
        const d = event.data;
        if (!d || d.source !== MSG_FROM_PAGE) return;
        state.pageUrl = d.url || location.href;
        state.platform = d.platform || 'generic';
        state.meta = { ...state.meta, ...(d.meta || {}) };
        state.pageItems = Array.isArray(d.items) ? d.items : [];
        sendBg({ type: 'HOA_REPORT_MEDIA_COUNT', count: mergedItems().length });
        renderFab();
        if (state.isOpen) renderDrawer();
    });

    ext.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
        if (!msg || typeof msg.type !== 'string') return false;
        if (msg.type === 'HOA_POPUP_GET_STATE') {
            sendResponse({
                ok: true, platform: state.platform, meta: state.meta,
                pageItems: state.pageItems, sniffedItems: state.sniffedItems, serverItems: state.serverItems,
            });
            return false;
        }
        if (msg.type === 'HOA_TOGGLE_DRAWER') {
            state.isOpen = !state.isOpen;
            if (state.isOpen) triggerRescan();
            renderDrawer();
            sendResponse({ ok: true });
            return false;
        }
        if (msg.type === 'HOA_POPUP_DOWNLOAD_HLS' && msg.item?.url) {
            state.isOpen = true;
            renderDrawer();
            downloadDirect(msg.item.url, msg.item.quality || 'hls', 'm3u8', null, true);
            sendResponse({ ok: true });
            return false;
        }
        return false;
    });

    // Boot + restore saved drawer position
    sendBg({ type: 'HOA_GET_SETTINGS' }).then((res) => {
        if (res.ok && res.settings) state.settings = res.settings;
        try {
            ext.storage?.local?.get(['hoa_drawer_pos', 'hoa_fab_pos'], (d) => {
                if (d && d.hoa_drawer_pos && typeof d.hoa_drawer_pos.left === 'number') {
                    state.drawerPos = d.hoa_drawer_pos;
                }
                if (d && d.hoa_fab_pos && typeof d.hoa_fab_pos.left === 'number') {
                    const maxL = Math.max(8, window.innerWidth - 180);
                    const maxT = Math.max(8, window.innerHeight - 60);
                    host.style.right = 'auto';
                    host.style.bottom = 'auto';
                    host.style.left = `${Math.max(8, Math.min(maxL, d.hoa_fab_pos.left))}px`;
                    host.style.top = `${Math.max(8, Math.min(maxT, d.hoa_fab_pos.top))}px`;
                }
            });
        } catch {}
        ensureMounted();
        triggerRescan();
        sendBg({ type: 'HOA_CHECK_UPDATE', force: false }).then((uRes) => {
            if (uRes.ok && uRes.update) {
                state.updateInfo = uRes.update;
                if (state.isOpen) renderDrawer();
            }
        });
    });

    setInterval(() => {
        if (state.isOpen) refreshSniffed();
    }, 2500);
})();
