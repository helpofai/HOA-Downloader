/**
 * Optional Cloudflare Worker Upstream Relay for HOA Downloader API calls (TB, YT, FB, IG, TT, X, XH).
 * Deploy on Cloudflare Workers Free tier (100k req/day) so outbound requests originate
 * from Cloudflare edge IPs instead of your shared-hosting datacenter IP.
 *
 * Secret binding: wrangler secret put RELAY_SECRET
 */
const ALLOWED_TARGET_SUFFIXES = [
    // TeraBox & Baidu CDN
    'terabox.com',
    'teraboxcdn.com',
    'teraboxcdn.net',
    'terabox.fun',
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
    '1024terabox.app',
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
    'duboxcdn.com',
    'baidupcs.com',
    // YouTube
    'youtube.com',
    'youtu.be',
    'googlevideo.com',
    'ytimg.com',
    // Instagram
    'instagram.com',
    'instagr.am',
    'cdninstagram.com',
    // TikTok
    'tiktok.com',
    'tiktokcdn.com',
    'tiktokv.com',
    'musical.ly',
    // X / Twitter
    'x.com',
    'twitter.com',
    't.co',
    'twimg.com',
    // Facebook
    'facebook.com',
    'fb.watch',
    'fb.com',
    'fbcdn.net',
    'fbsbx.com',
    // xHamster & media CDNs
    'xhamster.com',
    'xhamster19.com',
    'xhamster18.com',
    'xhamster42.com',
    'xhamster43.com',
    'xhamster.desi',
    'xhamsterlive.com',
    'xh.video',
    'xhmediacdn.com',
    'xhcdn.com',
    'ahcdn.com',
];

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

const XHAMSTER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const XHAMSTER_REFERER = 'https://www.xhamster.com/';

function hostMatchesSuffixes(hostname, suffixes) {
    const host = hostname.toLowerCase();
    return suffixes.some((s) => host === s || host.endsWith('.' + s));
}

function isAllowedTarget(rawUrl) {
    try {
        const parsed = new URL(rawUrl);
        if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') return false;
        const host = parsed.hostname.toLowerCase();
        return hostMatchesSuffixes(host, ALLOWED_TARGET_SUFFIXES) || XHAMSTER_MIRROR_REGEX.test(host);
    } catch {
        return false;
    }
}

function isXhamsterUrl(rawUrl) {
    try {
        const host = new URL(rawUrl).hostname.toLowerCase();
        return hostMatchesSuffixes(host, XHAMSTER_HOST_SUFFIXES) || XHAMSTER_MIRROR_REGEX.test(host);
    } catch {
        return false;
    }
}

export default {
    async fetch(request, env) {
        if (request.method !== 'POST') {
            return Response.json({
                ok: true,
                service: 'terabox-cf-relay',
                allowlist_count: ALLOWED_TARGET_SUFFIXES.length,
            });
        }

        if (env.RELAY_SECRET && request.headers.get('X-Relay-Secret') !== env.RELAY_SECRET) {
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

        const upstreamHeaders = { ...(payload?.headers || {}) };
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
        try {
            upstream = await fetch(targetUrl, {
                method,
                headers: upstreamHeaders,
                body: method === 'POST' ? (payload?.body || undefined) : undefined,
                redirect: 'follow',
            });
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
                finalUrl: upstream.url,
            });
        }

        if (payload?.stream === true) {
            const streamHeaders = new Headers(upstream.headers);
            streamHeaders.set('X-Relay-Upstream-Status', String(upstream.status));
            return new Response(upstream.body, {
                status: upstream.status,
                headers: streamHeaders,
            });
        }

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
