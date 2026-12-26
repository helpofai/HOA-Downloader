/**
 * ============================================================================
 * HOA Downloader Extension — Background Service Worker / Event Page
 * ============================================================================
 * Purpose:
 *   - Cross-browser MV3 core (Chrome, Edge, Brave, Opera, Vivaldi, Firefox 121+)
 *   - Live `webRequest` media sniffer (MP4, WebM, M4A, Opus, MP3, HLS .m3u8, DASH .mpd)
 *   - Native disk download manager bridge (Pause, Resume, Cancel, Show in Folder)
 *   - Hybrid HOA Downloader Server fallback client (`/api/media/resolve`, `/api/cookies/submit`)
 *
 * Security & Privacy:
 *   - Zero hardcoded secrets, cookies, or API keys.
 *   - Only reads active tab cookies when the user explicitly clicks
 *     "Send Cookie to Admin" or enables cookie forwarding for Server Resolve.
 *   - Never logs raw cookies or API keys.
 * ============================================================================
 */

const ext = globalThis.browser ?? globalThis.chrome;

const DEFAULT_SETTINGS = {
    serverUrl: 'https://downloader.helpofai.com',
    apiKey: '',
    showFloatingButton: true,
    enableNetworkSniffer: true,
    forwardCookieOnServerResolve: false,
    preferredFormat: 'ALL',
    autoOpenWasm: true,
};

