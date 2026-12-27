# HOA Downloader — Repository Engineering Rules (`AGENTS.md`)

These rules apply to **every AI agent and developer** working on **HOA Downloader** (Laravel multi-platform media downloader & API server: TeraBox, YouTube, Facebook, xHamster, Instagram, TikTok, X/Twitter).

---

## 1. Golden Rules (Read First)

1. **Inspect before editing:** Always read existing files and related services/tests before adding or changing code. Never guess method signatures, config keys, or route names.
2. **Never break existing features:** Preserve existing API contracts, fallback paths, config keys, and tests. When introducing a new system (e.g., `ProxyPoolService`), wire it **ahead of** legacy fallbacks with zero-overhead opt-out when disabled.
3. **Upgrade existing systems instead of duplicating:** Reuse shared helpers (`HandlesSignedMediaTokens`, `StreamProxyService`, `FfmpegService`, `ProxyPoolService`, `SettingsService`, `WebUiAccessService`, `PlayerEmbedService`, `DiagnosticsLogService`).
4. **Strict file size limit (`< 1,000` lines):** Every source file under `app/`, `resources/`, `routes/`, `config/`, `public/js/`, `public/css/`, `tests/`, and `relay-nodes/` must stay **under 1,000 lines**. Split large classes into cohesive sub-classes and large Blade views into dotted partials.
5. **Dedicated folder per new platform/feature:** Keep all code for a new platform or subsystem grouped in its own folder (e.g., `app/Services/<Platform>/`, `resources/views/<platform>/`, `app/Http/Controllers/Admin/<Platform>AdminController.php`).
6. **Use `terabox_settings` for config, create real DB migrations when data needs them:** Store lightweight runtime settings, toggles, and small config pools in `terabox_settings` via `SettingsService` (no unnecessary migration churn for simple settings). **Create a dedicated SQL table + Laravel migration** whenever a feature stores relational, high-volume, searchable/paginated, per-user, or **heavy concurrent write** data (e.g., per-domain analytics, health/uptime history logs, billing/subscriptions, audit trails, usage metering — matching existing tables like `media_activities`, `api_apps`, `api_tokens`, `auth_audit_logs`). Always ship safe, idempotent migrations (`Schema::hasTable` / additive indexes) so shared-hosting updates run cleanly.
7. **Always write advanced, beginner-friendly Admin docs with concrete examples for EVERY field:** Every `/admin` page, tab, section, and form field (like `#branding`, `#xnxx`, `#proxies`, `#ytdlp`) must include **both**:
   - **Concise inline help + a safe fake example** directly under each input field (format, recommended range/size, where it appears, and what leaving it blank does).
   - **An advanced section reference block** (collapsible `<details>` or split dotted partial like `dashboard.<page>-docs.blade.php`) with copy-paste safe fake examples (`EXAMPLE_TOKEN`, `G-EXAMPLE123`, `https://example.com`), good-vs-bad comparisons, exact generated output snippets (HTML/JSON/cURL), step-by-step setup clicks, and a troubleshooting table covering common mistakes & fixes.
8. **Production-grade, modern logic only (no prototypes):** Always fix the real root cause of bugs instead of masking errors. Build complete, end-to-end features with modern PHP 8.2+/Laravel/JS patterns, proper validation, error handling, edge-case protection, diagnostics, UI polish, and tests — never leave half-finished placeholders, TODO stubs, or fragile hacks.
9. **Multi-platform parity (never fix just one platform!):** HOA Downloader is a **multi-platform** engine (TeraBox, YouTube, xHamster, Facebook, Instagram, TikTok, X/Twitter). Whenever you find a bug in one platform's resolution, HLS handling, token minting, streaming, proxy routing, IP resolution, or error handling, **always audit and fix the same bug across ALL platforms and shared controllers** (`MediaController`, `HandlesSignedMediaTokens`, `YouTubeController`, `FacebookController`, `XhamsterController`, `TeraboxController`, `YtDlpFormatMapper`, `StreamProxyService`, `ProxyPoolService`).

