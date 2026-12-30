{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    async function startManagedDownload(opts) {
        const url = opts?.url;
        if (!url || url === '#') {
            showAlert('Download URL is not available for this item.', 'error');
            return;
        }

        const jobId = ++downloadJobSeq;
        const filename = sanitizeDownloadFilename(opts.filename || opts.title || 'media', opts.format || 'mp4');
        const qualityLabel = opts.quality ? String(opts.quality).toUpperCase() : 'ORIGINAL';
        const formatLabel = opts.format ? String(opts.format).toUpperCase() : 'MP4';
        const knownTotalBytes = Number(opts.sizeBytes) > 0 ? Number(opts.sizeBytes) : 0;

        // Bypass JS Blob RAM buffering for huge files (>500 MB, e.g. 5h+ videos)
        if (knownTotalBytes > 500 * 1024 * 1024) {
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
                // IDM-style multi-part parallel Range download (1x/2x/4x) with IndexedDB persistence
                if (resumeOffset === 0 && window.HoaDlmEngine) {
                    const mp = await window.HoaDlmEngine.tryParallelDownload({
                        url, filename, knownTotalBytes, signal: controller.signal, tagEl, statusEl, opts,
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

    function loadScriptOnce(src) {
        return new Promise((resolve, reject) => {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing && window.FFmpegWASM && typeof window.FFmpegWASM.FFmpeg === 'function') {
                resolve();
                return;
            }
            if (existing) {
                existing.remove();
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => {
                if (window.FFmpegWASM && typeof window.FFmpegWASM.FFmpeg === 'function') {
                    resolve();
                } else {
                    s.remove();
                    reject(new Error(`Loaded ${src} but FFmpegWASM global is missing.`));
                }
            };
            s.onerror = async () => {
                s.remove();
                let detail = '';
                try {
                    const probe = await fetch(src, { method: 'HEAD' });
                    if (!probe.ok) {
                        detail = ` (HTTP ${probe.status})`;
                    }
                } catch {}
                reject(new Error(`Failed to load browser FFmpeg script: ${src}${detail}`));
            };
            document.head.appendChild(s);
        });
    }

    async function loadBrowserFfmpeg() {
        if (!browserFfmpegPromise) {
            browserFfmpegPromise = (async () => {
                let lastErr = null;
                let workingBase = resolvedFfmpegBase;

                if (!workingBase) {
                    for (const base of ffmpegBaseCandidates) {
                        try {
                            await loadScriptOnce(`${base}/ffmpeg.js`);
                            workingBase = base;
                            resolvedFfmpegBase = base;
                            break;
                        } catch (err) {
                            lastErr = err;
                        }
                    }
                } else if (!window.FFmpegWASM || typeof window.FFmpegWASM.FFmpeg !== 'function') {
                    await loadScriptOnce(`${workingBase}/ffmpeg.js`);
                }

                if (!workingBase || !window.FFmpegWASM || typeof window.FFmpegWASM.FFmpeg !== 'function') {
                    throw lastErr || new Error('FFmpegWASM runtime unavailable in this browser. Verify public/vendor/ffmpeg/ is reachable.');
                }

                const instance = new window.FFmpegWASM.FFmpeg();
                await instance.load({
                    coreURL: `${workingBase}/ffmpeg-core.js`,
                    wasmURL: `${workingBase}/ffmpeg-core.wasm`,
                });
                return instance;
            })().catch((err) => {
                browserFfmpegPromise = null;
                throw err;
            });
        }
        return browserFfmpegPromise;
    }

    window.hoaStartManagedDownload = startManagedDownload;

    function buildWasmFfmpegArgs(inputName, outputName, format, bitrate) {
        return window.HoaDlmEngine.buildWasmFfmpegArgs(inputName, outputName, format, bitrate);
    }
    function mimeForConvertedFormat(format) {
        return window.HoaDlmEngine.mimeForConvertedFormat(format);
    }

    async function startManagedTranscodeDownload(opts) {
        const sourceUrl = opts?.sourceUrl;
        if (!sourceUrl || sourceUrl === '#') {
            showAlert('Source stream URL is not available for conversion.', 'error');
            return;
        }

        const jobId = ++downloadJobSeq;
        const targetFormat = String(opts.format || 'mp3').toLowerCase();
        const filename = sanitizeDownloadFilename(opts.filename || opts.title || 'converted', targetFormat);
        const qualityLabel = opts.quality ? String(opts.quality).toUpperCase() : 'CONVERT';
        const knownTotalBytes = Number(opts.sizeBytes) > 0 ? Number(opts.sizeBytes) : 0;

        // Browser FFmpeg WASM keeps input + output in tab RAM (~2 GB cap); protect users on huge/5h+ media
        if (knownTotalBytes > 350 * 1024 * 1024) {
            showAlert(`This file (${formatBytes(knownTotalBytes)}) is too large for browser FFmpeg WASM (~350 MB safe limit). Download the native M4A/Opus audio directly or enable Server FFmpeg.`, 'error');
            return;
        }

        const itemEl = document.createElement('div');
        itemEl.className = 'dlm-item';
        itemEl.innerHTML = `
            <div class="dlm-item-top">
                <div class="dlm-file-meta">
                    <div class="dlm-file-name"></div>
                    <div class="dlm-file-tags"><span class="dlm-tag"></span></div>
                </div>
                <span class="dlm-status-pill downloading">Fetching source...</span>
            </div>
            <div class="dlm-progress-track"><div class="dlm-progress-fill indeterminate"></div></div>
            <div class="dlm-ffmpeg-wrap" data-field="ffmpeg-box">
                <div class="dlm-ffmpeg-head">
                    <span data-field="ffmpeg-label">FFmpeg: Waiting for download...</span>
                    <strong data-field="ffmpeg-pct">0%</strong>
                </div>
                <div class="dlm-ffmpeg-track"><div class="dlm-ffmpeg-fill" data-field="ffmpeg-fill"></div></div>
            </div>
            <div class="dlm-stats">
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Speed</span>
                    <span class="dlm-stat-val speed" data-field="speed">0 B/s</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Downloaded</span>
                    <span class="dlm-stat-val" data-field="size">0 B / ${knownTotalBytes ? formatBytes(knownTotalBytes) : 'Checking...'}</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Stage / %</span>
                    <span class="dlm-stat-val" data-field="pct">0%</span>
                </div>
            </div>
            <div class="dlm-item-foot">
                <span class="dlm-eta" data-field="eta">Step 1/2: Downloading source media...</span>
                <div class="dlm-item-actions"></div>
            </div>
        `;

        const nameEl = itemEl.querySelector('.dlm-file-name');
        const tagEl = itemEl.querySelector('.dlm-tag');
        const statusEl = itemEl.querySelector('.dlm-status-pill');
        const fillEl = itemEl.querySelector('.dlm-progress-fill');
        const speedEl = itemEl.querySelector('[data-field="speed"]');
        const sizeEl = itemEl.querySelector('[data-field="size"]');
        const pctEl = itemEl.querySelector('[data-field="pct"]');
        const etaEl = itemEl.querySelector('[data-field="eta"]');
        const ffmpegLabelEl = itemEl.querySelector('[data-field="ffmpeg-label"]');
        const ffmpegPctEl = itemEl.querySelector('[data-field="ffmpeg-pct"]');
        const ffmpegFillEl = itemEl.querySelector('[data-field="ffmpeg-fill"]');
        const actionsEl = itemEl.querySelector('.dlm-item-actions');

        nameEl.textContent = filename;
        nameEl.title = filename;
        tagEl.textContent = `${qualityLabel} • ${targetFormat.toUpperCase()} (WASM FFmpeg)`;

        const abortController = new AbortController();
        const job = {
            id: jobId,
            el: itemEl,
            status: 'downloading',
            stage: 'downloading',
            progressPct: 0,
            speedBps: 0,
            blobUrl: null,
            abortController,
        };
        downloadJobs.set(jobId, job);
        downloadManagerList.prepend(itemEl);
        openDownloadManager(true);
        refreshDownloadManagerSummary();
        setDownloadButtonState(opts.button, 'downloading', 0);

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'dlm-icon-btn';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.onclick = () => abortController.abort();
        actionsEl.appendChild(cancelBtn);

        const startedAt = performance.now();
        let lastUiTick = startedAt;
        let lastSampleBytes = 0;
        let smoothedSpeed = 0;
        let receivedBytes = 0;
        let totalBytes = knownTotalBytes;

        try {
            if (opts.muxAudioUrl && window.HoaDlmEngine) {
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = 'FFmpeg WASM: Loading core for HD+Audio mux...';
                const ffmpeg = await loadBrowserFfmpeg();
                const outBlob = await window.HoaDlmEngine.fetchAndMergeWasm({
                    ffmpeg, videoUrl: sourceUrl, audioUrl: opts.muxAudioUrl, audioExt: opts.muxAudioExt || 'm4a', signal: abortController.signal,
                    onStage: (msg) => { etaEl.textContent = msg; if (ffmpegLabelEl) ffmpegLabelEl.textContent = msg; },
                });
                const bUrl = URL.createObjectURL(outBlob);
                job.status = 'done'; job.progressPct = 100; job.speedBps = 0; job.blobUrl = bUrl;
                itemEl.classList.add('is-done'); statusEl.className = 'dlm-status-pill done'; statusEl.textContent = 'Muxed';
                fillEl.classList.remove('indeterminate'); fillEl.style.width = '100%'; sizeEl.textContent = formatBytes(outBlob.size); pctEl.textContent = '100%';
                triggerBrowserBlobDownload(bUrl, filename); setDownloadButtonState(opts.button, 'done', 100); refreshDownloadManagerSummary(); return;
            }
            const res = await fetch(sourceUrl, { signal: abortController.signal });
            const contentType = (res.headers.get('content-type') || '').toLowerCase();
            if (!res.ok || contentType.includes('application/json')) {
                let errMsg = `HTTP ${res.status}`;
                try {
                    const errJson = await res.json();
                    errMsg = errJson.error || errJson.message || errMsg;
                } catch {}
                throw new Error(errMsg);
            }

            const headerTotal = Number(res.headers.get('x-total-bytes') || res.headers.get('content-length') || 0);
            if (Number.isFinite(headerTotal) && headerTotal > 0) totalBytes = headerTotal;

            const chunks = [];
            if (res.body && typeof res.body.getReader === 'function') {
                const reader = res.body.getReader();
                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    if (value && value.byteLength > 0) {
                        chunks.push(value);
                        receivedBytes += value.byteLength;
                        const now = performance.now();
                        if (now - lastUiTick >= 160) {
                            const dtSec = Math.max((now - lastUiTick) / 1000, 0.05);
                            const instantBps = Math.max(0, receivedBytes - lastSampleBytes) / dtSec;
                            smoothedSpeed = smoothedSpeed > 0 ? (smoothedSpeed * 0.65 + instantBps * 0.35) : instantBps;
                            lastUiTick = now;
                            lastSampleBytes = receivedBytes;
                            job.speedBps = smoothedSpeed;
                            speedEl.textContent = formatSpeed(smoothedSpeed);
                            const displayTotal = totalBytes > 0
                                ? (receivedBytes > totalBytes ? `~${formatBytes(receivedBytes)}+` : formatBytes(totalBytes))
                                : 'Checking...';
                            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${displayTotal}`;
                            if (totalBytes > 0) {
                                const rawRatio = Math.min(0.99, receivedBytes / Math.max(totalBytes, receivedBytes));
                                const dlPct = Math.min(99, rawRatio * 100);
                                fillEl.classList.remove('indeterminate');
                                fillEl.style.width = `${dlPct.toFixed(1)}%`;
                                pctEl.textContent = `${Math.round(dlPct)}%`;
                                setDownloadButtonState(opts.button, 'downloading', dlPct * 0.55);
                            }
                            refreshDownloadManagerSummary();
                        }
                    }
                }
            } else {
                const buf = await res.arrayBuffer();
                chunks.push(new Uint8Array(buf));
                receivedBytes = buf.byteLength;
            }

            if (receivedBytes <= 0) throw new Error('Source stream returned 0 bytes.');

            // Merge source chunks into Uint8Array
            const merged = new Uint8Array(receivedBytes);
            let offset = 0;
            for (const c of chunks) {
                merged.set(c, offset);
                offset += c.byteLength;
            }

            if (abortController.signal.aborted) throw new DOMException('Aborted', 'AbortError');

            if (targetFormat === 'mp4' && contentType.includes('video/mp4')) {
                const directBlob = new Blob([merged.buffer], { type: 'video/mp4' });
                const directBlobUrl = URL.createObjectURL(directBlob);
                const elapsedDirect = Math.max((performance.now() - startedAt) / 1000, 0.1);

                job.status = 'done';
                job.blobUrl = directBlobUrl;
                job.receivedBytes = receivedBytes;
                job.totalBytes = receivedBytes;
                job.speedBps = 0;

                statusEl.textContent = 'Completed';
                statusEl.className = 'dlm-status-pill done';
                speedEl.textContent = formatSpeed(receivedBytes / elapsedDirect);
                sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(receivedBytes)}`;
                pctEl.textContent = '100%';
                fillEl.style.width = '100%';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = '100%';
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = '100%';
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = 'FFmpeg: Server Muxed MP4 ✓';
                etaEl.textContent = 'Saved real MP4 video';
                actionsEl.innerHTML = '';
                const saveDirectBtn = document.createElement('button');
                saveDirectBtn.type = 'button';
                saveDirectBtn.className = 'dlm-icon-btn';
                saveDirectBtn.textContent = 'Save Again';
                saveDirectBtn.onclick = () => triggerBrowserSave(directBlobUrl, filename);
                actionsEl.appendChild(saveDirectBtn);
                setDownloadButtonState(opts.button, 'done', 100);
                triggerBrowserSave(directBlobUrl, filename);
                refreshDownloadManagerSummary();
                trackActivity('downloaded', { title: opts.title || filename, quality: opts.quality || '720p', format: targetFormat, size_formatted: formatBytes(receivedBytes) });
                return;
            }

            // Download complete -> lock Download bar at 100% and activate FFmpeg bar below it
            fillEl.classList.remove('indeterminate');
            fillEl.style.width = '100%';
            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(receivedBytes)}`;
            pctEl.textContent = '100%';

            job.speedBps = 0;
            job.stage = 'loading_ffmpeg';
            job.progressPct = 58;
            speedEl.textContent = 'WASM CPU';
            statusEl.textContent = 'Loading FFmpeg...';
            etaEl.textContent = 'Step 2/2: Loading self-hosted FFmpeg WASM...';
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = 'FFmpeg: Loading WASM core...';
            if (ffmpegPctEl) ffmpegPctEl.textContent = '...';
            if (ffmpegFillEl) ffmpegFillEl.classList.add('indeterminate');
            refreshDownloadManagerSummary();

            const ffmpeg = await loadBrowserFfmpeg();
            if (abortController.signal.aborted) throw new DOMException('Aborted', 'AbortError');

            const inExt = contentType.includes('mp2t') ? 'ts' : 'mp4';
            const inName = `in_${jobId}.${inExt}`;
            const outName = `out_${jobId}.${targetFormat}`;

            const onProgress = ({ progress, time }) => {
                const p = Math.max(0, Math.min(1, Number(progress) || 0));
                const ffPct = p * 100;
                const secProcessed = Number(time) > 0 ? Math.floor(Number(time) / 1000000) : 0;
                const timeHint = secProcessed > 0 ? ` (${Math.floor(secProcessed / 60)}:${String(secProcessed % 60).padStart(2, '0')})` : '';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = `${ffPct.toFixed(1)}%`;
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = `${Math.round(ffPct)}%`;
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Processing${timeHint}`;
                pctEl.textContent = `FFmpeg ${Math.round(ffPct)}%`;
                setDownloadButtonState(opts.button, 'downloading', 55 + p * 43);
            };
            const onLog = ({ message }) => {
                if (typeof message === 'string' && message.includes('time=') && ffmpegLabelEl) {
                    const tm = message.match(/time=(\d+:\d+:\d+(?:\.\d+)?)/);
                    if (tm) {
                        ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: ${tm[1]}`;
                    }
                }
            };

            ffmpeg.on('progress', onProgress);
            ffmpeg.on('log', onLog);
            statusEl.textContent = 'Converting...';
            etaEl.textContent = `Converting to ${targetFormat.toUpperCase()} in browser...`;
            if (ffmpegFillEl) {
                ffmpegFillEl.classList.remove('indeterminate');
                ffmpegFillEl.style.width = '5%';
            }
            if (ffmpegPctEl) ffmpegPctEl.textContent = '5%';
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Starting...`;

            try {
                await ffmpeg.writeFile(inName, merged);
                const args = buildWasmFfmpegArgs(inName, outName, targetFormat, opts.quality);
                const exitCode = await ffmpeg.exec(args, -1, { signal: abortController.signal });
                if (exitCode !== 0) {
                    throw new Error(`Browser FFmpeg conversion exited with code ${exitCode}.`);
                }
                const outBytes = await ffmpeg.readFile(outName);
                const outBlob = new Blob([outBytes.buffer], { type: mimeForConvertedFormat(targetFormat) });
                const blobUrl = URL.createObjectURL(outBlob);
                const elapsedSec = Math.max((performance.now() - startedAt) / 1000, 0.1);

                job.status = 'done';
                job.stage = 'done';
                job.progressPct = 100;
                job.blobUrl = blobUrl;
                itemEl.classList.add('is-done');
                statusEl.className = 'dlm-status-pill done';
                statusEl.textContent = 'Converted';
                fillEl.style.width = '100%';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = '100%';
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = '100%';
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Done (${formatBytes(outBlob.size)})`;
                speedEl.textContent = 'Browser WASM';
                sizeEl.textContent = `${formatBytes(outBlob.size)} output`;
                pctEl.textContent = '100%';
                etaEl.textContent = `Converted in ${elapsedSec.toFixed(1)}s`;

                actionsEl.innerHTML = '';
                const saveAgainBtn = document.createElement('button');
                saveAgainBtn.type = 'button';
                saveAgainBtn.className = 'dlm-icon-btn';
                saveAgainBtn.textContent = 'Save File';
                saveAgainBtn.onclick = () => triggerBrowserBlobDownload(blobUrl, filename);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(saveAgainBtn);
                actionsEl.appendChild(removeBtn);

                triggerBrowserBlobDownload(blobUrl, filename);
                maybeNotifyBackgroundComplete('FFmpeg conversion completed', filename);
                setDownloadButtonState(opts.button, 'done', 100);
                refreshDownloadManagerSummary();

                trackActivity('downloaded', {
                    title: opts.title || filename,
                    quality: opts.quality || 'original',
                    format: targetFormat,
                    size_formatted: formatBytes(outBlob.size),
                });
            } finally {
                ffmpeg.off('progress', onProgress);
                ffmpeg.off('log', onLog);
                ffmpeg.deleteFile(inName).catch(() => {});
                ffmpeg.deleteFile(outName).catch(() => {});
            }
        } catch (err) {
            const isAborted = err?.name === 'AbortError';
            job.status = isAborted ? 'cancelled' : 'error';
            job.stage = job.status;
            job.speedBps = 0;

            itemEl.classList.add('is-error');
            statusEl.className = `dlm-status-pill ${isAborted ? 'cancelled' : 'error'}`;
            statusEl.textContent = isAborted ? 'Cancelled' : 'Failed';
            fillEl.classList.remove('indeterminate');
            if (ffmpegFillEl) ffmpegFillEl.classList.remove('indeterminate');
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = isAborted ? 'FFmpeg: Cancelled' : 'FFmpeg: Stopped';
            speedEl.textContent = '0 B/s';
            etaEl.textContent = isAborted ? 'Stopped by user' : (err?.message || 'Conversion failed');

            actionsEl.innerHTML = '';
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'dlm-icon-btn';
            retryBtn.textContent = 'Retry';
            retryBtn.onclick = () => {
                itemEl.remove();
                downloadJobs.delete(jobId);
                refreshDownloadManagerSummary();
                startManagedTranscodeDownload(opts);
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
                showAlert(`Conversion error (${filename}): ${err?.message || 'Request failed'}`, 'error');
            }
        }
    }

