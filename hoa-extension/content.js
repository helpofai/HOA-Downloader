/**
 * ============================================================================
 * HOA Downloader Extension — Moveable Pro Shadow DOM Popup (content.js)
 * ============================================================================
 * Features:
 *   - Draggable / moveable floating pill AND draggable popup drawer window
 *   - Clean deduplication (prevents YouTube sniffed/resolved floods -> 99+)
 *   - Separate Format Category pills & sub-groups (MP4, WEBM, HLS, OTHER)
 *   - Inline progress bar directly underneath the clicked button (MP4/MP3/HLS)
 *   - Complete Quality Ladder (8K–240p), Formats (MP4/MKV/WEBM/AVI/MOV),
 *     Audio & MP3 Ladder (320–128 kbps) + Hybrid HOA Server fallback
 *   - Styles extracted to drawer-styles.js to keep every file < 1,000 lines
 * ============================================================================
 */
(() => {
    if (window.__HOA_CONTENT_LOADED__) return;
    window.__HOA_CONTENT_LOADED__ = true;

    const ext = globalThis.browser ?? globalThis.chrome;
    const MSG_FROM_PAGE = 'HOA_EXT_PAGE_MEDIA';
    const MSG_TO_PAGE = 'HOA_EXT_REQUEST_EXTRACT';

    const QUALITY_TIERS = ['ALL', '8K', '4K', '2K', '1080p', '720p', '480p', '360p', '240p'];
    const FORMAT_CATEGORIES = [
        { key: 'ALL', label: 'All' },
        { key: 'mp4', label: 'MP4' },
        { key: 'webm', label: 'WEBM' },
        { key: 'hls', label: 'HLS / M3U8' },
        { key: 'other', label: 'Other' },
    ];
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
        formatFilter: 'ALL',
        isOpen: false,
        settings: { serverUrl: 'https://downloader.helpofai.com', showFloatingButton: true, preferredFormat: 'ALL', autoOpenWasm: true },
        forwardCookie: false,
        notice: null,
        busy: false,
        drawerPos: null,
        updateInfo: null,
        rowProgress: {}, // { [rowKey]: { mode: 'busy'|'done'|'err', pct, left, right, indeterminate, downloadId } }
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
        return s > 0 ? Math.round((s * kbps * 1000) / 8) : null;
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

    function categoryForItem(item) {
        if (item.kind === 'hls' || String(item.format || '').toLowerCase() === 'm3u8') return 'hls';
        const f = String(item.format || '').toLowerCase();
        if (f === 'mp4' || f === 'm4v') return 'mp4';
        if (f === 'webm') return 'webm';
        return 'other';
    }

    function itemDedupKey(item) {
        // Strict dedup prevents YouTube buffered chunks & duplicate yt-dlp codec rows from reaching 99+
        const u = String(item.url || '');
        if (u.includes('googlevideo.com/videoplayback')) {
            try {
                const p = new URL(u);
                const id = p.searchParams.get('id') || '';
                const itag = p.searchParams.get('itag') || '';
                if (itag) return `gv:${item.source || 'any'}:${id}:${itag}`;
            } catch {}
        }
        if (item.source === 'hoa_server' && item.kind === 'video') {
            return `srv:${categoryForItem(item)}:${tierForItem(item) || item.quality}:${item.hasAudio ? 1 : 0}:${String(item.codec || '').split('.')[0]}`;
        }
        if (item.source === 'hoa_server' && item.kind === 'hls') {
            return `srv-hls:${tierForItem(item) || item.quality}`;
        }
        return u.split('#')[0];
    }

    // ------------------------------------------------------------------------
    // 1. Isolated Shadow DOM Host
    // ------------------------------------------------------------------------
    const host = document.createElement('div');
    host.id = 'hoa-downloader-ext-host';
    host.style.cssText = 'all:initial; position:fixed; z-index:2147483646; right:18px; bottom:24px; font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;';
    const shadow = host.attachShadow({ mode: 'closed' });

    const style = document.createElement('style');
    style.textContent = globalThis.__HOA_DRAWER_CSS__ || '';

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
        const maxL = Math.max(8, window.innerWidth - Math.min(470, window.innerWidth - 24) - 8);
        const maxT = Math.max(8, window.innerHeight - 120);
        drawer.style.right = 'auto';
        drawer.style.bottom = 'auto';
        drawer.style.left = `${Math.max(8, Math.min(maxL, state.drawerPos.left))}px`;
        drawer.style.top = `${Math.max(8, Math.min(maxT, state.drawerPos.top))}px`;
    }

    function mergedItems() {
        const seen = new Set();
        const out = [];
        // Prefer HOA Server streams first, then direct page streams, then live sniffed
        for (const srcList of [state.serverItems, state.pageItems, state.sniffedItems]) {
            for (const item of srcList) {
                if (!item || !item.url) continue;
                const key = itemDedupKey(item);
                if (seen.has(key)) continue;
                seen.add(key);
                out.push(item);
            }
        }
        return out.sort((a, b) => {
            const rank = (x) => (x.kind === 'video' ? (x.hasAudio === false ? 2 : 4) : x.kind === 'hls' ? 3 : 1);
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

    // ------------------------------------------------------------------------
    // 2. Per-Button Inline Progress Bar (zero scroll jump!)
    // ------------------------------------------------------------------------
    function createProgressSlot(rowKey) {
        const wrap = el('div', 'row-prog');
        wrap.dataset.progKey = rowKey;
        const meta = el('div', 'row-prog-meta');
        const left = el('span', 'rp-left', '');
        const right = el('span', 'rp-right', '');
        meta.append(left, right);
        const track = el('div', 'row-prog-track');
        const fill = el('div', 'row-prog-fill');
        track.append(fill);
        wrap.append(meta, track);
        applyProgressToEl(wrap, state.rowProgress[rowKey]);
        return wrap;
    }

    function applyProgressToEl(wrap, prog) {
        if (!wrap) return;
        if (!prog) {
            wrap.classList.remove('active');
            return;
        }
        wrap.classList.add('active');
        const meta = wrap.querySelector('.row-prog-meta');
        const left = wrap.querySelector('.rp-left');
        const right = wrap.querySelector('.rp-right');
        const fill = wrap.querySelector('.row-prog-fill');
        meta.className = `row-prog-meta${prog.mode === 'err' ? ' err' : (prog.mode === 'done' ? ' done' : '')}`;
        left.textContent = prog.left || '';
        right.textContent = prog.right || '';
        fill.className = `row-prog-fill${prog.indeterminate ? ' indeterminate' : ''}${prog.mode === 'done' ? ' done' : (prog.mode === 'err' ? ' err' : '')}`;
        if (!prog.indeterminate) {
            fill.style.width = `${Math.max(0, Math.min(100, Number(prog.pct) || 0))}%`;
        }
    }

    function setRowProgress(rowKey, prog) {
        if (!rowKey) return;
        if (!prog) {
            delete state.rowProgress[rowKey];
        } else {
            state.rowProgress[rowKey] = prog;
        }
        const nodes = drawer.querySelectorAll('.row-prog');
        for (const n of nodes) {
            if (n.dataset.progKey === rowKey) applyProgressToEl(n, prog);
        }
    }

    let dlPollTimer = null;
    function ensureDownloadPoller() {
        if (dlPollTimer) return;
        dlPollTimer = setInterval(async () => {
            const active = Object.entries(state.rowProgress).filter(([, p]) => p && p.mode === 'busy' && p.downloadId);
            if (active.length === 0) {
                clearInterval(dlPollTimer);
                dlPollTimer = null;
                return;
            }
            const res = await sendBg({ type: 'HOA_GET_DOWNLOADS', limit: 20 });
            if (!res.ok || !Array.isArray(res.downloads)) return;
            for (const [rowKey, prog] of active) {
                const dl = res.downloads.find((d) => Number(d.id) === Number(prog.downloadId));
                if (!dl) continue;
                const recv = Number(dl.bytesReceived) || 0;
                const tot = Number(dl.totalBytes) || 0;
                if (dl.state === 'complete') {
                    setRowProgress(rowKey, { mode: 'done', pct: 100, left: '✓ Download complete', right: fmtBytes(recv || tot) || 'Saved', downloadId: dl.id });
                } else if (dl.state === 'interrupted') {
                    setRowProgress(rowKey, { mode: 'err', pct: 100, left: `Failed: ${dl.error || 'Interrupted'}`, right: 'Error', downloadId: dl.id });
                } else {
                    const pct = tot > 0 ? Math.min(99, Math.round((recv / tot) * 100)) : 0;
                    const sizeTxt = tot > 0 ? `${fmtBytes(recv) || '0 B'} / ${fmtBytes(tot)}` : (fmtBytes(recv) || 'Connecting...');
                    setRowProgress(rowKey, {
                        mode: 'busy',
                        pct,
                        indeterminate: tot <= 0,
                        left: dl.paused ? 'Paused' : `Downloading ${tot > 0 ? `${pct}%` : '...'}`,
                        right: sizeTxt,
                        downloadId: dl.id,
                    });
                }
            }
        }, 550);
    }

    function setDlBtnState(btn, mode, idleLabel) {
        if (!btn) return;
        btn.classList.remove('is-busy', 'is-done');
        btn.textContent = '';
        if (mode === 'busy') {
            btn.classList.add('is-busy');
            btn.append(el('span', 'dl-spin'), document.createTextNode(' Working...'));
        } else if (mode === 'done') {
            btn.classList.add('is-done');
            btn.textContent = '✓ Done';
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

    async function downloadDirect(url, suffix, format, btnEl, isHls = false, rowKey = null) {
        const key = rowKey || url;
        const idleLabel = btnEl?.dataset?.idleLabel || 'Download';
        const base = (state.meta.title || 'hoa-video').slice(0, 72);
        const qPart = String(suffix || '').replace(/\s+/g, '_');
        const fname = qPart ? `${base}_${qPart}` : base;

        if ((isHls || format === 'm3u8' || /\.m3u8(?:$|\?|#)/i.test(url)) && globalThis.__HOA_HLS_GRABBER__) {
            setDlBtnState(btnEl, 'busy', idleLabel);
            setRowProgress(key, { mode: 'busy', pct: 0, indeterminate: true, left: 'Reading HLS playlist...', right: 'HLS→TS' });
            try {
                const hRes = await globalThis.__HOA_HLS_GRABBER__.downloadHls({
                    url,
                    filename: fname,
                    sendBg,
                    onProgress: (p) => {
                        if (btnEl) btnEl.textContent = p.pct ? `${p.pct}%` : 'Merging...';
                        setRowProgress(key, {
                            mode: 'busy',
                            pct: p.pct || 0,
                            indeterminate: !p.total,
                            left: p.total ? `Merging segment ${p.done}/${p.total}` : (p.label || 'Merging...'),
                            right: `${p.pct || 0}%${p.bytes ? ` • ${fmtBytes(p.bytes)}` : ''}`,
                        });
                    },
                });
                if (hRes.cancelled) {
                    setDlBtnState(btnEl, 'idle', idleLabel);
                    setRowProgress(key, null);
                    return;
                }
                setDlBtnState(btnEl, 'done', idleLabel);
                setRowProgress(key, { mode: 'done', pct: 100, left: `✓ Saved ${hRes.ext?.toUpperCase() || 'Video'}`, right: fmtBytes(hRes.totalBytes) || 'Ready' });
                setNotice(`Saved playable video: ${hRes.filename}`, 'ok');
            } catch (err) {
                setDlBtnState(btnEl, 'idle', idleLabel);
                const msg = err?.message || 'Could not merge HLS stream.';
                setRowProgress(key, { mode: 'err', pct: 100, left: msg, right: 'Error' });
                setNotice(msg, 'err');
            }
            return;
        }

        setDlBtnState(btnEl, 'busy', idleLabel);
        setRowProgress(key, { mode: 'busy', pct: 0, indeterminate: true, left: 'Starting browser download...', right: (format || 'MP4').toUpperCase() });
        const res = await sendBg({ type: 'HOA_START_DOWNLOAD', url, filename: fname, format: format || 'mp4' });
        if (res.ok) {
            setDlBtnState(btnEl, 'done', idleLabel);
            setRowProgress(key, { mode: 'busy', pct: 0, indeterminate: true, left: 'Connecting...', right: (format || 'MP4').toUpperCase(), downloadId: res.downloadId });
            ensureDownloadPoller();
            setNotice(`Download started: ${res.filename}`, 'ok');
        } else {
            setDlBtnState(btnEl, 'idle', idleLabel);
            const msg = res.error || 'Could not start download.';
            setRowProgress(key, { mode: 'err', pct: 100, left: msg, right: 'Blocked' });
            setNotice(msg, 'err');
        }
    }

    async function convertViaServer(targetFormat, bitrate, btnEl, rowKey) {
        const key = rowKey || `conv:${targetFormat}:${bitrate || ''}`;
        if (btnEl) btnEl.disabled = true;
        setRowProgress(key, { mode: 'busy', pct: 0, indeterminate: true, left: `Requesting ${targetFormat.toUpperCase()}${bitrate ? ` ${bitrate}kbps` : ''} from server...`, right: 'API' });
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
            setRowProgress(key, { mode: 'busy', pct: 0, indeterminate: true, left: 'Download starting...', right: (res.format || targetFormat).toUpperCase(), downloadId: res.downloadId });
            ensureDownloadPoller();
            setNotice(`Started ${res.format?.toUpperCase() || targetFormat.toUpperCase()} download: ${res.filename}`, 'ok');
        } else if (res.wasmHandoff && res.webFallback) {
            if (state.settings.autoOpenWasm !== false) {
                setRowProgress(key, { mode: 'done', pct: 100, left: 'Opened HOA Web Browser WASM converter', right: 'WASM' });
                setNotice(res.error || 'Opening HOA Web Browser WASM converter...', 'ok');
                sendBg({ type: 'HOA_OPEN_URL', url: res.webFallback });
            } else {
                setRowProgress(key, { mode: 'err', pct: 100, left: 'Server FFmpeg unavailable (enable auto-open WASM in Settings)', right: 'No FFmpeg' });
            }
        } else {
            const msg = res.error || 'Conversion failed on HOA Server.';
            setRowProgress(key, { mode: 'err', pct: 100, left: msg, right: 'Error' });
            setNotice(msg, 'err');
        }
    }

    function renderStreamRow(item) {
        const rowKey = itemDedupKey(item);
        const row = el('div', 'item');
        const top = el('div', 'item-top');
        const left = el('div', 'item-left');
        const tier = tierForItem(item);
        const cat = categoryForItem(item);
        left.append(el('div', 'item-label', item.label || item.quality || 'Stream'));
        const sub = el('div', 'item-sub');
        sub.append(el('span', `tag${cat === 'hls' ? ' hls' : (cat === 'webm' ? ' webm' : (item.kind === 'audio' ? ' ok' : ''))}`, (item.format || 'mp4').toUpperCase()));
        if (tier && ['8K', '4K', '2K'].includes(tier)) sub.append(el('span', 'tag hd', tier));
        if (item.fps && item.fps >= 50) sub.append(el('span', 'tag', `${item.fps}fps`));
        if (item.codec) sub.append(el('span', 'tag', String(item.codec).split('.')[0].toUpperCase()));
        if (item.sizeFormatted) sub.append(el('span', 'tag', item.sizeFormatted));
        if (item.kind === 'video' && item.hasAudio === false) sub.append(el('span', 'tag hls', 'NO AUDIO'));
        if (item.kind === 'video' && item.hasAudio === true) sub.append(el('span', 'tag ok', 'A+V'));
        if (item.source === 'sniffed') sub.append(el('span', 'tag hls', 'LIVE'));
        if (item.source === 'youtube_direct' || item.source === 'terabox_direct') sub.append(el('span', 'tag ok', 'DIRECT'));
        if (item.kind === 'hls') sub.append(el('span', 'tag hls', 'HLS→TS'));
        if (item.source === 'hoa_server') sub.append(el('span', 'tag srv', 'SERVER'));
        left.append(sub);

        const actions = el('div', 'item-actions');
        const copyBtn = el('button', 'icon-btn', 'Copy');
        copyBtn.title = 'Copy direct URL';
        copyBtn.onclick = async () => {
            try { await navigator.clipboard.writeText(item.url); setNotice('Stream URL copied.', 'ok'); } catch { setNotice('Clipboard permission denied.', 'err'); }
        };
        const idleLabel = item.kind === 'hls' ? 'Save Video' : 'Download';
        const dlBtn = el('button', 'dl-btn');
        dlBtn.dataset.idleLabel = idleLabel;
        setDlBtnState(dlBtn, 'idle', idleLabel);
        dlBtn.onclick = () => downloadDirect(item.url, item.quality || tier, item.format || 'mp4', dlBtn, item.kind === 'hls', rowKey);
        actions.append(copyBtn, dlBtn);
        top.append(left, actions);
        row.append(top, createProgressSlot(rowKey));
        return row;
    }

    function appendGroupedByFormat(container, rows) {
        const groups = [
            ['mp4', 'MP4 Video Files (A+V First)'],
            ['hls', 'HLS / M3U8 Streams (Auto-Merged A+V)'],
            ['webm', 'WEBM Video Files'],
            ['other', 'Other Formats'],
        ];
        for (const [key, label] of groups) {
            const match = rows
                .filter((r) => categoryForItem(r) === key)
                .sort((a, b) => ((b.hasAudio !== false ? 1 : 0) - (a.hasAudio !== false ? 1 : 0)) || ((Number(b.height) || 0) - (Number(a.height) || 0)));
            if (match.length === 0) continue;
            const hdr = el('div', 'sec-lbl cat');
            hdr.append(el('span', '', label), el('span', '', `${match.length}`));
            container.append(hdr);
            for (const item of match) container.append(renderStreamRow(item));
        }
    }

    function attachDrawerDrag(headEl) {
        let dragging = false, startX = 0, startY = 0, initLeft = 0, initTop = 0, dx = 0, dy = 0;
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
            state.drawerPos = { left: initLeft + dx, top: initTop + dy };
            applyDrawerPosition();
            try { ext.storage?.local?.set({ hoa_drawer_pos: state.drawerPos }); } catch {}
        };
        headEl.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || e.target.closest('button')) return;
            e.preventDefault();
            const rect = drawer.getBoundingClientRect();
            dragging = true; startX = e.clientX; startY = e.clientY; initLeft = rect.left; initTop = rect.top; dx = 0; dy = 0;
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
        headLeft.append(el('span', 'grip', '⋮⋮'), el('span', 'brand-txt', 'HOA Downloader'), el('span', 'plat-pill', PLATFORM_LABELS[state.platform] || 'Web'));
        const headActions = el('div', 'item-actions');
        const resetPosBtn = el('button', 'icon-btn', '⌖');
        resetPosBtn.title = 'Reset popup position';
        resetPosBtn.onclick = () => { state.drawerPos = null; try { ext.storage?.local?.remove('hoa_drawer_pos'); } catch {} applyDrawerPosition(); };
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

        // Update Banner (1-click update command + ZIP download + release notes)
        if (state.updateInfo?.updateAvailable && state.updateInfo.dismissedVersion !== state.updateInfo.latestVersion) {
            const bar = el('div', 'upd-bar');
            const msgWrap = el('div', 'upd-msg');
            msgWrap.append(el('strong', '', `Update v${state.updateInfo.latestVersion} available`));
            if (state.updateInfo.notes) msgWrap.append(el('div', 'upd-sub', String(state.updateInfo.notes).slice(0, 95)));
            const uActs = el('div', 'upd-bar-actions');
            const copyCmdBtn = el('button', 'upd-btn sec', 'Copy Cmd');
            copyCmdBtn.title = 'Copy 1-click in-place update command';
            copyCmdBtn.onclick = async () => {
                const isWin = /win/i.test(navigator.userAgent || '');
                const cmd = state.updateInfo.updateCommands?.[isWin ? 'windows' : 'unix'] || '';
                if (!cmd) return setNotice('Open Settings to copy the 1-click update command.', 'err');
                try { await navigator.clipboard.writeText(cmd); setNotice('1-click update command copied! Run inside your extension folder, then click Reload.', 'ok'); } catch { setNotice('Clipboard permission denied — open Settings or click ZIP.', 'err'); }
            };
            const dlUpdBtn = el('button', 'upd-btn', 'ZIP');
            dlUpdBtn.onclick = () => sendBg({ type: 'HOA_OPEN_URL', url: state.updateInfo.downloadUrl || state.updateInfo.pageUrl });
            const disBtn = el('button', 'icon-btn', '×');
            disBtn.onclick = async () => { await sendBg({ type: 'HOA_DISMISS_UPDATE', version: state.updateInfo.latestVersion }); state.updateInfo.dismissedVersion = state.updateInfo.latestVersion; renderDrawer(); };
            uActs.append(copyCmdBtn, dlUpdBtn, disBtn);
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
        subParts.push(`${all.length} unique`);
        metaInfo.append(el('div', 'vid-sub', subParts.join(' • ')));
        meta.append(metaInfo);
        drawer.append(meta);

        // Primary Tabs
        const tabsBar = el('div', 'tabs');
        const tabDefs = [
            ['video', `Video (${videos.length})`],
            ['audio', `Audio (${audios.length + 4})`],
            ['containers', 'Formats'],
            ['sniffed', `Live (${state.sniffedItems.length})`],
        ];
        for (const [key, label] of tabDefs) {
            const b = el('button', `tab${state.activeTab === key ? ' active' : ''}`, label);
            b.onclick = () => { state.activeTab = key; renderDrawer(); };
            tabsBar.append(b);
        }
        drawer.append(tabsBar);

        // Quality Ladder + Format Category Chips (Video tab)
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

            const fbar = el('div', 'fbar');
            for (const fc of FORMAT_CATEGORIES) {
                const cnt = fc.key === 'ALL' ? videos.length : videos.filter((v) => categoryForItem(v) === fc.key).length;
                if (fc.key !== 'ALL' && cnt === 0) continue;
                const chip = el('button', `fchip${state.formatFilter === fc.key ? ' active' : ''}`);
                chip.append(document.createTextNode(`${fc.label} `), el('span', 'cnt', `(${cnt})`));
                chip.onclick = () => { state.formatFilter = fc.key; renderDrawer(); };
                fbar.append(chip);
            }
            drawer.append(fbar);
        }

        if (state.notice) drawer.append(el('div', `notice ${state.notice.type}`, state.notice.msg));

        // Tab Body
        const listEl = el('div', 'list');

        if (state.activeTab === 'video') {
            const filtered = videos.filter((v) => (state.qualityFilter === 'ALL' || tierForItem(v) === state.qualityFilter)
                && (state.formatFilter === 'ALL' || categoryForItem(v) === state.formatFilter));
            const srvRows = filtered.filter((v) => v.source === 'hoa_server');
            const dirRows = filtered.filter((v) => v.source !== 'hoa_server' && v.source !== 'sniffed');
            const liveRows = filtered.filter((v) => v.source === 'sniffed');
            if (filtered.length > 0) {
                if (srvRows.length) {
                    const hdr = el('div', 'sec-lbl');
                    hdr.append(el('span', '', 'HOA Server Streams'), el('span', '', `${srvRows.length}`));
                    listEl.append(hdr);
                    appendGroupedByFormat(listEl, srvRows);
                }
                if (dirRows.length) {
                    const hdr = el('div', 'sec-lbl');
                    hdr.append(el('span', '', 'Direct In-Browser'), el('span', '', `${dirRows.length}`));
                    listEl.append(hdr);
                    appendGroupedByFormat(listEl, dirRows);
                }
                if (liveRows.length) {
                    const hdr = el('div', 'sec-lbl');
                    hdr.append(el('span', '', 'Live Sniffed'), el('span', '', `${liveRows.length}`));
                    listEl.append(hdr);
                    appendGroupedByFormat(listEl, liveRows);
                }
            } else {
                listEl.append(el('div', 'empty', 'No matching streams for this filter. Try "All" or click "Resolve via HOA Server".'));
            }
        } else if (state.activeTab === 'audio') {
            listEl.append(el('div', 'sec-lbl', 'MP3 Audio Ladder (Server / Web WASM)'));
            for (const mp3 of MP3_BITRATES) {
                const rowKey = `mp3:${mp3.kbps}`;
                const estBytes = estimateAudioBytes(state.meta.durationSeconds, mp3.kbps);
                const row = el('div', 'item');
                const top = el('div', 'item-top');
                const left = el('div', 'item-left');
                left.append(el('div', 'item-label', mp3.label));
                const sub = el('div', 'item-sub');
                sub.append(el('span', 'tag ok', 'MP3'), el('span', 'tag', mp3.tag));
                if (estBytes) sub.append(el('span', 'tag', `~${fmtBytes(estBytes)}`));
                sub.append(el('span', 'tag srv', 'SERVER / WASM'));
                left.append(sub);
                const btn = el('button', 'dl-btn alt', 'Convert');
                btn.onclick = () => convertViaServer('mp3', String(mp3.kbps), btn, rowKey);
                top.append(left, btn);
                row.append(top, createProgressSlot(rowKey));
                listEl.append(row);
            }
            if (audios.length > 0) {
                listEl.append(el('div', 'sec-lbl', `Native Direct Audio (${audios.length})`));
                for (const a of audios) listEl.append(renderStreamRow(a));
            }
        } else if (state.activeTab === 'containers') {
            listEl.append(el('div', 'sec-lbl', 'Video Container Formats'));
            for (const c of VIDEO_CONTAINERS) {
                const rowKey = `fmt:${c.format}`;
                const directMatch = all.find((i) => String(i.format || '').toLowerCase() === c.format && i.kind === 'video');
                const row = el('div', 'item');
                const top = el('div', 'item-top');
                const left = el('div', 'item-left');
                left.append(el('div', 'item-label', `${c.format.toUpperCase()} Video Container`));
                const sub = el('div', 'item-sub');
                sub.append(el('span', `tag${directMatch ? ' ok' : ' srv'}`, directMatch ? 'DIRECT' : 'CONVERT'), el('span', 'tag', c.desc));
                left.append(sub);
                const btn = el('button', `dl-btn${directMatch ? '' : ' alt'}`, directMatch ? 'Download' : `Get ${c.format.toUpperCase()}`);
                btn.onclick = () => directMatch
                    ? downloadDirect(directMatch.url, directMatch.quality || 'best', c.format, btn, false, rowKey)
                    : convertViaServer(c.format, '', btn, rowKey);
                top.append(left, btn);
                row.append(top, createProgressSlot(rowKey));
                listEl.append(row);
            }
        } else if (state.activeTab === 'sniffed') {
            listEl.append(el('div', 'sec-lbl', `Live Network Sniffed (${state.sniffedItems.length})`));
            if (state.sniffedItems.length === 0) {
                listEl.append(el('div', 'empty', 'No live media requests sniffed yet. Play or seek the video to trigger detection.'));
            } else {
                appendGroupedByFormat(listEl, state.sniffedItems);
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
            const prevSig = state.sniffedItems.map((x) => x.dedupKey || x.url).join('|');
            const nextSig = res.items.map((x) => x.dedupKey || x.url).join('|');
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
                    const existing = new Set(res.items.map((x) => itemDedupKey(x)));
                    state.pageItems = [...res.items, ...state.pageItems.filter((x) => !existing.has(itemDedupKey(x)))];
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
        const res = await sendBg({ type: 'HOA_RESOLVE_VIA_SERVER', url: location.href, tabUrl: location.href, forwardCookie: state.forwardCookie });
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
                height: Number(q.height) || 0, hasAudio: !!q.has_audio, codec: q.codec || '',
                sizeFormatted: q.size_formatted || 'HOA Server', source: 'hoa_server',
            });
        }
        for (const a of (data.audio_formats || [])) {
            if (!a.download_url) continue;
            added.push({
                url: a.download_url, format: a.format || 'mp3', kind: 'audio',
                quality: a.bitrate || 'Audio',
                label: a.label || `${a.bitrate || 'Audio'} ${(a.format || 'mp3').toUpperCase()}`,
                height: 0, codec: a.codec || '', sizeFormatted: a.size_formatted || 'HOA Server', source: 'hoa_server',
            });
        }
        state.serverItems = added;
        if (data.metadata?.title) state.meta.title = data.metadata.title;
        if (data.metadata?.thumbnail) state.meta.thumbnail = data.metadata.thumbnail;
        if (data.metadata?.duration_seconds) state.meta.durationSeconds = Number(data.metadata.duration_seconds);
        renderFab();
        setNotice(added.length > 0 ? `Loaded ${added.length} stream(s) from HOA Server (${data.strategy || 'ok'}).` : 'Server returned no playable streams for this URL.', added.length > 0 ? 'ok' : 'err');
    }

    // Floating button click + 60fps 2D free drag
    fab.addEventListener('click', () => {
        if (fab._wasDragged) { fab._wasDragged = false; return; }
        state.isOpen = !state.isOpen;
        if (state.isOpen) triggerRescan();
        renderDrawer();
    });
    let fabDragging = false, fabStartX = 0, fabStartY = 0, fabInitLeft = 0, fabInitTop = 0, fabDx = 0, fabDy = 0;
    const onFabMove = (e) => {
        if (!fabDragging) return;
        fabDx = e.clientX - fabStartX; fabDy = e.clientY - fabStartY;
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
            const left = Math.max(8, Math.min(Math.max(8, window.innerWidth - fab.offsetWidth - 8), fabInitLeft + fabDx));
            const top = Math.max(8, Math.min(Math.max(8, window.innerHeight - fab.offsetHeight - 8), fabInitTop + fabDy));
            host.style.right = 'auto'; host.style.bottom = 'auto';
            host.style.left = `${left}px`; host.style.top = `${top}px`;
            try { ext.storage?.local?.set({ hoa_fab_pos: { left, top } }); } catch {}
        }
    };
    fab.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        e.preventDefault();
        const rect = host.getBoundingClientRect();
        fabDragging = true; fab._wasDragged = false;
        fabStartX = e.clientX; fabStartY = e.clientY; fabInitLeft = rect.left; fabInitTop = rect.top; fabDx = 0; fabDy = 0;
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
            sendResponse({ ok: true, platform: state.platform, meta: state.meta, pageItems: state.pageItems, sniffedItems: state.sniffedItems, serverItems: state.serverItems });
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
            downloadDirect(msg.item.url, msg.item.quality || 'hls', 'm3u8', null, true, itemDedupKey(msg.item));
            sendResponse({ ok: true });
            return false;
        }
        return false;
    });

    sendBg({ type: 'HOA_GET_SETTINGS' }).then((res) => {
        if (res.ok && res.settings) {
            state.settings = res.settings;
            if (res.settings.preferredFormat) state.formatFilter = res.settings.preferredFormat;
        }
        try {
            ext.storage?.local?.get(['hoa_drawer_pos', 'hoa_fab_pos'], (d) => {
                if (d?.hoa_drawer_pos && typeof d.hoa_drawer_pos.left === 'number') state.drawerPos = d.hoa_drawer_pos;
                if (d?.hoa_fab_pos && typeof d.hoa_fab_pos.left === 'number') {
                    host.style.right = 'auto'; host.style.bottom = 'auto';
                    host.style.left = `${Math.max(8, Math.min(Math.max(8, window.innerWidth - 180), d.hoa_fab_pos.left))}px`;
                    host.style.top = `${Math.max(8, Math.min(Math.max(8, window.innerHeight - 60), d.hoa_fab_pos.top))}px`;
                }
            });
        } catch {}
        ensureMounted();
        triggerRescan();
        sendBg({ type: 'HOA_CHECK_UPDATE', force: false }).then((uRes) => {
            if (uRes.ok && uRes.update) { state.updateInfo = uRes.update; if (state.isOpen) renderDrawer(); }
        });
    });

    setInterval(() => { if (state.isOpen) refreshSniffed(); }, 2500);
})();
