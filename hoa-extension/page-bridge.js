/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader Extension — MAIN-World Page Media Extractor (page-bridge.js)
 * ============================================================================
 * Purpose:
 *   Reads already-loaded player data directly from the user's logged-in tab
 *   so YouTube, xHamster, XNXX, TeraBox, Facebook, Instagram, X, and generic
 *   HTML5 sites resolve using the user's OWN IP & session (bypassing server
 *   blocks like UK HTTP 451 and datacenter LOGIN_REQUIRED).
 *
 * Security:
 *   - Read-only; never mutates page globals or reads passwords.
 *   - Posts sanitized media descriptors to content.js via scoped postMessage.
 * ============================================================================
 */
(() => {
    if (window.__HOA_PAGE_BRIDGE_LOADED__) return;
    window.__HOA_PAGE_BRIDGE_LOADED__ = true;

    const MSG_OUT = 'HOA_EXT_PAGE_MEDIA';
    const MSG_IN = 'HOA_EXT_REQUEST_EXTRACT';

    function formatBytes(bytes) {
        const n = Number(bytes) || 0;
        if (n <= 0) return null;
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.min(Math.floor(Math.log(n) / Math.log(1024)), units.length - 1);
        return `${(n / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 2)} ${units[i]}`;
    }

    function formatDuration(sec) {
        const s = Math.max(0, Math.round(Number(sec) || 0));
        if (!s) return null;
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const r = s % 60;
        return h > 0
            ? `${h}:${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`
            : `${m}:${String(r).padStart(2, '0')}`;
    }

    function getMeta(prop) {
        const el = document.querySelector(`meta[property="${prop}"], meta[name="${prop}"]`);
        return el ? (el.getAttribute('content') || '').trim() : '';
    }

    let dynamicHosts = {};

    function matchesDynamicHost(hostname, plat) {
        const list = dynamicHosts?.[plat];
        if (!Array.isArray(list)) return false;
        return list.some((s) => {
            const clean = String(s || '').toLowerCase().trim();
            return clean && (hostname === clean || hostname.endsWith(`.${clean}`));
        });
    }

    function detectPlatform() {
        const h = location.hostname.toLowerCase();
        if (h.includes('youtube.com') || h.includes('youtu.be') || matchesDynamicHost(h, 'youtube')) return 'youtube';
        if (/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/.test(h) || h.includes('xh.video') || matchesDynamicHost(h, 'xhamster')) return 'xhamster';
        if (/^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/.test(h) || matchesDynamicHost(h, 'xnxx')) return 'xnxx';
        if (h.includes('facebook.com') || h.includes('fb.watch') || h === 'fb.com' || matchesDynamicHost(h, 'facebook')) return 'facebook';
        if (/(terabox|1024tera|4funbox|mirrobox|nephobox|dubox|freeterabox|gibibox|terashare)/.test(h) || matchesDynamicHost(h, 'terabox')) return 'terabox';
        if (h.includes('instagram.com') || h.includes('instagr.am')) return 'instagram';
        if (h.includes('instagram.com') || h.includes('instagr.am')) return 'instagram';
        if (h.includes('twitter.com') || h === 'x.com' || h.endsWith('.x.com')) return 'twitter';
        return 'generic';
    }

    function unescapeJsonUrl(raw) {
        try {
            return JSON.parse(`"${raw}"`);
        } catch {
            return String(raw || '')
                .replace(/\\\//g, '/')
                .replace(/\\u0026/g, '&')
                .replace(/&amp;/g, '&');
        }
    }

    function addUnique(items, seen, item) {
        if (!item || !item.url || !/^https?:/i.test(item.url)) return;
        if (seen.has(item.url)) return;
        seen.add(item.url);
        items.push(item);
    }

    // ------------------------------------------------------------------------
    // Platform 1: YouTube (ytInitialPlayerResponse — zero bot-check!)
    // ------------------------------------------------------------------------
    function extractYouTube(items, seen) {
        let pr = window.ytInitialPlayerResponse || null;

        // Grab live player response when navigating via YouTube SPA
        if (!pr || (pr.videoDetails?.videoId && location.search.includes('v=') && !location.search.includes(pr.videoDetails.videoId))) {
            try {
                const moviePlayer = document.getElementById('movie_player');
                if (moviePlayer && typeof moviePlayer.getPlayerResponse === 'function') {
                    pr = moviePlayer.getPlayerResponse();
                }
            } catch {
                // fallback to script scan below
            }
        }

        const details = pr?.videoDetails || {};
        const sd = pr?.streamingData || {};
        const allFormats = [
            ...(Array.isArray(sd.formats) ? sd.formats.map((f) => ({ ...f, _muxed: true })) : []),
            ...(Array.isArray(sd.adaptiveFormats) ? sd.adaptiveFormats.map((f) => ({ ...f, _muxed: false })) : []),
        ];

        for (const f of allFormats) {
            if (!f.url) continue; // skip ciphered URLs when unsolvable directly; sniffer + HOA server handle those
            const mime = String(f.mimeType || '');
            const baseMime = mime.split(';')[0].trim();
            const isAudio = baseMime.startsWith('audio/');
            const format = baseMime.includes('webm')
                ? (isAudio ? 'opus' : 'webm')
                : (isAudio ? 'm4a' : 'mp4');
            const height = Number(f.height) || 0;
            const fps = Number(f.fps) || 0;
            const bitrateKbps = f.bitrate ? Math.round(Number(f.bitrate) / 1000) : 0;
            const tier = height >= 4320 ? '8K'
                : height >= 2160 ? '4K'
                : height >= 1440 ? '2K'
                : height > 0 ? `${height}p`
                : '';
            const qLabel = isAudio
                ? `${bitrateKbps || 128} kbps`
                : (tier || f.qualityLabel || 'Video');
            const sizeBytes = Number(f.contentLength) || null;
            const codecMatch = mime.match(/codecs="([^"]+)"/);

            addUnique(items, seen, {
                url: f.url,
                format,
                kind: isAudio ? 'audio' : 'video',
                quality: qLabel,
                qualityTier: tier || (isAudio ? 'AUDIO' : 'ORIG'),
                label: isAudio
                    ? `${qLabel} ${format.toUpperCase()} (Native Audio)`
                    : `${qLabel}${fps >= 50 ? ` ${fps}fps` : ''} ${format.toUpperCase()}${f._muxed ? ' • A+V' : ' • Video'}`,
                height,
                fps: fps || null,
                bitrateKbps: bitrateKbps || null,
                hasAudio: isAudio || !!f._muxed,
                sizeBytes,
                sizeFormatted: formatBytes(sizeBytes) || (f._muxed ? 'Muxed Stream' : 'Adaptive'),
                codec: codecMatch ? codecMatch[1] : '',
                source: 'youtube_player',
            });
        }

        if (sd.hlsManifestUrl) {
            addUnique(items, seen, {
                url: sd.hlsManifestUrl,
                format: 'm3u8',
                kind: 'hls',
                quality: 'HLS',
                label: 'Adaptive HLS Playlist (M3U8)',
                height: 0,
                hasAudio: true,
                sizeBytes: null,
                sizeFormatted: 'HLS Master',
                source: 'youtube_player',
            });
        }

        const thumbs = details.thumbnail?.thumbnails || [];
        return {
            title: details.title || getMeta('og:title') || document.title,
            thumbnail: thumbs.length ? thumbs[thumbs.length - 1].url : getMeta('og:image'),
            duration: formatDuration(details.lengthSeconds),
            durationSeconds: Number(details.lengthSeconds) || null,
            author: details.author || '',
        };
    }

    // ------------------------------------------------------------------------
    // Platform 2: xHamster (window.initials, xplayerSettings & raw .m3u8/.mp4)
    // ------------------------------------------------------------------------
    function extractXhamster(items, seen) {
        const init = window.initials || {};
        const vm = init.videoModel || {};
        const xp = init.xplayerSettings || window.xplayerSettings || {};
        const sourcesList = [vm.sources, xp.sources, init.sources].filter((s) => s && typeof s === 'object');

        for (const s of sourcesList) {
            if (s.mp4 && typeof s.mp4 === 'object') {
                for (const [key, val] of Object.entries(s.mp4)) {
                    const u = typeof val === 'string' ? val : (val?.url || val?.src || val?.fallback || '');
                    if (!/^https?:/i.test(u)) continue;
                    const q = String(key).toUpperCase();
                    addUnique(items, seen, {
                        url: u,
                        format: 'mp4',
                        kind: 'video',
                        quality: q,
                        label: `${q} MP4`,
                        height: parseInt(q, 10) || 0,
                        hasAudio: true,
                        sizeBytes: null,
                        sizeFormatted: 'Direct MP4',
                        source: 'xhamster_initials',
                    });
                }
            }
            if (s.standard && typeof s.standard === 'object') {
                for (const arr of Object.values(s.standard)) {
                    if (!Array.isArray(arr)) continue;
                    for (const entry of arr) {
                        const u = entry?.url || entry?.src || entry?.fallback || '';
                        if (!/^https?:/i.test(u)) continue;
                        const q = String(entry.quality || entry.label || 'MP4').toUpperCase();
                        const isHls = u.toLowerCase().includes('.m3u8');
                        addUnique(items, seen, {
                            url: u,
                            format: isHls ? 'm3u8' : 'mp4',
                            kind: isHls ? 'hls' : 'video',
                            quality: q,
                            label: isHls ? `${q} HLS (M3U8)` : `${q} MP4`,
                            height: parseInt(q, 10) || 0,
                            hasAudio: true,
                            sizeBytes: null,
                            sizeFormatted: isHls ? 'Adaptive HLS' : 'Direct MP4',
                            source: 'xhamster_initials',
                        });
                    }
                }
            }
            if (s.download && typeof s.download === 'object') {
                for (const [dlKey, dlEntry] of Object.entries(s.download)) {
                    const u = typeof dlEntry === 'string' ? dlEntry : (dlEntry?.link || dlEntry?.url || dlEntry?.src || '');
                    if (!/^https?:/i.test(u)) continue;
                    const q = String(dlKey).toUpperCase();
                    addUnique(items, seen, {
                        url: u,
                        format: 'mp4',
                        kind: 'video',
                        quality: q,
                        label: `${q} MP4`,
                        height: parseInt(q, 10) || 0,
                        hasAudio: true,
                        sizeBytes: null,
                        sizeFormatted: 'Direct MP4',
                        source: 'xhamster_initials',
                    });
                }
            }
            // Modern xHamster stores s.hls as either a URL string or an object keyed by codec (h264/av1/all)
            if (typeof s.hls === 'string' && (/^https?:/i.test(s.hls) || s.hls.startsWith('//'))) {
                addUnique(items, seen, {
                    url: s.hls.startsWith('//') ? `https:${s.hls}` : s.hls,
                    format: 'm3u8',
                    kind: 'hls',
                    quality: 'HLS',
                    label: 'Adaptive HLS Playlist (M3U8)',
                    hasAudio: true,
                    sizeFormatted: 'HLS Master',
                    source: 'xhamster_initials',
                });
            } else if (s.hls && typeof s.hls === 'object') {
                for (const candidate of Object.values(s.hls)) {
                    const raw = typeof candidate === 'string'
                        ? candidate
                        : (candidate?.url || candidate?.fallback || candidate?.src || candidate?.link || '');
                    if (typeof raw !== 'string' || (!/^https?:/i.test(raw) && !raw.startsWith('//'))) continue;
                    const u = raw.startsWith('//') ? `https:${raw}` : raw;
                    addUnique(items, seen, {
                        url: u,
                        format: 'm3u8',
                        kind: 'hls',
                        quality: 'HLS',
                        label: 'Adaptive HLS Playlist (M3U8)',
                        hasAudio: true,
                        sizeFormatted: 'HLS Master',
                        source: 'xhamster_initials',
                    });
                }
            }
        }

        // Scan scripts for unencrypted MP4 / .m3u8 URLs (xHamster obfuscates xplayerSettings tokens)
        if (items.length === 0) {
            const html = document.documentElement.innerHTML;
            const mp4Re = /"(2160p|1440p|1080p|720p|480p|360p|240p)"\s*:\s*"([^"]+\.mp4[^"]*)"/gi;
            let mm;
            let mp4Count = 0;
            while ((mm = mp4Re.exec(html)) !== null && mp4Count < 8) {
                const u = unescapeJsonUrl(mm[2]);
                if (!/^https?:/i.test(u)) continue;
                const q = mm[1].toUpperCase();
                addUnique(items, seen, {
                    url: u,
                    format: 'mp4',
                    kind: 'video',
                    quality: q,
                    label: `${q} MP4`,
                    height: parseInt(q, 10) || 0,
                    hasAudio: true,
                    sizeFormatted: 'Direct MP4',
                    source: 'xhamster_html',
                });
                mp4Count++;
            }
            const m3u8Matches = html.match(/(?:https?:)?\\?\/\\?\/[A-Za-z0-9._~:%+\/-]+\.m3u8(?:\?[^"'\s<>]*)?/gi) || [];
            for (const raw of m3u8Matches.slice(0, 6)) {
                let u = unescapeJsonUrl(raw);
                if (u.startsWith('//')) u = `https:${u}`;
                addUnique(items, seen, {
                    url: u,
                    format: 'm3u8',
                    kind: 'hls',
                    quality: 'HLS',
                    label: 'HLS Master Playlist (M3U8)',
                    hasAudio: true,
                    sizeFormatted: 'Adaptive HLS',
                    source: 'xhamster_html',
                });
            }
        }

        return {
            title: vm.title || getMeta('og:title') || document.title,
            thumbnail: vm.thumbURL || vm.thumb || getMeta('og:image'),
            duration: formatDuration(vm.duration),
            durationSeconds: Number(vm.duration) || null,
            author: vm.author?.name || vm.authorName || '',
        };
    }

    // ------------------------------------------------------------------------
    // Platform 2b: XNXX (html5player.setVideoUrl* & setVideoHLS)
    // ------------------------------------------------------------------------
    function extractXnxxCall(html, method) {
        const re = new RegExp(`html5player\\.${method}\\s*\\(\\s*(['"])(.*?)\\1\\s*\\)`, 's');
        const m = html.match(re);
        return m && m[2] ? unescapeJsonUrl(m[2]).trim() : '';
    }

    function extractXnxx(items, seen) {
        const html = document.documentElement.innerHTML;
        const highUrl = extractXnxxCall(html, 'setVideoUrlHigh');
        const lowUrl = extractXnxxCall(html, 'setVideoUrlLow');
        const hlsUrl = extractXnxxCall(html, 'setVideoHLS');

        if (highUrl && /^https?:/i.test(highUrl)) {
            const hm = highUrl.match(/(\d{3,4})p/i);
            const height = hm ? parseInt(hm[1], 10) : 720;
            addUnique(items, seen, {
                url: highUrl,
                format: 'mp4',
                kind: 'video',
                quality: `${height}p`,
                qualityTier: height >= 1080 ? '1080p' : `${height}p`,
                label: `High (${height}p MP4)`,
                height,
                hasAudio: true,
                sizeBytes: null,
                sizeFormatted: 'Direct MP4',
                source: 'xnxx_html5player',
            });
        }
        if (lowUrl && /^https?:/i.test(lowUrl)) {
            const lm = lowUrl.match(/(\d{3,4})p/i);
            const height = lm ? parseInt(lm[1], 10) : 360;
            addUnique(items, seen, {
                url: lowUrl,
                format: 'mp4',
                kind: 'video',
                quality: `${height}p`,
                qualityTier: `${height}p`,
                label: `Low (${height}p MP4)`,
                height,
                hasAudio: true,
                sizeBytes: null,
                sizeFormatted: 'Direct MP4',
                source: 'xnxx_html5player',
            });
        }
        if (hlsUrl && /^https?:/i.test(hlsUrl)) {
            addUnique(items, seen, {
                url: hlsUrl,
                format: 'm3u8',
                kind: 'hls',
                quality: 'HLS',
                label: 'Adaptive HLS Playlist (M3U8)',
                height: 0,
                hasAudio: true,
                sizeBytes: null,
                sizeFormatted: 'HLS Master',
                source: 'xnxx_html5player',
            });
        }

        const title = extractXnxxCall(html, 'setVideoTitle') || getMeta('og:title') || document.title;
        const thumb = extractXnxxCall(html, 'setThumbUrl169') || extractXnxxCall(html, 'setThumbUrl') || getMeta('og:image');
        const author = extractXnxxCall(html, 'setUploaderName') || 'XNXX';
        const durMeta = getMeta('og:duration');
        return {
            title: title.replace(/\s*[-|]\s*XNXX(?:\.\w+)?\s*$/i, '').trim() || 'XNXX Video',
            thumbnail: thumb,
            duration: durMeta ? formatDuration(durMeta) : null,
            durationSeconds: durMeta ? Number(durMeta) || null : null,
            author,
        };
    }

    // ------------------------------------------------------------------------
    // Platform 3: Facebook, Instagram, X inline JSON scan
    // ------------------------------------------------------------------------
    function extractSocialInline(platform, items, seen) {
        const html = document.documentElement.innerHTML;
        const patterns = [
            { re: /"(?:playable_url_quality_hd|browser_native_hd_url|hd_src_no_ratelimit|hd_src)"\s*:\s*"([^"]+)"/g, q: '1080p HD' },
            { re: /"(?:playable_url|browser_native_sd_url|sd_src_no_ratelimit|sd_src)"\s*:\s*"([^"]+)"/g, q: '360p SD' },
            { re: /"(?:video_url|playAddr|downloadAddr)"\s*:\s*"([^"]+)"/g, q: 'Original' },
        ];
        for (const p of patterns) {
            let m;
            let count = 0;
            while ((m = p.re.exec(html)) !== null && count < 6) {
                const u = unescapeJsonUrl(m[1]);
                if (/^https?:/i.test(u)) {
                    addUnique(items, seen, {
                        url: u,
                        format: 'mp4',
                        kind: 'video',
                        quality: p.q,
                        label: `${p.q} MP4`,
                        height: parseInt(p.q, 10) || 0,
                        hasAudio: true,
                        sizeFormatted: 'Direct MP4',
                        source: `${platform}_inline`,
                    });
                    count++;
                }
            }
        }
        const ogVid = getMeta('og:video:secure_url') || getMeta('og:video:url') || getMeta('og:video');
        if (ogVid && /^https?:/i.test(ogVid)) {
            addUnique(items, seen, {
                url: ogVid,
                format: ogVid.includes('.m3u8') ? 'm3u8' : 'mp4',
                kind: ogVid.includes('.m3u8') ? 'hls' : 'video',
                quality: 'Original',
                label: 'Original Stream',
                hasAudio: true,
                sizeFormatted: 'Meta Video',
                source: `${platform}_meta`,
            });
        }

        return {
            title: getMeta('og:title') || document.title,
            thumbnail: getMeta('og:image'),
            duration: null,
            author: '',
        };
    }

    // ------------------------------------------------------------------------
    // Platform 3b: TeraBox (same-origin API → direct playable MP4 dlink)
    // ------------------------------------------------------------------------
    const tbCache = { key: '', ts: 0, items: [], meta: null };
    let tbPending = false;

    function getCookieValue(name) {
        const m = document.cookie.match(new RegExp(`(?:^|;\\s*)${name}=([^;]+)`));
        return m ? decodeURIComponent(m[1]) : '';
    }

    function readTeraboxContext() {
        const u = new URL(location.href);
        let surl = u.searchParams.get('surl') || '';
        if (!surl) {
            const m = location.pathname.match(/\/s\/([A-Za-z0-9_-]{6,64})/);
            if (m) surl = m[1];
        }
        const dir = u.searchParams.get('dir') || '/';
        const html = document.documentElement.innerHTML;
        let jsToken = window.locals?.get?.('jsToken') || window.locals?.jsToken || '';
        if (!jsToken) {
            const jm = html.match(/fn\("([0-9A-Fa-f]{32,128})"\)/) || html.match(/"jsToken"\s*:\s*"([0-9A-Fa-f]{32,128})"/);
            if (jm) jsToken = jm[1];
        }
        const shareid = window.locals?.shareid || window.yunData?.SHARE_ID || '';
        const uk = window.locals?.uk || window.yunData?.SHARE_UK || '';
        const randsk = getCookieValue('BOXCLND') || getCookieValue('randsk') || '';
        return { surl, dir, jsToken, shareid, uk, randsk };
    }

    function mapTeraboxFile(f, metaOut) {
        const name = String(f.server_filename || f.filename || 'terabox-video.mp4');
        const extMatch = name.match(/\.([a-z0-9]{2,5})$/i);
        const ext = extMatch ? extMatch[1].toLowerCase() : 'mp4';
        const isAud = ['mp3', 'm4a', 'opus', 'wav', 'aac', 'flac', 'ogg'].includes(ext);
        const isVid = ['mp4', 'mkv', 'webm', 'mov', 'avi', 'm4v', 'flv', '3gp', 'ts'].includes(ext);
        const sizeBytes = Number(f.size) || null;
        const thumb = f.thumbs?.url3 || f.thumbs?.url2 || f.thumbs?.url1 || f.thumbs?.icon || '';
        if (!metaOut.title) metaOut.title = name;
        if (!metaOut.thumbnail && thumb) metaOut.thumbnail = thumb;
        return {
            url: f.dlink,
            format: isVid || isAud ? ext : 'mp4',
            kind: isAud ? 'audio' : 'video',
            quality: 'Original',
            label: `${name} (${formatBytes(sizeBytes) || 'Direct'})`,
            height: 0,
            hasAudio: true,
            sizeBytes,
            sizeFormatted: formatBytes(sizeBytes) || 'Direct MP4',
            source: 'terabox_direct',
        };
    }

    async function extractTeraboxAsync() {
        const ctx = readTeraboxContext();
        if (!ctx.surl) return;
        const cacheKey = `${location.origin}|${ctx.surl}|${ctx.dir}`;
        if (tbCache.key === cacheKey && (Date.now() - tbCache.ts) < 60000 && tbCache.items.length > 0) {
            return;
        }
        if (tbPending) return;
        tbPending = true;
        try {
            const origin = location.origin;
            const variants = [ctx.surl, ctx.surl.replace(/^1/, '')].filter((v, i, a) => v && a.indexOf(v) === i);
            let shareInfo = null;
            let files = [];

            for (const sv of variants) {
                const infoQs = new URLSearchParams({
                    app_id: '250528', web: '1', channel: 'dubox', clienttype: '0',
                    shorturl: sv, root: ctx.dir === '/' ? '1' : '0',
                });
                if (ctx.dir !== '/') infoQs.set('dir', ctx.dir);
                if (ctx.jsToken) infoQs.set('jsToken', ctx.jsToken);
                const r = await fetch(`${origin}/api/shorturlinfo?${infoQs}`, { credentials: 'include' }).catch(() => null);
                const j = r && r.ok ? await r.json().catch(() => null) : null;
                if (j && j.errno === 0 && Array.isArray(j.list) && j.list.length > 0) {
                    shareInfo = j;
                    files = j.list;
                    break;
                }
            }

            if (files.length === 0) {
                for (const sv of variants) {
                    const listQs = new URLSearchParams({
                        app_id: '250528', web: '1', channel: 'dubox', clienttype: '0',
                        shorturl: sv, root: ctx.dir === '/' ? '1' : '0', page: '1', num: '100',
                    });
                    if (ctx.dir !== '/') listQs.set('dir', ctx.dir);
                    if (ctx.jsToken) listQs.set('jsToken', ctx.jsToken);
                    if (ctx.randsk && ctx.dir !== '/') listQs.set('sekey', ctx.randsk);
                    const r = await fetch(`${origin}/share/list?${listQs}`, { credentials: 'include' }).catch(() => null);
                    const j = r && r.ok ? await r.json().catch(() => null) : null;
                    if (j && j.errno === 0 && Array.isArray(j.list) && j.list.length > 0) {
                        shareInfo = j;
                        files = j.list;
                        break;
                    }
                }
            }

            const nonDirs = files.filter((f) => String(f.isdir) !== '1' && f.fs_id);
            const missingDlink = nonDirs.filter((f) => !f.dlink);
            const shareid = shareInfo?.shareid || ctx.shareid;
            const uk = shareInfo?.uk || ctx.uk;
            const sign = shareInfo?.sign || '';
            const timestamp = shareInfo?.timestamp || '';

            if (missingDlink.length > 0 && shareid && uk && sign && timestamp) {
                const dlQs = new URLSearchParams({
                    app_id: '250528', web: '1', channel: 'dubox', clienttype: '0',
                    sign: String(sign), timestamp: String(timestamp),
                });
                if (ctx.jsToken) dlQs.set('jsToken', ctx.jsToken);
                const form = new URLSearchParams({
                    encrypt: '0', product: 'share', uk: String(uk), primaryid: String(shareid),
                    fid_list: `[${missingDlink.map((f) => f.fs_id).join(',')}]`, type: 'nolimit',
                });
                if (ctx.randsk) form.set('extra', JSON.stringify({ sekey: ctx.randsk }));
                const dr = await fetch(`${origin}/share/download?${dlQs}`, {
                    method: 'POST', credentials: 'include',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: form.toString(),
                }).catch(() => null);
                const dj = dr && dr.ok ? await dr.json().catch(() => null) : null;
                if (dj && dj.errno === 0) {
                    const dlMap = {};
                    if (typeof dj.dlink === 'string' && dj.dlink && missingDlink[0]) {
                        dlMap[String(missingDlink[0].fs_id)] = dj.dlink;
                    }
                    for (const row of (dj.list || dj.info || (Array.isArray(dj.dlink) ? dj.dlink : []))) {
                        if (row?.fs_id && row?.dlink) dlMap[String(row.fs_id)] = row.dlink;
                    }
                    for (const f of nonDirs) {
                        if (!f.dlink && dlMap[String(f.fs_id)]) f.dlink = dlMap[String(f.fs_id)];
                    }
                }
            }

            const metaOut = { title: '', thumbnail: '', duration: null, author: uk ? `UK ${uk}` : 'TeraBox' };
            const directItems = [];
            const seen = new Set();
            for (const f of nonDirs) {
                if (f.dlink && /^https?:/i.test(f.dlink)) {
                    addUnique(directItems, seen, mapTeraboxFile(f, metaOut));
                }
            }

            if (directItems.length > 0) {
                tbCache.key = cacheKey;
                tbCache.ts = Date.now();
                tbCache.items = directItems;
                tbCache.meta = metaOut;
                window.postMessage({
                    source: MSG_OUT,
                    url: location.href,
                    platform: 'terabox',
                    meta: metaOut,
                    items: directItems,
                }, '*');
            }
        } finally {
            tbPending = false;
        }
    }

    // ------------------------------------------------------------------------
    // Platform 4: Generic HTML5 <video> / <audio> / <source> scan
    // ------------------------------------------------------------------------
    function extractHtml5Tags(items, seen) {
        const els = document.querySelectorAll('video, audio, video source, audio source');
        for (const el of els) {
            const src = el.currentSrc || el.src || el.getAttribute('src') || '';
            if (!/^https?:/i.test(src)) continue;
            const isAud = el.tagName === 'AUDIO' || el.parentElement?.tagName === 'AUDIO';
            const vh = el.videoHeight || 0;
            const isHls = src.toLowerCase().includes('.m3u8');
            const fmt = isHls ? 'm3u8' : (isAud ? 'mp3' : 'mp4');
            const q = vh > 0 ? `${vh}p` : (isAud ? 'Audio' : 'Original');
            addUnique(items, seen, {
                url: src,
                format: fmt,
                kind: isHls ? 'hls' : (isAud ? 'audio' : 'video'),
                quality: q,
                label: `${q} ${fmt.toUpperCase()}`,
                height: vh,
                hasAudio: true,
                sizeFormatted: 'HTML5 Media',
                source: 'html5_dom',
            });
        }
    }

    function runExtraction() {
        const platform = detectPlatform();
        const items = [];
        const seen = new Set();
        let meta = {
            title: getMeta('og:title') || document.title,
            thumbnail: getMeta('og:image'),
            duration: null,
            author: '',
        };

        try {
            if (platform === 'youtube') {
                meta = extractYouTube(items, seen);
            } else if (platform === 'xhamster') {
                meta = extractXhamster(items, seen);
            } else if (platform === 'xnxx') {
                meta = extractXnxx(items, seen);
            } else if (platform === 'terabox') {
                if (tbCache.items.length > 0 && tbCache.key === `${location.origin}|${readTeraboxContext().surl}|${readTeraboxContext().dir}`) {
                    tbCache.items.forEach((it) => addUnique(items, seen, it));
                    if (tbCache.meta) meta = { ...meta, ...tbCache.meta };
                }
                extractTeraboxAsync();
            } else if (['facebook', 'instagram', 'twitter'].includes(platform)) {
                meta = extractSocialInline(platform, items, seen);
            }
        } catch {
            // Never throw into the host page
        }

        extractHtml5Tags(items, seen);

        window.postMessage(
            {
                source: MSG_OUT,
                url: location.href,
                platform,
                meta,
                items,
            },
            '*',
        );
    }

    window.addEventListener('message', (event) => {
        if (event.source !== window) return;
        if (event.data && event.data.source === MSG_IN) {
            if (event.data.dynamicHosts && typeof event.data.dynamicHosts === 'object') {
                dynamicHosts = event.data.dynamicHosts;
            }
            runExtraction();
        }
    });

    // Trigger on initial load & SPA route changes (YouTube, FB, IG, X)
    let lastUrl = location.href;
    const schedule = (delay = 700) => setTimeout(runExtraction, delay);
    schedule(400);
    window.addEventListener('yt-navigate-finish', () => schedule(500));
    window.addEventListener('popstate', () => schedule(500));
    setInterval(() => {
        if (location.href !== lastUrl) {
            lastUrl = location.href;
            schedule(900);
        }
    }, 1200);
})();