---

## 2. Repository Map — Read These Files First

| Area | Key Files & Purpose |
|---|---|
| **App Config & Env Overlay** | `config/terabox.php` (defaults), `app/Services/SettingsService.php` (DB overlay, `applyToConfig()`, getters/savers, `.env` export) |
| **Routes** | `routes/web.php` (UI pages, `/admin`, `/portal`, `/docs`), `routes/api.php` (REST endpoints, middleware, rate limits) |
| **Shared API & Streaming** | `app/Http/Controllers/Api/Concerns/HandlesSignedMediaTokens.php` (signed media tokens, per-token `user_agent` & `force_relay`), `app/Services/StreamProxyService.php` (Range-aware cURL pipe), `app/Services/FfmpegService.php` (live stdout `pipe:1` for `mp3`/`opus`/`wav`/`mkv` + disk fallback) |
| **Proxy & Multi-Region Pool** | `app/Services/Proxy/ProxyPoolService.php` (Tier 1/2/3 routing, strategies, sticky keys, cooldowns on `403/407/429/451/502/503/504/530`), `app/Http/Controllers/Admin/ProxyAdminController.php` |
| **Platform Engines** | `app/Services/Terabox/` (`TeraboxHttpClient`, `TeraboxShareClient`, `TeraboxDlinkResolver`, `TeraboxHtmlParser`), `app/Services/YouTube/`, `app/Services/Xhamster/`, `app/Services/Facebook/`, `app/Services/MediaExtractorService.php` |
| **Cloudflare & Relay Nodes** | `app/Services/RelaySyncService.php` (single source of truth for syncing allowlists!), `cloudflare-worker/relay.js`, `relay-nodes/server.mjs` (Node 18+ VPS/Passenger), `relay-nodes/relay.php` (shared hosting PHP 8+), `relay-nodes/package.json`, `relay-nodes/README.md` |
| **Security & Auth** | `app/Http/Middleware/EnsureValidApiKey.php` (`hoa_live_...` keys), `app/Services/WebUiAccessService.php` (`X-HOA-Web-Token` / `ui_tok` bypass for built-in UI), `app/Services/HumanVerificationService.php`, `app/Services/Admin/DiagnosticsLogService.php` |
| **Admin UI & Split Views** | `resources/views/admin/dashboard.blade.php` + `dashboard.*.blade.php`, `resources/views/downloader.blade.php` + `downloader/*.blade.php`, `resources/views/docs/api.blade.php` + `api.*.blade.php`, `resources/views/portal/index.blade.php` + `portal.*.blade.php` |
| **Frontend Assets** | `public/js/hoa-player.js` (HLS/low-network player), `public/css/hoa-player.css`, `public/vendor/ffmpeg/` (browser WASM), `public/vendor/hls/` |
| **Tests** | `tests/Feature/` (`ProxyPoolTest`, `YouTubeDownloaderTest`, `XhamsterDownloaderTest`, `FacebookDownloaderTest`, `TeraboxApiTest`, `AdminDashboardTest`, `MultiPlatformMediaTest`, `SystemUpdaterTest`, `AuthAndDeveloperPortalTest`) |

---

## 3. Blade & Naming Conventions

- **Dotted Blade partials:** Laravel's `@include` converts `.` into `/`. To keep exact dotted filenames (`dashboard.proxies.blade.php`, `downloader.modals.blade.php`), **always** render split partials with:
  ```blade
  {!! view()->file(resource_path('views/admin/dashboard.example.blade.php'), $__data)->render() !!}
  ```
