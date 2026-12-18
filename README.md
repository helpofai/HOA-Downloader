# TeraBox Video Downloader & API Server (Laravel)

A self-hosted TeraBox video downloader, HTML5 streaming player, REST API server, and Artisan CLI tool built with Laravel—designed to run cleanly on **shared hosting (cPanel / Apache / LiteSpeed)** as well as **VPS / Docker**.

## Features

- **REST API Server**: Resolve share URLs, browse folders, extract direct CDN links, and stream/download via proxy.
- **Web UI**: Zero-build Blade interface (no Node/Vite required in production) with folder navigation, HTML5 video player, and one-click downloads.
- **Range-Aware Streaming Proxy**: Streams video chunks via cURL with HTTP `Range` (`206 Partial Content`) forwarding so video seeking works without loading files into PHP memory.
- **Multi-Cookie Rotation & Failover**: Rotate multiple TeraBox `ndus` cookies (`round_robin`, `random`, or `least_used`) with automatic temporary cooldowns when a cookie hits rate limits or expires.
- **Optional API-Key Protection**: Toggleable via `.env` or Admin Dashboard, supporting `X-API-Key`, `Authorization: Bearer <key>`, or `?api_key=<key>`.
- **Admin Dashboard (`/admin`)**: Password-protected web control center to manage `ndus` cookies (add, bulk import, toggle, randomize order, reset cooldowns), generate/revoke API keys, toggle User-Agent randomization & rotation strategies, clear cache / regenerate session IDs, and sync settings to `.env`.
- **Artisan CLI Downloader**: Download single files or entire folders from the terminal with progress bars.

---

## Quick Start (Local)

1. Copy `.env.example` to `.env` (if not already created) and ensure `APP_KEY` is generated:
   ```sh
   composer install
   php artisan key:generate
   php artisan migrate
   ```
2. Add one or more TeraBox `ndus` cookies in `.env`:
   ```env
   TERABOX_COOKIES="ndus=YOUR_FIRST_NDUS; lang=en||ndus=YOUR_SECOND_NDUS; lang=en"
   TERABOX_COOKIE_ROTATION_STRATEGY=round_robin
   ```
3. Start the local server:
   ```sh
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Getting a TeraBox `ndus` Cookie

1. Log in to `https://www.terabox.com` (or `1024terabox.com`) in your browser.
2. Open Developer Tools (`F12`) -> **Application** (Chrome/Edge) or **Storage** (Firefox) -> **Cookies**.
3. Copy the value of the **`ndus`** cookie.
4. Add it to `.env` in `TERABOX_COOKIES` (raw `ndus` values or full `ndus=...; lang=en` strings are both accepted; separate multiple entries with `||` or use a JSON array).

---

## Optional API-Key Protection

Enable API key authentication in `.env`:

```env
TERABOX_REQUIRE_API_KEY=true
TERABOX_API_KEYS=your-secret-key-1,your-secret-key-2
```

When enabled, `/api/health` remains public while `/api/resolve`, `/api/stream`, `/api/download`, `/api/cookies/status`, and `/api/cookies/reset` require a valid key via:
- `X-API-Key: your-secret-key-1`
- `Authorization: Bearer your-secret-key-1`
- `?api_key=your-secret-key-1` (used automatically by `<video>` and download links)

---

## REST API Reference

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/health` | Public health check, API key flag, and masked cookie pool summary |
| `GET` / `POST` | `/api/resolve` | Resolve `url` (optional `dir`, `pwd`, `page`, `limit`, `cookie`) |
| `GET` | `/api/stream` | Stream a file inline with HTTP `Range` support (`url`, optional `fs_id`, `dir`) |
| `GET` | `/api/download` | Download a file as an attachment (`url`, optional `fs_id`, `dir`) |
| `GET` | `/api/cookies/status` | View masked cookie pool health and hit counters |
| `POST` | `/api/cookies/reset` | Clear all cookie cooldowns and usage counters |

Example:
```sh
curl -X POST http://127.0.0.1:8000/api/resolve \
  -H "Content-Type: application/json" \
  -H "X-API-Key: your-secret-key-1" \
  -d '{"url":"https://terabox.com/s/1xxxx"}'
```

---

## Artisan CLI Commands

```sh
# List files in a share URL
php artisan terabox:download "https://terabox.com/s/1xxxx" --list

# Download the first video (or specific fs_id) to storage/app/terabox-downloads
php artisan terabox:download "https://terabox.com/s/1xxxx"
php artisan terabox:download "https://terabox.com/s/1xxxx" --fs-id=123456 --output=./downloads/video.mp4

# Download all files inside a subfolder
php artisan terabox:download "https://terabox.com/s/1xxxx" --dir="/Movies" --all --output=./downloads

# Inspect cookie pool health or reset cooldowns
php artisan terabox:cookies
php artisan terabox:cookies --reset
```

---

## Shared Hosting (cPanel) Deployment

1. Locally (or via SSH), install production dependencies:
   ```sh
   composer install --no-dev --optimize-autoloader
   ```
2. Upload the project files to your hosting directory (e.g., `public_html` or a folder above `public_html`).
   - **Recommended**: Point your domain's DocumentRoot to the `public/` folder.
   - **Fallback**: If your host forces DocumentRoot to `public_html/`, the included root `.htaccess` protects `.env`, `storage/`, and `vendor/` and routes traffic into `public/`.
3. Set production `.env` values (file-based cache/sessions require zero database setup on shared hosting):
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   CACHE_STORE=file
   SESSION_DRIVER=file
   ```
4. Ensure `storage/` and `bootstrap/cache/` are writable (`755` or `775`).

---

## Docker Deployment

```sh
docker compose up -d --build
```
The server will listen on `http://localhost:8080`.
