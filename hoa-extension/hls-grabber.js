/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader Extension — Built-in HLS (.m3u8) → Playable Video Merger
 * ============================================================================
 * Purpose:
 *   Converts HLS (.m3u8) streams (TeraBox previews, xHamster, generic sites)
 *   into real playable MPEG-TS (.ts) or fMP4 (.mp4) video files instead of
 *   downloading an unplayable few-KB .m3u8 text playlist.
 *
 * Key Capabilities:
 *   - Resolves master playlists (#EXT-X-STREAM-INF) to highest quality variant
 *   - Handles #EXT-X-MAP init segments (outputs .mp4 for fMP4 HLS)
 *   - Handles #EXT-X-BYTERANGE segments and standard AES-128-CBC decryption
 *     via built-in WebCrypto (crypto.subtle) — zero external dependencies
 *   - Fetches via background.js (HOA_FETCH_HLS_RESOURCE) to bypass CORS and
 *     inherit declarativeNetRequest Referer/Origin rules + cookies
 *   - Streams directly to disk via showSaveFilePicker() on Chromium (supports
 *     multi-GB / 5h+ streams with low RAM), falling back to Blob download
 *     on Firefox or if the picker is unavailable
 * ============================================================================
 */
(() => {
    if (globalThis.__HOA_HLS_GRABBER__) return;

    const MAX_PLAYLIST_DEPTH = 3;
    const SEGMENT_CONCURRENCY = 3;
    const MAX_RETRIES = 2;
    const MAX_BLOB_BYTES = 450 * 1024 * 1024; // 450 MB safety cap for non-streaming Blob fallback

    function resolveUrl(raw, baseUrl) {
        try {
            return new URL(String(raw || '').trim(), baseUrl).toString();
        } catch {
            return '';
        }
    }

    function sanitizeBase(rawName) {
        return String(rawName || 'hoa-video')
            .replace(/[<>:"/\\|?*\x00-\x1F]+/g, '_')
            .replace(/\.(m3u8|mp4|ts|mkv|webm|mov|avi)$/i, '')
            .replace(/\s+/g, ' ')
            .trim()
            .replace(/[. ]+$/g, '')
            .slice(0, 110) || 'hoa-video';
    }

    function base64ToBytes(b64) {
        const bin = atob(b64);
        const out = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) {
            out[i] = bin.charCodeAt(i);
        }
        return out;
    }

    function parseAttrList(line) {
        const attrs = {};
        const re = /([A-Z0-9-]+)=("([^"]*)"|[^,]*)/gi;
        let m;
        while ((m = re.exec(line)) !== null) {
            attrs[m[1].toUpperCase()] = m[3] !== undefined ? m[3] : m[2];
        }
        return attrs;
    }

    function parseHexIv(hex) {
        const clean = String(hex || '').replace(/^0x/i, '').padStart(32, '0').slice(-32);
        const bytes = new Uint8Array(16);
        for (let i = 0; i < 16; i++) {
            bytes[i] = parseInt(clean.slice(i * 2, i * 2 + 2), 16) || 0;
        }
        return bytes;
    }

    function seqToIv(seq) {
        const bytes = new Uint8Array(16);
        let n = BigInt(seq);
        for (let i = 15; i >= 0; i--) {
            bytes[i] = Number(n & 0xffn);
            n >>= 8n;
        }
        return bytes;
    }

    async function fetchResource(sendBg, url, mode, range = null) {
        const bgRes = await sendBg({
            type: 'HOA_FETCH_HLS_RESOURCE',
            url,
            mode,
            range,
        });
        if (bgRes && bgRes.ok) {
            if (mode === 'text') {
                return { text: String(bgRes.text || ''), finalUrl: bgRes.finalUrl || url };
            }
            return { bytes: base64ToBytes(bgRes.base64 || ''), contentType: bgRes.contentType || '' };
        }
        // Fallback to direct page fetch when background fetch fails (e.g. same-origin cookie nuances)
        const headers = {};
        if (range) headers.Range = range;
        const resp = await fetch(url, { headers, credentials: 'include' });
        if (!resp.ok) {
            throw new Error(bgRes?.error || `Stream segment failed (HTTP ${resp.status}).`);
        }
        if (mode === 'text') {
            return { text: await resp.text(), finalUrl: resp.url || url };
        }
        return {
            bytes: new Uint8Array(await resp.arrayBuffer()),
            contentType: resp.headers.get('content-type') || '',
        };
    }

    async function fetchWithRetry(sendBg, url, mode, range = null) {
        let lastErr;
        for (let attempt = 0; attempt <= MAX_RETRIES; attempt++) {
            try {
                return await fetchResource(sendBg, url, mode, range);
            } catch (err) {
                lastErr = err;
                if (attempt < MAX_RETRIES) {
                    await new Promise((r) => setTimeout(r, 350 * (attempt + 1)));
                }
            }
        }
        throw lastErr;
    }

    function parseMasterPlaylist(text, baseUrl) {
        const lines = text.split(/\r?\n/);
        const variants = [];
        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].trim();
            if (!line.startsWith('#EXT-X-STREAM-INF:')) continue;
            const attrs = parseAttrList(line.slice('#EXT-X-STREAM-INF:'.length));
            let nextUrl = '';
            for (let j = i + 1; j < lines.length; j++) {
                const candidate = lines[j].trim();
                if (!candidate || candidate.startsWith('#')) continue;
                nextUrl = resolveUrl(candidate, baseUrl);
                break;
            }
            if (!nextUrl) continue;
            const bw = parseInt(attrs.BANDWIDTH || attrs['AVERAGE-BANDWIDTH'] || '0', 10) || 0;
            const resParts = String(attrs.RESOLUTION || '').split('x');
            const height = parseInt(resParts[1] || '0', 10) || 0;
            variants.push({ url: nextUrl, bandwidth: bw, height });
        }
        variants.sort((a, b) => (b.height - a.height) || (b.bandwidth - a.bandwidth));
        return variants;
    }

    function parseMediaPlaylist(text, baseUrl) {
        const lines = text.split(/\r?\n/);
        let mediaSeq = 0;
        let currentKey = null;
        let mapSeg = null;
        let pendingByteRange = null;
        let prevRangeEnd = 0;
        const segments = [];

        for (const rawLine of lines) {
            const line = rawLine.trim();
            if (!line) continue;
            if (line.startsWith('#EXT-X-MEDIA-SEQUENCE:')) {
                mediaSeq = parseInt(line.split(':')[1] || '0', 10) || 0;
                continue;
            }
            if (line.startsWith('#EXT-X-KEY:')) {
                const attrs = parseAttrList(line.slice('#EXT-X-KEY:'.length));
                const method = String(attrs.METHOD || 'NONE').toUpperCase();
                if (method === 'NONE') {
                    currentKey = null;
                } else if (method === 'AES-128') {
                    currentKey = {
                        method,
                        uri: resolveUrl(attrs.URI, baseUrl),
                        iv: attrs.IV ? parseHexIv(attrs.IV) : null,
                    };
                } else {
                    throw new Error(`This stream uses unsupported DRM encryption (${method}).`);
                }
                continue;
            }
            if (line.startsWith('#EXT-X-MAP:')) {
                const attrs = parseAttrList(line.slice('#EXT-X-MAP:'.length));
                if (attrs.URI) {
                    const mapUrl = resolveUrl(attrs.URI, baseUrl);
                    let mapRange = null;
                    if (attrs.BYTERANGE) {
                        const [lenStr, offStr] = attrs.BYTERANGE.split('@');
                        const len = parseInt(lenStr, 10) || 0;
                        const off = parseInt(offStr || '0', 10) || 0;
                        if (len > 0) mapRange = `bytes=${off}-${off + len - 1}`;
                    }
                    mapSeg = { url: mapUrl, range: mapRange, key: currentKey ? { ...currentKey } : null };
                }
                continue;
            }
            if (line.startsWith('#EXT-X-BYTERANGE:')) {
                const [lenStr, offStr] = line.slice('#EXT-X-BYTERANGE:'.length).split('@');
                const len = parseInt(lenStr, 10) || 0;
                const off = offStr !== undefined ? (parseInt(offStr, 10) || 0) : prevRangeEnd;
                if (len > 0) {
                    pendingByteRange = `bytes=${off}-${off + len - 1}`;
                    prevRangeEnd = off + len;
                }
                continue;
            }
            if (line.startsWith('#')) continue;

            const segUrl = resolveUrl(line, baseUrl);
            if (!segUrl) continue;
            segments.push({
                url: segUrl,
                seq: mediaSeq + segments.length,
                range: pendingByteRange,
                key: currentKey ? { ...currentKey } : null,
            });
            pendingByteRange = null;
        }

        return { segments, mapSeg, isFmp4: !!mapSeg };
    }

    async function loadResolvedPlaylist(sendBg, initialUrl, depth = 0) {
        if (depth > MAX_PLAYLIST_DEPTH) {
            throw new Error('HLS playlist nested too deeply.');
        }
        const { text, finalUrl } = await fetchWithRetry(sendBg, initialUrl, 'text');
        if (!text.includes('#EXTM3U')) {
            throw new Error('URL did not return a valid HLS (.m3u8) playlist.');
        }
        if (text.includes('#EXT-X-STREAM-INF:')) {
            const variants = parseMasterPlaylist(text, finalUrl);
            if (variants.length === 0) {
                throw new Error('Master HLS playlist contained no playable variants.');
            }
            return loadResolvedPlaylist(sendBg, variants[0].url, depth + 1);
        }
        return parseMediaPlaylist(text, finalUrl);
    }

    async function decryptIfNeeded(sendBg, seg, rawBytes, keyCache) {
        if (!seg.key || seg.key.method !== 'AES-128' || !seg.key.uri) {
            return rawBytes;
        }
        if (!globalThis.crypto?.subtle) {
            throw new Error('Browser WebCrypto is unavailable to decrypt AES-128 HLS segments.');
        }
        let cryptoKey = keyCache.get(seg.key.uri);
        if (!cryptoKey) {
            const keyRes = await fetchWithRetry(sendBg, seg.key.uri, 'bytes');
            cryptoKey = await globalThis.crypto.subtle.importKey(
                'raw',
                keyRes.bytes,
                { name: 'AES-CBC' },
                false,
                ['decrypt'],
            );
            keyCache.set(seg.key.uri, cryptoKey);
        }
        const iv = seg.key.iv || seqToIv(seg.seq);
        const decrypted = await globalThis.crypto.subtle.decrypt(
            { name: 'AES-CBC', iv },
            cryptoKey,
            rawBytes,
        );
        return new Uint8Array(decrypted);
    }

    async function downloadHls({ url, filename, sendBg, onProgress }) {
        if (!url || !/^https?:/i.test(url)) {
            throw new Error('Invalid HLS URL.');
        }
        onProgress?.({ stage: 'playlist', done: 0, total: 0, pct: 0, label: 'Reading playlist...' });
        const playlist = await loadResolvedPlaylist(sendBg, url);
        if (!playlist.segments.length) {
            throw new Error('HLS playlist contains no video segments.');
        }

        const outExt = playlist.isFmp4 ? 'mp4' : 'ts';
        const outMime = playlist.isFmp4 ? 'video/mp4' : 'video/mp2t';
        const suggestedName = `${sanitizeBase(filename)}.${outExt}`;
        const keyCache = new Map();

        // Try zero-RAM disk streaming on Chromium (supports multi-GB / 5h+ streams)
        let writable = null;
        if (typeof globalThis.showSaveFilePicker === 'function') {
            try {
                const handle = await globalThis.showSaveFilePicker({
                    suggestedName,
                    types: [{
                        description: playlist.isFmp4 ? 'MP4 Video' : 'MPEG-TS Video (Playable in VLC / Media Player)',
                        accept: { [outMime]: [`.${outExt}`] },
                    }],
                });
                writable = await handle.createWritable();
            } catch (err) {
                if (err?.name === 'AbortError') {
                    return { cancelled: true, filename: suggestedName };
                }
                writable = null; // Fall back to Blob download if picker blocked by site policy
            }
        }

        const blobParts = [];
        let totalBytes = 0;
        const total = playlist.segments.length;

        const appendChunk = async (bytes) => {
            totalBytes += bytes.byteLength;
            if (writable) {
                await writable.write(bytes);
            } else {
                if (totalBytes > MAX_BLOB_BYTES) {
                    throw new Error('Stream exceeds 450 MB browser RAM limit. Use Chrome/Edge Save dialog or "Resolve via HOA Server" for Direct MP4.');
                }
                blobParts.push(bytes);
            }
        };

        try {
            if (playlist.mapSeg) {
                const initRes = await fetchWithRetry(sendBg, playlist.mapSeg.url, 'bytes', playlist.mapSeg.range);
                const initBytes = await decryptIfNeeded(sendBg, { seq: 0, key: playlist.mapSeg.key }, initRes.bytes, keyCache);
                await appendChunk(initBytes);
            }

            for (let i = 0; i < total; i += SEGMENT_CONCURRENCY) {
                const batch = playlist.segments.slice(i, i + SEGMENT_CONCURRENCY);
                const results = await Promise.all(
                    batch.map(async (seg) => {
                        const res = await fetchWithRetry(sendBg, seg.url, 'bytes', seg.range);
                        return decryptIfNeeded(sendBg, seg, res.bytes, keyCache);
                    }),
                );
                for (const chunk of results) {
                    await appendChunk(chunk);
                }
                const done = Math.min(total, i + batch.length);
                const pct = Math.round((done / total) * 100);
                onProgress?.({ stage: 'segments', done, total, pct, bytes: totalBytes, label: `${done}/${total} (${pct}%)` });
            }

            if (writable) {
                await writable.close();
                return { cancelled: false, filename: suggestedName, ext: outExt, totalBytes, streamedToDisk: true };
            }

            const blob = new Blob(blobParts, { type: outMime });
            const objUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = objUrl;
            a.download = suggestedName;
            a.style.display = 'none';
            (document.body || document.documentElement).appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(objUrl), 60000);
            return { cancelled: false, filename: suggestedName, ext: outExt, totalBytes, streamedToDisk: false };
        } catch (err) {
            if (writable) {
                try { await writable.abort(); } catch {}
            }
            throw err;
        }
    }

    globalThis.__HOA_HLS_GRABBER__ = { downloadHls };
})();
