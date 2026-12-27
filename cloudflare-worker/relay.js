/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader — Cloudflare Worker Upstream Relay
 * ============================================================================
 * Purpose:
 *   Forwards approved upstream HTTP requests (TeraBox, YouTube, Instagram,
 *   TikTok, X/Twitter, Facebook, xHamster) through Cloudflare edge IPs.
 *
 * Security:
 *   - Constant-time `X-Relay-Secret` authentication (when RELAY_SECRET is set)
 *   - Strict domain allowlist (`ALLOWED_TARGET_SUFFIXES`) against SSRF
 *   - Manual redirect validation on every hop (blocks open-redirect SSRF)
 *   - Strips sensitive/hop-by-hop headers before forwarding upstream
 *
 * Setup:
 *   wrangler secret put RELAY_SECRET
 *   NOTE: `app/Services/RelaySyncService.php` auto-syncs ALLOWED_TARGET_SUFFIXES.
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// 1. Multi-Platform SSRF Domain Allowlist
//    Only URLs matching these host suffixes (or XHAMSTER_MIRROR_REGEX) are allowed.
// ----------------------------------------------------------------------------
const ALLOWED_TARGET_SUFFIXES = [
    // --- TeraBox (TB) — Main domains, short-link & mirror hosts ---
    'terabox.com',
    'terabox.app',
    'terabox.club',
    'teraboxapp.com',
    'teraboxlink.com',
    'teraboxshare.com',
    'terasharelink.com',
    'terasharefile.com',
    'terafileshare.com',
    'terabox1.com',
    'terabox2.com',
    '1024terabox.com',
    '1024tera.com',
    '4funbox.com',
    '4funbox.co',
    'mirrobox.com',
    'nephobox.com',
    'momerybox.com',
    'tibibox.com',
    'freeterabox.com',
    'gibibox.com',
    'box-links.com',
    'dubox.com',
    'www.1024terabox.com',
    'dm.1024terabox.com',
    'www.1024tera.com',
    'dm.terabox.app',
    'www.terabox.com',
    'www.teraboxapp.com',
    'www.terabox.app',
    'dm.1024tera.com',
    // --- YouTube (YT) — Watch, Shorts, Embed & Media CDN ---
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtu.be',
    'googlevideo.com',
    'ytimg.com',
    // --- Instagram (IG) — Pages & CDN ---
    'instagram.com',
    'www.instagram.com',
    'instagr.am',
    'cdninstagram.com',
    // --- TikTok (TT) — Pages, short links & CDN ---
    'tiktok.com',
    'www.tiktok.com',
    'vm.tiktok.com',
    'vt.tiktok.com',
    'tiktokcdn.com',
    'tiktokv.com',
    'musical.ly',
    // --- X / Twitter (X) — Posts, short links & media CDN ---
    'x.com',
    'www.x.com',
    'twitter.com',
    'www.twitter.com',
    'mobile.twitter.com',
    't.co',
    'twimg.com',
    // --- Facebook (FB) — Watch, Reels, mbasic & short links ---
    'facebook.com',
    'www.facebook.com',
    'm.facebook.com',
    'mbasic.facebook.com',
    'web.facebook.com',
    'fb.watch',
    'www.fb.watch',
    'fb.com',
    'www.fb.com',
    // --- xHamster (XH) — Main site & regional mirrors ---
    'xhamster.com',
    'www.xhamster.com',
    'm.xhamster.com',
    'xhamster19.com',
    'www.xhamster19.com',
    'xhamster18.com',
    'xhamster42.com',
    'xhamster43.com',
    'xhamster.desi',
    'xhamsterlive.com',
    'xh.video',
    // --- XNXX — Main site & multi-domain mirrors ---
    'xnxx.com',
    'www.xnxx.com',
    'm.xnxx.com',
    'xnxx2.com',
    'www.xnxx2.com',
    'xnxx3.com',
    'www.xnxx3.com',
    'xnxx.tv',
    'www.xnxx.tv',
    'xnxx.health',
    'xnxx.es',
    'xnxx.dev',
    'xnxx.gold',
    'xnxx.club',
    'xnxx.place',
    // --- Shared Media CDNs & Extra Platform Hosts ---
    'teraboxcdn.com',
    'teraboxcdn.net',
    'terabox.fun',
    '1024terabox.app',
    'baidupcs.com',
    'duboxcdn.com',
    'youtube-nocookie.com',
    'fbcdn.net',
    'fbsbx.com',
    'xhmediacdn.com',
    'xhcdn.com',
    'ahcdn.com',
    'xnxx-cdn.com',
    'xvideos-cdn.com',
];

