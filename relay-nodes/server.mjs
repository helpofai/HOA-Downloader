#!/usr/bin/env node
/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * HOA Downloader — Zero-Dependency Multi-Region Node.js Relay Server (Node 18+)
 * Mirrors the exact JSON contract & SSRF protections of cloudflare-worker/relay.js.
 *
 * Usage:
 *   RELAY_SECRET="your-strong-secret" REGION="SG" PORT=8787 node server.mjs
 *
 * Or with PM2:
 *   RELAY_SECRET="your-strong-secret" REGION="DE" PORT=8787 pm2 start server.mjs --name hoa-relay-de
 */
import http from 'node:http';
import crypto from 'node:crypto';
import { Readable } from 'node:stream';

const RAW_PORT = String(process.env.PORT || '8787').trim();
const IS_NUMERIC_PORT = /^\d+$/.test(RAW_PORT);
const PORT = IS_NUMERIC_PORT ? Number(RAW_PORT) : RAW_PORT;
const HOST = process.env.HOST || '0.0.0.0';
const RELAY_SECRET = String(process.env.RELAY_SECRET || '').trim();
const REGION = String(process.env.REGION || 'VPS').trim().toUpperCase();
const MAX_REQUEST_BYTES = 1024 * 1024; // 1 MB JSON payload limit
const UPSTREAM_TIMEOUT_MS = Number(process.env.UPSTREAM_TIMEOUT_MS || 25000);
const MAX_REDIRECT_HOPS = 5;

const ALLOWED_TARGET_SUFFIXES = [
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
    'teraboxcdn.com',
    'teraboxcdn.net',
    'terabox.fun',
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
    'youtube.com',
    'youtube-nocookie.com',
    'youtu.be',
    'googlevideo.com',
    'ytimg.com',
    'instagram.com',
    'm.instagram.com',
    'instagr.am',
    'cdninstagram.com',
    'x.com',
    'mobile.x.com',
    'fxtwitter.com',
    'vxtwitter.com',
    'twitter.com',
    't.co',
    'twimg.com',
    'facebook.com',
    'fb.watch',
    'fb.com',
    'fbcdn.net',
    'fbsbx.com',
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
    'xnxx.com',
    'xnxx2.com',
    'xnxx3.com',
    'xnxx.tv',
    'xnxx.health',
    'xnxx.es',
    'xnxx.dev',
    'xnxx.gold',
    'xnxx.club',
    'xnxx.place',
    'xnxx-cdn.com',
    'xvideos-cdn.com',
];

const XHAMSTER_MIRROR_REGEX = /^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i;
const XNXX_MIRROR_REGEX = /^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i;
const BLOCKED_REQ_HEADERS = new Set([
    'host',
    'x-relay-secret',
    'cf-connecting-ip',
    'x-forwarded-for',
    'content-length',
    'connection',
    'transfer-encoding',
]);

function isAllowedTarget(rawUrl) {
    try {
        const parsed = new URL(rawUrl);
        if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') return false;
        const host = parsed.hostname.toLowerCase();
        return (
            ALLOWED_TARGET_SUFFIXES.some((s) => host === s || host.endsWith('.' + s)) ||
            XHAMSTER_MIRROR_REGEX.test(host) ||
            XNXX_MIRROR_REGEX.test(host)
        );
    } catch {
        return false;
    }
}

function timingSafeMatch(provided, expected) {
    const a = Buffer.from(String(provided || ''), 'utf8');
    const b = Buffer.from(String(expected || ''), 'utf8');
    if (a.length !== b.length) return false;
    return crypto.timingSafeEqual(a, b);
}

function sanitizeHeaders(rawHeaders) {
    const clean = {};
    if (!rawHeaders || typeof rawHeaders !== 'object') return clean;
    for (const [k, v] of Object.entries(rawHeaders)) {
        if (!BLOCKED_REQ_HEADERS.has(k.toLowerCase()) && v !== undefined && v !== null) {
            clean[k] = String(v);
        }
    }
    return clean;
}

function sendJson(res, status, data) {
    const body = JSON.stringify(data);
    res.writeHead(status, {
        'Content-Type': 'application/json; charset=utf-8',
        'Content-Length': Buffer.byteLength(body),
        'Cache-Control': 'no-store',
    });
    res.end(body);
}

function readJsonBody(req) {
    return new Promise((resolve, reject) => {
        const chunks = [];
        let size = 0;
        req.on('data', (chunk) => {
            size += chunk.length;
            if (size > MAX_REQUEST_BYTES) {
                reject(new Error('Payload too large'));
                req.destroy();
                return;
            }
            chunks.push(chunk);
        });
        req.on('end', () => {
            try {
                resolve(JSON.parse(Buffer.concat(chunks).toString('utf8')));
            } catch {
                reject(new Error('Invalid JSON body'));
            }
        });
        req.on('error', reject);
    });
}