- **API Key Prefix:** Always use `hoa_` / `hoa_live_` (never legacy `tbx_`).
- **Controller Modularity:** Keep `AdminController.php` lean — put new admin feature actions in `app/Http/Controllers/Admin/<Feature>AdminController.php`.
- **Keep constructors backwards-compatible:** Prefer optional nullable constructor parameters (`?MyHelper $h = null`) or `app(ProxyPoolService::class)` inside methods so existing `new Extractor()` instantiations never break.
- **Structured Code Comment Standard (mandatory for multi-platform & shared files):**
  - Start every multi-platform/shared file (e.g., `cloudflare-worker/relay.js`, `relay-nodes/server.mjs`, `relay-nodes/relay.php`, `config/terabox.php`, `routes/api.php`, `SettingsService.php`) with a short **header docblock** stating: **Purpose**, **Security / Key Invariants**, and **Related Files** (e.g., auto-sync relationship with `RelaySyncService`).
  - Group multi-platform entries (domains, routes, config blocks, switch branches) with clear platform section comments (e.g., `// --- TeraBox (TB) — ... ---`, `// --- YouTube (YT) — ... ---`, `// --- xHamster (XH) — ... ---`).
  - Divide major files into numbered logical sections (`// 1. Allowlist`, `// 2. Helpers`, `// 3. Request Handler`) and add concise purpose comments explaining *why* on non-obvious security checks, fallbacks, workarounds, or protocol rules (e.g., IP-lock, SSRF redirect checks, timing-safe auth, `HTTP 451`).
  - Keep comments accurate and concise — never comment obvious one-liners (`// return $x`) or leave stale/dead comments when refactoring.

---

## 4. Checklist: Adding a New Platform (or Upgrading an Existing One)

When adding a new platform (e.g., `ExamplePlatform`):

1. Create `app/Services/ExamplePlatform/` with focused sub-classes (`UrlParser`, `HttpClient`, `HtmlParser`, `MediaExtractor`).
2. Wire `ProxyPoolService::sendWithFailover('example', ...)` in its HTTP client **before** any legacy relay/direct call, with a sticky key (video ID or path).
3. Add defaults to `config/terabox.php` and DB overlay getter/setter in `app/Services/SettingsService.php`.
4. Add `app/Http/Controllers/Api/ExampleController.php` reusing `HandlesSignedMediaTokens`, plus routes in `routes/api.php` (resolve, stream, download) and UI page in `routes/web.php` + `resources/views/example/`.
5. Add `app/Http/Controllers/Admin/ExampleAdminController.php`, `/admin#example` sidebar button in `dashboard.layout.blade.php`, and `dashboard.example.blade.php` (with beginner setup docs & live tester).
6. Update **all 4 allowlist places** together so relays never block or drop hosts:
   - `app/Services/RelaySyncService.php` (`collectAllRelaySuffixes()` / `CDN_SUFFIXES`)
   - `cloudflare-worker/relay.js` (`ALLOWED_TARGET_SUFFIXES`)
   - `relay-nodes/server.mjs` (`ALLOWED_TARGET_SUFFIXES`)
   - `relay-nodes/relay.php` (`ALLOWED_TARGET_SUFFIXES`)
7. Update `docs/api.*.blade.php` and `resources/views/downloader/` platform selector if exposed in the main UI.
8. Add `tests/Feature/ExampleDownloaderTest.php` using `Http::fake()` (never depend on live third-party sites in PHPUnit).

---

## 5. Networking, Relay, Proxy & Long-Media Rules

