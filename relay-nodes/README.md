# HOA Downloader — Multi-Region Relay Nodes Kit

Deploy one or more lightweight relay nodes in different countries (e.g., Singapore, Germany, Netherlands, US) so your HOA Downloader server can automatically rotate IPs and fail over when a platform blocks a datacenter IP (`403`, `429`, `530`).

Both relays implement the **exact same JSON contract and SSRF security allowlist** as `cloudflare-worker/relay.js`:
- `GET /` → `{ "ok": true, "service": "...", "region": "...", "allowlist_count": ... }`
- `POST /` → Authenticated via `X-Relay-Secret` header (constant-time comparison).
- Strict domain allowlist + redirect SSRF verification.
- Credentials and hop-by-hop headers are stripped before forwarding.

---

## Option A: Cheap / Free VPS (`server.mjs`, Node 18+)

Works great on **Oracle Cloud Always Free** (multiple regions!), **Hetzner**, **Vultr**, or **DigitalOcean**. Zero `npm install` needed.

1. Copy `server.mjs` to your VPS:
   ```bash
   mkdir -p ~/hoa-relay && cd ~/hoa-relay
   # upload relay-nodes/server.mjs here
   ```
2. Start it with a strong secret (keep it running with `pm2`):
   ```bash
   npm install -g pm2
   RELAY_SECRET="CHANGE_TO_LONG_RANDOM_SECRET" REGION="SG" PORT=8787 \
     pm2 start server.mjs --name hoa-relay-sg
   pm2 save
   ```
3. Put HTTPS in front of port `8787` using **Caddy** (auto-SSL in 2 lines) or Nginx:
   ```caddyfile
   relay-sg.yourdomain.com {
       reverse_proxy 127.0.0.1:8787
   }
   ```
4. Test health check:
   ```bash
   curl https://relay-sg.yourdomain.com/
   ```
5. In HOA Admin → **Proxy & Relay Pool** (`/admin#proxies`):
   - **Label:** `Oracle SG Relay`
   - **Type:** `RELAY`
   - **Endpoint:** `https://relay-sg.yourdomain.com`
   - **Relay Secret:** same `RELAY_SECRET`
   - **Region:** `SG`
   - **Priority Tier:** `Tier 1 (Default / Free)`
   - Click **Add Node to Pool** → then **Test**.

---

## Option B: Cheap Shared Hosting (`relay.php`, PHP 8+)

Zero root access needed — upload **one file** to a shared hosting account in another country (e.g., US, EU, IN, SG).

1. Upload `relay-nodes/relay.php` to your hosting subdomain (e.g. `https://us-relay.yourdomain.com/relay.php`).
2. Set your secret:
   - **Recommended:** Add `HOA_RELAY_SECRET=CHANGE_TO_LONG_RANDOM_SECRET` (and optional `HOA_RELAY_REGION=US`) in cPanel environment variables, OR
   - Edit `const RELAY_SECRET_FALLBACK = 'CHANGE_TO_LONG_RANDOM_SECRET';` near the top of `relay.php`.
3. Test health check in your browser: `https://us-relay.yourdomain.com/relay.php` → should print `{"ok":true,"service":"hoa-php-relay",...}`.
4. Add it in `/admin#proxies` with Type **`RELAY`**, Priority **`Tier 1`**, and the matching secret.

---

## Option C: Shared Hosting with Node.js App Panel (cPanel / CloudLinux / Hostinger)

`server.mjs` and `package.json` support both numeric `PORT` and Passenger Unix socket paths out of the box (Node **18+** required):

1. Upload `relay-nodes/server.mjs` and `relay-nodes/package.json` to your Node app directory (e.g. `~/hoa-relay`).
2. In **Setup Node.js App**:
   - **Node.js version:** `18.x`, `20.x`, or `22.x`
   - **Application startup file:** `server.mjs`
   - **Environment variables:** `RELAY_SECRET=CHANGE_TO_LONG_RANDOM_SECRET`, `REGION=DE`
3. Click **Start / Restart**, then test `https://your-relay-domain.com/` in your browser.
   *(No `npm install` is needed — there are zero dependencies. If your panel rejects `.mjs`, copy `server.mjs` to `app.js` and update `"main"` in `package.json` to `"app.js"`.)*

---

## Recommended Production Tiering (Lowest Cost, Highest Reliability)

| Tier | What to Add | Purpose |
|---|---|---|
| **Tier 1** | Cloudflare Worker + 1–2 `server.mjs` / `relay.php` nodes in `SG` / `DE` / `US` | Handles 95%+ of resolves for free/cheap with fast failover. |
| **Tier 2** | 1 rotating residential/ISP proxy (`http://user:pass@geo.provider.com:port`) | Only invoked when every Tier 1 relay hits `403` / `429` / `530`. 1 GB ≈ 15,000–20,000 resolves because only metadata routes through the pool. |

> **Security Tip:** Always use HTTPS for relay endpoints and a unique 24+ character `RELAY_SECRET`. Never commit secrets into Git.
