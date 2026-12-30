{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    function createMetaChip(label, kind = '') {
        const span = document.createElement('span');
        span.className = 'dl-chip' + (kind ? ` ${kind}` : '');
        span.textContent = label;
        return span;
    }

    function appendMetaChips(container, chips) {
        container.innerHTML = '';
        const valid = chips.filter((c) => c && c.label);
        if (!valid.length) return;
        for (const c of valid) {
            container.appendChild(createMetaChip(c.label, c.kind || ''));
        }
    }

    function normalizeFolderPath(rawPath) {
        const cleaned = String(rawPath || '/').replace(/\\/g, '/').trim();
        if (!cleaned || cleaned === '/') return '/';
        const collapsed = '/' + cleaned.replace(/^\/+/, '').replace(/\/+/g, '/');
        return collapsed !== '/' ? collapsed.replace(/\/+$/, '') : '/';
    }

    function resolveChildFolderPath(file) {
        const raw = String(file?.path || '').replace(/\\/g, '/').trim();
        if (raw && raw !== '/') {
            return normalizeFolderPath(raw);
        }
        const name = String(file?.filename || '').trim();
        if (!name) return '/';
        return normalizeFolderPath(`${currentDir}/${name}`);
    }

    function parentDirPath(dir) {
        const norm = normalizeFolderPath(dir);
        if (norm === '/') return '/';
        const parts = norm.split('/').filter(Boolean);
        parts.pop();
        return parts.length ? '/' + parts.join('/') : '/';
    }

    function formatShortTime(item, fallbackMeta = {}) {
        if (item?.duration_formatted) return { label: `⏱ ${item.duration_formatted}`, kind: 'time' };
        if (item?.modified_formatted) return { label: `🕒 ${item.modified_formatted}`, kind: 'time' };
        if (item?.published_at) return { label: `🕒 ${String(item.published_at).slice(0, 16)}`, kind: 'time' };
        if (fallbackMeta?.duration_formatted) return { label: `⏱ ${fallbackMeta.duration_formatted}`, kind: 'time' };
        if (fallbackMeta?.published_at) return { label: `🕒 ${String(fallbackMeta.published_at).slice(0, 16)}`, kind: 'time' };
        return null;
    }

    function isHlsQuality(item) {
        if (!item) return false;
        if (item.is_hls) return true;
        const st = String(item.source_type || '').toLowerCase();
        if (['terabox_hls', 'xhamster_hls', 'xnxx_hls', 'hls_playlist'].includes(st)) return true;
        if (String(item.format || '').toLowerCase() === 'm3u8') return true;
        const u = String(item.hls_url || item.stream_url || item.url || '');
        return /\.m3u8(?:$|\?|#)/i.test(u);
    }

    function renderQualityList(data) {
        qualityList.innerHTML = '';
        const hlsCollapseBox = document.getElementById('hlsCollapseBox');
        const hlsListEl = document.getElementById('hlsList');
        const hlsCountBadge = document.getElementById('hlsCountBadge');
        if (hlsListEl) hlsListEl.innerHTML = '';

        const meta = data.metadata || {};
        const ladder = ['original', '8k', '4k', '2k', '1080p', '720p', '480p', '360p', '240p'];
        const extracted = data.video_qualities || [];
        const byTag = new Map();
        const hlsItems = [];

        // Prefer direct MP4/non-HLS over HLS for every quality tier; collect all HLS/M3U8 items separately
        for (const item of extracted) {
            const tag = String(item.quality || '').toLowerCase();
            const itemIsHls = isHlsQuality(item);
            if (itemIsHls) {
                hlsItems.push(item);
            }
            const existing = byTag.get(tag);
            if (!existing) {
                byTag.set(tag, item);
            } else if (isHlsQuality(existing) && !itemIsHls) {
                byTag.set(tag, item);
            }
        }

        const hasOnlyFolders = data.platform === 'terabox'
            && extracted.length === 0
            && (data.files || []).some((f) => f.is_dir);
        if (hasOnlyFolders) {
            const notice = document.createElement('div');
            notice.className = 'dl-inline-state';
            notice.textContent = 'This share root contains folders. Open any folder in Files & Folders (Col 3) to load its videos & qualities.';
            qualityList.appendChild(notice);
        } else if (data.platform === 'terabox' && data.hls_unavailable_reason && hlsItems.length === 0) {
            const notice = document.createElement('div');
            notice.className = 'dl-inline-state';
            notice.textContent = data.hls_unavailable_reason;
            qualityList.appendChild(notice);
        }

        // Top section: clean MP4 quality ladder (Original - 8K)
        for (const tag of ladder) {
            const match = byTag.get(tag);
            const row = document.createElement('div');
            row.className = 'dl-list-row' + (match ? '' : ' unavailable');
            const title = tag === 'original' ? 'Original' : tag.toUpperCase();

            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${title}</div>
                    <div class="dl-meta-chips"></div>
                </div>
                <div class="dl-row-actions"></div>
            `;

            const chipsWrap = row.querySelector('.dl-meta-chips');
            if (match) {
                const matchIsHls = isHlsQuality(match);
                const chips = [];
                // Always display MP4 in the main quality ladder (server FFmpeg / WASM muxes HLS -> playable MP4)
                const rawFmt = String(match.format || 'mp4').toLowerCase();
                const displayFmt = matchIsHls ? 'MP4' : (rawFmt === 'm3u8' ? 'MP4' : rawFmt.toUpperCase());
                chips.push({ label: displayFmt, kind: 'fmt' });
                if (match.size_formatted && !/kbps/i.test(String(match.size_formatted))) {
                    chips.push({ label: `📦 ${match.size_formatted}`, kind: 'size' });
                } else {
                    const dur = Number(match.duration_seconds || meta.duration_seconds || 0);
                    const bps = Number(match.bandwidth || 0) || (Number(match.bitrate_kbps || 0) * 1000) || (parseInt(String(match.size_formatted || ''), 10) * 1000 || 0);
                    if (dur > 0 && bps > 0) {
                        const estMb = (bps / 8 * dur) / (1024 * 1024);
                        chips.push({ label: `📦 ~${estMb >= 1024 ? (estMb / 1024).toFixed(2) + ' GB' : estMb.toFixed(1) + ' MB'}`, kind: 'size' });
                    }
                }
                const timeChip = formatShortTime(match, meta);
                if (timeChip) chips.push(timeChip);
                if (match.width && match.height) {
                    chips.push({ label: `${match.width}×${match.height}` });
                }
                if (match.fps) {
                    chips.push({ label: `${match.fps}fps` });
                }
                if (match.codec) {
                    chips.push({ label: String(match.codec).toUpperCase() });
                }
                const kbpsChip = match.bitrate_kbps || (/kbps/i.test(String(match.size_formatted || '')) ? parseInt(String(match.size_formatted), 10) : 0);
                if (kbpsChip > 0) {
                    chips.push({ label: `${kbpsChip} kbps` });
                }
                if (match.muxed_audio) {
                    chips.push({ label: match.mux_mode === 'browser_wasm' ? 'WASM Mux' : 'HD+Audio', kind: 'size' });
                } else if (match.has_audio === false) {
                    chips.push({ label: 'Video Only' });
                } else if (matchIsHls) {
                    chips.push({ label: 'HLS→MP4' });
                }
                appendMetaChips(chipsWrap, chips);
            } else {
                appendMetaChips(chipsWrap, [{ label: 'Not exposed by source' }]);
            }

            const actions = row.querySelector('.dl-row-actions');
            if (match) {
                const dlUrl = appendCustomParams(match.download_url);
                const stUrl = appendCustomParams(match.stream_url);
                const hlsCopyUrl = match.hls_url ? appendCustomParams(match.hls_url) : stUrl;
                const baseTitle = data.metadata?.title || title;
                const isTbHls = match.source_type === 'terabox_hls';
                const isStreamMuxHls = match.source_type === 'xhamster_hls' || match.source_type === 'xnxx_hls' || (isHlsQuality(match) && !isTbHls);
                const isWasmRemux = isStreamMuxHls && !data.ffmpeg_status?.server_ready && Boolean(data.ffmpeg_status?.browser_wasm_ready);
                const itemFormat = (isTbHls || isStreamMuxHls) ? 'mp4' : (match.format || 'mp4');

                const playTarget = (isTbHls || isStreamMuxHls)
                    ? (isStreamMuxHls && data.ffmpeg_status?.server_ready
                        ? dlUrl.replace('/api/xhamster/download', '/api/xhamster/stream').replace('/api/xnxx/download', '/api/xnxx/stream')
                        : hlsCopyUrl)
                    : stUrl;
                if (playTarget && playTarget !== '#') {
                    const playBtn = document.createElement('button');
                    playBtn.type = 'button';
                    playBtn.className = 'btn btn-sm';
                    playBtn.textContent = 'Play';
                    playBtn.onclick = () => playStream(baseTitle, playTarget, dlUrl, data.metadata?.thumbnail, title, itemFormat, match.size_bytes || 0, match.size_formatted || '');
                    actions.appendChild(playBtn);
                }

                if (isWasmRemux || (match.mux_mode === 'browser_wasm' && match.mux_audio_url)) {
                    const isDualMux = match.mux_mode === 'browser_wasm' && Boolean(match.mux_audio_url);
                    const dlBtn = document.createElement('button');
                    dlBtn.type = 'button';
                    dlBtn.className = 'btn btn-success btn-sm btn-dl';
                    dlBtn.dataset.defaultLabel = isDualMux ? 'Mux MP4' : 'Download MP4';
                    dlBtn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">${dlBtn.dataset.defaultLabel}</span>`;
                    dlBtn.onclick = () => startManagedTranscodeDownload({
                        sourceUrl: dlUrl,
                        muxAudioUrl: isDualMux ? appendCustomParams(match.mux_audio_url) : null,
                        muxAudioExt: isDualMux ? (match.mux_audio_format || 'm4a') : null,
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(`${baseTitle}_${title}`, 'mp4'),
                        quality: title,
                        format: 'mp4',
                        sizeBytes: match.size_bytes || 0,
                        sizeFormatted: match.size_formatted || '',
                        button: dlBtn,
                    });
                    actions.appendChild(dlBtn);
                } else {
                    const dlBtn = createDownloadButton({
                        url: dlUrl,
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(`${baseTitle}_${title}`, itemFormat),
                        quality: title,
                        format: itemFormat,
                        sizeBytes: match.size_bytes || 0,
                        sizeFormatted: match.size_formatted || '',
                        label: 'Download',
                    });
                    actions.appendChild(dlBtn);
                }
            } else {
                const badge = document.createElement('span');
                badge.className = 'pill off';
                badge.textContent = 'N/A';
                actions.appendChild(badge);
            }
            qualityList.appendChild(row);
        }

        // Bottom section (collapsed by default): raw/adaptive HLS M3U8 playlists
        if (hlsCollapseBox && hlsListEl && hlsCountBadge) {
            hlsCollapseBox.open = false;
            hlsCountBadge.textContent = String(hlsItems.length);
            hlsCollapseBox.hidden = hlsItems.length === 0;
            const baseTitle = data.metadata?.title || 'video';
            for (const h of hlsItems) {
                const qLabel = String(h.quality || 'HLS').toUpperCase();
                const row = document.createElement('div');
                row.className = 'dl-list-row';
                row.innerHTML = `
                    <div class="dl-row-info">
                        <div class="dl-row-title">${qLabel}</div>
                        <div class="dl-meta-chips"></div>
                    </div>
                    <div class="dl-row-actions"></div>
                `;
                const hChips = [{ label: 'M3U8', kind: 'fmt' }];
                if (h.size_formatted && !/kbps/i.test(String(h.size_formatted))) {
                    hChips.push({ label: `📦 ${h.size_formatted}`, kind: 'size' });
                }
                const hKbps = h.bitrate_kbps || (/kbps/i.test(String(h.size_formatted || '')) ? parseInt(String(h.size_formatted), 10) : 0);
                if (hKbps > 0) hChips.push({ label: `${hKbps} kbps` });
                if (h.width && h.height) hChips.push({ label: `${h.width}×${h.height}` });
                appendMetaChips(row.querySelector('.dl-meta-chips'), hChips);

                const hAct = row.querySelector('.dl-row-actions');
                const hPlayUrl = appendCustomParams(h.hls_url || h.stream_url);
                const hDlUrl = appendCustomParams(h.download_url);
                if (hPlayUrl && hPlayUrl !== '#') {
                    const pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'btn btn-sm';
                    pBtn.textContent = 'Play';
                    pBtn.onclick = () => playStream(baseTitle, hPlayUrl, hDlUrl, data.metadata?.thumbnail, qLabel, 'm3u8', h.size_bytes || 0, h.size_formatted || '');
                    hAct.appendChild(pBtn);

                    const cBtn = document.createElement('button');
                    cBtn.type = 'button';
                    cBtn.className = 'btn btn-secondary btn-sm';
                    cBtn.textContent = 'Copy';
                    cBtn.onclick = async () => {
                        try {
                            await navigator.clipboard.writeText(hPlayUrl);
                            cBtn.textContent = 'Copied';
                            setTimeout(() => { cBtn.textContent = 'Copy'; }, 1200);
                        } catch {}
                    };
                    hAct.appendChild(cBtn);
                }
                if (hDlUrl && hDlUrl !== '#') {
                    const dBtn = createDownloadButton({
                        url: hDlUrl,
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(`${baseTitle}_${qLabel}`, 'mp4'),
                        quality: qLabel,
                        format: 'mp4',
                        sizeBytes: h.size_bytes || 0,
                        sizeFormatted: h.size_formatted || '',
                        label: 'MP4',
                    });
                    hAct.appendChild(dBtn);
                }
                hlsListEl.appendChild(row);
            }
        }
    }

    function renderContainerList(data) {
        containerList.innerHTML = '';
        const formatsCollapseBox = document.getElementById('formatsCollapseBox');
        const containerCountBadge = document.getElementById('containerCountBadge');
        const meta = data.metadata || {};
        const list = data.video_containers || [];
        if (formatsCollapseBox) formatsCollapseBox.open = false;
        if (containerCountBadge) containerCountBadge.textContent = String(list.length);
        const firstDownload = data.video_qualities?.[0]?.download_url;
        const firstQ = data.video_qualities?.[0] || {};
        const baseTitle = data.metadata?.title || 'video';
        for (const c of list) {
            const row = document.createElement('div');
            const isServer = !c.native && c.available && c.transcode_mode === 'server' && c.download_url;
            const isWasm = !c.native && c.available && c.transcode_mode === 'browser_wasm' && (c.source_download_url || firstDownload);
            const canUse = Boolean((c.native && firstDownload) || isServer || isWasm);
            row.className = 'dl-list-row' + (canUse ? '' : ' unavailable');
            const badge = c.native
                ? '<span class="pill ok">Native</span>'
                : (isServer ? '<span class="pill warn">Server FFmpeg</span>' : (isWasm ? '<span class="pill warn">Browser WASM</span>' : '<span class="pill off">Needs FFmpeg</span>'));
            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${c.format.toUpperCase()}</div>
                    <div class="dl-meta-chips"></div>
                </div>
                <div class="dl-row-actions">${badge}</div>
            `;
            const chips = [];
            const sizeLabel = c.size_formatted || firstQ.size_formatted || meta.size_formatted || '';
            if (sizeLabel) chips.push({ label: `📦 ${sizeLabel}`, kind: 'size' });
            const timeChip = formatShortTime(c, meta);
            if (timeChip) chips.push(timeChip);
            if (c.native) chips.push({ label: 'Direct', kind: 'fmt' });
            appendMetaChips(row.querySelector('.dl-meta-chips'), chips);
            const actions = row.querySelector('.dl-row-actions');
            if (c.native && firstDownload) {
                if (isHlsQuality(firstQ) && firstQ.source_type !== 'terabox_hls' && !data.ffmpeg_status?.server_ready && data.ffmpeg_status?.browser_wasm_ready) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-success btn-sm btn-dl';
                    btn.dataset.defaultLabel = 'Download MP4';
                    btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Download MP4</span>`;
                    btn.onclick = () => startManagedTranscodeDownload({
                        sourceUrl: appendCustomParams(firstDownload),
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(baseTitle, c.format || 'mp4'),
                        quality: firstQ.quality || '720p',
                        format: c.format || 'mp4',
                        sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                        sizeFormatted: firstQ.size_formatted || data.metadata?.size_formatted || '',
                        button: btn,
                    });
                    actions.appendChild(btn);
                } else {
                    const a = createDownloadButton({
                        url: appendCustomParams(firstDownload),
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(baseTitle, c.format || 'mp4'),
                        quality: firstQ.quality || 'original',
                        format: c.format || 'mp4',
                        sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                        sizeFormatted: firstQ.size_formatted || data.metadata?.size_formatted || '',
                        label: 'Download',
                    });
                    a.dataset.hoaFmt = String(c.format || 'mp4').toLowerCase();
                    actions.appendChild(a);
                }
            } else if (isServer) {
                const a = createDownloadButton({
                    url: appendCustomParams(c.download_url),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(baseTitle, c.format || 'mkv'),
                    quality: 'original',
                    format: c.format || 'mkv',
                    sizeBytes: 0,
                    sizeFormatted: 'Server FFmpeg',
                    label: 'Convert',
                });
                a.dataset.hoaFmt = String(c.format || 'mkv').toLowerCase();
                actions.appendChild(a);
            } else if (isWasm) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-success btn-sm btn-dl';
                btn.dataset.defaultLabel = 'Convert';
                btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Convert</span>`;
                btn.onclick = () => startManagedTranscodeDownload({
                    sourceUrl: appendCustomParams(c.source_download_url || firstDownload),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(baseTitle, c.format || 'mkv'),
                    quality: 'original',
                    format: c.format || 'mkv',
                    sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                    sizeFormatted: firstQ.size_formatted || '',
                    button: btn,
                });
                btn.dataset.hoaFmt = String(c.format || 'mkv').toLowerCase();
                actions.appendChild(btn);
            }
            containerList.appendChild(row);
        }
    }

    function renderAudioList(data) {
        audioList.innerHTML = '';
        const meta = data.metadata || {};
        const list = data.audio_formats || [];
        const firstDownload = data.video_qualities?.[0]?.download_url;
        const firstQ = data.video_qualities?.[0] || {};
        const baseTitle = data.metadata?.title || 'audio';
        for (const a of list) {
            const isDirect = Boolean(a.download_url && (!a.requires_ffmpeg || a.transcode_mode === 'server'));
            const isWasm = Boolean(a.requires_ffmpeg && a.available && a.transcode_mode === 'browser_wasm' && (a.source_download_url || firstDownload));
            const avail = isDirect || isWasm;
            const row = document.createElement('div');
            row.className = 'dl-list-row' + (avail ? '' : ' unavailable');
            const badge = a.native
                ? '<span class="pill ok">Native</span>'
                : (a.transcode_mode === 'server' && avail ? '<span class="pill warn">Server FFmpeg</span>' : (isWasm ? '<span class="pill warn">Browser WASM</span>' : '<span class="pill off">Needs FFmpeg</span>'));
            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${a.label}</div>
                    <div class="dl-meta-chips"></div>
                </div>
                <div class="dl-row-actions">${badge}</div>
            `;
            const chips = [];
            chips.push({ label: (a.format || 'audio').toUpperCase(), kind: 'fmt' });
            if (a.size_formatted) {
                chips.push({ label: `📦 ${a.size_formatted}`, kind: 'size' });
            }
            const timeChip = formatShortTime(a, meta);
            if (timeChip) chips.push(timeChip);
            if (a.bitrate_kbps) {
                chips.push({ label: `${a.bitrate_kbps} kbps` });
            } else if (a.bitrate && a.bitrate !== 'original') {
                chips.push({ label: String(a.bitrate) });
            }
            if (a.codec) {
                chips.push({ label: String(a.codec).toUpperCase() });
            }
            appendMetaChips(row.querySelector('.dl-meta-chips'), chips);
            const actions = row.querySelector('.dl-row-actions');
            if (isDirect) {
                const link = createDownloadButton({
                    url: appendCustomParams(a.download_url),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(`${baseTitle}_${a.bitrate || 'audio'}`, a.format || 'm4a'),
                    quality: a.bitrate || 'audio',
                    format: a.format || 'm4a',
                    sizeBytes: a.size_bytes || 0,
                    sizeFormatted: a.size_formatted || '',
                    label: a.requires_ffmpeg ? 'Convert' : 'Download',
                });
                link.dataset.hoaFmt = String(a.format || 'm4a').toLowerCase();
                link.dataset.hoaBitrate = String(a.bitrate || '').replace(/\D+/g, '');
                actions.appendChild(link);
            } else if (isWasm) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-success btn-sm btn-dl';
                btn.dataset.defaultLabel = 'Convert';
                btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Convert</span>`;
                btn.onclick = () => startManagedTranscodeDownload({
                    sourceUrl: appendCustomParams(a.source_download_url || firstDownload),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(`${baseTitle}_${a.bitrate || 'audio'}`, a.format || 'mp3'),
                    quality: a.bitrate || '192kbps',
                    format: a.format || 'mp3',
                    sizeBytes: firstQ.size_bytes || 0,
                    sizeFormatted: firstQ.size_formatted || '',
                    button: btn,
                });
                btn.dataset.hoaFmt = String(a.format || 'mp3').toLowerCase();
                btn.dataset.hoaBitrate = String(a.bitrate || '').replace(/\D+/g, '');
                actions.appendChild(btn);
            }
            audioList.appendChild(row);
        }
    }

    async function openFolder(targetDir) {
        const normalizedDir = normalizeFolderPath(targetDir);
        const shareUrl = currentShareUrl || (urlInput ? urlInput.value.trim() : '');
        if (!shareUrl) return;

        renderBreadcrumbs(normalizedDir, currentData?.files || []);
        fileList.innerHTML = `
            <div class="dl-inline-state">
                <div class="dl-spinner"></div>
                <div>Opening folder <strong>${normalizedDir}</strong>...</div>
            </div>
        `;

        try {
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
            if (webUiToken) headers['X-HOA-Web-Token'] = webUiToken;
            const apiKey = apiKeyInput ? apiKeyInput.value.trim() : '';
            if (apiKey) {
                headers['X-API-Key'] = apiKey;
                localStorage.setItem('terabox_api_key', apiKey);
            }

            const payload = {
                url: shareUrl,
                platform: 'terabox',
                dir: normalizedDir,
                pwd: pwdInput.value.trim() || null,
            };
            if (cookieInput && cookieInput.value.trim()) {
                payload.cookie = cookieInput.value.trim();
            }
            if (requireHumanVerify) {
                if (humanPass) {
                    payload.human_pass = humanPass;
                } else if (humanToken && humanAnswerInput && humanAnswerInput.value.trim()) {
                    payload.human_token = humanToken;
                    payload.human_answer = humanAnswerInput.value.trim();
                }
            }

            const res = await fetch('/api/media/resolve', {
                method: 'POST',
                headers,
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                throw new Error(json.error || `Failed to open folder (${res.status})`);
            }

            const data = json.data;
            currentData = data;
            currentDir = normalizeFolderPath(data.dir || normalizedDir);
            renderMetadata(data);
            renderQualityList(data);
            renderContainerList(data);
            renderAudioList(data);
            renderBreadcrumbs(currentDir, data.files || []);
            renderFiles(data.files || [], true);

            if (json.history) {
                historyState = json.history;
                renderHistorySections(historyState);
            }
        } catch (err) {
            const backDir = parentDirPath(normalizedDir);
            fileList.innerHTML = '';
            const state = document.createElement('div');
            state.className = 'dl-inline-state';
            const msg = document.createElement('div');
            msg.textContent = err?.message || 'Unable to open this folder.';
            state.appendChild(msg);
            const btnRow = document.createElement('div');
            btnRow.style.display = 'flex';
            btnRow.style.gap = '8px';
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'btn btn-sm';
            retryBtn.textContent = 'Retry';
            retryBtn.onclick = () => openFolder(normalizedDir);
            const backBtn = document.createElement('button');
            backBtn.type = 'button';
            backBtn.className = 'btn btn-secondary btn-sm';
            backBtn.textContent = '← Go Back';
            backBtn.onclick = () => openFolder(backDir);
            btnRow.appendChild(retryBtn);
            btnRow.appendChild(backBtn);
            state.appendChild(btnRow);
            fileList.appendChild(state);
        }
    }

    function renderBreadcrumbs(dir, files = []) {
        const normalizedDir = normalizeFolderPath(dir);
        breadcrumbs.innerHTML = '';

        const toolbar = document.createElement('div');
        toolbar.className = 'folder-toolbar';

        const trail = document.createElement('div');
        trail.style.display = 'flex';
        trail.style.flexWrap = 'wrap';
        trail.style.alignItems = 'center';
        trail.style.gap = '6px';

        if (normalizedDir !== '/' && (currentData?.platform === 'terabox' || selectedPlatform === 'terabox')) {
            const upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.className = 'btn btn-secondary btn-sm';
            upBtn.textContent = '↑ Up';
            upBtn.onclick = () => openFolder(parentDirPath(normalizedDir));
            trail.appendChild(upBtn);
        }

        const rootLink = document.createElement('span');
        rootLink.className = 'crumb';
        rootLink.textContent = 'Root';
        rootLink.onclick = () => {
            if (currentData?.platform === 'terabox') {
                openFolder('/');
            } else {
                resolveMedia(currentShareUrl, '/');
            }
        };
        trail.appendChild(rootLink);

        const parts = normalizedDir.split('/').filter(Boolean);
        let acc = '';
        for (const part of parts) {
            acc += '/' + part;
            const sep = document.createElement('span');
            sep.textContent = '/';
            trail.appendChild(sep);
            const targetPath = acc;
            const link = document.createElement('span');
            link.className = 'crumb';
            link.textContent = part;
            link.onclick = () => openFolder(targetPath);
            trail.appendChild(link);
        }

        const summary = document.createElement('span');
        summary.className = 'folder-summary';
        const folderCount = files.filter((f) => f.is_dir).length;
        const fileCount = files.filter((f) => !f.is_dir).length;
        const totalBytes = files.reduce((sum, f) => sum + (f.is_dir ? 0 : (Number(f.size_bytes || f.size) || 0)), 0);
        const sumParts = [];
        if (folderCount > 0) sumParts.push(`${folderCount} ${folderCount === 1 ? 'folder' : 'folders'}`);
        sumParts.push(`${fileCount} ${fileCount === 1 ? 'file' : 'files'}`);
        if (totalBytes > 0) sumParts.push(formatBytes(totalBytes));
        summary.textContent = sumParts.join(' • ');

        toolbar.appendChild(trail);
        toolbar.appendChild(summary);
        breadcrumbs.appendChild(toolbar);
    }

    function renderFiles(files, isTerabox) {
        fileList.innerHTML = '';
        if (!files.length) {
            fileList.innerHTML = '<div class="dl-inline-state">This folder is empty.</div>';
            return;
        }
        const meta = currentData?.metadata || {};
        const sorted = [...files].sort((a, b) => Number(Boolean(b.is_dir)) - Number(Boolean(a.is_dir)));
        const frag = document.createDocumentFragment();
        for (const file of sorted) {
            const row = document.createElement('div');
            const isFolder = Boolean(file.is_dir);
            row.className = 'dl-list-row' + (isFolder && isTerabox ? ' is-folder' : '');
            const icon = isFolder ? '📁' : (file.is_video ? '🎬' : (file.is_audio ? '🎵' : (file.is_image ? '🖼️' : '📄')));
            row.innerHTML = `
                <div class="activity-left">
                    ${file.thumb && !isFolder
                        ? `<img class="thumb-sm" src="${file.thumb}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">${icon}</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-meta-chips"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            const titleEl = row.querySelector('.dl-row-title');
            titleEl.textContent = file.filename || 'Unnamed';
            titleEl.title = file.filename || '';

            const chips = [];
            if (isFolder) {
                chips.push({ label: 'Folder', kind: 'folder' });
                if (file.modified_formatted) chips.push({ label: `🕒 ${file.modified_formatted}`, kind: 'time' });
            } else {
                const ext = (file.extension || String(file.filename || '').split('.').pop() || '').toUpperCase();
                if (ext && ext.length <= 6 && ext !== String(file.filename || '').toUpperCase()) {
                    chips.push({ label: ext, kind: 'fmt' });
                } else if (file.mime_type) {
                    chips.push({ label: file.mime_type.split('/').pop().toUpperCase(), kind: 'fmt' });
                }
                if (file.size_formatted && file.size_formatted !== 'Folder') {
                    chips.push({ label: `📦 ${file.size_formatted}`, kind: 'size' });
                }
                const timeChip = formatShortTime(file, meta);
                if (timeChip) chips.push(timeChip);
                if (file.quality) chips.push({ label: String(file.quality).toUpperCase() });
                if (file.width && file.height) chips.push({ label: `${file.width}×${file.height}` });
                if (file.fps) chips.push({ label: `${file.fps}fps` });
            }
            appendMetaChips(row.querySelector('.dl-meta-chips'), chips);

            const actions = row.querySelector('.dl-row-actions');
            if (isFolder && isTerabox) {
                const targetPath = resolveChildFolderPath(file);
                const triggerOpen = (e) => {
                    if (e) e.stopPropagation();
                    openFolder(targetPath);
                };
                row.tabIndex = 0;
                row.setAttribute('role', 'button');
                row.setAttribute('aria-label', `Open folder ${file.filename || targetPath}`);
                row.onclick = () => triggerOpen();
                row.onkeydown = (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        triggerOpen();
                    }
                };

                const openBtn = document.createElement('button');
                openBtn.type = 'button';
                openBtn.className = 'btn btn-secondary btn-sm';
                openBtn.textContent = 'Open →';
                openBtn.onclick = triggerOpen;
                actions.appendChild(openBtn);
            } else if (file.download_url || file.stream_url) {
                const streamUrl = appendCustomParams(file.stream_url);
                const downloadUrl = appendCustomParams(file.download_url);
                if (file.is_video && streamUrl !== '#') {
                    const playBtn = document.createElement('button');
                    playBtn.type = 'button';
                    playBtn.className = 'btn btn-sm';
                    playBtn.textContent = 'Play';
                    playBtn.onclick = () => playStream(file.filename, streamUrl, downloadUrl, file.thumb, file.quality || 'original', file.extension || 'mp4', file.size_bytes || file.size || 0, file.size_formatted || '');
                    actions.appendChild(playBtn);
                }
                const fileExt = file.extension || (file.filename || '').split('.').pop() || 'mp4';
                const dlLink = createDownloadButton({
                    url: downloadUrl,
                    title: file.filename,
                    filename: file.filename,
                    quality: file.quality || 'original',
                    format: fileExt,
                    sizeBytes: file.size_bytes || file.size || 0,
                    sizeFormatted: file.size_formatted || '',
                    label: 'Download',
                });
                actions.appendChild(dlLink);

                if (file.hls_url) {
                    const hlsBtn = document.createElement('button');
                    hlsBtn.type = 'button';
                    hlsBtn.className = 'btn btn-secondary btn-sm';
                    hlsBtn.textContent = 'HLS';
                    hlsBtn.onclick = async () => {
                        const hlsUrl = appendCustomParams(file.hls_url);
                        try {
                            await navigator.clipboard.writeText(hlsUrl);
                            hlsBtn.textContent = 'Copied!';
                            setTimeout(() => { hlsBtn.textContent = 'HLS'; }, 1500);
                        } catch {
                            showAlert('HLS URL: ' + hlsUrl, 'info');
                        }
                    };
                    actions.appendChild(hlsBtn);
                }
            }
            frag.appendChild(row);
        }
        fileList.appendChild(frag);
    }

    function openRecentVideo(item) {
        setPlatform(item.platform || 'auto');
        urlInput.value = item.source_url;
        currentShareUrl = item.source_url;
        resolveMedia(item.source_url, '/');
    }

    function renderActivityList(container, items, emptyText) {
        container.innerHTML = '';
        if (!items || !items.length) {
            container.innerHTML = `<div class="muted">${emptyText}</div>`;
            return;
        }

        const frag = document.createDocumentFragment();
        for (const item of items) {
            const row = document.createElement('div');
            row.className = 'activity-row';
            row.innerHTML = `
                <div class="activity-left">
                    ${item.thumbnail
                        ? `<img class="thumb-sm" src="${item.thumbnail}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">🎬</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-row-sub"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            row.querySelector('.dl-row-title').textContent = item.title || 'Untitled';
            const metaParts = [item.platform_label, item.quality, item.size_formatted, item.when].filter(Boolean);
            row.querySelector('.dl-row-sub').textContent = metaParts.join(' • ');

            const openBtn = document.createElement('button');
            openBtn.type = 'button';
            openBtn.className = 'btn btn-secondary btn-sm';
            openBtn.textContent = item.action_type === 'played' ? 'Play Again' : 'Open';
            openBtn.onclick = () => openRecentVideo(item);
            row.querySelector('.dl-row-actions').appendChild(openBtn);
            frag.appendChild(row);
        }
        container.appendChild(frag);
    }

    function renderPlatformDrawer(entry) {
        platformDrawerTitle.textContent = `${entry.platform_label} (${entry.video_count} ${entry.video_count === 1 ? 'video' : 'videos'})`;
        platformDrawerList.innerHTML = '';
        const frag = document.createDocumentFragment();
        for (const vid of (entry.recent_videos || [])) {
            const row = document.createElement('div');
            row.className = 'activity-row';
            row.innerHTML = `
                <div class="activity-left">
                    ${vid.thumbnail
                        ? `<img class="thumb-sm" src="${vid.thumbnail}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">🎬</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-row-sub"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            row.querySelector('.dl-row-title').textContent = vid.title || 'Untitled';
            row.querySelector('.dl-row-sub').textContent = [vid.quality, vid.size_formatted, vid.when].filter(Boolean).join(' • ');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm';
            btn.textContent = 'Load';
            btn.onclick = () => openRecentVideo(vid);
            row.querySelector('.dl-row-actions').appendChild(btn);
            frag.appendChild(row);
        }
        platformDrawerList.appendChild(frag);
        platformDrawer.classList.add('active');
    }

    function renderHistorySections(summary) {
        const platforms = summary?.platforms || [];
        platformCardsGrid.innerHTML = '';

        if (!platforms.length) {
            platformCardsGrid.innerHTML = '<div class="muted">No platforms used yet. Resolve a link above to populate platform counts.</div>';
        } else {
            const frag = document.createDocumentFragment();
            for (const entry of platforms) {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'plat-stat-card' + (activeDrawerPlatform === entry.platform ? ' active' : '');
                const label = `${entry.video_count} ${entry.video_count === 1 ? 'video' : 'videos'}`;
                card.innerHTML = `
                    <div class="plat-stat-top">
                        <span class="plat-stat-name">${entry.platform_label}</span>
                        <span class="pill ok">${label}</span>
                    </div>
                    <div class="plat-stat-count">Click to view videos</div>
                `;
                card.onclick = () => {
                    activeDrawerPlatform = entry.platform;
                    renderPlatformDrawer(entry);
                    renderHistorySections(historyState);
                };
                frag.appendChild(card);

                if (activeDrawerPlatform === entry.platform) {
                    renderPlatformDrawer(entry);
                }
            }
            platformCardsGrid.appendChild(frag);
        }

        renderActivityList(recentPlayedList, summary?.recent_played || [], 'No videos played yet.');
        renderActivityList(recentDownloadedList, summary?.recent_downloaded || [], 'No videos downloaded yet.');
    }

    renderHistorySections(historyState);

    const pageParams = new URLSearchParams(window.location.search);
    const prefillUrl = pageParams.get('url');
    let pendingAutoConvert = (pageParams.get('autoconvert') === '1' && pageParams.get('format'))
        ? {
            format: String(pageParams.get('format') || '').toLowerCase().replace(/[^a-z0-9]/g, ''),
            bitrate: String(pageParams.get('bitrate') || '').replace(/\D+/g, ''),
        }
        : null;

    function tryRunPendingAutoConvert() {
        if (!pendingAutoConvert) return;
        const { format, bitrate } = pendingAutoConvert;
        pendingAutoConvert = null;
        const selectors = [
            `#audioList [data-hoa-fmt="${format}"]${bitrate ? `[data-hoa-bitrate="${bitrate}"]` : ''}`,
            `#containerList [data-hoa-fmt="${format}"]`,
            `#audioList [data-hoa-fmt="${format}"]`,
        ];
        for (const sel of selectors) {
            const targetBtn = document.querySelector(sel);
            if (targetBtn && typeof targetBtn.click === 'function') {
                targetBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => targetBtn.click(), 250);
                return;
            }
        }
    }

    if (prefillUrl && urlInput) {
        urlInput.value = prefillUrl;
        currentShareUrl = prefillUrl;
        if (pendingAutoConvert && form && typeof form.requestSubmit === 'function') {
            setTimeout(() => form.requestSubmit(), 120);
        }
    }
