{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    function appendClipRangeToTranscodeUrl(rawUrl) {
        if (!rawUrl || !rawUrl.includes('/api/media/transcode')) return { url: rawUrl, label: '' };
        const startVal = (document.getElementById('clipStartInput')?.value || '').trim();
        const endVal = (document.getElementById('clipEndInput')?.value || '').trim();
        if (!startVal && !endVal) return { url: rawUrl, label: '' };
        try {
            const parsed = new URL(rawUrl, window.location.origin);
            if (startVal) parsed.searchParams.set('start', startVal);
            if (endVal) parsed.searchParams.set('end', endVal);
            return { url: parsed.toString(), label: `Clip ${startVal || '0'}→${endVal || 'end'}` };
        } catch {
            return { url: rawUrl, label: '' };
        }
    }

    (function bindClipRangeBadge() {
        const s = document.getElementById('clipStartInput');
        const e = document.getElementById('clipEndInput');
        const c = document.getElementById('clipClearBtn');
        const setStart = document.getElementById('clipSetStartBtn');
        const setEnd = document.getElementById('clipSetEndBtn');
        const b = document.getElementById('clipRangeBadge');
        if (!s || !e || !b) return;
        const sync = () => {
            const sv = s.value.trim(); const ev = e.value.trim();
            if (!sv && !ev) { b.textContent = 'Full video'; b.className = 'pill off'; }
            else { b.textContent = `${sv || '0'} → ${ev || 'end'}`; b.className = 'pill ok'; }
        };
        const formatNow = () => {
            const vid = document.querySelector('#hoaPlayerContainer video');
            if (!vid || !Number.isFinite(vid.currentTime)) return null;
            const total = Math.max(0, Math.floor(vid.currentTime));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const sec = total % 60;
            const pad = (n) => String(n).padStart(2, '0');
            return h > 0 ? `${pad(h)}:${pad(m)}:${pad(sec)}` : `${pad(m)}:${pad(sec)}`;
        };
        s.addEventListener('input', sync); e.addEventListener('input', sync);
        if (setStart) setStart.addEventListener('click', () => { const t = formatNow(); if (t !== null) { s.value = t; sync(); } else showAlert('Open and play a video first to capture start time.', 'info'); });
        if (setEnd) setEnd.addEventListener('click', () => { const t = formatNow(); if (t !== null) { e.value = t; sync(); } else showAlert('Open and play a video first to capture end time.', 'info'); });
        if (c) c.addEventListener('click', () => { s.value = ''; e.value = ''; sync(); });
    })();

    async function startManagedDownload(opts) {
        const clipApplied = appendClipRangeToTranscodeUrl(opts?.url);
        const url = clipApplied.url;
        if (!url || url === '#') {
            showAlert('Download URL is not available for this item.', 'error');
            return;
        }

        const jobId = ++downloadJobSeq;
        const baseFilename = sanitizeDownloadFilename(opts.filename || opts.title || 'media', opts.format || 'mp4');
        const filename = clipApplied.label ? baseFilename.replace(/(\.[^.]+)$/, '_clip$1') : baseFilename;
        const qualityLabel = (opts.quality ? String(opts.quality).toUpperCase() : 'ORIGINAL') + (clipApplied.label ? ` • ${clipApplied.label}` : '');
        const formatLabel = opts.format ? String(opts.format).toUpperCase() : 'MP4';
        const knownTotalBytes = clipApplied.label ? 0 : (Number(opts.sizeBytes) > 0 ? Number(opts.sizeBytes) : 0);

        // Huge files (>500 MB, e.g. 10h+ videos): stream directly to disk via File System Access API
        // when supported (Chromium); otherwise hand straight to browser native <a download>.
        const useDiskStream = knownTotalBytes > 500 * 1024 * 1024 && Boolean(window.HoaDlmDisk?.isSupported?.());
        if (knownTotalBytes > 500 * 1024 * 1024 && !useDiskStream) {
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            a.rel = 'noopener';
            document.body.appendChild(a);
            a.click();
            a.remove();
            showAlert(`Large file (${formatBytes(knownTotalBytes)}) handed directly to browser download manager to avoid RAM limits.`, 'success');
            return;
        }

        const itemEl = document.createElement('div');
        itemEl.className = 'dlm-item';
        itemEl.innerHTML = `
            <div class="dlm-item-top">
                <div class="dlm-file-meta">
                    <div class="dlm-file-name"></div>
                    <div class="dlm-file-tags">
                        <span class="dlm-tag"></span>
                    </div>
                </div>
                <span class="dlm-status-pill downloading">Connecting...</span>
            </div>
            <div class="dlm-progress-track">
                <div class="dlm-progress-fill indeterminate"></div>
            </div>
            <div class="dlm-parts-bar" data-field="parts-bar" hidden></div>
            <div class="dlm-stats">
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Speed</span>
                    <span class="dlm-stat-val speed" data-field="speed">0 B/s</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Downloaded</span>
                    <span class="dlm-stat-val" data-field="size">0 B / ${knownTotalBytes ? formatBytes(knownTotalBytes) : (opts.sizeFormatted || 'Checking...')}</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Progress</span>
                    <span class="dlm-stat-val" data-field="pct">0%</span>
                </div>
            </div>
            <div class="dlm-item-foot">
                <span class="dlm-eta" data-field="eta">Connecting to stream...</span>
                <div class="dlm-item-actions"></div>
            </div>
        `;

        const nameEl = itemEl.querySelector('.dlm-file-name');
        const tagEl = itemEl.querySelector('.dlm-tag');
        const statusEl = itemEl.querySelector('.dlm-status-pill');
        const fillEl = itemEl.querySelector('.dlm-progress-fill');
        const partsBarEl = itemEl.querySelector('[data-field="parts-bar"]');
        const speedEl = itemEl.querySelector('[data-field="speed"]');
        const sizeEl = itemEl.querySelector('[data-field="size"]');
        const pctEl = itemEl.querySelector('[data-field="pct"]');
        const etaEl = itemEl.querySelector('[data-field="eta"]');
        const actionsEl = itemEl.querySelector('.dlm-item-actions');

        nameEl.textContent = filename;
        nameEl.title = filename;
        tagEl.textContent = `${qualityLabel} • ${formatLabel}`;

        const job = {
            id: jobId,
            el: itemEl,
            status: 'downloading',
            stage: 'downloading',
            progressPct: 0,
            speedBps: 0,
            receivedBytes: 0,
            blobUrl: null,
            abortController: null,
            canPause: true,
            pause: null,
            resume: null,
        };
        downloadJobs.set(jobId, job);
        downloadManagerList.prepend(itemEl);
        openDownloadManager(true);
        refreshDownloadManagerSummary();
        setDownloadButtonState(opts.button, 'downloading', 0);

        const startedAt = performance.now();
        let lastUiTick = startedAt;
        let lastSampleBytes = 0;
        let smoothedSpeed = 0;
        let receivedBytes = 0;
        let totalBytes = knownTotalBytes;
        let chunks = [];
        let contentType = 'application/octet-stream';
        let finalFilename = filename;
        let userPaused = false;
        let userCancelled = false;
        let supportsResume = true;
        let noticeUntil = 0;
        const diskState = {};

        function renderProgress(force = false) {
            const now = performance.now();
            const dtMs = now - lastUiTick;
            if (!force && dtMs < 160) return;

            const dtSec = Math.max(dtMs / 1000, 0.05);
            const deltaBytes = Math.max(0, receivedBytes - lastSampleBytes);
            const instantBps = deltaBytes / dtSec;
            smoothedSpeed = smoothedSpeed > 0
                ? (smoothedSpeed * 0.65 + instantBps * 0.35)
                : instantBps;

            lastUiTick = now;
            lastSampleBytes = receivedBytes;
            job.speedBps = smoothedSpeed;
            job.receivedBytes = receivedBytes;

            speedEl.textContent = formatSpeed(smoothedSpeed);
            const effectiveTotal = totalBytes > 0
                ? (receivedBytes > totalBytes ? receivedBytes : totalBytes)
                : 0;
            const totalText = effectiveTotal > 0
                ? ((receivedBytes > totalBytes ? '~' : '') + formatBytes(effectiveTotal))
                : (opts.sizeFormatted || 'Unknown');
            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${totalText}`;

            const showNotice = now < noticeUntil;
            if (totalBytes > 0) {
                const cappedPct = receivedBytes > totalBytes ? 99.0 : Math.min(99.5, (receivedBytes / totalBytes) * 100);
                job.progressPct = cappedPct;
                fillEl.classList.remove('indeterminate');
                fillEl.style.width = `${cappedPct.toFixed(1)}%`;
                pctEl.textContent = `${cappedPct.toFixed(1)}%`;
                const remainingBytes = Math.max(0, totalBytes - receivedBytes);
                if (!showNotice) {
                    etaEl.textContent = receivedBytes > totalBytes
                        ? 'Finalizing stream...'
                        : (smoothedSpeed > 0 ? formatEta(remainingBytes / smoothedSpeed) : 'Calculating ETA...');
                }
                setDownloadButtonState(opts.button, 'downloading', cappedPct);
            } else {
                fillEl.classList.add('indeterminate');
                pctEl.textContent = formatBytes(receivedBytes);
                if (!showNotice) {
                    etaEl.textContent = smoothedSpeed > 0 ? `Streaming at ${formatSpeed(smoothedSpeed)}` : 'Receiving stream...';
                }
            }
            refreshDownloadManagerSummary();
        }

        function renderActiveActions() {
            actionsEl.innerHTML = '';
            const pauseBtn = document.createElement('button');
            pauseBtn.type = 'button';
            pauseBtn.className = 'dlm-icon-btn';
            pauseBtn.textContent = supportsResume ? 'Pause' : 'Live';
            pauseBtn.disabled = !supportsResume;
            if (!supportsResume) {
                pauseBtn.style.opacity = '0.5';
                pauseBtn.style.cursor = 'not-allowed';
                pauseBtn.title = 'Live stream does not support byte-range Pause/Resume — click Cancel to stop.';
            }
            pauseBtn.onclick = () => { if (supportsResume) job.pause(); };

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'dlm-icon-btn';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.onclick = () => {
                userPaused = false;
                userCancelled = true;
                job.abortController?.abort();
            };
            actionsEl.appendChild(pauseBtn);
            actionsEl.appendChild(cancelBtn);
        }

        function renderPausedActions() {
            actionsEl.innerHTML = '';
            const resumeBtn = document.createElement('button');
            resumeBtn.type = 'button';
            resumeBtn.className = 'dlm-icon-btn';
            resumeBtn.style.borderColor = 'rgba(52, 211, 153, 0.5)';
            resumeBtn.style.color = '#6ee7b7';
            resumeBtn.textContent = 'Resume';
            resumeBtn.onclick = () => job.resume();

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'dlm-icon-btn';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.onclick = () => {
                userCancelled = true;
                chunks = [];
                receivedBytes = 0;
                job.receivedBytes = 0;
                job.status = 'cancelled';
                job.stage = 'cancelled';
                itemEl.classList.add('is-error');
                statusEl.className = 'dlm-status-pill cancelled';
                statusEl.textContent = 'Cancelled';
                etaEl.textContent = 'Stopped by user';
                actionsEl.innerHTML = '';
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(removeBtn);
                setDownloadButtonState(opts.button, 'idle', 0);
                refreshDownloadManagerSummary();
            };
            actionsEl.appendChild(resumeBtn);
            actionsEl.appendChild(cancelBtn);
        }

        async function runDownloadLoop() {
            userPaused = false;
            userCancelled = false;
            const controller = new AbortController();
            job.abortController = controller;
            job.status = 'downloading';
            job.stage = 'downloading';
            itemEl.classList.remove('is-error');
            statusEl.className = 'dlm-status-pill downloading';
            statusEl.textContent = receivedBytes > 0 ? 'Resuming...' : 'Connecting...';
            renderActiveActions();
            refreshDownloadManagerSummary();

            const resumeOffset = receivedBytes;
            const reqHeaders = {};
            if (resumeOffset > 0) {
                reqHeaders['Range'] = `bytes=${resumeOffset}-`;
            }

            try {
                // Direct-to-disk streaming for >500 MB (10h+ / 20GB+ videos) using ~16 MB RAM
                if (useDiskStream && window.HoaDlmDisk) {
                    const diskOutcome = await window.HoaDlmDisk.downloadToDisk({
                        url, filename, knownTotalBytes, signal: controller.signal,
                        tagEl, statusEl, etaEl, partsBarEl, sizeEl, pctEl, fillEl, speedEl,
                        formatBytes, formatSpeed, formatEta, state: diskState,
                        onSummary: (pct, bps, got) => {
                            job.progressPct = pct; job.speedBps = bps; job.receivedBytes = got;
                            receivedBytes = got; setDownloadButtonState(opts.button, 'downloading', pct); refreshDownloadManagerSummary();
                        },
                    });
                    if (diskOutcome === 'done') {
                        job.status = 'done'; job.progressPct = 100; job.speedBps = 0;
                        itemEl.classList.add('is-done'); statusEl.className = 'dlm-status-pill done'; statusEl.textContent = 'Saved to Disk';
                        setDownloadButtonState(opts.button, 'done', 100); refreshDownloadManagerSummary(); return;
                    }
                    if (diskOutcome === 'user_cancelled') {
                        userCancelled = true; throw new DOMException('Cancelled', 'AbortError');
                    }
                    const a = document.createElement('a'); a.href = url; a.download = filename; a.rel = 'noopener';
                    document.body.appendChild(a); a.click(); a.remove();
                    itemEl.remove(); downloadJobs.delete(jobId); refreshDownloadManagerSummary();
                    showAlert(`Large file (${formatBytes(knownTotalBytes)}) handed directly to browser download manager.`, 'success');
                    return;
                }
                // IDM-style multi-part parallel Range download (1x/2x/4x) with IndexedDB persistence
                if (resumeOffset === 0 && window.HoaDlmEngine) {
                    const mp = await window.HoaDlmEngine.tryParallelDownload({
                        url, filename, knownTotalBytes, signal: controller.signal, partsBarEl, tagEl, statusEl, opts,
                        onProgress: (got, tot, doneP, allP) => {
                            receivedBytes = got; totalBytes = tot;
                            etaEl.textContent = `Multi-part ${doneP}/${allP} parts saved`;
                            noticeUntil = performance.now() + 800;
                            renderProgress(false);
                        },
                    });
                    if (mp && mp.blob) {
                        const bUrl = URL.createObjectURL(mp.blob);
                        job.status = 'done'; job.progressPct = 100; job.speedBps = 0; job.blobUrl = bUrl;
                        itemEl.classList.add('is-done'); statusEl.className = 'dlm-status-pill done'; statusEl.textContent = 'Completed';
                        fillEl.classList.remove('indeterminate'); fillEl.style.width = '100%'; pctEl.textContent = '100%';
                        sizeEl.textContent = `${formatBytes(mp.totalBytes)} / ${formatBytes(mp.totalBytes)}`;
                        triggerBrowserBlobDownload(bUrl, finalFilename); setDownloadButtonState(opts.button, 'done', 100); refreshDownloadManagerSummary(); return;
                    }
                }
                const res = await fetch(url, { headers: reqHeaders, signal: controller.signal });
                if (userPaused) throw new DOMException('Paused', 'AbortError');
                const ct = (res.headers.get('content-type') || '').toLowerCase();
                const contentRange = res.headers.get('content-range') || '';
                const rangeMatch = contentRange.match(/^bytes\s+(\d+)-(\d+|\*)\/(\d+|\*)$/i);

                // If resuming right at EOF returns 416 with matching total length, treat download as complete
                if (res.status === 416 && resumeOffset > 0) {
                    const eofMatch = contentRange.match(/^bytes\s+\*\/(\d+)$/i);
                    const eofTotal = eofMatch ? Number(eofMatch[1]) : 0;
                    if (eofTotal > 0 && resumeOffset >= eofTotal) {
                        totalBytes = eofTotal;
                    } else {
                        throw new Error(`Range request rejected (HTTP 416${contentRange ? `: ${contentRange}` : ''})`);
                    }
                } else {
                    if (!res.ok || ct.includes('application/json')) {
                        let errMsg = `HTTP ${res.status}`;
                        try {
                            const errJson = await res.json();
                            errMsg = errJson.error || errJson.message || errMsg;
                        } catch {}
                        throw new Error(errMsg);
                    }

                    const acceptRanges = (res.headers.get('accept-ranges') || '').toLowerCase();
                    const hoaResumable = res.headers.get('x-hoa-resumable');
                    const streamMode = (res.headers.get('x-hoa-stream-mode') || '').toLowerCase();
                    if (acceptRanges === 'none' || hoaResumable === '0' || streamMode === 'live-transcode' || streamMode === 'live-hls-mux') {
                        supportsResume = false;
                        job.canPause = false;
                        etaEl.textContent = 'Live stream — Pause/Resume unavailable';
                        noticeUntil = performance.now() + 5000;
                        renderActiveActions();
                    }

                    // If server ignored Range (200) or returned a mismatched start offset, reset cleanly
                    if (resumeOffset > 0 && (res.status !== 206 || (rangeMatch && Number(rangeMatch[1]) !== resumeOffset))) {
                        chunks = [];
                        receivedBytes = 0;
                        job.receivedBytes = 0;
                        if (res.status === 200) {
                            supportsResume = false;
                            job.canPause = false;
                            renderActiveActions();
                        }
                        etaEl.textContent = 'Server restarted stream from 0% (no Range support)';
                        noticeUntil = performance.now() + 6000;
                    }

                    if (ct) contentType = ct;

                    if (rangeMatch && rangeMatch[3] !== '*' && Number(rangeMatch[3]) > 0) {
                        totalBytes = Number(rangeMatch[3]);
                    } else if (res.status === 200) {
                        const headerTotal = Number(res.headers.get('x-total-bytes') || res.headers.get('content-length') || 0);
                        if (Number.isFinite(headerTotal) && headerTotal > 0) {
                            totalBytes = headerTotal;
                        }
                    }

                    const serverFilename = extractFilenameFromDisposition(res.headers.get('content-disposition'));
                    if (serverFilename) {
                        finalFilename = sanitizeDownloadFilename(serverFilename, opts.format || 'mp4');
                        nameEl.textContent = finalFilename;
                        nameEl.title = finalFilename;
                    }

                    statusEl.textContent = 'Downloading';
                    lastUiTick = performance.now();
                    lastSampleBytes = receivedBytes;
                    smoothedSpeed = 0;

                    if (totalBytes > 0) {
                        fillEl.classList.remove('indeterminate');
                        renderProgress(true);
                    }

                    if (res.body && typeof res.body.getReader === 'function') {
                        const reader = res.body.getReader();
                        while (true) {
                            const { done, value } = await reader.read();
                            if (done) break;
                            if (value && value.byteLength > 0) {
                                if (window.HoaDlmEngine) await window.HoaDlmEngine.throttleChunk(value.byteLength, controller.signal);
                                chunks.push(value);
                                receivedBytes += value.byteLength;
                                renderProgress(false);
                            }
                        }
                    } else {
                        const buf = await res.arrayBuffer();
                        chunks.push(new Uint8Array(buf));
                        receivedBytes += buf.byteLength;
                        renderProgress(true);
                    }
                }

                if (receivedBytes <= 0) {
                    throw new Error('Upstream returned 0 bytes.');
                }

                if (totalBytes <= 0) {
                    totalBytes = receivedBytes;
                }

                const elapsedSec = Math.max((performance.now() - startedAt) / 1000, 0.1);
                const avgSpeed = receivedBytes / elapsedSec;
                const blob = new Blob(chunks, { type: contentType || 'application/octet-stream' });
                const blobUrl = URL.createObjectURL(blob);

                job.status = 'done';
                job.stage = 'done';
                job.progressPct = 100;
                job.speedBps = 0;
                job.blobUrl = blobUrl;
                chunks = [];

                itemEl.classList.add('is-done');
                statusEl.className = 'dlm-status-pill done';
                statusEl.textContent = 'Completed';
                fillEl.classList.remove('indeterminate');
                fillEl.style.width = '100%';
                speedEl.textContent = `${formatSpeed(avgSpeed)} avg`;
                sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(totalBytes)}`;
                pctEl.textContent = '100%';
                etaEl.textContent = `Saved in ${elapsedSec.toFixed(1)}s`;

                actionsEl.innerHTML = '';
                const saveAgainBtn = document.createElement('button');
                saveAgainBtn.type = 'button';
                saveAgainBtn.className = 'dlm-icon-btn';
                saveAgainBtn.textContent = 'Save File';
                saveAgainBtn.onclick = () => triggerBrowserBlobDownload(blobUrl, finalFilename);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.title = 'Remove';
                removeBtn.onclick = () => {
                    if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };

                actionsEl.appendChild(saveAgainBtn);
                actionsEl.appendChild(removeBtn);

                triggerBrowserBlobDownload(blobUrl, finalFilename);
                maybeNotifyBackgroundComplete('Download completed', finalFilename);
                setDownloadButtonState(opts.button, 'done', 100);
                refreshDownloadManagerSummary();

                trackActivity('downloaded', {
                    title: opts.title || finalFilename,
                    quality: opts.quality || 'original',
                    format: opts.format || 'mp4',
                    size_formatted: opts.sizeFormatted || formatBytes(receivedBytes),
                });
            } catch (err) {
                if (userPaused) {
                    job.status = 'paused';
                    job.stage = 'paused';
                    job.speedBps = 0;
                    job.receivedBytes = receivedBytes;
                    statusEl.className = 'dlm-status-pill paused';
                    statusEl.textContent = 'Paused';
                    fillEl.classList.remove('indeterminate');
                    speedEl.textContent = '0 B/s';
                    etaEl.textContent = `Paused at ${formatBytes(receivedBytes)} — click Resume to continue`;
                    renderPausedActions();
                    refreshDownloadManagerSummary();
                    return;
                }

                const isAborted = userCancelled || err?.name === 'AbortError';
                job.status = isAborted ? 'cancelled' : 'error';
                job.stage = job.status;
                job.speedBps = 0;

                itemEl.classList.add('is-error');
                statusEl.className = `dlm-status-pill ${isAborted ? 'cancelled' : 'error'}`;
                statusEl.textContent = isAborted ? 'Cancelled' : 'Failed';
                fillEl.classList.remove('indeterminate');
                speedEl.textContent = '0 B/s';
                etaEl.textContent = isAborted ? 'Stopped by user' : (err?.message || 'Download failed');

                actionsEl.innerHTML = '';
                if (!isAborted && receivedBytes > 0) {
                    const resumeBtn = document.createElement('button');
                    resumeBtn.type = 'button';
                    resumeBtn.className = 'dlm-icon-btn';
                    resumeBtn.style.borderColor = 'rgba(52, 211, 153, 0.5)';
                    resumeBtn.style.color = '#6ee7b7';
                    resumeBtn.textContent = 'Resume';
                    resumeBtn.onclick = () => job.resume();
                    actionsEl.appendChild(resumeBtn);
                }

                const retryBtn = document.createElement('button');
                retryBtn.type = 'button';
                retryBtn.className = 'dlm-icon-btn';
                retryBtn.textContent = receivedBytes > 0 && !isAborted ? 'Restart' : 'Retry';
                retryBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                    startManagedDownload(opts);
                };
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(retryBtn);
                actionsEl.appendChild(removeBtn);

                setDownloadButtonState(opts.button, 'idle', 0);
                refreshDownloadManagerSummary();
                if (!isAborted) {
                    showAlert(`Download error (${filename}): ${err?.message || 'Request failed'}`, 'error');
                }
            }
        }

        job.pause = () => {
            if (!supportsResume || job.status !== 'downloading') return;
            userPaused = true;
            job.abortController?.abort();
        };
        job.resume = () => {
            if (job.status !== 'paused' && job.status !== 'error') return;
            runDownloadLoop();
        };

        await runDownloadLoop();
    }

