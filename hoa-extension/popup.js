(() => {
    const ext = globalThis.browser ?? globalThis.chrome;
    const noticeEl = document.getElementById('notice');
    const mediaListEl = document.getElementById('mediaList');
    const dlListEl = document.getElementById('dlList');
    const streamCountEl = document.getElementById('streamCount');
    const dlCountEl = document.getElementById('dlCount');
    const platformSubEl = document.getElementById('platformSub');
    const serverResolveBtn = document.getElementById('serverResolveBtn');
    const openWebBtn = document.getElementById('openWebBtn');
    const toggleDrawerBtn = document.getElementById('toggleDrawerBtn');
    const openOptionsBtn = document.getElementById('openOptionsBtn');

    let activeTab = null;
    let currentTitle = 'hoa-media';
    let serverUrl = 'https://downloader.helpofai.com';
    let items = [];

    function sendBg(payload) {
        return new Promise((resolve) => {
            try {
                const ret = ext.runtime.sendMessage(payload, (r) => resolve(r || { ok: false }));
                if (ret && typeof ret.then === 'function') ret.then((r) => resolve(r || { ok: false })).catch(() => resolve({ ok: false }));
            } catch {
                resolve({ ok: false });
            }
        });
    }

    function sendTab(tabId, payload) {
        return new Promise((resolve) => {
            try {
                const ret = ext.tabs.sendMessage(tabId, payload, (r) => resolve(r || null));
                if (ret && typeof ret.then === 'function') ret.then((r) => resolve(r || null)).catch(() => resolve(null));
            } catch {
                resolve(null);
            }
        });
    }

    function showNotice(msg, type = 'ok') {
        noticeEl.textContent = msg;
        noticeEl.className = `notice ${type}`;
    }

    function fmtBytes(bytes) {
        const n = Number(bytes) || 0;
        if (n <= 0) return '0 B';
        const u = ['B', 'KB', 'MB', 'GB'];
        const i = Math.min(Math.floor(Math.log(n) / Math.log(1024)), u.length - 1);
        return `${(n / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${u[i]}`;
    }

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function renderStreams() {
        streamCountEl.textContent = String(items.length);
        mediaListEl.textContent = '';
        if (items.length === 0) {
            mediaListEl.append(el('div', 'empty', 'No streams found on this tab yet. Play the video briefly so the live sniffer detects it, or click "Resolve via HOA Server".'));
            return;
        }
        for (const item of items) {
            const row = el('div', 'item');
            const left = el('div', 'item-left');
            left.append(el('div', 'item-title', item.label || item.quality || 'Stream'));
            const meta = el('div', 'item-meta');
            meta.append(el('span', `tag${item.kind === 'hls' ? ' hls' : (item.kind === 'audio' ? ' aud' : '')}`, (item.format || 'mp4').toUpperCase()));
            if (item.sizeFormatted) meta.append(el('span', 'tag', item.sizeFormatted));
            if (item.source === 'sniffed') meta.append(el('span', 'tag', 'LIVE'));
            left.append(meta);

            const actions = el('div', 'item-actions');
            const isHls = item.kind === 'hls' || item.format === 'm3u8' || /\.m3u8(?:$|\?|#)/i.test(item.url || '');
            const dlBtn = el('button', 'btn sm', isHls ? 'Save Video' : 'Save');
            dlBtn.onclick = async () => {
                if (isHls && activeTab?.id) {
                    const hRes = await sendTab(activeTab.id, { type: 'HOA_POPUP_DOWNLOAD_HLS', item });
                    if (hRes?.ok) {
                        showNotice('Merging HLS stream into playable video in tab drawer...', 'ok');
                        window.close();
                    } else {
                        showNotice('Open the tab drawer to merge HLS into a playable video (.ts/.mp4).', 'err');
                    }
                    return;
                }
                const res = await sendBg({
                    type: 'HOA_START_DOWNLOAD',
                    url: item.url,
                    filename: `${currentTitle.slice(0, 70)}_${item.quality || 'media'}`,
                    format: item.format || 'mp4',
                });
                if (res.ok) {
                    showNotice(`Download started: ${res.filename}`, 'ok');
                    loadDownloads();
                } else {
                    showNotice(res.error || 'Download failed.', 'err');
                }
            };
            actions.append(dlBtn);
            row.append(left, actions);
            mediaListEl.append(row);
        }
    }

    async function loadDownloads() {
        const res = await sendBg({ type: 'HOA_GET_DOWNLOADS', limit: 15 });
        const list = res.ok && Array.isArray(res.downloads) ? res.downloads : [];
        dlCountEl.textContent = String(list.length);
        dlListEl.textContent = '';

        if (list.length === 0) {
            dlListEl.append(el('div', 'empty', 'No browser downloads started by HOA yet.'));
            return;
        }
        for (const d of list) {
            const row = el('div', 'item');
            const left = el('div', 'item-left');
            const name = (d.filename || '').split(/[\\/]/).pop() || d.url || 'Download';
            left.append(el('div', 'item-title', name));
            const pct = d.totalBytes > 0 ? Math.min(100, Math.round((d.bytesReceived / d.totalBytes) * 100)) : 0;
            const meta = el('div', 'item-meta');
            meta.append(el('span', 'tag', d.state === 'in_progress' ? (d.paused ? 'PAUSED' : `${pct}%`) : String(d.state || '').toUpperCase()));
            meta.append(el('span', 'tag', d.totalBytes > 0 ? `${fmtBytes(d.bytesReceived)} / ${fmtBytes(d.totalBytes)}` : fmtBytes(d.bytesReceived)));
            left.append(meta);
            if (d.state === 'in_progress' && d.totalBytes > 0) {
                const prog = el('div', 'progress');
                const fill = el('div');
                fill.style.width = `${pct}%`;
                prog.append(fill);
                left.append(prog);
            }

            const actions = el('div', 'item-actions');
            if (d.state === 'in_progress') {
                const prBtn = el('button', 'icon-btn', d.paused ? 'Resume' : 'Pause');
                prBtn.onclick = async () => {
                    await sendBg({ type: d.paused ? 'HOA_RESUME_DOWNLOAD' : 'HOA_PAUSE_DOWNLOAD', downloadId: d.id });
                    loadDownloads();
                };
                const cBtn = el('button', 'icon-btn', '×');
                cBtn.onclick = async () => {
                    await sendBg({ type: 'HOA_CANCEL_DOWNLOAD', downloadId: d.id });
                    loadDownloads();
                };
                actions.append(prBtn, cBtn);
            } else if (d.state === 'complete') {
                const sBtn = el('button', 'icon-btn', 'Folder');
                sBtn.onclick = () => sendBg({ type: 'HOA_SHOW_DOWNLOAD', downloadId: d.id });
                actions.append(sBtn);
            }
            row.append(left, actions);
            dlListEl.append(row);
        }
    }

    document.querySelectorAll('.tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach((b) => b.classList.toggle('active', b === btn));
            const target = btn.dataset.tab;
            document.getElementById('streamsPanel').classList.toggle('hidden', target !== 'streams');
            document.getElementById('downloadsPanel').classList.toggle('hidden', target !== 'downloads');
            if (target === 'downloads') loadDownloads();
        });
    });

    openOptionsBtn.onclick = () => sendBg({ type: 'HOA_OPEN_OPTIONS' });
    openWebBtn.onclick = () => {
        const u = activeTab?.url ? `${serverUrl}/?url=${encodeURIComponent(activeTab.url)}` : serverUrl;
        sendBg({ type: 'HOA_OPEN_URL', url: u });
    };
    toggleDrawerBtn.onclick = async () => {
        if (activeTab?.id) {
            await sendTab(activeTab.id, { type: 'HOA_TOGGLE_DRAWER' });
            window.close();
        }
    };
    serverResolveBtn.onclick = async () => {
        if (!activeTab?.url || !/^https?:/i.test(activeTab.url)) {
            showNotice('Open a supported video webpage first.', 'err');
            return;
        }
        serverResolveBtn.disabled = true;
        serverResolveBtn.textContent = 'Resolving...';
        const res = await sendBg({ type: 'HOA_RESOLVE_VIA_SERVER', url: activeTab.url, tabUrl: activeTab.url });
        serverResolveBtn.disabled = false;
        serverResolveBtn.textContent = 'Resolve via HOA Server';
        if (!res.ok) {
            showNotice(res.error || 'Server resolve failed.', 'err');
            return;
        }
        const data = res.data || {};
        if (data.metadata?.title) currentTitle = data.metadata.title;
        const added = [];
        for (const q of (data.video_qualities || [])) {
            const u = q.download_url || q.stream_url || q.hls_url;
            if (!u) continue;
            added.push({
                url: u,
                format: q.format || 'mp4',
                kind: (q.format === 'm3u8' || q.source_type === 'terabox_hls' || (q.hls_url && !q.download_url)) ? 'hls' : 'video',
                quality: q.quality || 'Original',
                label: q.label || `${q.quality || 'Video'} ${(q.format || 'mp4').toUpperCase()}`,
                sizeFormatted: q.size_formatted || 'HOA Server',
                source: 'hoa_server',
            });
        }
        for (const a of (data.audio_formats || [])) {
            if (!a.download_url) continue;
            added.push({
                url: a.download_url,
                format: a.format || 'mp3',
                kind: 'audio',
                quality: a.bitrate || 'Audio',
                label: a.label || `${a.bitrate || 'Audio'} ${(a.format || 'mp3').toUpperCase()}`,
                sizeFormatted: a.size_formatted || 'HOA Server',
                source: 'hoa_server',
            });
        }
        const seen = new Set(items.map((x) => x.url));
        for (const n of added) {
            if (!seen.has(n.url)) items.push(n);
        }
        renderStreams();
        showNotice(`Loaded ${added.length} stream(s) from HOA Server.`, added.length > 0 ? 'ok' : 'err');
    };

    async function init() {
        const sRes = await sendBg({ type: 'HOA_GET_SETTINGS' });
        if (sRes.ok && sRes.settings?.serverUrl) serverUrl = sRes.settings.serverUrl;

        const tabs = await new Promise((resolve) => {
            const ret = ext.tabs.query({ active: true, currentWindow: true }, (t) => resolve(t || []));
            if (ret && typeof ret.then === 'function') ret.then((t) => resolve(t || [])).catch(() => resolve([]));
        });
        activeTab = tabs[0] || null;
        if (activeTab?.title) currentTitle = activeTab.title;

        const combined = [];
        const seen = new Set();
        const pushUnique = (arr) => {
            for (const x of (arr || [])) {
                if (x && x.url && !seen.has(x.url)) {
                    seen.add(x.url);
                    combined.push(x);
                }
            }
        };

        if (activeTab?.id) {
            const [pageRes, sniffRes] = await Promise.all([
                sendTab(activeTab.id, { type: 'HOA_POPUP_GET_STATE' }),
                sendBg({ type: 'HOA_GET_TAB_MEDIA', tabId: activeTab.id }),
            ]);
            if (pageRes?.meta?.title) currentTitle = pageRes.meta.title;
            if (pageRes?.platform) platformSubEl.textContent = `${pageRes.platform.toUpperCase()} • Active Tab`;
            pushUnique(pageRes?.pageItems);
            pushUnique(sniffRes?.items);
            pushUnique(pageRes?.serverItems);
        }

        items = combined;
        renderStreams();
        loadDownloads();
        setInterval(loadDownloads, 1500);
    }

    init();
})();