- **Control plane vs. Data plane:** Route only lightweight resolve/metadata requests (~50 KB/video) through `ProxyPoolService` so Tier 2 residential bandwidth stays cheap.
- **YouTube IP-lock rule:** `googlevideo.com` URLs carry `&ip=<RESOLVE_IP>` and return `HTTP 403` if resolved via one IP and downloaded via another. Prefer direct InnerTube when Proxy Pool is off; when resolved via `*_relay`, forward `force_relay => true` and matching `user_agent` inside the signed token.
- **Geo/legal blocks:** Treat HTTP `451` (e.g., UK Online Safety Act) as a failover/cooldown trigger in `ProxyPoolService`, and do not overwrite primary `403`/`410`/`429`/`451` statuses with dead-mirror `503`/`530`.
- **Multi-platform HLS & download invariants:**
  - **Never serve raw `.m3u8` text playlists as video downloads:** Always detect HLS entries via the shared helper `HandlesSignedMediaTokens::isHlsMediaPayload()` (covering `is_hls`, `source_type` in `['xhamster_hls', 'hls_playlist', 'terabox_hls']`, `format === 'm3u8'`, `mpegurl` MIME, or `.m3u8` URLs) across `/api/media/resolve`, `/api/youtube/*`, `/api/facebook/*`, and `/api/xhamster/*` so downloads always stream/merge full segments instead of saving a ~15 KB playlist file.
  - **Never hardcode IPv4-only (`force_ip_resolve => 'v4'` / `CURL_IPRESOLVE_V4`):** Modern CDNs (e.g., `googlevideo.com`, `xhmediacdn.com`) expose IPv6-only edges that fail with `cURL error 6: Could not resolve host` when IPv4 is forced. Always leave HTTP clients dual-stack or use `CURL_IPRESOLVE_WHATEVER`.
  - **Shared controller token parity:** Every token minted in `MediaController` and dedicated platform controllers (`YouTubeController`, `FacebookController`, `XhamsterController`) must preserve `is_hls`, `user_agent`, and `force_relay` consistently (and reuse `HandlesSignedMediaTokens` instead of copy-pasting token proxy logic).
- **Large / 5h+ media:**
  - Server FFmpeg streams `mp3`, `opus`, `wav`, and `mkv` live via stdout (`pipe:1`) with `-reconnect 1 -reconnect_streamed 1` and `@set_time_limit(0)` — avoid buffering multi-GB files to `/tmp`.
  - Prefer native audio-only streams (`m4a`/`opus`) for MP3 conversions.
  - Direct downloads `> 500 MB` bypass JS `Blob` RAM buffering (`<a download>`); browser WASM FFmpeg warns/blocks inputs `> 350 MB`.

---

## 6. Security & Secrets Rules

- **Never commit or expose secrets:** No real cookies, `ndus` tokens, `X-Relay-Secret` values, proxy passwords, API keys, or `.env` files in code, docs, tests, logs, or chat output. Use obvious placeholders (`CHANGE_TO_LONG_RANDOM_SECRET`, `EXAMPLE_TOKEN`, `YOUR_USER:YOUR_PASS`).
- **Mask & redact everywhere:** Always mask proxy credentials (`user:****@host`), cookies, and secrets in Admin views and diagnostic logs (`DiagnosticsLogService`, `ProxyPoolService::redactSecrets()`).
- **SSRF protection:** Every relay (`cloudflare-worker/relay.js`, `relay-nodes/server.mjs`, `relay-nodes/relay.php`) must enforce strict domain allowlisting, manual redirect validation on every hop, constant-time `X-Relay-Secret` checks, and header stripping.
- **Auth boundary:** Built-in UI routes stay usable via `WebUiAccessService` session-bound tokens even when `require_api_key=true`, while external API callers must pass a valid `hoa_live_...` key.

---

## 7. Verification Checklist (Before Finishing Any Task)

Run the relevant checks after your final edit and report exact results:

```powershell
# 1. PHPUnit tests (run targeted file during iteration, full suite for cross-cutting changes)
php vendor/bin/phpunit

# 2. Laravel Pint code style check on touched PHP files
php vendor/bin/pint --test <touched-php-files>

# 3. Syntax checks when editing JS / standalone PHP relays
node --check relay-nodes/server.mjs
php -l relay-nodes/relay.php

# 4. Line-count check (every source file must stay < 1,000 lines)
Get-ChildItem -Recurse -File app,resources,routes,config,public/js,public/css,tests,relay-nodes |
  ForEach-Object { [PSCustomObject]@{ Lines = (Get-Content $_.FullName).Count; File = $_.FullName } } |
  Where-Object { $_.Lines -ge 1000 }
```