// ----------------------------------------------------------------------------
// 2. xHamster Detection & Default Browser Headers
//    xHamster rejects bare requests; apply desktop headers when caller omits them.
// ----------------------------------------------------------------------------
const XHAMSTER_HOST_SUFFIXES = [
    'xhamster.com',
    'xhamster19.com',
    'xhamster18.com',
    'xhamster42.com',
    'xhamster43.com',
    'xhamster.desi',
    'xhamsterlive.com',
    'xh.video',
];

const XHAMSTER_MIRROR_REGEX = /^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i;
const XNXX_MIRROR_REGEX = /^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i;

const XHAMSTER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const XHAMSTER_REFERER = 'https://www.xhamster.com/';

// ----------------------------------------------------------------------------
// 3. Allowlist, Security & Header Sanitization Helpers
// ----------------------------------------------------------------------------
function hostMatchesSuffixes(hostname, suffixes) {
    const host = hostname.toLowerCase();
    return suffixes.some((s) => host === s || host.endsWith('.' + s));
}

/** Check URL scheme (http/https only) and domain suffix against SSRF allowlist. */
function isAllowedTarget(rawUrl) {
    try {
        const parsed = new URL(rawUrl);
        if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') return false;
        const host = parsed.hostname.toLowerCase();
        return hostMatchesSuffixes(host, ALLOWED_TARGET_SUFFIXES) || XHAMSTER_MIRROR_REGEX.test(host) || XNXX_MIRROR_REGEX.test(host);
    } catch {
        return false;
    }
}

/** Check whether the target belongs to xHamster or one of its numbered mirrors. */
function isXhamsterUrl(rawUrl) {
    try {
        const host = new URL(rawUrl).hostname.toLowerCase();
        return hostMatchesSuffixes(host, XHAMSTER_HOST_SUFFIXES) || XHAMSTER_MIRROR_REGEX.test(host);
    } catch {
        return false;
    }
}

/** Constant-time string comparison to prevent timing side-channel attacks on RELAY_SECRET. */
function timingSafeEqual(a, b) {
    if (typeof a !== 'string' || typeof b !== 'string' || a.length !== b.length) return false;
    let diff = 0;
    for (let i = 0; i < a.length; i++) {
        diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
    }
    return diff === 0;
}

/** Strip hop-by-hop and sensitive client headers before sending upstream. */
function sanitizeUpstreamHeaders(rawHeaders) {
    const blocked = new Set(['host', 'x-relay-secret', 'cf-connecting-ip', 'x-forwarded-for', 'content-length']);
    const clean = {};
    for (const [k, v] of Object.entries(rawHeaders || {})) {
        if (!blocked.has(k.toLowerCase()) && v !== undefined && v !== null) {
            clean[k] = String(v);
        }
    }
    return clean;
}

/**
 * Follow HTTP redirects manually (up to maxHops), validating every Location hop
 * against the allowlist so an upstream 30x cannot pivot to internal/private IPs.
 */
async function fetchWithAllowedRedirects(initialUrl, init, maxHops = 5) {
    let currentUrl = initialUrl;
    let currentMethod = init.method || 'GET';
    let currentBody = init.body;

    for (let hop = 0; hop <= maxHops; hop++) {
        const resp = await fetch(currentUrl, {
            ...init,
            method: currentMethod,
            body: currentMethod === 'POST' ? currentBody : undefined,
            redirect: 'manual',
        });

        if (![301, 302, 303, 307, 308].includes(resp.status)) {
            return { resp, finalUrl: currentUrl };
        }

        const loc = resp.headers.get('location');
        if (!loc || hop === maxHops) {
            return { resp, finalUrl: currentUrl };
        }

        let nextUrl;
        try {
            nextUrl = new URL(loc, currentUrl).toString();
        } catch {
            return { resp, finalUrl: currentUrl };
        }

        if (!isAllowedTarget(nextUrl)) {
            throw new Error(`Redirect target blocked by allowlist: ${new URL(nextUrl).hostname}`);
        }

        if (resp.status === 303 || ((resp.status === 301 || resp.status === 302) && currentMethod === 'POST')) {
            currentMethod = 'GET';
            currentBody = undefined;
        }
        currentUrl = nextUrl;
    }

    throw new Error('Too many redirects');
}