const MAX_SNIFFED_PER_TAB = 25;
const MIN_DIRECT_BYTES = 60 * 1024; // Ignore tiny tracking pixels & audio pings
const UPDATE_CHECK_INTERVAL_MS = 6 * 60 * 60 * 1000; // Check website every 6 hours
const UPDATE_STORAGE_KEY = 'hoa_update_state';
const MEDIA_EXT_RE = /\.(mp4|m4v|webm|mov|mkv|m4a|mp3|opus|ogg|wav|m3u8|mpd)(?:$|\?|#)/i;
const IGNORED_SEG_RE = /\.(ts|m4s|key|vtt|srt|jpg|jpeg|png|webp|gif|svg|woff2?|css|js)(?:$|\?|#)/i;
const TRACKING_HOST_RE = /(doubleclick\.net|googlesyndication\.com|google-analytics\.com|analytics\.|pixel\.|stats\.)/i;

// ----------------------------------------------------------------------------
// 1. Cross-Browser Promise Helpers & Settings Storage
// ----------------------------------------------------------------------------
function storageGet(area, keys) {
    return new Promise((resolve) => {
        try {
            const ret = area.get(keys, (res) => resolve(res || {}));
            if (ret && typeof ret.then === 'function') {
                ret.then((r) => resolve(r || {})).catch(() => resolve({}));
            }
        } catch {
            resolve({});
        }
    });
}

function storageSet(area, obj) {
    return new Promise((resolve) => {
        try {
            const ret = area.set(obj, () => resolve());
            if (ret && typeof ret.then === 'function') {
                ret.then(() => resolve()).catch(() => resolve());
            }
        } catch {
            resolve();
        }
    });
}

async function getSettings() {
    const syncStore = ext.storage?.sync || ext.storage?.local;
    const data = await storageGet(syncStore, Object.keys(DEFAULT_SETTINGS));
    const merged = { ...DEFAULT_SETTINGS, ...data };
    merged.serverUrl = normalizeServerUrl(merged.serverUrl);
    return merged;
}

async function saveSettings(patch) {
    const syncStore = ext.storage?.sync || ext.storage?.local;
    const current = await getSettings();
    const next = { ...current, ...patch };
    next.serverUrl = normalizeServerUrl(next.serverUrl);
    await storageSet(syncStore, next);
    return next;
}

function normalizeServerUrl(raw) {
    const trimmed = String(raw || DEFAULT_SETTINGS.serverUrl).trim().replace(/\/+$/, '');
    if (!/^https?:\/\//i.test(trimmed)) {
        return DEFAULT_SETTINGS.serverUrl;
    }
    return trimmed;
}

function sanitizeFilename(rawName, fallbackExt = 'mp4') {
    const cleaned = String(rawName || 'hoa-media')
        .replace(/[<>:"/\\|?*\x00-\x1F]+/g, '_')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/[. ]+$/g, '')
        .slice(0, 120) || 'hoa-media';
    const safeExt = String(fallbackExt || 'mp4').replace(/[^a-z0-9]/gi, '').toLowerCase() || 'mp4';
    if (new RegExp(`\\.${safeExt}$`, 'i').test(cleaned)) {
        return cleaned;
    }
    return `${cleaned}.${safeExt}`;
}

function formatBytes(bytes) {
    const num = Number(bytes) || 0;
    if (num <= 0) return null;
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.min(Math.floor(Math.log(num) / Math.log(1024)), units.length - 1);
    return `${(num / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 2)} ${units[i]}`;
}

function detectPlatformFromUrl(rawUrl) {
    const u = String(rawUrl || '').toLowerCase();
    if (/(youtube\.com|youtu\.be|youtube-nocookie\.com)/.test(u)) return 'youtube';
    if (/(xhamster\d*\.(?:com|desi|name|tv|pro)|xh\.video)/.test(u)) return 'xhamster';
    if (/(facebook\.com|fb\.watch|fb\.com)/.test(u)) return 'facebook';
    if (/(terabox|1024tera|4funbox|mirrobox|nephobox|dubox|freeterabox|gibibox|terashare)/.test(u)) return 'terabox';
    if (/(instagram\.com|instagr\.am)/.test(u)) return 'instagram';
    if (/tiktok\.com/.test(u)) return 'tiktok';
    if (/(twitter\.com|x\.com)/.test(u)) return 'twitter';
    return 'auto';
}

// ----------------------------------------------------------------------------
// 2. Per-Tab Sniffed Media Registry (persisted in storage.session for MV3)
// ----------------------------------------------------------------------------
const memTabMedia = new Map();

function getSessionArea() {
    return ext.storage?.session || null;
}

async function loadTabMedia(tabId) {
    if (memTabMedia.has(tabId)) {
        return memTabMedia.get(tabId);
    }
    const sess = getSessionArea();
    if (sess) {
        const key = `hoa_tab_${tabId}`;
        const res = await storageGet(sess, [key]);
        if (Array.isArray(res[key])) {
            memTabMedia.set(tabId, res[key]);
            return res[key];
        }
    }
    return [];
}

async function persistTabMedia(tabId, list) {
    const trimmed = list.slice(0, MAX_SNIFFED_PER_TAB);
    memTabMedia.set(tabId, trimmed);
    const sess = getSessionArea();
    if (sess) {
        await storageSet(sess, { [`hoa_tab_${tabId}`]: trimmed });
    }
}

async function clearTabMedia(tabId) {
    memTabMedia.delete(tabId);
    const sess = getSessionArea();
    if (sess && typeof sess.remove === 'function') {
        try {
            sess.remove(`hoa_tab_${tabId}`);
        } catch {
            // ignore
        }
    }
    updateBadge(tabId, 0);
}

function updateBadge(tabId, count) {
    if (!ext.action || typeof tabId !== 'number' || tabId < 0) return;
    const text = count > 0 ? (count > 99 ? '99+' : String(count)) : '';
    try {
        ext.action.setBadgeText({ tabId, text });
        if (count > 0) {
            ext.action.setBadgeBackgroundColor({ tabId, color: '#10b981' });
        }
    } catch {
        // Tab may have closed
    }
}

function inferSniffedFormat(url, contentType) {
    const ct = String(contentType || '').toLowerCase();
    const u = String(url || '').toLowerCase();
    if (ct.includes('mpegurl') || /\.m3u8(?:$|\?|#)/.test(u)) return { format: 'm3u8', kind: 'hls' };
    if (ct.includes('dash+xml') || /\.mpd(?:$|\?|#)/.test(u)) return { format: 'mpd', kind: 'dash' };
    if (ct.startsWith('audio/')) {
        if (ct.includes('mp4') || ct.includes('m4a') || /\.m4a(?:$|\?|#)/.test(u)) return { format: 'm4a', kind: 'audio' };
        if (ct.includes('opus') || /\.opus(?:$|\?|#)/.test(u)) return { format: 'opus', kind: 'audio' };
        if (ct.includes('mpeg') || /\.mp3(?:$|\?|#)/.test(u)) return { format: 'mp3', kind: 'audio' };
        return { format: 'webm', kind: 'audio' };
    }
    if (ct.includes('webm') || /\.webm(?:$|\?|#)/.test(u)) return { format: 'webm', kind: 'video' };
    if (ct.includes('quicktime') || /\.mov(?:$|\?|#)/.test(u)) return { format: 'mov', kind: 'video' };
    if (ct.includes('matroska') || /\.mkv(?:$|\?|#)/.test(u)) return { format: 'mkv', kind: 'video' };
    if (ct.includes('mp4') || /\.mp4(?:$|\?|#)/.test(u)) return { format: 'mp4', kind: 'video' };
    const extMatch = u.match(MEDIA_EXT_RE);
    if (extMatch) {
        const f = extMatch[1].toLowerCase();
        const isAud = ['m4a', 'mp3', 'opus', 'ogg', 'wav'].includes(f);
        return { format: f, kind: f === 'm3u8' ? 'hls' : (f === 'mpd' ? 'dash' : (isAud ? 'audio' : 'video')) };
    }
    return null;
}

function guessQualityLabel(url) {
    const m = String(url || '').match(/(4320p|2160p|1440p|1080p|720p|480p|360p|240p|144p|8k|4k|2k)/i);
    return m ? m[1].toUpperCase() : '';
}

function stripRangeParams(url) {
    // YouTube googlevideo URLs add &range=, &ump=1, &srfvp=1 during streaming;
    // leaving them triggers HTTP 403 ("No permissions") in browser downloads.
    try {
        const parsed = new URL(url);
        if (parsed.hostname.includes('googlevideo.com')) {
            ['range', 'rn', 'rbuf', 'ump', 'srfvp', 'alr', 'reqid'].forEach((p) => parsed.searchParams.delete(p));
            return parsed.toString();
        }
        return url;
    } catch {
        return url;
    }
}

function canonicalMediaKey(url) {
    // Deduplicate YouTube googlevideo/videoplayback requests strictly by video id + itag
    // so seeking/buffering never floods the extension badge from 40 -> 99+.
    try {
        const parsed = new URL(url);
        if (parsed.hostname.includes('googlevideo.com') && parsed.pathname.includes('videoplayback')) {
            const id = parsed.searchParams.get('id') || '';
            const itag = parsed.searchParams.get('itag') || '';
            const mime = parsed.searchParams.get('mime') || '';
            if (itag) return `gv:${id}:${itag}:${mime}`;
        }
        return `${parsed.origin}${parsed.pathname}${parsed.search}`;
    } catch {
        return String(url || '').split('#')[0];
    }
}

// ----------------------------------------------------------------------------
// 2b. DeclarativeNetRequest Referer/Origin Rules (fixes CDN HTTP 403 "No permissions")
// ----------------------------------------------------------------------------
async function installHeaderRules() {
    if (!ext.declarativeNetRequest?.updateDynamicRules) return;
    const ruleConfigs = [
        { id: 9101, filter: '||googlevideo.com/', referer: 'https://www.youtube.com/', origin: 'https://www.youtube.com' },
        { id: 9102, filter: '||xhmediacdn.com/', referer: 'https://xhamster.com/' },
        { id: 9103, filter: '||xhcdn.com/', referer: 'https://xhamster.com/' },
        { id: 9104, filter: '||ahcdn.com/', referer: 'https://xhamster.com/' },
        { id: 9105, filter: '||teraboxcdn.com/', referer: 'https://www.terabox.com/' },
        { id: 9106, filter: '||baidupcs.com/', referer: 'https://www.terabox.com/' },
        { id: 9107, filter: '||fbcdn.net/', referer: 'https://www.facebook.com/' },
        // Critical: Chrome sends Origin: chrome-extension:// on background fetch(),
        // which YouTube /youtubei/v1/player rejects with HTTP 403 ("Sorry...").
        { id: 9108, filter: '||youtube.com/youtubei/v1/player', referer: 'https://www.youtube.com/', origin: 'https://www.youtube.com' },
        { id: 9109, filter: '||pcs.baidu.com/', referer: 'https://www.terabox.com/' },
        { id: 9110, filter: '||teraboxdata.com/', referer: 'https://www.terabox.com/' },
    ];
    const addRules = ruleConfigs.map((r) => {
        const requestHeaders = [{ header: 'Referer', operation: 'set', value: r.referer }];
        if (r.origin) requestHeaders.push({ header: 'Origin', operation: 'set', value: r.origin });
        return {
            id: r.id,
            priority: 1,
            action: { type: 'modifyHeaders', requestHeaders },
            condition: {
                urlFilter: r.filter,
                resourceTypes: ['other', 'xmlhttprequest', 'media', 'main_frame', 'sub_frame'],
            },
        };
    });
    try {
        await ext.declarativeNetRequest.updateDynamicRules({
            removeRuleIds: ruleConfigs.map((r) => r.id),
            addRules,
        });
    } catch {
        // Unsupported option on older browser builds
    }
}
installHeaderRules();
if (ext.runtime?.onInstalled) ext.runtime.onInstalled.addListener(() => installHeaderRules());
if (ext.runtime?.onStartup) ext.runtime.onStartup.addListener(() => installHeaderRules());

// ----------------------------------------------------------------------------
// 2c. In-Browser YouTube InnerTube IOS/ANDROID_VR Resolver (fixes 403 / No permissions)
// ----------------------------------------------------------------------------
async function resolveYouTubeInBrowser(rawUrl) {
    await installHeaderRules();
    const m = String(rawUrl || '').match(/(?:v=|youtu\.be\/|shorts\/|embed\/|live\/)([A-Za-z0-9_-]{11})/);
    if (!m) return { items: [], meta: null };
    const videoId = m[1];

    const clients = [
        {
            name: 'IOS',
            context: {
                client: {
                    clientName: 'IOS', clientVersion: '20.10.4',
                    deviceMake: 'Apple', deviceModel: 'iPhone16,2',
                    osName: 'iPhone', osVersion: '18.3.2.22D82', hl: 'en',
                },
            },
            headers: {
                'Content-Type': 'application/json',
                'X-YouTube-Client-Name': '5',
                'X-YouTube-Client-Version': '20.10.4',
            },
        },
        {
            name: 'ANDROID_VR',
            context: {
                client: {
                    clientName: 'ANDROID_VR', clientVersion: '1.56.21',
                    deviceMake: 'Oculus', deviceModel: 'Quest 3',
                    osName: 'Android', osVersion: '12L', hl: 'en',
                },
            },
            headers: {
                'Content-Type': 'application/json',
                'X-YouTube-Client-Name': '28',
                'X-YouTube-Client-Version': '1.56.21',
            },
        },
        {
            name: 'ANDROID',
            context: {
                client: {
                    clientName: 'ANDROID', clientVersion: '20.10.38',
                    androidSdkVersion: 34, hl: 'en',
                },
            },
            headers: {
                'Content-Type': 'application/json',
                'X-YouTube-Client-Name': '3',
                'X-YouTube-Client-Version': '20.10.38',
            },
        },
    ];

    const items = [];
    const seen = new Set();
    let meta = null;

    for (const c of clients) {
        try {
            const resp = await fetch('https://www.youtube.com/youtubei/v1/player?prettyPrint=false', {
                method: 'POST',
                headers: c.headers,
                body: JSON.stringify({
                    videoId,
                    context: c.context,
                    contentCheckOk: true,
                    racyCheckOk: true,
                }),
            });
            if (!resp.ok) continue;
            const json = await resp.json().catch(() => null);
            if (!json) continue;

            const details = json.videoDetails || {};
            if (!meta && details.title) {
                const thumbs = details.thumbnail?.thumbnails || [];
                const lenSec = Number(details.lengthSeconds) || 0;
                const h = Math.floor(lenSec / 3600);
                const min = Math.floor((lenSec % 3600) / 60);
                const sec = lenSec % 60;
                meta = {
                    title: details.title,
                    author: details.author || '',
                    thumbnail: thumbs.length ? thumbs[thumbs.length - 1].url : '',
                    durationSeconds: lenSec || null,
                    duration: lenSec ? (h > 0 ? `${h}:${String(min).padStart(2, '0')}:${String(sec).padStart(2, '0')}` : `${min}:${String(sec).padStart(2, '0')}`) : null,
                };
            }

            const sd = json.streamingData || {};
            const fmts = [
                ...(Array.isArray(sd.formats) ? sd.formats.map((f) => ({ ...f, _muxed: true })) : []),
                ...(Array.isArray(sd.adaptiveFormats) ? sd.adaptiveFormats.map((f) => ({ ...f, _muxed: false })) : []),
            ];

            for (const f of fmts) {
                if (!f.url || seen.has(f.url)) continue;
                seen.add(f.url);
                const mime = String(f.mimeType || '');
                const baseMime = mime.split(';')[0].trim();
                const isAudio = baseMime.startsWith('audio/');
                const format = baseMime.includes('webm') ? (isAudio ? 'opus' : 'webm') : (isAudio ? 'm4a' : 'mp4');
                const height = Number(f.height) || 0;
                const fps = Number(f.fps) || 0;
                const kbps = f.bitrate ? Math.round(Number(f.bitrate) / 1000) : 0;
                const tier = height >= 4320 ? '8K' : height >= 2160 ? '4K' : height >= 1440 ? '2K' : (height > 0 ? `${height}p` : '');
                const qLabel = isAudio ? `${kbps || 128} kbps` : (tier || f.qualityLabel || 'Video');
                const sizeBytes = Number(f.contentLength) || null;
                const codecMatch = mime.match(/codecs="([^"]+)"/);

                items.push({
                    url: stripRangeParams(f.url),
                    format,
                    kind: isAudio ? 'audio' : 'video',
                    quality: qLabel,
                    qualityTier: tier || (isAudio ? 'AUDIO' : 'ORIG'),
                    label: isAudio
                        ? `${qLabel} ${format.toUpperCase()} (Direct Audio)`
                        : `${qLabel}${fps >= 50 ? ` ${fps}fps` : ''} ${format.toUpperCase()}${f._muxed ? ' • A+V' : ' • Video'}`,
                    height,
                    fps: fps || null,
                    bitrateKbps: kbps || null,
                    hasAudio: isAudio || !!f._muxed,
                    sizeBytes,
                    sizeFormatted: formatBytes(sizeBytes) || (f._muxed ? 'Muxed' : 'Adaptive'),
                    codec: codecMatch ? codecMatch[1] : '',
                    source: 'youtube_direct',
                });
            }
        } catch {
            // Try next client
        }
    }

    return { items, meta };
}

// ----------------------------------------------------------------------------
// 3. Live `webRequest` Network Sniffer (catches HLS/MP4/Audio across all sites)
// ----------------------------------------------------------------------------
let snifferEnabledCache = true;
getSettings().then((s) => { snifferEnabledCache = !!s.enableNetworkSniffer; });

if (ext.webRequest && ext.webRequest.onHeadersReceived) {
    ext.webRequest.onHeadersReceived.addListener(
        (details) => {
            if (!snifferEnabledCache) return;
            if (!details || details.tabId < 0 || !details.url || !/^https?:/i.test(details.url)) return;
            if (TRACKING_HOST_RE.test(details.url) || IGNORED_SEG_RE.test(details.url)) return;
            // Skip YouTube SABR/UMP streaming chunks; resolveYouTubeInBrowser() supplies clean HTTP 200 URLs
            if (details.url.includes('googlevideo.com/videoplayback') && /[?&](?:ump|srfvp)=1\b/i.test(details.url)) return;

            const headers = details.responseHeaders || [];
            let contentType = '';
            let contentLength = 0;
            for (const h of headers) {
                const name = String(h.name || '').toLowerCase();
                if (name === 'content-type') contentType = String(h.value || '').toLowerCase();
                if (name === 'content-length') contentLength = parseInt(String(h.value || '0'), 10) || 0;
                if (name === 'content-range') {
                    const totalMatch = String(h.value || '').match(/\/(\d+)$/);
                    if (totalMatch) contentLength = Math.max(contentLength, parseInt(totalMatch[1], 10) || 0);
                }
            }

            const isMediaMime = contentType.startsWith('video/')
                || contentType.startsWith('audio/')
                || contentType.includes('mpegurl')
                || contentType.includes('dash+xml');
            const isMediaExt = MEDIA_EXT_RE.test(details.url);
            if (!isMediaMime && !isMediaExt) return;

            const inferred = inferSniffedFormat(details.url, contentType);
            if (!inferred) return;

            // Skip tiny direct chunks (keep playlists even when small)
            if (inferred.kind !== 'hls' && inferred.kind !== 'dash' && contentLength > 0 && contentLength < MIN_DIRECT_BYTES) {
                return;
            }

            const cleanUrl = stripRangeParams(details.url);
            const dedupKey = canonicalMediaKey(cleanUrl);

            (async () => {
                const list = await loadTabMedia(details.tabId);
                if (list.some((item) => item.dedupKey === dedupKey)) {
                    return;
                }
                const quality = guessQualityLabel(cleanUrl) || (inferred.kind === 'hls' ? 'HLS' : inferred.format.toUpperCase());
                const entry = {
                    id: `sn_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`,
                    dedupKey,
                    url: cleanUrl,
                    format: inferred.format,
                    kind: inferred.kind,
                    quality,
                    label: inferred.kind === 'hls'
                        ? `${quality} Playlist (M3U8)`
                        : `${quality} ${inferred.format.toUpperCase()}`,
                    sizeBytes: contentLength || null,
                    sizeFormatted: formatBytes(contentLength) || (inferred.kind === 'hls' ? 'Adaptive HLS' : 'Direct Stream'),
                    mimeType: contentType.split(';')[0] || '',
                    source: 'sniffed',
                    detectedAt: Date.now(),
                };
                list.unshift(entry);
                await persistTabMedia(details.tabId, list);
                updateBadge(details.tabId, list.length);
            })();
        },
        { urls: ['<all_urls>'] },
        ['responseHeaders'],
    );
}

if (ext.tabs && ext.tabs.onUpdated) {
    ext.tabs.onUpdated.addListener((tabId, changeInfo) => {
        if (changeInfo.status === 'loading' && changeInfo.url) {
            clearTabMedia(tabId);
        }
    });
}
if (ext.tabs && ext.tabs.onRemoved) {
    ext.tabs.onRemoved.addListener((tabId) => clearTabMedia(tabId));
}

// ----------------------------------------------------------------------------
// 4. Active Tab Cookie Reader (ONLY invoked on explicit user action)
// ----------------------------------------------------------------------------
async function readCookiesForUrl(targetUrl) {
    if (!ext.cookies || !targetUrl || !/^https?:/i.test(targetUrl)) {
        return '';
    }
    try {
        const list = await new Promise((resolve) => {
            const ret = ext.cookies.getAll({ url: targetUrl }, (cookies) => resolve(cookies || []));
            if (ret && typeof ret.then === 'function') {
                ret.then((c) => resolve(c || [])).catch(() => resolve([]));
            }
        });
        if (!Array.isArray(list) || list.length === 0) return '';
        return list.map((c) => `${c.name}=${c.value}`).join('; ');
    } catch {
        return '';
    }
}

// ----------------------------------------------------------------------------
// 5. Hybrid HOA Downloader API Client
// ----------------------------------------------------------------------------
async function resolveViaHoaServer(targetUrl, tabUrl, forceCookieForward = false) {
    const settings = await getSettings();
    const endpoint = `${settings.serverUrl}/api/media/resolve`;
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    };
    if (settings.apiKey) {
        headers['X-API-Key'] = settings.apiKey;
    }

    const body = {
        url: targetUrl,
        platform: detectPlatformFromUrl(targetUrl),
    };
    if (forceCookieForward || settings.forwardCookieOnServerResolve) {
        const cookieStr = await readCookiesForUrl(tabUrl || targetUrl);
        if (cookieStr) {
            body.cookie = cookieStr;
        }
    }

    const resp = await fetch(endpoint, {
        method: 'POST',
        headers,
        body: JSON.stringify(body),
    });
    const json = await resp.json().catch(() => ({}));
    if (!resp.ok || !json.success) {
        throw new Error(json.error || `HOA Server returned HTTP ${resp.status}.`);
    }
    return {
        serverUrl: settings.serverUrl,
        data: json.data || {},
    };
}

async function submitCookieToHoaAdmin(tabUrl) {
    const settings = await getSettings();
    const cookieStr = await readCookiesForUrl(tabUrl);
    if (!cookieStr || cookieStr.length < 8) {
        throw new Error('No active cookies found for this site. Sign in first, then try again.');
    }
    const platform = detectPlatformFromUrl(tabUrl);
    const resp = await fetch(`${settings.serverUrl}/api/cookies/submit`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            ...(settings.apiKey ? { 'X-API-Key': settings.apiKey } : {}),
        },
        body: JSON.stringify({
            platform,
            url: tabUrl,
            cookie: cookieStr,
        }),
    });
    const json = await resp.json().catch(() => ({}));
    if (!resp.ok || !json.success) {
        throw new Error(json.error || json.message || `Cookie submission failed (HTTP ${resp.status}).`);
    }
    return json;
}

// ----------------------------------------------------------------------------
// 6. Native Browser Downloads Bridge (zero RAM cap, supports 5h+ GB files)
// ----------------------------------------------------------------------------
// Pre-flight 1-byte probe at ~50% offset for googlevideo.com URLs.
// YouTube's PO-Token gate allows the first ~3-5% and returns HTTP 403 text/plain
// past that, causing Chrome to save a broken ".txt" ("Couldn't download - No permissions").
async function verifyYouTubeDownloadable(url) {
    let parsed;
    try { parsed = new URL(url); } catch { return; }
    if (!parsed.hostname.includes('googlevideo.com')) return;
    const clen = parseInt(parsed.searchParams.get('clen') || '0', 10) || 0;
    const probeOffset = clen > 1048576 ? Math.floor(clen * 0.5) : 524288;
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), 5000);
    try {
        const resp = await fetch(url, {
            method: 'GET',
            headers: { Range: `bytes=${probeOffset}-${probeOffset}` },
            signal: ctrl.signal,
        });
        const ct = (resp.headers.get('content-type') || '').toLowerCase();
        if (resp.status === 403 || (resp.status >= 400 && ct.includes('text/plain'))) {
            throw new Error('YouTube PO-Token blocked this direct stream (HTTP 403). Use yt-dlp on your PC (free, no VPS) or click "Resolve via HOA Server" with a YouTube cookie.');
        }
    } catch (err) {
        if (err && /PO-Token blocked/i.test(err.message)) throw err;
        // Fail open on transient network abort so legitimate downloads still proceed
    } finally {
        clearTimeout(timer);
    }
}

async function startBrowserDownload(url, filename, format) {
    if (!url || !/^https?:/i.test(url)) {
        throw new Error('Invalid download URL.');
    }
    await verifyYouTubeDownloadable(url);
    return new Promise((resolve, reject) => {
        const safeName = sanitizeFilename(filename, format || 'mp4');
        try {
            const ret = ext.downloads.download(
                { url, filename: safeName, saveAs: false, conflictAction: 'uniquify' },
                (downloadId) => {
                    const lastErr = ext.runtime?.lastError;
                    if (lastErr || downloadId === undefined) {
                        reject(new Error(lastErr?.message || 'Browser refused to start download.'));
                    } else {
                        resolve({ downloadId, filename: safeName });
                    }
                },
            );
            if (ret && typeof ret.then === 'function') {
                ret.then((id) => resolve({ downloadId: id, filename: safeName }))
                    .catch((err) => reject(err));
            }
        } catch (err) {
            reject(err);
        }
    });
}

function searchRecentDownloads(limit = 12) {
    return new Promise((resolve) => {
        try {
            const query = { orderBy: ['-startTime'], limit };
            const ret = ext.downloads.search(query, (items) => resolve(items || []));
            if (ret && typeof ret.then === 'function') {
                ret.then((items) => resolve(items || [])).catch(() => resolve([]));
            }
        } catch {
            resolve([]);
        }
    });
}

// ----------------------------------------------------------------------------
// 6b. Website-Only Live Update Checker (no GitHub API calls)
// ----------------------------------------------------------------------------
function getLocalVersion() {
    return String(ext.runtime?.getManifest?.()?.version || '2.0.0');
}

function compareVersions(a, b) {
    const pa = String(a || '0').replace(/[^0-9.]/g, '').split('.').map((n) => parseInt(n, 10) || 0);
    const pb = String(b || '0').replace(/[^0-9.]/g, '').split('.').map((n) => parseInt(n, 10) || 0);
    const len = Math.max(pa.length, pb.length, 3);
    for (let i = 0; i < len; i++) {
        const diff = (pa[i] || 0) - (pb[i] || 0);
        if (diff !== 0) return diff;
    }
    return 0;
}

function isFirefoxRuntime() {
    return /firefox/i.test(globalThis.navigator?.userAgent || '');
}

async function checkForExtensionUpdate(force = false) {
    const localVersion = getLocalVersion();
    const localStore = ext.storage?.local;
    const saved = localStore ? (await storageGet(localStore, [UPDATE_STORAGE_KEY]))[UPDATE_STORAGE_KEY] : null;
    const now = Date.now();

    if (!force && saved && saved.checkedAt && (now - saved.checkedAt) < UPDATE_CHECK_INTERVAL_MS) {
        return {
            ...saved,
            localVersion,
            updateAvailable: compareVersions(saved.latestVersion, localVersion) > 0,
        };
    }

    const settings = await getSettings();
    const resp = await fetch(`${settings.serverUrl}/api/extension/version`, { method: 'GET', cache: 'no-store' });
    const json = await resp.json().catch(() => ({}));
    if (!resp.ok || !json.version) {
        throw new Error(`Could not check updates (HTTP ${resp.status}).`);
    }

    const latestVersion = String(json.version);
    const dismissedVersion = saved?.dismissedVersion || null;
    const downloadUrl = isFirefoxRuntime()
        ? (json.firefox_url || `${settings.serverUrl}/extension/download?browser=firefox`)
        : (json.chromium_url || `${settings.serverUrl}/extension/download`);

    const state = {
        localVersion,
        latestVersion,
        updateAvailable: compareVersions(latestVersion, localVersion) > 0,
        downloadUrl,
        chromiumUrl: json.chromium_url || `${settings.serverUrl}/extension/download`,
        firefoxUrl: json.firefox_url || `${settings.serverUrl}/extension/download?browser=firefox`,
        pageUrl: json.page_url || `${settings.serverUrl}/extension`,
        notes: String(json.notes || ''),
        supportedHosts: json.supported_hosts || null,
        dismissedVersion: dismissedVersion === latestVersion ? dismissedVersion : null,
        checkedAt: now,
    };

    if (localStore) {
        await storageSet(localStore, { [UPDATE_STORAGE_KEY]: state });
    }
    return state;
}

async function dismissUpdateVersion(version) {
    const localStore = ext.storage?.local;
    if (!localStore) return null;
    const saved = (await storageGet(localStore, [UPDATE_STORAGE_KEY]))[UPDATE_STORAGE_KEY] || {};
    const next = { ...saved, dismissedVersion: String(version || '') };
    await storageSet(localStore, { [UPDATE_STORAGE_KEY]: next });
    return next;
}

// ----------------------------------------------------------------------------
// 7. Message Router (handles requests from content.js, popup.js, options.js)
// ----------------------------------------------------------------------------
ext.runtime.onMessage.addListener((msg, sender, sendResponse) => {
    if (!msg || typeof msg.type !== 'string') return false;
    if (sender?.id && sender.id !== ext.runtime.id) return false;

    const handle = async () => {
        const senderTabId = sender?.tab?.id ?? msg.tabId ?? -1;

        switch (msg.type) {
            case 'HOA_GET_SETTINGS':
                return { ok: true, settings: await getSettings() };

            case 'HOA_SAVE_SETTINGS': {
                const updated = await saveSettings(msg.settings || {});
                snifferEnabledCache = !!updated.enableNetworkSniffer;
                return { ok: true, settings: updated };
            }

            case 'HOA_RESET_SETTINGS': {
                const syncStore = ext.storage?.sync || ext.storage?.local;
                await storageSet(syncStore, { ...DEFAULT_SETTINGS });
                snifferEnabledCache = !!DEFAULT_SETTINGS.enableNetworkSniffer;
                return { ok: true, settings: { ...DEFAULT_SETTINGS } };
            }

            case 'HOA_CLEAR_ALL_CACHE': {
                memTabMedia.clear();
                const sess = getSessionArea();
                if (sess && typeof sess.clear === 'function') {
                    try { await sess.clear(); } catch {}
                }
                const localStore = ext.storage?.local;
                if (localStore && typeof localStore.remove === 'function') {
                    try { await localStore.remove(['hoa_drawer_pos', 'hoa_fab_pos', UPDATE_STORAGE_KEY]); } catch {}
                }
                return { ok: true };
            }

            case 'HOA_GET_TAB_MEDIA': {
                if (senderTabId < 0) return { ok: true, items: [] };
                return { ok: true, items: await loadTabMedia(senderTabId) };
            }

            case 'HOA_CLEAR_TAB_MEDIA': {
                if (senderTabId >= 0) await clearTabMedia(senderTabId);
                return { ok: true };
            }

            case 'HOA_REPORT_MEDIA_COUNT': {
                if (senderTabId >= 0) {
                    const sniffed = await loadTabMedia(senderTabId);
                    updateBadge(senderTabId, Math.max(Number(msg.count) || 0, sniffed.length));
                }
                return { ok: true };
            }

            case 'HOA_START_DOWNLOAD':
                return { ok: true, ...(await startBrowserDownload(msg.url, msg.filename, msg.format)) };

            case 'HOA_GET_DOWNLOADS':
                return { ok: true, downloads: await searchRecentDownloads(msg.limit || 12) };

            case 'HOA_PAUSE_DOWNLOAD':
                await ext.downloads.pause(Number(msg.downloadId));
                return { ok: true };

            case 'HOA_RESUME_DOWNLOAD':
                await ext.downloads.resume(Number(msg.downloadId));
                return { ok: true };

            case 'HOA_CANCEL_DOWNLOAD':
                await ext.downloads.cancel(Number(msg.downloadId));
                return { ok: true };

            case 'HOA_SHOW_DOWNLOAD':
                ext.downloads.show(Number(msg.downloadId));
                return { ok: true };

            case 'HOA_RESOLVE_VIA_SERVER':
                return {
                    ok: true,
                    ...(await resolveViaHoaServer(msg.url, msg.tabUrl || sender?.tab?.url, !!msg.forwardCookie)),
                };

            case 'HOA_CONVERT_VIA_SERVER': {
                const reqFmt = String(msg.targetFormat || 'mp3').toLowerCase();
                const reqBitrate = String(msg.bitrate || '').replace(/\D+/g, '');
                const settings = await getSettings();
                const webFallback = `${settings.serverUrl}/?url=${encodeURIComponent(msg.url)}&autoconvert=1&format=${encodeURIComponent(reqFmt)}${reqBitrate ? `&bitrate=${encodeURIComponent(reqBitrate)}` : ''}`;

                let resolved;
                try {
                    resolved = await resolveViaHoaServer(msg.url, msg.tabUrl || sender?.tab?.url, !!msg.forwardCookie);
                } catch (err) {
                    return { ok: false, wasmHandoff: false, webFallback, error: err?.message || 'HOA Server resolve failed.' };
                }
                const data = resolved.data || {};
                let dlUrl = null;
                let dlExt = reqFmt;

                if (['mp3', 'm4a', 'opus', 'wav'].includes(reqFmt)) {
                    const auds = Array.isArray(data.audio_formats) ? data.audio_formats : [];
                    const match = auds.find((a) => String(a.format || '').toLowerCase() === reqFmt
                        && (!reqBitrate || String(a.bitrate || '').includes(reqBitrate))
                        && a.download_url)
                        || auds.find((a) => String(a.format || '').toLowerCase() === reqFmt && a.download_url);
                    if (match) {
                        dlUrl = match.download_url;
                        dlExt = match.format || reqFmt;
                    }
                } else {
                    const containers = Array.isArray(data.video_containers) ? data.video_containers : [];
                    const cMatch = containers.find((c) => String(c.format || '').toLowerCase() === reqFmt && c.download_url);
                    if (cMatch) {
                        dlUrl = cMatch.download_url;
                        dlExt = cMatch.format || reqFmt;
                    } else {
                        const vqs = (Array.isArray(data.video_qualities) ? data.video_qualities : [])
                            .filter((q) => q.download_url && String(q.format || '').toLowerCase() !== 'm3u8' && q.source_type !== 'terabox_hls');
                        const qMatch = vqs.find((q) => String(q.format || '').toLowerCase() === reqFmt);
                        if (qMatch) {
                            dlUrl = qMatch.download_url;
                            dlExt = qMatch.format || reqFmt;
                        } else {
                            const files = Array.isArray(data.files) ? data.files : [];
                            const fMatch = files.find((f) => !f.is_dir && f.download_url
                                && String(f.extension || '').toLowerCase() === reqFmt);
                            if (fMatch) {
                                dlUrl = fMatch.download_url;
                                dlExt = fMatch.extension || reqFmt;
                            }
                        }
                    }
                }

                if (!dlUrl) {
                    return {
                        ok: false,
                        wasmHandoff: true,
                        webFallback,
                        error: `No server FFmpeg link for ${reqFmt.toUpperCase()}${reqBitrate ? ` ${reqBitrate}kbps` : ''} — opening HOA Web Browser WASM converter...`,
                    };
                }
                const title = data.metadata?.title || msg.title || 'hoa-media';
                const suffix = reqBitrate ? `_${reqBitrate}kbps` : '';
                const started = await startBrowserDownload(dlUrl, `${title.slice(0, 72)}${suffix}`, dlExt);
                return { ok: true, ...started, format: dlExt };
            }

            case 'HOA_SUBMIT_COOKIE_TO_ADMIN':
                return {
                    ok: true,
                    result: await submitCookieToHoaAdmin(msg.tabUrl || sender?.tab?.url || ''),
                };

            case 'HOA_TEST_SERVER': {
                const target = normalizeServerUrl(msg.serverUrl || (await getSettings()).serverUrl);
                const resp = await fetch(`${target}/api/health`, { method: 'GET' });
                const json = await resp.json().catch(() => ({}));
                if (!resp.ok || !json.success) {
                    throw new Error(`Health check failed (HTTP ${resp.status}).`);
                }
                return { ok: true, health: json, serverUrl: target };
            }

            case 'HOA_OPEN_OPTIONS':
                if (ext.runtime.openOptionsPage) ext.runtime.openOptionsPage();
                return { ok: true };

            case 'HOA_OPEN_URL':
                if (msg.url && /^https?:/i.test(msg.url)) {
                    ext.tabs.create({ url: msg.url });
                }
                return { ok: true };

            case 'HOA_CHECK_UPDATE':
                return { ok: true, update: await checkForExtensionUpdate(!!msg.force) };

            case 'HOA_DISMISS_UPDATE':
                return { ok: true, update: await dismissUpdateVersion(msg.version) };

            case 'HOA_RESOLVE_YOUTUBE_DIRECT':
                return { ok: true, ...(await resolveYouTubeInBrowser(msg.url || sender?.tab?.url || '')) };

            case 'HOA_FETCH_HLS_RESOURCE': {
                const targetUrl = String(msg.url || '');
                if (!/^https?:/i.test(targetUrl)) {
                    throw new Error('Invalid HLS resource URL.');
                }
                await installHeaderRules();
                const reqHeaders = {};
                if (msg.range) reqHeaders.Range = String(msg.range);
                const resp = await fetch(targetUrl, {
                    method: 'GET',
                    headers: reqHeaders,
                    credentials: 'include',
                });
                if (!resp.ok) {
                    throw new Error(`HLS fetch failed (HTTP ${resp.status}).`);
                }
                const contentType = resp.headers.get('content-type') || '';
                if (msg.mode === 'text') {
                    return { ok: true, mode: 'text', text: await resp.text(), finalUrl: resp.url || targetUrl, contentType };
                }
                const bytes = new Uint8Array(await resp.arrayBuffer());
                let bin = '';
                const chunk = 0x8000;
                for (let i = 0; i < bytes.length; i += chunk) {
                    bin += String.fromCharCode(...bytes.subarray(i, i + chunk));
                }
                return { ok: true, mode: 'bytes', base64: btoa(bin), contentType };
            }

            default:
                return { ok: false, error: `Unknown message type: ${msg.type}` };
        }
    };

    handle()
        .then((res) => sendResponse(res))
        .catch((err) => sendResponse({ ok: false, error: err?.message || String(err) }));

    return true; // keep async message channel open
});