- **Windows PowerShell 5.1 note:** Do not use bash `&&` or `||` chaining; use `;`. Write multi-line diagnostic PHP scripts to a temporary file rather than complex inline `php -r` quoting.
- **Prerequisites:** If `php` or `composer` is missing, verify `php -v` and `composer -V` before running Laravel commands.

---

## 8. Git & Release Rules

- **Single branch (`main`):** Never create or push extra branches unless explicitly asked.
- **Do not push unprompted:** Keep changes local until the user explicitly says `push`.
- **Check `git status` and `git diff` before staging:** Watch out for unintended auto-synced edits (e.g., `cloudflare-worker/relay.js` modified during local Admin testing) and never commit temp/scratch/zip files.
- **Shared-hosting parity:** Keep local repo files and live GitHub `main` files aligned — no undocumented manual server-only edits.

---

## 9. Owner Preferences & Working Style

1. **Simple workflow:** Develop locally → verify → wait for explicit `push` → push to `main` → pull/update live server (`downloader.helpofai.com`). Never introduce extra branches or server-only files.
2. **Evidence over guessing:** Always inspect `storage/logs/laravel.log` (note: log timestamps are **UTC**, IST = UTC+05:30) and reproduce with a small diagnostic script before changing code.
3. **Honest trade-offs:** Clearly separate *what a fix solves* from *what it cannot solve* (e.g., a YouTube cookie fixes `LOGIN_REQUIRED` bot gates, not country geo-blocks or deleted videos; a single VPS hides your main IP but is still a datacenter ASN).
4. **Beginner-first communication & docs:** Write Admin guides, error messages, and setup docs with numbered clicks, copy-paste commands, clearly fake placeholders, and troubleshooting tables.
5. **UI/UX standards the owner expects:**
   - **Mobile-first player (`public/js/hoa-player.js`):** Controls must never cover the video frame on mobile devices.
   - **Low-network resilience:** Smart `navigator.connection` start quality, 60–120s tuned `hls.js` buffer, stall prebuffer guard, one-tap lower-quality toast, and live buffered-seconds display.
   - **Modern Download Manager:** Background downloads continue when the modal is minimized/closed, with HTTP `Range` **Pause & Resume**, concurrent **multi-download** support, and `<a download>` bypass for `> 500 MB`.
   - **Rich metadata & working folders:** Show file size, duration, modified time, codec, FPS, bitrate, and estimated audio sizes in Col 1 / Col 2 / Col 3; clicking folders must actually browse inside subfolders.
   - **Self-hosted frontend vendors:** Keep `public/vendor/ffmpeg/` and `public/vendor/hls/` self-hosted rather than relying on fragile CDNs.
6. **Concise reporting:** Summarize exact changes, exact test/lint outputs, and clickable `file://` links. Never claim a fix works on live without distinguishing local vs. live testing.

---

## 10. Hard-Won Platform & Hosting Lessons (Avoid Repeat Bugs!)

### Platform-Specific Pitfalls
- **xHamster:**
  - UK servers/relays (including `ssh-node-gb2` and UK CF edges) trigger **HTTP `451`** (Online Safety Act) or **`HTTP 200` with stripped `sources_keys: null`**. Route xHamster via non-UK relays (`US`, `DE`, `NL`, `SG`).
  - `xhamster42.com` frequently returns dead-mirror **`HTTP 530`** — never let it mask primary `451`/`403`/`410`/`429` errors.
  - Modern `xplayerSettings.sources` uses obfuscated tokens; keep the raw unencrypted `.m3u8` extraction and single direct-fetch fallback (`xhamster_direct_fallback`) intact.
