/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader — Direct-to-Disk Chunked Stream Writer (10h+ / 20GB+ Safe)
 * ============================================================================
 * Purpose:
 *   Uses the File System Access API (`window.showSaveFilePicker`) on Chromium
 *   browsers (Chrome, Edge, Brave, Opera) to stream huge files (>500 MB) in
 *   short 8 MB HTTP 206 Range chunks directly to disk at exact byte offsets.
 *
 * Key Advantages:
 *   - Constant ~16-32 MB RAM even for a 25 GB 10-hour video (zero Blob buffering)
 *   - Short per-chunk HTTP requests dodge Cloudflare / LiteSpeed 60-300s timeouts
 *   - Supports 1x/2x/4x parallel workers, live speed limiter & Pause/Resume
 *   - Gracefully falls back to browser native <a download> on Safari/Firefox
 *
 * Related Files:
 *   - public/js/hoa-dlm-engine.js
 *   - resources/views/downloader/downloader.download-manager-script.blade.php
 * ============================================================================
 */
(() => {
    const DISK_PART_SIZE = 8 * 1024 * 1024; // 8 MB short chunks

    function isSupported() {
        return typeof window.showSaveFilePicker === 'function';
    }

    function buildDiskRanges(totalBytes, partSize = DISK_PART_SIZE) {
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
     * Stream a large resumable file directly to a user-selected disk file via short 8 MB Range requests.
     *
     * @returns {Promise<'done'|'fallback'|'user_cancelled'>}
     */
    async function downloadToDisk({
        url,
        filename,
        knownTotalBytes,
        signal,
        tagEl,
        statusEl,
        etaEl,
        partsBarEl,
        sizeEl,
        pctEl,
        fillEl,
        speedEl,
        formatBytes,
        formatSpeed,
        formatEta,
        onSummary,
        state,
    }) {
        if (!isSupported() || !window.HoaDlmEngine) return 'fallback';

        // Always verify Range: 206 support BEFORE opening the save-file dialog (skip on resume)
        let totalBytes = Number(state.totalBytes || knownTotalBytes || 0);
        if (!state.verified206 || !totalBytes || totalBytes <= 0) {
            let check;
            try {
                check = await fetch(url, { headers: { Range: 'bytes=0-0' }, signal });
            } catch (err) {
                if (err?.name === 'AbortError') throw err;
                return 'fallback';
            }
            const accept = (check.headers.get('accept-ranges') || '').toLowerCase();
            const resHeader = check.headers.get('x-hoa-resumable');
            const cr = check.headers.get('content-range') || '';
            try { await check.body?.cancel(); } catch {}
            const m = cr.match(/^bytes\s+0-0\/(\d+)$/i);
            if (check.status !== 206 || accept === 'none' || resHeader === '0' || !m) {
                return 'fallback';
            }
            totalBytes = Number(m[1]);
            state.totalBytes = totalBytes;
            state.verified206 = true;
        }

        // Only acquire file handle once per job (reuse on Resume!)
        if (!state.handle) {
            try {
                state.handle = await window.showSaveFilePicker({ suggestedName: filename });
            } catch (err) {
                if (err?.name === 'AbortError') return 'user_cancelled';
                return 'fallback';
            }
        }

        const ranges = state.ranges || (state.ranges = buildDiskRanges(totalBytes));
        const completed = state.completed || (state.completed = new Set());
        const partStates = state.partStates || (state.partStates = new Map());
        const inFlightBytes = new Map();
        const threads = Math.max(1, Math.min(4, window.HoaDlmEngine.getThreads()));
        let writeChain = Promise.resolve();
        let writable = null;
        let firstError = null;
        let lastTick = performance.now();
        let lastBytes = state.receivedBytes || 0;
        let smoothedBps = 0;

        if (tagEl) tagEl.textContent = `${tagEl.textContent.split(' • ')[0]} • ${threads}x Disk Stream`;
        if (statusEl) statusEl.textContent = `Writing ${threads}x`;

        try {
            writable = await state.handle.createWritable({ keepExistingData: completed.size > 0 });
        } catch {
            return 'fallback';
        }

        const queue = ranges.filter((r) => !completed.has(r.idx));

        const reportProgress = (force = false) => {
            const now = performance.now();
            if (!force && now - lastTick < 180) return;
            let doneBytes = 0;
            for (const r of ranges) {
                if (completed.has(r.idx)) doneBytes += (r.end - r.start + 1);
            }
            let activeBytes = 0;
            for (const n of inFlightBytes.values()) activeBytes += n;
            const totalGot = Math.min(totalBytes, doneBytes + activeBytes);
            const dtSec = Math.max((now - lastTick) / 1000, 0.05);
            const instBps = Math.max(0, totalGot - lastBytes) / dtSec;
            smoothedBps = smoothedBps > 0 ? (smoothedBps * 0.65 + instBps * 0.35) : instBps;
            lastTick = now;
            lastBytes = totalGot;
            state.receivedBytes = totalGot;

            const pct = Math.min(99.9, (totalGot / totalBytes) * 100);
            if (fillEl) { fillEl.classList.remove('indeterminate'); fillEl.style.width = `${pct.toFixed(1)}%`; }
            if (pctEl) pctEl.textContent = `${pct.toFixed(1)}%`;
            if (sizeEl) sizeEl.textContent = `${formatBytes(totalGot)} / ${formatBytes(totalBytes)}`;
            if (speedEl) speedEl.textContent = formatSpeed(smoothedBps);
            if (etaEl) {
                const rem = Math.max(0, totalBytes - totalGot);
                etaEl.textContent = `${completed.size}/${ranges.length} parts to disk • ${smoothedBps > 0 ? formatEta(rem / smoothedBps) : 'Calculating...'}`;
            }
            if (partsBarEl) window.HoaDlmEngine.renderPartsBar(partsBarEl, ranges.length, partStates);
            onSummary?.(pct, smoothedBps, totalGot);
        };

        async function fetchPartWithRetry(part) {
            for (let attempt = 0; attempt < 3; attempt++) {
                if (signal?.aborted) throw new DOMException('Aborted', 'AbortError');
                try {
                    const res = await fetch(url, {
                        headers: { Range: `bytes=${part.start}-${part.end}` },
                        signal,
                    });
                    if (res.status !== 206) {
                        if ([429, 502, 503, 504].includes(res.status) && attempt < 2) {
                            await new Promise((r) => setTimeout(r, 1200 * (attempt + 1)));
                            continue;
                        }
                        throw new Error(`HTTP ${res.status} on disk chunk ${part.idx + 1}/${ranges.length}`);
                    }
                    const reader = res.body?.getReader ? res.body.getReader() : null;
                    let offset = part.start;
                    let partGot = 0;
                    if (reader) {
                        while (true) {
                            const { done, value } = await reader.read();
                            if (done) break;
                            if (value && value.byteLength > 0) {
                                await window.HoaDlmEngine.throttleChunk(value.byteLength, signal);
                                const writePos = offset;
                                const dataCopy = value;
                                writeChain = writeChain.then(() => writable.write({ type: 'write', position: writePos, data: dataCopy }));
                                await writeChain;
                                offset += dataCopy.byteLength;
                                partGot += dataCopy.byteLength;
                                inFlightBytes.set(part.idx, partGot);
                                reportProgress(false);
                            }
                        }
                    } else {
                        const buf = new Uint8Array(await res.arrayBuffer());
                        writeChain = writeChain.then(() => writable.write({ type: 'write', position: part.start, data: buf }));
                        await writeChain;
                        partGot = buf.byteLength;
                    }
                    inFlightBytes.delete(part.idx);
                    if (partGot < (part.end - part.start + 1) && part.end < totalBytes - 1) {
                        throw new Error(`Short chunk ${part.idx + 1}`);
                    }
                    return;
                } catch (err) {
                    inFlightBytes.delete(part.idx);
                    if (err?.name === 'AbortError') throw err;
                    if (attempt >= 2) throw err;
                    await new Promise((r) => setTimeout(r, 1000 * (attempt + 1)));
                }
            }
        }

        async function worker() {
            while (queue.length > 0 && !firstError) {
                if (signal?.aborted) throw new DOMException('Aborted', 'AbortError');
                const part = queue.shift();
                if (!part) break;
                partStates.set(part.idx, 'active');
                reportProgress(true);
                try {
                    await fetchPartWithRetry(part);
                    completed.add(part.idx);
                    partStates.set(part.idx, 'done');
                    reportProgress(true);
                } catch (err) {
                    partStates.set(part.idx, 'pending');
                    if (err?.name === 'AbortError') throw err;
                    firstError = err;
                    return;
                }
            }
        }

        try {
            reportProgress(true);
            await Promise.all(Array.from({ length: Math.min(threads, Math.max(1, queue.length)) }, () => worker()));
            await writeChain;
            if (firstError) throw firstError;
            await writable.close();
            if (fillEl) fillEl.style.width = '100%';
            if (pctEl) pctEl.textContent = '100%';
            if (etaEl) etaEl.textContent = `Saved ${formatBytes(totalBytes)} directly to disk`;
            return 'done';
        } catch (err) {
            try { await writable.close(); } catch {}
            throw err;
        }
    }

    window.HoaDlmDisk = {
        isSupported,
        downloadToDisk,
    };
})();