async function fetchWithAllowedRedirects(initialUrl, init) {
    let currentUrl = initialUrl;
    let currentMethod = init.method || 'GET';
    let currentBody = init.body;

    for (let hop = 0; hop <= MAX_REDIRECT_HOPS; hop++) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), UPSTREAM_TIMEOUT_MS);
        let resp;
        try {
            resp = await fetch(currentUrl, {
                method: currentMethod,
                headers: init.headers,
                body: currentMethod === 'POST' ? currentBody : undefined,
                redirect: 'manual',
                signal: controller.signal,
            });
        } finally {
            clearTimeout(timer);
        }

        if (![301, 302, 303, 307, 308].includes(resp.status)) {
            return { resp, finalUrl: currentUrl };
        }

        const loc = resp.headers.get('location');
        if (!loc || hop === MAX_REDIRECT_HOPS) {
            return { resp, finalUrl: currentUrl };
        }

        const nextUrl = new URL(loc, currentUrl).toString();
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

const server = http.createServer(async (req, res) => {
    if (req.method !== 'POST') {
        return sendJson(res, 200, {
            ok: true,
            service: 'hoa-vps-relay',
            region: REGION,
            allowlist_count: ALLOWED_TARGET_SUFFIXES.length,
        });
    }

    if (RELAY_SECRET !== '' && !timingSafeMatch(req.headers['x-relay-secret'] || '', RELAY_SECRET)) {
        return sendJson(res, 401, { error: 'Unauthorized relay request' });
    }

    let payload;
    try {
        payload = await readJsonBody(req);
    } catch (err) {
        return sendJson(res, 400, { error: err?.message || 'Invalid JSON body' });
    }

    const targetUrl = String(payload?.url || '');
    if (!isAllowedTarget(targetUrl)) {
        let blockedHost = 'invalid-url';
        try {
            blockedHost = new URL(targetUrl).hostname;
        } catch {
            // keep default
        }
        return sendJson(res, 403, { error: `Target host is not in HOA Downloader allowlist: ${blockedHost}` });
    }

    const requestedMethod = String(payload?.method || 'GET').toUpperCase();
    const method = ['GET', 'POST', 'HEAD'].includes(requestedMethod) ? requestedMethod : 'GET';
    const upstreamHeaders = sanitizeHeaders(payload?.headers);

    let upstream;
    try {
        const result = await fetchWithAllowedRedirects(targetUrl, {
            method,
            headers: upstreamHeaders,
            body: method === 'POST' ? (payload?.body ?? undefined) : undefined,
        });
        upstream = result.resp;
    } catch (err) {
        return sendJson(res, 502, {
            status: 502,
            headers: { 'content-type': 'application/json' },
            body: JSON.stringify({ error: `Relay fetch failed: ${err?.message || String(err)}` }),
        });
    }

    if (payload?.stream === true) {
        const outHeaders = { 'X-Relay-Upstream-Status': String(upstream.status) };
        upstream.headers.forEach((v, k) => {
            const lower = k.toLowerCase();
            if (!['content-encoding', 'transfer-encoding', 'connection'].includes(lower)) {
                outHeaders[k] = v;
            }
        });
        res.writeHead(upstream.status, outHeaders);
        if (upstream.body) {
            Readable.fromWeb(upstream.body).pipe(res);
        } else {
            res.end();
        }
        return;
    }

    const body = method === 'HEAD' ? '' : await upstream.text();
    const headers = {};
    upstream.headers.forEach((v, k) => {
        const lower = k.toLowerCase();
        if (['content-encoding', 'content-length', 'transfer-encoding', 'set-cookie'].includes(lower)) {
            return;
        }
        headers[k] = v;
    });

    if (typeof upstream.headers.getSetCookie === 'function') {
        const cookies = upstream.headers.getSetCookie();
        if (cookies.length > 0) {
            headers['set-cookie'] = cookies;
        }
    }

    return sendJson(res, 200, {
        status: upstream.status,
        headers,
        body,
    });
});

const onListening = () => {
    const bind = IS_NUMERIC_PORT ? `http://${HOST}:${PORT}` : `socket:${PORT}`;
    console.log(`[hoa-vps-relay] listening on ${bind} (region=${REGION}, auth=${RELAY_SECRET ? 'on' : 'OFF'})`);
};

if (IS_NUMERIC_PORT) {
    server.listen(PORT, HOST, onListening);
} else {
    server.listen(PORT, onListening);
}

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        server.close(() => process.exit(0));
    });
}