- **YouTube:**
  - Deprecated `19.x` mobile clients fail/cipher streams; use **`IOS 20.10.4` + `ANDROID_VR 1.56.21` muxed merge**. `ANDROID_VR` can hit `LOGIN_REQUIRED` while `IOS` returns adaptive video + separate audio.
  - Unauthenticated IPs (including free Cloudflare Worker edges) intermittently flicker between `HTTP 200 OK` and **`LOGIN_REQUIRED: Sign in to confirm you're not a bot`** (`HTTP 200` in body!). A secondary/throwaway YouTube cookie in `/admin#youtube` is the #1 free fix.
  - **`googlevideo.com` IP-lock:** Resolve IP and download IP must match or YouTube returns **`HTTP 403`**. Always preserve `force_relay` + `user_agent` token forwarding.
  - Region-locked content (e.g., *Gopal Bhar*) returns `UNPLAYABLE: not available in your country` on UK servers — cookies do **not** bypass geo-locks; use an allowed region relay (`IN`/`SG`/`US`).
- **TeraBox:**
  - `ndus` cookies rotate/expire or hit `errno: 460030` (CAPTCHA) and `errno: 2` on `/api/shorturlinfo`.
  - Subfolder browsing requires normalized `dir`, `sekey`/`BOXCLND` cookies, WAP `$dir`, skipping directory entries for `$primaryFsId`, and dedicated `openFolder()` JS.
- **Cloudflare Worker (`cloudflare-worker/relay.js`):**
  - Free Workers are great as Tier 1 helpers but **not** guaranteed unblockers (shared IPs, UK routing, burst bot-scoring). Always verify `git diff cloudflare-worker/relay.js` before committing — tests or local Admin saves can trigger `RelaySyncService`.

### Shared-Hosting & Relay Pitfalls
- **Phusion Passenger / cPanel Node.js:** `process.env.PORT` can be a **Unix socket path or named pipe** — never unconditionally cast it with `Number()`. Keep `relay-nodes/package.json` (`"type": "module"`, `"engines": { "node": ">=18" }`); note some older panels reject `.mjs` (rename to `app.js` and update `"main"`).
- **Shared-hosting PHP timeouts & `proc_open`:** Synchronous PHP/LiteSpeed/Cloudflare requests often abort after 60–300s; `proc_open` may be disabled. Always preserve hybrid `server` + `browser_wasm` FFmpeg support.
- **VPS relays:** Bind `HOST=127.0.0.1` behind Caddy/Nginx HTTPS instead of exposing port `8787` directly; always require a strong `RELAY_SECRET`.
- **System Updater (`SystemUpdaterService`):** Unauthenticated GitHub API checks hit `HTTP 403` rate limits — support optional GitHub PAT tokens, backups, rollback, and live NDJSON streaming logs.

---

## 11. Windows Local Dev & Testing Gotchas

- **PowerShell 5.1 quoting:** Never run complex inline `php -r "...$var..."` with double quotes (PowerShell interpolates `$var` and mangles nested quotes). Write diagnostic scripts to a temporary `.php` file outside the repo (and never commit them).
- **Laravel test gotchas:**
  - `postJson()` strips session cookies unless chained with `->withCredentials()`.
  - Watch-page YouTube tests must fake `youtubei/v1/player*` with `500` so PHPUnit never hits live YouTube.
  - Use `JSON_UNESCAPED_SLASHES` or direct array assertions when verifying URLs in JSON (otherwise `\/` breaks substring checks).
  - Use `assertSee('... &amp; ...', false)` when Blade escapes ampersands.
  - Set `config()->set('terabox.require_guest_human_verify', false);` in tests that call guest endpoints directly without a challenge token.
- **Exact debugging order:** (1) Check `storage/logs/laravel.log` → (2) Confirm active DB settings (`SettingsService`, `ProxyPoolService::status()`, relay/cookie booleans — never print secrets!) → (3) Reproduce with a small scratch script → (4) Make the minimal fix → (5) Re-test live URL + PHPUnit + `pint --test`.

