/**
 * Optional Cloudflare Worker Upstream Relay for TeraBox API calls.
 * Deploy on Cloudflare Workers Free tier (100k req/day) so outbound TeraBox requests
 * originate from Cloudflare edge IPs instead of your shared-hosting datacenter IP.
 *
 * Secret binding: wrangler secret put RELAY_SECRET
 */
const ALLOWED_TARGET_SUFFIXES = [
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
    '1024terabox.com',
    '1024terabox.app',
    '1024tera.com',
    '4funbox.com',
    'mirrobox.com',
    'nephobox.com',
    'momerybox.com',
    'tibibox.com',
    'freeterabox.com',
    'gibibox.com',
    'dubox.com',
    'duboxcdn.com',
];

function isAllowedTarget(rawUrl) {
    try {
        const parsed = new URL(rawUrl);
        if (parsed.protocol !== 'https:') return false;
        const host = parsed.hostname.toLowerCase();
        return ALLOWED_TARGET_SUFFIXES.some((s) => host === s || host.endsWith('.' + s));
    } catch {
        return false;
    }
}

export default {
    async fetch(request, env) {
        if (request.method !== 'POST') {
            return Response.json({ ok: true, service: 'terabox-cf-relay' });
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
            return Response.json({ error: 'Target host is not in TeraBox allowlist' }, { status: 403 });
        }

        const method = ['GET', 'POST', 'HEAD'].includes(String(payload?.method || 'GET').toUpperCase())
            ? String(payload.method).toUpperCase()
            : 'GET';

        const upstream = await fetch(targetUrl, {
            method,
            headers: payload?.headers || {},
            body: method === 'POST' ? (payload?.body || undefined) : undefined,
            redirect: 'follow',
        });

        if (payload?.stream === true) {
            return new Response(upstream.body, {
                status: upstream.status,
                headers: upstream.headers,
            });
        }

        const body = method === 'HEAD' ? '' : await upstream.text();
        const headers = {};
        upstream.headers.forEach((v, k) => {
            headers[k] = v;
        });

        return Response.json({
            status: upstream.status,
            headers,
            body,
        });
    },
};