// ----------------------------------------------------------------------------
// 4. Cloudflare Worker Request Handler
//    GET/HEAD -> health JSON | POST -> authenticated JSON or raw stream relay
// ----------------------------------------------------------------------------
export default {
    async fetch(request, env) {
        // Health check endpoint (used by /admin#proxies "Test" button)
        if (request.method !== 'POST') {
            return Response.json({
                ok: true,
                service: 'terabox-cf-relay',
                allowlist_count: ALLOWED_TARGET_SUFFIXES.length,
            });
        }

        // Reject unauthenticated POST requests when RELAY_SECRET is configured
        if (env.RELAY_SECRET && !timingSafeEqual(request.headers.get('X-Relay-Secret') || '', String(env.RELAY_SECRET))) {
            return Response.json({ error: 'Unauthorized relay request' }, { status: 401 });
        }

        let payload;
        try {
            payload = await request.json();
        } catch {
            return Response.json({ error: 'Invalid JSON body' }, { status: 400 });
        }

        const targetUrl = String(payload?.url || '');
        if (!isAllowedTarget(targetUrl)) {
            let blockedHost = '';
            try {
                blockedHost = new URL(targetUrl).hostname;
            } catch {
                blockedHost = 'invalid-url';
            }
            return Response.json(
                { error: `Target host is not in HOA Downloader allowlist: ${blockedHost}` },
                { status: 403 }
            );
        }

        const method = ['GET', 'POST', 'HEAD'].includes(String(payload?.method || 'GET').toUpperCase())
            ? String(payload.method).toUpperCase()
            : 'GET';

        const upstreamHeaders = sanitizeUpstreamHeaders(payload?.headers);
        const isXh = isXhamsterUrl(targetUrl);

        if (isXh) {
            if (!upstreamHeaders['User-Agent'] && !upstreamHeaders['user-agent']) {
                upstreamHeaders['User-Agent'] = XHAMSTER_USER_AGENT;
            }
            if (!upstreamHeaders['Referer'] && !upstreamHeaders['referer']) {
                upstreamHeaders['Referer'] = XHAMSTER_REFERER;
            }
            if (!upstreamHeaders['Accept'] && !upstreamHeaders['accept']) {
                upstreamHeaders['Accept'] = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
            }
            if (!upstreamHeaders['Accept-Language'] && !upstreamHeaders['accept-language']) {
                upstreamHeaders['Accept-Language'] = 'en-US,en;q=0.9';
            }
            if (!upstreamHeaders['Upgrade-Insecure-Requests']) {
                upstreamHeaders['Upgrade-Insecure-Requests'] = '1';
            }
        }

        let upstream;
        let finalUrl = targetUrl;
        try {
            const result = await fetchWithAllowedRedirects(targetUrl, {
                method,
                headers: upstreamHeaders,
                body: method === 'POST' ? (payload?.body || undefined) : undefined,
            });
            upstream = result.resp;
            finalUrl = result.finalUrl;
        } catch (err) {
            return Response.json(
                {
                    status: 502,
                    headers: { 'content-type': 'application/json' },
                    body: JSON.stringify({ error: `Relay fetch failed: ${err?.message || String(err)}` }),
                },
                { status: 502 }
            );
        }

        if (isXh) {
            console.log('[XH Relay]', {
                method,
                status: upstream.status,
                url: targetUrl,
                finalUrl,
            });
        }

        // Stream mode: pipe raw binary bytes (used for CDN video/audio downloads)
        if (payload?.stream === true) {
            const streamHeaders = new Headers(upstream.headers);
            streamHeaders.set('X-Relay-Upstream-Status', String(upstream.status));
            return new Response(upstream.body, {
                status: upstream.status,
                headers: streamHeaders,
            });
        }

        // JSON mode (default): return status, normalized headers (incl. set-cookie array), and text body
        const body = method === 'HEAD' ? '' : await upstream.text();
        const headers = {};
        upstream.headers.forEach((v, k) => {
            const lower = k.toLowerCase();
            if (lower === 'content-encoding' || lower === 'content-length' || lower === 'transfer-encoding' || lower === 'set-cookie') {
                return;
            }
            headers[k] = v;
        });

        if (typeof upstream.headers.getSetCookie === 'function') {
            const cookies = upstream.headers.getSetCookie();
            if (cookies.length > 0) {
                headers['set-cookie'] = cookies;
            }
        } else {
            const sc = upstream.headers.get('set-cookie');
            if (sc) {
                headers['set-cookie'] = sc;
            }
        }

        return Response.json({
            status: upstream.status,
            headers,
            body,
        });
    },
};
