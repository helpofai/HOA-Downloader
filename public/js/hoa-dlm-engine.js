/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader — Multi-Part Parallel Range Engine & Dual-Track WASM Muxer
 * ============================================================================
 * Purpose:
 *   1. Parallel HTTP Range downloader (1x / 2x / 4x connections, IDM-style) for
 *      resumable files >= 4 MB and <= 500 MB, with automatic single-stream
 *      fallback when an upstream does not answer HTTP 206 Partial Content.
 *   2. Persists completed part ranges into window.HoaDlmStore (IndexedDB) so
 *      paused multi-part downloads survive page refreshes cleanly.
 *   3. Browser FFmpeg WASM dual-track mux helper for merging separate HD video
 *      + native audio tracks when Server FFmpeg is unavailable on shared hosts.
 *
 * Related Files:
 *   - public/js/hoa-dlm-store.js
 *   - resources/views/downloader/downloader.download-manager-script.blade.php
 * ============================================================================
 */
(() => {
    const THREADS_KEY = 'hoa_dlm_threads';
    const SPEED_LIMIT_KEY = 'hoa_dlm_speed_limit_bps';
    const MIN_MULTIPART_BYTES = 4 * 1024 * 1024; // 4 MB
    const MAX_MULTIPART_BYTES = 500 * 1024 * 1024; // 500 MB
    const DEFAULT_PART_SIZE = 4 * 1024 * 1024; // 4 MB parts
    let throttleNextAt = 0;

    function getSpeedLimitBps() {
        try {
            const v = Number(localStorage.getItem(SPEED_LIMIT_KEY) || 0);
            return Number.isFinite(v) && v >= 0 ? v : 0;
        } catch { return 0; }
    }

    function setSpeedLimitBps(bps) {
        const val = Number.isFinite(Number(bps)) && Number(bps) > 0 ? Math.round(Number(bps)) : 0;
        try { localStorage.setItem(SPEED_LIMIT_KEY, String(val)); } catch {}
        throttleNextAt = 0;
        return val;
    }

    /**
     * Shared token-bucket byte pacer across single-stream & parallel Range downloads.
     * Changing the speed limit dropdown takes effect immediately mid-download.
     */
    async function throttleChunk(byteLength, signal = null) {
        const limit = getSpeedLimitBps();
        if (limit <= 0 || !byteLength) return;
        const now = performance.now();
        const startAt = Math.max(now, throttleNextAt);
        const delayMs = Math.min(2000, Math.max(0, startAt - now));
        throttleNextAt = startAt + (byteLength / limit) * 1000;
        if (delayMs < 12) return;
        await new Promise((resolve, reject) => {
            const t = setTimeout(resolve, delayMs);
            if (signal) {
                const onAbort = () => { clearTimeout(t); reject(new DOMException('Aborted', 'AbortError')); };
                if (signal.aborted) return onAbort();
                signal.addEventListener('abort', onAbort, { once: true });
            }
        });
    }

    function renderPartsBar(container, totalParts, statesMap) {
        if (!container || !totalParts || totalParts <= 0) return;
        container.hidden = false;
        const capped = Math.min(totalParts, 48);
        if (container.childElementCount !== capped) {
            container.innerHTML = '';
            for (let i = 0; i < capped; i++) {
                const seg = document.createElement('span');
                seg.className = 'dlm-part-seg';
                container.appendChild(seg);
            }
        }
        const ratio = totalParts / capped;
        for (let b = 0; b < capped; b++) {
            const start = Math.floor(b * ratio);
            const end = Math.max(start + 1, Math.floor((b + 1) * ratio));
            let doneCount = 0; let hasActive = false;
            for (let p = start; p < end; p++) {
                const st = statesMap.get(p);
                if (st === 'done') doneCount++;
                else if (st === 'active') hasActive = true;
            }
            const seg = container.children[b];
            seg.className = 'dlm-part-seg' + (doneCount === (end - start) ? ' done' : (hasActive || doneCount > 0 ? ' active' : ''));
        }
    }

    function getThreads() {
        try {
            const v = Number(localStorage.getItem(THREADS_KEY) || 4);
            return [1, 2, 4].includes(v) ? v : 4;
        } catch {
            return 4;
        }
    }

    function setThreads(n) {
        const val = [1, 2, 4].includes(Number(n)) ? Number(n) : 4;
        try { localStorage.setItem(THREADS_KEY, String(val)); } catch {}
        return val;
    }

    function buildRanges(totalBytes, partSize = DEFAULT_PART_SIZE) {
        const ranges = [];
        let start = 0;
        let idx = 0;
        while (start < totalBytes) {
            const end = Math.min(totalBytes - 1, start + partSize - 1);
            ranges.push({ idx, start, end });
            start = end + 1;
            idx++;
        }
        return ranges;
    }

    /**
     * Probe whether the target URL supports HTTP 206 byte-range requests and obtain exact byte size.
     */
    async function probeRangeSupport(url, knownTotalBytes = 0, signal = null) {
        try {
            const res = await fetch(url, {
                method: 'GET',
                headers: { Range: 'bytes=0-0' },
                signal,
            });
            const acceptRanges = (res.headers.get('accept-ranges') || '').toLowerCase();
            const hoaResumable = res.headers.get('x-hoa-resumable');
            const streamMode = (res.headers.get('x-hoa-stream-mode') || '').toLowerCase();
            const ct = (res.headers.get('content-type') || 'application/octet-stream').toLowerCase();
            const cd = res.headers.get('content-disposition') || '';
            try { await res.body?.cancel(); } catch {}

            if (!res.ok || ct.includes('application/json')) return { supported: false };
            if (acceptRanges === 'none' || hoaResumable === '0' || streamMode.startsWith('live-')) {
                return { supported: false, contentType: ct, disposition: cd };
            }
            const cr = res.headers.get('content-range') || '';
            const m = cr.match(/^bytes\s+0-0\/(\d+)$/i);
            const totalBytes = m ? Number(m[1]) : Number(res.headers.get('x-total-bytes') || knownTotalBytes || 0);
            const supported = res.status === 206 && Number.isFinite(totalBytes) && totalBytes >= MIN_MULTIPART_BYTES && totalBytes <= MAX_MULTIPART_BYTES;
            return { supported, totalBytes, contentType: ct, disposition: cd };
        } catch (err) {
            if (err?.name === 'AbortError') throw err;
            return { supported: false };
        }
    }

    /**
     * Download a resumable file using parallel HTTP Range workers + IndexedDB persistence.
     * Returns { blob, contentType, totalBytes, disposition } on success, or null to fall back to single-stream.
     */
    async function downloadParallel({
        url,
        taskKey,
        filename,
        totalBytes,
        threads,
        signal,
        onProgress,
        partsBarEl = null,
        savedParts = null,
    }) {
        const concurrency = Math.max(1, Math.min(4, Number(threads || getThreads())));
        if (concurrency <= 1 || !Number.isFinite(totalBytes) || totalBytes < MIN_MULTIPART_BYTES || totalBytes > MAX_MULTIPART_BYTES) {
            return null;
        }

        const ranges = buildRanges(totalBytes);
        const completed = new Map();
        const inFlightBytes = new Map();
        const partStates = new Map();
        let contentType = 'application/octet-stream';
        let disposition = '';

        // Restore already-downloaded parts from IndexedDB when resuming
        if (Array.isArray(savedParts)) {
            for (const row of savedParts) {
                if (row && Number.isInteger(row.seq) && row.data && row.data.byteLength > 0) {
                    completed.set(row.seq, row.data);
                    partStates.set(row.seq, 'done');
                }
            }
        }

        const emitProgress = () => {
            if (partsBarEl) renderPartsBar(partsBarEl, ranges.length, partStates);
            if (typeof onProgress !== 'function') return;
            let doneBytes = 0;
            for (const b of completed.values()) doneBytes += b.byteLength;
            let activeBytes = 0;
            for (const n of inFlightBytes.values()) activeBytes += n;
            onProgress(Math.min(totalBytes, doneBytes + activeBytes), totalBytes, completed.size, ranges.length);
        };

        const store = window.HoaDlmStore;
        if (store) {
            await store.saveMeta({
                key: taskKey,
                mode: 'multipart',
                url,
                filename,
                totalBytes,
                partCount: ranges.length,
                status: 'downloading',
            });
        }

        const queue = ranges.filter((r) => !completed.has(r.idx));
        let abortedForNoRange = false;
        let firstError = null;

        async function worker() {
            while (queue.length > 0 && !firstError && !abortedForNoRange) {
                if (signal?.aborted) throw new DOMException('Aborted', 'AbortError');
                const part = queue.shift();
                if (!part) break;
                partStates.set(part.idx, 'active');
                emitProgress();
                const expectedLen = part.end - part.start + 1;
                try {
                    const res = await fetch(url, {
                        headers: { Range: `bytes=${part.start}-${part.end}` },
                        signal,
                    });
                    if (res.status !== 206) {
                        try { await res.body?.cancel(); } catch {}
                        abortedForNoRange = true;
                        return;
                    }
                    const ct = (res.headers.get('content-type') || '').toLowerCase();
                    if (ct && !ct.includes('application/json')) contentType = ct;
                    if (!disposition) disposition = res.headers.get('content-disposition') || '';

                    const partChunks = [];
                    let got = 0;
                    if (res.body && typeof res.body.getReader === 'function') {
                        const reader = res.body.getReader();
                        while (true) {
                            const { done, value } = await reader.read();
                            if (done) break;
                            if (value && value.byteLength > 0) {
                                await throttleChunk(value.byteLength, signal);
                                partChunks.push(value);
                                got += value.byteLength;
                                inFlightBytes.set(part.idx, got);
                                emitProgress();
                            }
                        }
                    } else {
                        const buf = new Uint8Array(await res.arrayBuffer());
                        partChunks.push(buf);
                        got = buf.byteLength;
                    }

                    inFlightBytes.delete(part.idx);
                    if (got !== expectedLen && part.end < totalBytes - 1) {
                        throw new Error(`Short read on part ${part.idx + 1} (${got}/${expectedLen} bytes).`);
                    }
                    const merged = new Uint8Array(got);
                    let off = 0;
                    for (const c of partChunks) { merged.set(c, off); off += c.byteLength; }
                    completed.set(part.idx, merged);
                    partStates.set(part.idx, 'done');
                    if (store) {
                        store.saveChunk(taskKey, part.idx, merged).catch(() => {});
                    }
                    emitProgress();
                } catch (err) {
                    inFlightBytes.delete(part.idx);
                    if (err?.name === 'AbortError') throw err;
                    firstError = err;
                    return;
                }
            }
        }

        emitProgress();
        await Promise.all(Array.from({ length: Math.min(concurrency, Math.max(1, queue.length)) }, () => worker()));

        if (abortedForNoRange) return null;
        if (firstError) throw firstError;

        const ordered = [];
        for (let i = 0; i < ranges.length; i++) {
            const bytes = completed.get(i);
            if (!bytes) throw new Error(`Missing part ${i + 1} during assembly.`);
            ordered.push(bytes);
        }
        if (store) store.deleteTask(taskKey).catch(() => {});
        return {
            blob: new Blob(ordered, { type: contentType || 'application/octet-stream' }),
            contentType,
            totalBytes,
            disposition,
        };
    }

    /**
     * Download separate video + audio streams and merge them losslessly in-browser via FFmpeg WASM.
     */
    async function fetchAndMergeWasm({ ffmpeg, videoUrl, audioUrl, audioExt = 'm4a', signal, onStage }) {
        const fetchBytes = async (target, label) => {
            onStage?.(`Downloading ${label}...`);
            const res = await fetch(target, { signal });
            if (!res.ok) throw new Error(`Failed to fetch ${label} (HTTP ${res.status}).`);
            return new Uint8Array(await res.arrayBuffer());
        };
        const [vBytes, aBytes] = await Promise.all([
            fetchBytes(videoUrl, 'video track'),
            fetchBytes(audioUrl, 'audio track'),
        ]);
        const stamp = Date.now();
        const vName = `v_${stamp}.mp4`;
        const aName = `a_${stamp}.${audioExt || 'm4a'}`;
        const outName = `mux_${stamp}.mp4`;
        const copyAudio = ['m4a', 'mp4', 'aac'].includes(String(audioExt || '').toLowerCase());
        onStage?.('Merging video + audio in browser...');
        try {
            await ffmpeg.writeFile(vName, vBytes);
            await ffmpeg.writeFile(aName, aBytes);
            const args = ['-y', '-i', vName, '-i', aName, '-map', '0:v:0', '-map', '1:a:0', '-c:v', 'copy', '-c:a', copyAudio ? 'copy' : 'aac', '-shortest', '-movflags', '+faststart', outName];
            const code = await ffmpeg.exec(args, -1, { signal });
            if (code !== 0) throw new Error(`FFmpeg WASM mux exited with code ${code}.`);
            const out = await ffmpeg.readFile(outName);
            return new Blob([out.buffer], { type: 'video/mp4' });
        } finally {
            ffmpeg.deleteFile(vName).catch(() => {});
            ffmpeg.deleteFile(aName).catch(() => {});
            ffmpeg.deleteFile(outName).catch(() => {});
        }
    }

    /**
     * Try parallel multi-part Range download (using saved IndexedDB parts when present).
     * Returns completed result object or null when falling back to single-stream fetch.
     */
    async function tryParallelDownload({ url, filename, knownTotalBytes, signal, onProgress, partsBarEl, tagEl, statusEl, opts }) {
        const threads = getThreads();
        if (threads <= 1 || opts?.disableMultipart) return null;
        const store = window.HoaDlmStore;
        const taskKey = opts?.taskKey || (store ? store.makeTaskKey(filename, url) : null);
        const savedParts = (store && taskKey && opts?.resumeFromStore) ? await store.loadChunks(taskKey) : null;
        const probe = await probeRangeSupport(url, knownTotalBytes, signal);
        if (!probe.supported || !probe.totalBytes) return null;
        if (tagEl) tagEl.textContent = `${tagEl.textContent.split(' • ')[0]} • ${threads}x Multi-Part`;
        if (statusEl) statusEl.textContent = savedParts?.length ? `Resuming ${threads}x` : `Downloading ${threads}x`;
        return downloadParallel({
            url, taskKey, filename, totalBytes: probe.totalBytes, threads, signal, onProgress, partsBarEl, savedParts,
        });
    }

    /**
     * Bind the 1x/2x/4x threads selector, speed limiter, and saved IndexedDB resume cards.
     */
    function initUi() {
        const sel = document.getElementById('dlmThreadsSelect');
        if (sel) {
            sel.value = String(getThreads());
            sel.addEventListener('change', () => setThreads(Number(sel.value)));
        }
        const spdSel = document.getElementById('dlmSpeedLimitSelect');
        if (spdSel) {
            spdSel.value = String(getSpeedLimitBps());
            spdSel.addEventListener('change', () => setSpeedLimitBps(Number(spdSel.value)));
        }
        const list = document.getElementById('downloadManagerList');
        const store = window.HoaDlmStore;
        if (!list || !store) return;
        store.listTasks().then((tasks) => {
            tasks.filter((t) => t && t.url && t.mode === 'multipart').slice(0, 5).forEach((task) => {
                const row = document.createElement('div');
                row.className = 'dlm-item';
                row.dataset.savedKey = task.key;
                row.innerHTML = `<div class="dlm-item-top"><div class="dlm-file-meta"><div class="dlm-file-name"></div><div class="dlm-file-tags"><span class="dlm-tag">Saved • Resume Ready</span></div></div><span class="dlm-status-pill paused">Saved</span></div><div class="dlm-item-foot"><span class="dlm-eta">Saved from previous session — click Resume</span><div class="dlm-item-actions"></div></div>`;
                row.querySelector('.dlm-file-name').textContent = task.filename || 'Saved Download';
                const act = row.querySelector('.dlm-item-actions');
                const resumeBtn = document.createElement('button');
                resumeBtn.type = 'button'; resumeBtn.className = 'dlm-icon-btn'; resumeBtn.textContent = 'Resume';
                resumeBtn.onclick = () => {
                    row.remove();
                    if (typeof window.hoaStartManagedDownload === 'function') {
                        window.hoaStartManagedDownload({ url: task.url, filename: task.filename, title: task.filename, sizeBytes: task.totalBytes || 0, taskKey: task.key, resumeFromStore: true });
                    }
                };
                const rmBtn = document.createElement('button');
                rmBtn.type = 'button'; rmBtn.className = 'dlm-icon-btn'; rmBtn.textContent = '×';
                rmBtn.onclick = () => { store.deleteTask(task.key).catch(() => {}); row.remove(); };
                act.appendChild(resumeBtn); act.appendChild(rmBtn);
                list.appendChild(row);
            });
        }).catch(() => {});
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initUi);
    else initUi();

    function buildWasmFfmpegArgs(inputName, outputName, format, bitrate) {
        const fmt = String(format || 'mp3').toLowerCase();
        const kbps = String(bitrate || '192').replace(/\D+/g, '') || '192';
        switch (fmt) {
            case 'mp3': return ['-y', '-i', inputName, '-vn', '-c:a', 'libmp3lame', '-b:a', `${kbps}k`, outputName];
            case 'm4a': return ['-y', '-i', inputName, '-vn', '-c:a', 'aac', '-b:a', '192k', outputName];
            case 'opus': return ['-y', '-i', inputName, '-vn', '-c:a', 'libopus', '-b:a', '160k', outputName];
            case 'wav': return ['-y', '-i', inputName, '-vn', '-c:a', 'pcm_s16le', outputName];
            case 'mp4': return ['-y', '-i', inputName, '-c', 'copy', '-bsf:a', 'aac_adtstoasc', '-movflags', '+faststart', outputName];
            case 'mkv':
            case 'mov': return ['-y', '-i', inputName, '-c', 'copy', outputName];
            case 'webm': return ['-y', '-i', inputName, '-c:v', 'libvpx', '-crf', '26', '-b:v', '1M', '-c:a', 'libvorbis', outputName];
            case 'avi': return ['-y', '-i', inputName, '-c:v', 'mpeg4', '-q:v', '5', '-c:a', 'libmp3lame', outputName];
            default: return ['-y', '-i', inputName, outputName];
        }
    }

    function mimeForConvertedFormat(format) {
        const map = { mp3: 'audio/mpeg', m4a: 'audio/mp4', opus: 'audio/opus', wav: 'audio/wav', mkv: 'video/x-matroska', webm: 'video/webm', avi: 'video/x-msvideo', mov: 'video/quicktime', mp4: 'video/mp4' };
        return map[String(format || '').toLowerCase()] || 'application/octet-stream';
    }

    window.HoaDlmEngine = {
        getThreads,
        setThreads,
        getSpeedLimitBps,
        setSpeedLimitBps,
        throttleChunk,
        renderPartsBar,
        probeRangeSupport,
        downloadParallel,
        tryParallelDownload,
        fetchAndMergeWasm,
        buildWasmFfmpegArgs,
        mimeForConvertedFormat,
    };
})();
