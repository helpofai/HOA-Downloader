<div align="center">

<br>

# HOA Downloader

### Self-Hosted Multi-Platform Media Downloader, Low-Network Streaming Player & Developer API Gateway

[![PHP](https://img.shields.io/badge/PHP-%5E8.3%20%7C%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](composer.json)
[![FFmpeg](https://img.shields.io/badge/FFmpeg-Server%20%2B%20WASM-007808?style=for-the-badge&logo=ffmpeg&logoColor=white)](app/Services/FfmpegService.php)
[![Relays](https://img.shields.io/badge/Relays-CF%20%7C%20VPS%20%7C%20PHP-F38020?style=for-the-badge&logo=cloudflare&logoColor=white)](relay-nodes/README.md)
[![Tests](https://img.shields.io/badge/PHPUnit-87%20Passing-16A34A?style=for-the-badge&logo=phpunit&logoColor=white)](tests/Feature)
[![License: MIT](https://img.shields.io/badge/License-MIT-0EA5E9?style=for-the-badge)](LICENSE.md)

**Pure PHP extraction** &bull; **Multi-region proxy/relay pool** &bull; **Live 5h+ MP3 streaming** &bull; **Shared-hosting & VPS ready**

[Quick Start](#-quick-start) &bull;
[Supported Platforms](#-supported-platforms) &bull;
[Smart Proxy & Relays](#-smart-proxy--multi-region-relays) &bull;
[REST API](#-rest-api-reference) &bull;
[Admin Center](#-admin-control-center) &bull;
[Live Site](https://downloader.helpofai.com)

<br>

Built by **Rajib Adhikary & the HelpOfAi Team** &bull; [helpofai.com](https://helpofai.com)

</div>

---

## Why HOA Downloader?

Most downloaders depend on `yt-dlp`, Python, Node build pipelines, or expensive third-party APIs that break on shared hosting. **HOA Downloader** runs cleanly as a **self-contained Laravel 13 app** — zero `yt-dlp`, zero external scraper APIs, and zero required database migrations for runtime settings.

```mermaid
flowchart LR
    U["Web UI / Mobile / External App"] --> API["HOA Downloader API\n(Laravel 13 + Scoped Keys)"]
    API --> POOL["Smart Proxy & Relay Pool\n(Tier 1 → Tier 2 → Fallback)"]
    POOL --> CF["Cloudflare Worker\n(relay.js)"]
    POOL --> VPS["Multi-Region VPS / Node\n(relay-nodes/server.mjs)"]
    POOL --> PHP["Shared Hosting PHP Relay\n(relay-nodes/relay.php)"]
    POOL --> RES["Tier 2 Residential Proxy\n(Optional Paid Fallback)"]
    API --> OUT["Range Streaming Proxy\n+ Live Piped FFmpeg\n+ HOA Pro Player (HLS)"]
```

---

## Key Highlights

| Area | What You Get |
| :--- | :--- |
| **7 Supported Platforms** | Dedicated engines & UIs for **TeraBox**, **YouTube**, **Facebook**, **xHamster**, plus **Instagram**, **TikTok**, and **X / Twitter**. |
| **Smart Proxy & Relay Pool** | Tiered routing (`Tier 1` free relays → `Tier 2` residential fallback), strategies (`fastest`, `round_robin`, `least_used`, `random`), 15-min sticky keys, and automatic cooldowns on `403/407/429/451/502/503/504/530`. |
| **Deployable `relay-nodes/` Kit** | Zero-dependency Node 18+ relay ([`server.mjs`](relay-nodes/server.mjs)) for VPS **and** cPanel/Passenger, plus a single-file PHP 8+ relay ([`relay.php`](relay-nodes/relay.php)) for cheap shared hosting in other countries. |
| **HOA Pro Player** | Mobile-first non-overlapping controls, `navigator.connection` smart start quality, 60–120s tuned `hls.js` buffer, stall prebuffer guard, one-tap lower-quality toast, live buffered readout, and embeddable `/player`. |
| **Background Download Manager** | Continues downloading when minimized/closed, supports HTTP `Range` **Pause & Resume**, **multi-download concurrency**, real-time speed/ETA, and direct-to-disk `<a download>` bypass for **`> 500 MB`** files. |
| **Hybrid 5h+ FFmpeg Engine** | Live stdout streaming (`pipe:1`) for `mp3`, `opus`, `wav`, and `mkv` with `-reconnect 1` (zero `/tmp` bloat, instant start) + native audio-only source selection + self-hosted Browser WASM (`public/vendor/ffmpeg/`) fallback with `> 350 MB` RAM guard. |
| **Opt-In Cookie Review Queues** | Homepage **API Key & Custom Cookie Options** card with an interactive 7-platform guide, **`Send Cookie to Admin`** button, masked notifications, and per-tab review queues (`#cookies`, `#facebook`, `#xhamster`, `#youtube`). |
| **Safe System Updater** | Shared-hosting-friendly updater (`/admin#updater`) with GitHub API + optional PAT token, automatic backups, one-click rollback, DB migrations, and live NDJSON terminal. |
| **Clean, Modular Codebase** | Every source file is kept strictly **under 1,000 lines**, with dedicated platform folders, dotted Blade partials, and engineering rules in [`AGENTS.md`](AGENTS.md). |

---

## Supported Platforms

| Platform | Dedicated Page & API | Highlights & Outputs |
| :--- | :--- | :--- |
| **TeraBox** *(+ 23 mirrors)* | `/` &bull; `/api/resolve`, `/api/stream`, `/api/download`, `/api/hls` | Single files, **working subfolder browsing**, passcode shares, `ndus` multi-cookie rotation, `Signed → Anonymous → WAP` fallback, HLS `.m3u8`, MP3/M4A/OPUS/WAV/MKV/AVI/WEBM/MOV. |
| **YouTube** *(Watch, Shorts, Live, Music)* | `/youtube` &bull; `/api/youtube/*` | InnerTube `IOS 20.10.4` + `ANDROID_VR 1.56.21` muxed merge, IP-lock-safe `force_relay` + `user_agent` token forwarding, up to 8K/4K/1080p, native `M4A`/`Opus`, audio-only MP3 source. |
| **Facebook** *(Watch, Reels, `fb.watch`)* | `/facebook` &bull; `/api/facebook/*` | HD/SD progressive MP4, DASH manifest parsing, embed & `mbasic` fallbacks, optional `c_user`/`xs` cookie. |
| **xHamster** *(+ mirrors & `xhamster46.desi`)* | `/xhamster` &bull; `/api/xhamster/*` | Hybrid MP4 + adaptive HLS M3U8, `/embed` & mirror failover, raw `.m3u8` fallback, UK `HTTP 451` failover & direct retry, diagnostic logging. |
| **Instagram, TikTok & X / Twitter** | `/` &bull; `/api/media/*` | Public Reels, Posts, and video extraction with signed streaming proxy and format conversion. |

---

## Web Pages & Routes

| URI | Audience | Purpose |
| :--- | :--- | :--- |
| `/` | Public & Users | Main multi-platform downloader, HOA Pro Player, 3-column metadata & quality lists, Download Manager, **API Key & Custom Cookie Options** card with 7-platform cookie guide |
| `/youtube` | Public & Users | Dedicated YouTube Video, Shorts & Music downloader |
| `/facebook` | Public & Users | Dedicated Facebook Watch & Reels downloader |
| `/xhamster` | Public & Users | Dedicated xHamster Video & HLS downloader |
| `/player` & `/embed` | Public / Iframe | Standalone signed embeddable HOA Pro Player |
| `/docs` | Developers | Interactive API documentation & endpoints reference |
| `/portal` | Approved Users | Developer Portal: apps, scoped `hoa_live_...` keys, quotas, history, profile |
| `/admin` | Administrators | Full Control Center (cookies, relays/proxies, platforms, updater, logs, users, apps, `.env`) |
| `/welcome` | Visitors / SEO | Lightweight overview & FAQ landing page |

---

## Quick Start

### 1. Shared Hosting (cPanel / Apache / LiteSpeed — Zero Build Needed)

This repository includes pre-installed `vendor/`, self-hosted `public/vendor/ffmpeg/` & `public/vendor/hls/`, and a hardened root `.htaccess`:

1. Upload or clone the repo into your domain folder (recommended DocumentRoot: `public/`).
2. Copy `.env.example` to `.env` and set your app URL, database, and cache/session drivers:
   ```env
   APP_NAME="HOA Downloader"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=your_database
   DB_USERNAME=your_username
   DB_PASSWORD=your_strong_password

   CACHE_STORE=file
   SESSION_DRIVER=file
   ```
3. Generate key, migrate, and set permissions:
   ```sh
   php artisan key:generate
   php artisan migrate --force
   chmod -R 775 storage bootstrap/cache
   ```
4. Open **`/admin`** to create your admin password and configure cookies, relays, API rules, and platform settings from the browser.

### 2. Local Development

```sh
git clone https://github.com/helpofai/HOA-Downloader.git
cd HOA-Downloader
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Open **`http://127.0.0.1:8000`**.

### 3. Docker

```sh
docker compose up -d --build
```

Runs on `php:8.4-apache` at **`http://localhost:8080`**.

---

## Smart Proxy & Multi-Region Relays

Manage all outbound routing in **`/admin#proxies`** with zero DB migrations:

| Tier | Recommended Nodes | Purpose |
| :--- | :--- | :--- |
| **Tier 1 (Free / Fast)** | Cloudflare Worker ([`relay.js`](cloudflare-worker/relay.js)) + 1–2 self-hosted nodes ([`server.mjs`](relay-nodes/server.mjs) or [`relay.php`](relay-nodes/relay.php)) in `SG`, `DE`, `NL`, `US`, `IN` | Handles 95%+ of metadata resolves with auto-failover and cooldowns. |
| **Tier 2 (Paid Backup)** | Rotating residential/ISP gateway (`http://YOUR_USER:YOUR_PASS@geo.provider.com:12321` or `socks5h://...`) | Only invoked when every Tier 1 node hits `403`, `429`, `451`, or `530`. Because only ~50 KB metadata routes through the pool, **1 GB ≈ 15,000–20,000 resolves**. |

### Deploy a Relay in 2 Minutes

- **Shared Hosting PHP (`relay-nodes/relay.php`):** Upload 1 file, set `HOA_RELAY_SECRET` (or `RELAY_SECRET_FALLBACK`), test `https://your-relay.com/relay.php`.
- **Shared Hosting Node.js (`server.mjs` + `package.json`):** Upload both files in cPanel **Setup Node.js App** (Node 18+, supports Passenger Unix sockets automatically).
- **VPS (`server.mjs` + PM2 + Caddy SSL):**
  ```sh
  RELAY_SECRET="$(openssl rand -hex 24)" REGION="SG" HOST=127.0.0.1 PORT=8787 \
    pm2 start relay-nodes/server.mjs --name hoa-relay-sg
  pm2 save
  ```
- **Cloudflare Worker (`cloudflare-worker/relay.js`):** Deploy on Workers Free tier (100k req/day), set `RELAY_SECRET` via `wrangler secret put RELAY_SECRET`. Allowlists stay in sync via [`RelaySyncService`](app/Services/RelaySyncService.php).

> Full beginner setup commands, Caddyfile, blueprints, and troubleshooting live in **[`relay-nodes/README.md`](relay-nodes/README.md)** and inside **`/admin#proxies`**.

---

## Hybrid FFmpeg Engine (5h+ Ready)

| Mode | When Used | Behavior |
| :--- | :--- | :--- |
| **Server Live-Pipe** | `ffmpeg` binary + `proc_open()` available | Streams `mp3`, `opus`, `wav`, and `mkv` live via stdout (`pipe:1`) with `-reconnect 1`, `@set_time_limit(0)`, and zero `/tmp` buffering. Uses native audio-only streams for YouTube MP3. |
| **Server Disk Fallback** | Seekable formats (`mp4`, `m4a`, `mov`, `webm`, `avi`) | Converts cleanly with `+faststart` and extended timeout (`max(300, timeout * 12)`). |
| **Browser WASM** | Shared hosting without `ffmpeg` / `proc_open()` | Lazy-loads self-hosted `public/vendor/ffmpeg/` (`v0.12.15`) in the user's browser (`> 350 MB` RAM guard warns users to use native audio or Server FFmpeg). |

---

## Admin Control Center

Visit **`/admin`** for full visual management (every tab includes beginner step-by-step docs):

| Tab | Hash | Capabilities |
| :--- | :--- | :--- |
| **Overview** | `#overview` | System KPIs, quick jumps, pending user/app alerts |
| **Cookie Pool** | `#cookies` | TeraBox `ndus` rotation, cooldown reset, live config docs, **TeraBox user-submitted review queue** |
| **Domains & Cloudflare** | `#domains` | Multi-domain/mirror manager, Worker relay settings, one-click `RelaySyncService` sync |
| **Facebook API** | `#facebook` | Switches, Reels toggle, `FB_COOKIE`, live tester, **Facebook review queue** |
| **xHamster API** | `#xhamster` | Mirrors, HLS toggle, `XH_COOKIE`, live tester, UK `451` docs, **xHamster review queue** |
| **YouTube API** | `#youtube` | InnerTube client toggles, `YT_COOKIE` & UA beginner guide, live tester, **YouTube review queue** |
| **Proxy & Relay Pool** | `#proxies` | Tiered multi-region nodes, strategies, masked endpoints, live `Test`, full VPS/shared-hosting guide |
| **Proxy & Runtime** | `#runtime` | Auth toggles, rate limits, legacy proxy, Hybrid FFmpeg mode |
| **Live Tester & `.env`** | `#tester` | Direct TeraBox share tester & `.env` export/sync |
| **Diagnostics Logs** | `#diagnostics` | Secret-redacted `laravel.log` viewer & clear button |
| **System Updater** | `#updater` | GitHub update check (with optional PAT), backups, rollback, DB migrations, live NDJSON terminal |
| **Access & Security** | `#users`, `#apps`, `#api-keys`, `#audit` | User/App approvals, global `hoa_live_...` keys, quotas, audit trail |

---

## REST API Reference

### Authentication

External API callers pass a scoped key generated in `/portal` or `/admin#api-keys` (built-in web UI pages stay usable via session-bound `X-HOA-Web-Token` even when `require_api_key=true`):

- `X-API-Key: hoa_live_YOUR_KEY`
- `Authorization: Bearer hoa_live_YOUR_KEY`
- `?api_key=hoa_live_YOUR_KEY`

**Scopes:** `resolve`, `stream`, `download`, `admin`

### Core Endpoints

| Method | Endpoint | Purpose |
| :--- | :--- | :--- |
| `GET` | `/api/health` | Health check & masked cookie pool summary |
| `GET` | `/api/openapi.json` | Live OpenAPI `3.1.0` specification |
| `POST`/`GET` | `/api/media/resolve` | Unified multi-platform resolver (`url`, `platform`, `pwd`, `cookie`) |
| `POST`/`GET` | `/api/resolve`, `/api/batch` | TeraBox resolver & batch resolver (up to 8 links) |
| `POST`/`GET` | `/api/youtube/resolve` | Dedicated YouTube Watch, Shorts, Live & Music resolver |
| `POST`/`GET` | `/api/facebook/resolve` | Dedicated Facebook Video & Reels resolver |
| `POST`/`GET` | `/api/xhamster/resolve` | Dedicated xHamster Video, Mirror & HLS resolver |
| `GET`/`HEAD` | `/api/{stream,download}` & `/api/{platform}/{stream,download}` | Range-seekable (`HTTP 206`) signed streaming & attachment proxy |
| `GET` | `/api/media/transcode` | Signed FFmpeg live-piped / disk converter (`mp3`, `opus`, `wav`, `mkv`, etc.) |
| `GET` | `/api/hls`, `/api/xhamster/hls`, `*/segment` | Signed HLS `.m3u8` rewriting & segment proxy |
| `POST` | `/api/cookies/submit` | Opt-in cookie submission routed to the matching Admin review tab (`throttle:20,1`) |
| `GET`/`POST` | `/api/media/history`, `/api/media/activity` | Activity history & summary |
| `GET`/`POST` | `/api/human/challenge`, `/api/human/verify` | Guest math challenge verification |
| `GET`/`POST` | `/api/cookies/status`, `/api/cookies/reset` | Masked cookie pool status & cooldown reset (`admin` scope) |

### Quick Example

```sh
# Resolve any supported URL (auto-detects platform)
curl -X POST http://127.0.0.1:8000/api/media/resolve \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_YOUR_KEY" \
  -d '{"url":"https://www.youtube.com/watch?v=dQw4w9WgXcQ","platform":"auto"}'

# Submit a cookie explicitly for Admin review (routes to #youtube automatically)
curl -X POST http://127.0.0.1:8000/api/cookies/submit \
  -H "Content-Type: application/json" \
  -d '{"platform":"youtube","cookie":"SID=EXAMPLE_SID; SAPISID=EXAMPLE_SAPISID"}'
```

---

## Security Built In

- **Hashed API Tokens:** `hoa_live_...` tokens are SHA-256 hashed in DB; raw values are shown once on creation.
- **Masking & Redaction:** Proxy passwords (`user:****@host`), cookies (`ndus=XXXX...YYYY`), and relay secrets are masked across Admin views, JSON responses, and diagnostics logs.
- **SSRF Protection:** All 3 relays (`cloudflare-worker/relay.js`, `relay-nodes/server.mjs`, `relay-nodes/relay.php`) enforce strict domain allowlisting, manual per-hop redirect validation, constant-time `X-Relay-Secret` checks, and header stripping.
- **Signed Streaming & IP-Lock Safety:** HMAC-SHA256 tokens carry `user_agent` and `force_relay` metadata to prevent tampering and YouTube `HTTP 403` mismatches.
- **Security Headers & Rate Limits:** `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, login/register throttling (`5/min`), and per-app CIDR/Origin/daily quota rules.

---

## Project Structure

```text
├── app/
│   ├── Console/Commands/            # terabox:download, terabox:cookies
│   ├── Http/Controllers/
│   │   ├── Admin/                   # ProxyAdmin, YouTubeAdmin, SubmittedCookieAdmin
│   │   └── Api/                     # Terabox, Media, YouTube, Facebook, Xhamster, SubmittedCookie + Concerns/
│   ├── Http/Middleware/             # EnsureValidApiKey, SecurityHeaders, TrustCloudflareProxy, etc.
│   ├── Models/                      # User, ApiApp, ApiToken, AuthAuditLog, MediaActivity
│   └── Services/
│       ├── Admin/                   # AdminDomainManager, DiagnosticsLogService, UpdaterBackupManager
│       ├── Facebook/                # FacebookUrlParser, FacebookMediaExtractor
│       ├── Proxy/                   # ProxyPoolService (Tier 1/2/3 + cooldowns + sticky routing)
│       ├── Terabox/                 # HttpClient, ShareClient, DlinkResolver, HtmlParser
│       ├── Xhamster/                # UrlParser, HttpClient, HtmlParser, MediaExtractor
│       ├── YouTube/                 # UrlParser, HttpClient, MediaExtractor
│       └── *.php                    # Settings, CookiePool, SubmittedCookie, RelaySync, StreamProxy, Ffmpeg, etc.
├── cloudflare-worker/relay.js       # Hardened Cloudflare Worker edge relay (auto-synced allowlist)
├── relay-nodes/                     # server.mjs (VPS/Passenger), relay.php (PHP 8+), package.json, README.md
├── config/terabox.php               # Master config defaults & env bindings
├── public/
│   ├── js/hoa-player.js             # Low-network, mobile-first HOA Pro Player
│   ├── css/hoa-player.css
│   └── vendor/{ffmpeg,hls}/         # Self-hosted FFmpeg WASM & hls.js
├── resources/views/
│   ├── downloader/                  # Split homepage partials (hero, cookie-guide, download-manager, scripts)
│   ├── admin/                       # Split Admin dashboard partials (cookies, proxies, docs, platforms, updater)
│   ├── docs/ & portal/              # Split API docs & Developer Portal partials
│   └── {youtube,facebook,xhamster,player,auth}/
├── routes/{api,web}.php
├── tests/Feature/                   # 87 PHPUnit tests across 10+ feature suites
└── AGENTS.md                        # Engineering rules & architecture guide for developers/AI agents
```

---

## Testing & Code Quality

```sh
# Run the full test suite (87 tests, 1,067 assertions)
php vendor/bin/phpunit

# Verify PSR-12 / Laravel Pint formatting
php vendor/bin/pint --test

# Validate standalone relay syntax
node --check relay-nodes/server.mjs
php -l relay-nodes/relay.php
```

---

## Credits & License

- **Author:** **Rajib Adhikary & the HelpOfAi Team**
- **Website:** [helpofai.com](https://helpofai.com)
- **Live Demo:** [downloader.helpofai.com](https://downloader.helpofai.com)
- **Repository:** [github.com/helpofai/HOA-Downloader](https://github.com/helpofai/HOA-Downloader)
- **License:** Open-source under the [MIT License](LICENSE.md)
