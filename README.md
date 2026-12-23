<div align="center">

# HOA Downloader

**Self-Hosted Multi-Platform Video Downloader, Range-Seekable Streaming Proxy & Multi-Tenant Developer API Gateway**

[![PHP](https://img.shields.io/badge/PHP-%5E8.3%20%7C%208.4-777BB4?style=flat-square&logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](composer.json)
[![FFmpeg](https://img.shields.io/badge/FFmpeg-Hybrid%20Server%20%2B%20WASM-007808?style=flat-square&logo=ffmpeg&logoColor=white)](app/Services/FfmpegService.php)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg?style=flat-square)](composer.json)
[![Author](https://img.shields.io/badge/Author-HelpOfAi-0ea5e9?style=flat-square)](https://helpofai.com)

Built by **Rajib Adhikary and the HelpOfAi team** &bull; [helpofai.com](https://helpofai.com) &bull; Text Domain: `helpofai`

</div>

---

## Table of Contents

- [Overview](#overview)
- [Architecture & Core Features](#architecture--core-features)
- [Supported Platforms & Formats](#supported-platforms--formats)
- [Web Routes & Pages](#web-routes--pages)
- [Quick Start](#quick-start)
  - [Direct Server / Shared Hosting Copy Deploy](#direct-server--shared-hosting-copy-deploy)
  - [Local Development Setup](#local-development-setup)
  - [Docker Deployment](#docker-deployment)
- [TeraBox Multi-Cookie Pool & Rotation](#terabox-multi-cookie-pool--rotation)
- [Cloudflare Anti-Blocking (Worker Relay + Proxy WAF)](#cloudflare-anti-blocking-worker-relay--proxy-waf)
- [Hybrid FFmpeg Engine (Server + Browser WASM)](#hybrid-ffmpeg-engine-server--browser-wasm)
- [Environment Configuration Reference](#environment-configuration-reference)
- [REST API Reference](#rest-api-reference)
  - [Authentication & Scopes](#authentication--scopes)
  - [Endpoints](#endpoints)
  - [Error Codes & Upstream Reference](#error-codes--upstream-reference)
  - [API Examples](#api-examples)
- [Artisan CLI Commands](#artisan-cli-commands)
- [Security Features](#security-features)
- [Database Schema & Migrations](#database-schema--migrations)
- [Project Structure](#project-structure)
- [Testing & Code Quality](#testing--code-quality)
- [Credits & License](#credits--license)

---

## Overview

**HOA Downloader** (`helpofai/hoa-downloader`) is a complete, zero-third-party-API media extraction platform, streaming proxy, user workspace, and developer API gateway built with Laravel 13.

It is engineered specifically to work reliably both on **low-cost shared hosting (cPanel / Apache / LiteSpeed)**—without external dependencies like `yt-dlp`, Node build servers, or host-installed FFmpeg—and on **VPS / Docker** environments.

---

## Architecture & Core Features

| Component | Capabilities |
| :--- | :--- |
| **Zero-Dependency Extraction Engine** | Pure PHP parsing via [`MediaExtractorService`](app/Services/MediaExtractorService.php) and [`TeraboxService`](app/Services/TeraboxService.php) — no `yt-dlp`, `youtube-dl`, or paid scraper APIs. |
| **3-Strategy TeraBox Resolver** | Automatic failover across mirrors (`1024terabox.com`, `dm.1024terabox.com`, `1024tera.com`, `dm.terabox.app`, etc.) with signed API, anonymous/Chunlei `tplconfig`, WAP initial-state extraction, `nolimit` download lookup, and temp-transfer fallback. |
| **Moveable Download Manager Popup** | Browser-side `ReadableStream` download UI with draggable modal, real-time speed (`MB/s`), downloaded vs. total bytes (`X-Total-Bytes`), live percentage bar, ETA, Cancel, Retry, and `Save File`. |
| **Hybrid FFmpeg Conversion** | Uses server FFmpeg (`/api/media/transcode`) when a binary + `proc_open()` are available, and seamlessly falls back to self-hosted **Browser `ffmpeg.wasm`** (`public/vendor/ffmpeg/`) on shared hosting. |
| **Range-Seekable Proxy** | [`StreamProxyService`](app/Services/StreamProxyService.php) pipes chunks directly with HTTP `206 Partial Content` Range forwarding, `X-Total-Bytes`, self-healing `403`/`404`/`410` URL re-resolution, and HLS `.m3u8` segment rewriting. |
| **User Account & Developer Portal (`/portal`)** | Personal download/play history with filters & search, profile editing, password security, audit log, scoped API App creation, IP/Origin allowlists, per-app rate & daily quotas, API docs, and error docs. |
| **Admin Control Center (`/admin`)** | Collapsible sidebar dashboard with cookie pool management, live config docs (`#cookies`, `#domains`), API keys, user/app approvals, domain/mirror management, Cloudflare relay settings, Hybrid FFmpeg diagnostics, `.env` sync, and live share tester. |
| **Mobile-First Performance** | `100dvh` safe-area layout, one-tap clipboard **Paste**, `16px` mobile inputs (no iOS auto-zoom), `touch-action: manipulation`, `content-visibility: auto`, lazy-loaded thumbnails, and `DocumentFragment` DOM batching. |

---

## Supported Platforms & Formats

| Platform | Extraction Capabilities | Available Outputs |
| :--- | :--- | :--- |
| **TeraBox** (+ 23 mirror domains & subdomains) | Single files, folders, passcode shares, direct CDN links, HLS playlists | Original file, `1080p` / `720p` / `480p` HLS (`.m3u8`), MP3 (`128`–`360` kbps), M4A, OPUS, WAV, MKV, AVI, WEBM, MOV |
| **YouTube** (`watch`, `shorts`, `youtu.be`) | Watch/Player HTML & InnerTube extraction | Up to `8K`/`4K`/`2K`/`1080p`/`720p`/`480p`/`360p`/`240p`, native `M4A`/`WEBM`, plus FFmpeg formats |
| **Facebook** (`watch`, `reels`, `fb.watch`) | Direct public HD/SD video stream extraction | HD / SD MP4 + audio & container conversion |
| **Instagram** (`reel`, `/p/`) | Public post/reel OpenGraph & embedded video extraction | Original MP4 + audio & container conversion |
| **TikTok & X / Twitter** | Public video & metadata parsing | Direct MP4 + audio & container conversion |

---

## Web Routes & Pages

| URI | Route Name | Audience | Purpose |
| :--- | :--- | :--- | :--- |
| `/` | `home` | Public & Signed-in Users | Main HOA Downloader workspace (multi-platform sidebar, metadata inspector, inline player, 3-column list-wise downloads, moveable download popup, activity history) |
| `/welcome` | `welcome` | Search Engines & New Visitors | Lightweight, SEO-optimized overview page (`WebApplication` & `FAQPage` JSON-LD, plain-language guide) |
| `/portal` | `portal.index` | Approved Users & Admins | Multi-section User Account & Developer Portal (`#overview`, `#history`, `#apps`, `#profile`, `#api-docs`, `#errors`) |
| `/admin` | `admin.dashboard` | Administrators | Full Control Center (`#overview`, `#cookies`, `#runtime`, `#users`, `#apps`, `#api-keys`, `#domains`, `#tester`, `#audit`) |
| `/login` | `auth.login` | Guests | User sign-in page (rate-limited: 5 attempts/min) |
| `/register` | `auth.register` | Guests | Developer & user account registration (rate-limited: 5 attempts/min) |
| `/pending-approval` | `auth.pending` | Pending Users | Approval status screen when `TERABOX_REQUIRE_USER_APPROVAL=true` |

---

## Quick Start

### Direct Server / Shared Hosting Copy Deploy

This repository includes pre-installed **`vendor/`**, pre-initialized **`database/database.sqlite`**, root **`.htaccess`**, and self-hosted **`public/vendor/ffmpeg/`** assets so you can deploy directly without SSH/Composer/Node on shared hosting:

1. Upload or clone the repository to your server.
2. Point your domain's **DocumentRoot** to `public/` (recommended). If shared hosting restricts DocumentRoot to `public_html/`, the included root `.htaccess` routes traffic safely while blocking access to `.env`, `storage/`, and `vendor/`.
3. Copy `.env.example` to `.env` and configure your environment:
   ```env
   APP_NAME="HOA Downloader"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   # MySQL (or leave SQLite if migrating quickly)
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=lara-downloader
   DB_USERNAME=lara-downloader
   DB_PASSWORD=lara-downloader

   # Shared-hosting friendly cache/sessions (or database)
   CACHE_STORE=file
   SESSION_DRIVER=file

   # Add one or more TeraBox ndus cookies separated by ||
   TERABOX_COOKIES="ndus=YOUR_COOKIE_TOKEN; lang=en"
   ```
4. Generate `APP_KEY` and run migrations (if using MySQL or refreshing SQLite):
   ```sh
   php artisan key:generate
   php artisan migrate --force
   ```
5. Make sure `storage/` and `bootstrap/cache/` are writable (`chmod -R 775 storage bootstrap/cache`).
6. Visit `/admin` to complete initial administrator setup or configure cookies, domains, API keys, and Cloudflare settings in the browser.

### Local Development Setup

```sh
git clone https://github.com/helpofai/HOA-Downloader.git
cd HOA-Downloader
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser.

### Docker Deployment

```sh
docker compose up -d --build
```

Built on `php:8.4-apache` (`curl`, `pdo_mysql`, `pdo_sqlite`, `zip`, `mod_rewrite`, `mod_headers`). The app listens on **`http://localhost:8080`**.

---

## TeraBox Multi-Cookie Pool & Rotation

Signed TeraBox links and high-speed CDN downloads use [`CookiePoolService`](app/Services/CookiePoolService.php):

1. Sign in at `https://www.1024terabox.com` or `https://dm.terabox.app`.
2. Open browser DevTools (`F12`) &rarr; **Application** (Chrome/Edge) or **Storage** (Firefox) &rarr; **Cookies**.
3. Copy the **`ndus`** cookie value (and optionally **`ndut_fmt`**).
4. Add cookies either via **`/admin#cookies`** or in `.env` (`TERABOX_COOKIES`). Both raw tokens and full `ndus=...; lang=en` strings are automatically normalized.

- **Supported Rotation Strategies (`TERABOX_COOKIE_ROTATION_STRATEGY`):**
  - `round_robin` *(default)* — rotates evenly through healthy cookies.
  - `random` — shuffles healthy cookies per request.
  - `least_used` — prioritizes the healthy cookie with the lowest hit count.
- **Automatic Cooldowns:** Cookies returning CAPTCHA/verify (`400210`/`400310`), invalid auth (`-6`/`400141`), or rate-limit errors enter cache cooldown for `TERABOX_COOKIE_COOLDOWN_SECONDS` (`300s` default) while healthy cookies take over automatically.

> Full live config tables, cache keys, and diagnostics are available inside the UI at `/admin#cookies`.

---

## Cloudflare Anti-Blocking (Worker Relay + Proxy WAF)

Shared hosting servers share static datacenter IPs that TeraBox frequently CAPTCHA-walls (`errno 400210`). HOA Downloader ships [`cloudflare-worker/relay.js`](cloudflare-worker/relay.js) to solve this:

1. Open **Cloudflare Dashboard &rarr; Workers &amp; Pages** and create a Worker from `cloudflare-worker/relay.js` (free tier provides 100,000 requests/day).
2. Under Worker **Settings &rarr; Variables &amp; Secrets**, add `RELAY_SECRET` (or run `wrangler secret put RELAY_SECRET`).
3. Enable the relay in **`/admin#domains`** or `.env`:
   ```env
   TERABOX_USE_CLOUDFLARE_RELAY=true
   TERABOX_CLOUDFLARE_RELAY_URL=https://terabox-cf-relay.your-name.workers.dev
   TERABOX_CLOUDFLARE_RELAY_SECRET=your-32-char-secret
   TERABOX_TRUST_CLOUDFLARE_PROXY=true
   ```
4. **SSRF & Streaming Safety:** `relay.js` enforces HTTPS against `ALLOWED_TARGET_SUFFIXES`, verifies `X-Relay-Secret`, and supports both JSON API lookups and `stream: true` binary media pass-through for [`StreamProxyService`](app/Services/StreamProxyService.php).
5. When `TERABOX_TRUST_CLOUDFLARE_PROXY=true`, [`TrustCloudflareProxy`](app/Http/Middleware/TrustCloudflareProxy.php) resolves the true visitor IP from `CF-Connecting-IP` for rate limits, audit logs, and IP allowlists.

> Full domain allowlist, mirror sweep order, and Worker docs are built into `/admin#domains`.

---

## Hybrid FFmpeg Engine (Server + Browser WASM)

[`FfmpegService`](app/Services/FfmpegService.php) provides a **Hybrid conversion pipeline** so format conversion (`MP3 128–360 kbps`, `M4A`, `OPUS`, `WAV`, `MKV`, `AVI`, `WEBM`, `MOV`) works on any hosting:

| Mode | Trigger Condition | How Conversion Runs |
| :--- | :--- | :--- |
| **`server` / `hybrid`** | `TERABOX_FFMPEG_PATH`, `bin/ffmpeg`, `storage/bin/ffmpeg`, or `/usr/bin/ffmpeg` exists **and** PHP `proc_open()` is enabled | Server-side conversion streamed through `/api/media/transcode` |
| **`browser_wasm`** *(shared-hosting ready)* | Host disables `proc_open()` or has no `ffmpeg` binary, and `public/vendor/ffmpeg/*` is present | Lazy-loads self-hosted UMD `@ffmpeg/ffmpeg` (`v0.12.15`) + `ffmpeg-core.wasm` in the visitor's browser with **0% server CPU/RAM** and **no COOP/COEP headers** required |

Live mode telemetry is shown at `/admin#runtime` and in Column 2 (`Audio & MP3`) on the landing page.

---

## Environment Configuration Reference

Every application & downloader variable defined in [`config/terabox.php`](config/terabox.php) and [`.env.example`](.env.example):

### Application & Database

| Variable | Default | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `"HOA Downloader"` | Brand name shown across UI, OpenAPI spec, and emails |
| `APP_URL` | `http://localhost:8000` | Canonical base URL for generated stream/download links |
| `DB_CONNECTION` | `mysql` | `mysql` (default config: `lara-downloader`) or `sqlite` |
| `CACHE_STORE` | `database` | `file` recommended on zero-config shared hosting; `database`/`redis` supported |
| `SESSION_DRIVER` | `database` | `file` or `database` |

### Cookie Pool & Anti-Blocking

| Variable | Default | Description |
| :--- | :--- | :--- |
| `TERABOX_COOKIES` | `""` | Pool of cookies separated by `\|\|`, JSON array, or comma-separated tokens |
| `TERABOX_COOKIE` / `TERABOX_NDUS` | `""` | Single-cookie / bare-token fallback when `TERABOX_COOKIES` is empty |
| `TERABOX_COOKIE_ROTATION_STRATEGY` | `round_robin` | `round_robin`, `random`, or `least_used` |
| `TERABOX_COOKIE_COOLDOWN_SECONDS` | `300` | Seconds to skip a failed cookie before retrying |
| `TERABOX_ALLOW_CUSTOM_COOKIE` | `true` | Allow per-request cookie override (`cookie`/`ndus` or `X-TeraBox-Cookie`) |
| `TERABOX_RANDOMIZE_USER_AGENT` | `false` | Rotate User-Agent strings from built-in browser pool per request |

### Networking, Mirrors & Cloudflare

| Variable | Default | Description |
| :--- | :--- | :--- |
| `TERABOX_API_BASE_URL` | `https://www.terabox.com` | Primary fallback TeraBox origin |
| `TERABOX_TRY_INCOMING_ORIGIN_FIRST` | `true` | Try the submitted share link's host first before sweeping `mirror_origins` |
| `TERABOX_TRUST_CLOUDFLARE_PROXY` | `false` | Trust `CF-Connecting-IP` header for visitor IP detection |
| `TERABOX_USE_CLOUDFLARE_RELAY` | `false` | Route upstream API + CDN media traffic through Cloudflare Worker relay |
| `TERABOX_CLOUDFLARE_RELAY_URL` | `null` | HTTPS URL of deployed `cloudflare-worker/relay.js` |
| `TERABOX_CLOUDFLARE_RELAY_SECRET` | `null` | Shared secret matching `RELAY_SECRET` in `X-Relay-Secret` header |
| `TERABOX_TIMEOUT` | `25` | Upstream HTTP request timeout in seconds |
| `TERABOX_CONNECT_TIMEOUT` | `5` | TCP connect timeout in seconds before failing over to next mirror |
| `TERABOX_CACHE_TTL` | `300` | Share resolve cache TTL in seconds (`0` disables caching) |
| `TERABOX_VERIFY_SSL` | `true` | SSL verification (`false` only for local dev with missing CA certs) |
| `TERABOX_CA_BUNDLE` | `null` | Custom CA bundle `.pem` path |
| `TERABOX_HTTP_PROXY` | `null` | Optional HTTP/SOCKS proxy URL |

### Auth, API Protection, Quotas & FFmpeg

| Variable | Default | Description |
| :--- | :--- | :--- |
| `TERABOX_ADMIN_PASSWORD` | `null` | Optional `.env` admin login override (otherwise configured via `/admin/setup`) |
| `TERABOX_REQUIRE_API_KEY` | `false` | Enforce global or per-app API keys across `/api/*` endpoints |
| `TERABOX_API_KEYS` | `""` | Comma-separated global master API keys with full scopes |
| `TERABOX_REQUIRE_USER_APPROVAL` | `true` | Require admin approval for newly registered user accounts |
| `TERABOX_REQUIRE_APP_APPROVAL` | `true` | Require admin approval before newly created apps can mint API keys |
| `TERABOX_REQUIRE_GUEST_HUMAN_VERIFY` | `true` | Require math CAPTCHA verification for unauthenticated web users |
| `TERABOX_RATE_LIMIT` | `60` | Global API rate limit (requests per minute per API key or IP) |
| `TERABOX_DEFAULT_APP_RATE_LIMIT` | `60` | Default per-minute rate limit assigned to new Developer Apps |
| `TERABOX_DEFAULT_APP_DAILY_QUOTA` | `1000` | Default daily request quota for new Developer Apps (`0` = unlimited) |
| `TERABOX_FFMPEG_PATH` | `null` | Optional explicit path to server FFmpeg binary |
| `TERABOX_DOWNLOAD_DIR` | `storage/app/terabox-downloads` | Default output directory for CLI downloads |

> Settings saved in the `/admin` dashboard persist in the `terabox_settings` table and take precedence over `.env` at runtime via [`SettingsService::applyToConfig()`](app/Services/SettingsService.php).

---

## REST API Reference

### Authentication & Scopes

When `TERABOX_REQUIRE_API_KEY=true` (or when passing a scoped per-app developer token created in `/portal`):
- **Accepted Headers / Query Params:**
  - `X-API-Key: tbx_live_...`
  - `Authorization: Bearer tbx_live_...`
  - `?api_key=tbx_live_...` or `?key=tbx_live_...`
- **Available App Token Scopes:** `resolve`, `stream`, `download`, `admin`

### Endpoints

| Method | Endpoint | Scope | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/health` | Public | Server health status & masked cookie pool count |
| `GET` | `/api/openapi.json` | Public | Live OpenAPI `3.1.0` JSON specification matching active origin |
| `POST` / `GET` | `/api/media/resolve` | `resolve` | Multi-platform resolver (`url`, optional `platform`, `pwd`, `human_pass`) returning metadata, quality ladder, audio, containers & signed proxy URLs |
| `GET` / `POST` | `/api/resolve` | `resolve` | TeraBox share resolver (`url`/`link`, optional `dir`, `pwd`/`password`, `fs_id`, `cookie`) |
| `POST` | `/api/batch` | `resolve` | Batch resolve up to `8` TeraBox URLs (`links[]`) |
| `GET` / `HEAD` | `/api/stream` | `stream` | Range-seekable TeraBox inline stream proxy (`X-Total-Bytes`, auto `403`/`410` refresh, `&download=1` supported) |
| `GET` / `HEAD` | `/api/download` | `download` | Range-aware TeraBox attachment download proxy |
| `GET` / `HEAD` | `/api/media/stream` | `stream` | Token-signed multi-platform stream proxy |
| `GET` / `HEAD` | `/api/media/download` | `download` | Token-signed multi-platform attachment download proxy |
| `GET` | `/api/media/transcode` | `download` | Token-signed server FFmpeg transcoding endpoint (`mp3`, `mkv`, etc.) |
| `GET` | `/api/hls` | `stream` | Rewritten HLS `.m3u8` playlist (`480`, `720`, `1080`) with signed `/api/segment` URLs |
| `GET` / `HEAD` | `/api/segment` | Signed URL | Proxies HMAC-signed HLS `.ts` video segments |
| `GET` | `/api/media/history` | Session | Personal or guest recent played, downloaded, and platform summary |
| `POST` | `/api/media/activity` | Session | Records `played` or `downloaded` history events |
| `GET` | `/api/human/challenge` | Session | Issues human verification math challenge (`token`, `question`) |
| `POST` | `/api/human/verify` | Session | Verifies challenge answer and issues temporary `human_pass` |
| `GET` | `/api/cookies/status` | `admin` | Masked cookie pool health, hits, and active cooldown reasons |
| `POST` | `/api/cookies/reset` | `admin` | Clears all cookie cooldowns and usage hit counters |

### Error Codes & Upstream Reference

| HTTP | `error_code` | Upstream `errno` | Meaning |
| :--- | :--- | :--- | :--- |
| `400` / `422` | `missing_parameter` / `invalid_url` | — | Missing `url` or untrusted share host not in `supported_domains` |
| `401` | `unauthorized` | — | Missing, invalid, revoked, or expired API key |
| `401` | `password_required` | `-9`, `-12` | Password-protected share link requires passcode (`pwd`) |
| `403` | `forbidden` | — | Pending/suspended account/app, missing scope, or IP/Origin allowlist denial |
| `403` | `human_verification_required` | — | Guest user must solve `/api/human/verify` challenge |
| `404` | `not_found` | `-7`, `-10`, `105`, `31066` | Expired/deleted share or file not found |
| `429` | `rate_limited` / Quota Exceeded | — | Per-minute rate limit or daily app quota exceeded (`Retry-After` returned) |
| `502` | `cookie_invalid` / `upstream_unexpected` | `-6`, `400141` | Cookie rejected/expired or upstream omitted download link |
| `503` | `verification_required` | `400210`, `400310` | TeraBox CAPTCHA challenge triggered (auto-triggers cookie cooldown / relay) |

### API Examples

```sh
# Multi-platform resolve (TeraBox, YouTube, Facebook, Instagram, TikTok, X)
curl -X POST http://127.0.0.1:8000/api/media/resolve \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tbx_live_YOUR_TOKEN" \
  -d '{"url":"https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA","platform":"auto"}'

# Batch resolve TeraBox shares
curl -X POST http://127.0.0.1:8000/api/batch \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tbx_live_YOUR_TOKEN" \
  -d '{"links":["https://terabox.com/s/1xxxx","https://1024terabox.com/s/1yyyy"]}'
```

---

## Artisan CLI Commands

```sh
# Inspect cookie pool health, rotation order, hits & cooldown reasons
php artisan terabox:cookies

# Reset all cookie cooldowns and usage counters
php artisan terabox:cookies --reset

# List all files inside a TeraBox share URL
php artisan terabox:download "https://terabox.com/s/1xxxx" --list

# Download first video or specific fs_id cleanly with progress bar
php artisan terabox:download "https://terabox.com/s/1xxxx"
php artisan terabox:download "https://terabox.com/s/1xxxx" --fs-id=123456 --output=./downloads/video.mp4

# Download an entire folder using a custom one-off cookie
php artisan terabox:download "https://terabox.com/s/1xxxx" --dir="/Movies" --all --cookie="ndus=YOUR_TOKEN"
```

---

## Security Features

- **Token & Signature Hygiene:** Developer API tokens (`tbx_live_...`) are hashed via **SHA-256** in `api_tokens`; raw secrets are shown once at creation/rotation. Stream & segment URLs use HMAC-SHA256 signatures bound to `APP_KEY`.
- **Network & SSRF Protection:** Upstream redirects and domains are strictly checked against `supported_domains` / `ALLOWED_TARGET_SUFFIXES`, preventing open-proxy SSRF abuse.
- **Per-App Guardrails:** Supports IPv4/IPv6 CIDR allowlists (`allowed_ips`), web origin restrictions (`allowed_origins`), sliding per-minute rate limits (`rate_limit_per_minute`), and daily request quotas (`daily_quota`).
- **Brute-Force & Bot Protection:** Login/registration endpoints are throttled (`5/min`), unauthenticated resolve calls enforce signed human challenges (`HumanVerificationService`), and [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php) sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, and `Permissions-Policy`.

---

## Database Schema & Migrations

All schema migrations live under [`database/migrations/`](database/migrations/):

| Migration | Purpose |
| :--- | :--- |
| `0001_01_01_000000_create_users_table` | Users, password reset tokens, and sessions |
| `0001_01_01_000001_create_cache_table` | Database cache & atomic lock store |
| `0001_01_01_000002_create_jobs_table` | Queue jobs & failed jobs |
| `2026_12_17_000001_create_terabox_settings_table` | Persistent runtime settings, cookies, keys, domains & mirrors (`terabox_settings`) |
| `2026_12_17_000002_add_auth_and_api_apps_tables` | User roles/approvals, `api_apps`, `api_tokens`, and `auth_audit_logs` |
| `2026_12_17_000003_create_media_activities_table` | Played, downloaded, and resolved media history (`media_activities`) |
| `2026_12_17_000004_add_user_id_to_media_activities_table` | Per-user activity isolation and guest privacy scoping |

---

## Project Structure

```text
├── app/
│   ├── Console/Commands/        # Artisan CLI (terabox:download, terabox:cookies)
│   ├── Exceptions/              # TeraboxException HTTP & errno mapping
│   ├── Http/
│   │   ├── Controllers/Api/     # TeraboxController, MediaController
│   │   ├── Controllers/         # AdminController, AuthController, DeveloperPortalController
│   │   └── Middleware/          # EnsureValidApiKey, EnsureAdminAuthenticated, EnsureUserApproved,
│   │                            # SecurityHeaders, TrustCloudflareProxy
│   ├── Models/                  # User, ApiApp, ApiToken, AuthAuditLog, MediaActivity
│   └── Services/                # TeraboxService, MediaExtractorService, CookiePoolService,
│                                # StreamProxyService, FfmpegService, SettingsService, HumanVerificationService
├── cloudflare-worker/           # Edge relay Worker (relay.js & wrangler.toml)
├── config/terabox.php           # Master downloader, cookie pool, domain & quota configuration
├── database/migrations/         # 7 core migrations
├── public/vendor/ffmpeg/        # Self-hosted UMD ffmpeg.js + ffmpeg-core.wasm assets
├── resources/views/
│   ├── downloader.blade.php     # Main UI, moveable Download Manager popup, browser FFmpeg WASM
│   ├── welcome.blade.php        # Simple-language, SEO-ready welcome landing page (/welcome)
│   ├── admin/                   # Admin Control Center (/admin) & login/setup views
│   ├── portal/                  # User Account & Developer Portal (/portal)
│   └── auth/                    # Login, Register & Pending Approval screens
└── tests/                       # Feature & Unit test suites
```

---

## Testing & Code Quality

Run the automated test suite (PHPUnit) and Laravel Pint formatter checks:

```sh
# Full unit & feature test suite
php vendor/bin/phpunit --testdox

# Code style check (Laravel Pint)
php vendor/bin/pint --test
```

Current test suites cover:
- `AdminDashboardTest` — Setup, login, cookie management, API keys, cache/env sync, domain/mirror/Cloudflare controls, `#cookies` & `#domains` documentation
- `AuthAndDeveloperPortalTest` — Security headers, approval workflow, scoped tokens, quota/IP/Origin limits, brute-force throttling, portal profile/history/docs
- `MultiPlatformMediaTest` — Platform tabs, YouTube/FB/IG/TeraBox extraction, streaming proxy `X-Total-Bytes`, human CAPTCHA gate, moveable download manager, mobile responsiveness, `/welcome` SEO, Hybrid FFmpeg detection
- `TeraboxApiTest`, `TeraboxCommandsTest`, `TeraboxServiceTest`, `CookiePoolServiceTest` — Core TeraBox extraction, mirror sweep, `chunlei`/`nolimit`/transfer fallback, HLS segment signing, CLI commands, and cookie rotation

---

## Credits & License

- **Author:** **Rajib Adhikary and the HelpOfAi team**
- **Website:** [https://helpofai.com](https://helpofai.com)
- **Repository:** [https://github.com/helpofai/HOA-Downloader](https://github.com/helpofai/HOA-Downloader)
- **Text Domain:** `helpofai`
- **License:** Open-source under the [MIT License](composer.json).
