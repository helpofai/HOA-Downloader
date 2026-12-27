# HOA Downloader Extension — Engineering Rules (`hoa-extension/AGENTS.md`)

These rules apply to **every AI agent and developer** modifying the **HOA Downloader Hybrid Browser Extension (`v2.2.0`)** under `hoa-extension/`. For backend Laravel API, proxy pool, relay nodes, and server platform rules, also follow the root [`../AGENTS.md`](../AGENTS.md).

---

## 1. Golden Rules (Read First)

1. **Inspect before editing:** Read the relevant JS/HTML/manifest files before changing message types, storage keys, DNR rule IDs, or host regexes. Never guess contracts between `content.js`, `page-bridge.js`, `background.js`, `popup.js`, `options.js`, and the Laravel server.
2. **Zero build step (pure ES Modules + Vanilla JS):** Keep the extension 100% runnable directly via **Load unpacked** (no webpack/vite/npm build required). All files use standard modern browser JS compatible with Chromium MV3 and Firefox 121+.
3. **Strict file size limit (`< 1,000` lines):** Every source file under `hoa-extension/` must stay **under 1,000 lines**.
   - Watch carefully: `background.js` (`951` lines) and `content.js` (`931` lines) are close to the limit — extract new subsystems into focused ES modules (like `updater.js`, `hls-grabber.js`, `drawer-styles.js`) instead of bloating them.
4. **Cross-browser MV3 parity (Chromium + Firefox 121+):**
   - Always use `const ext = globalThis.browser ?? globalThis.chrome;` and support both callback and Promise APIs cleanly.
   - Keep **`manifest.json`** (Chromium `service_worker`) and **`manifest.firefox.json`** (Firefox `background.scripts` + `browser_specific_settings.gecko.update_url`) **in exact sync** on `version`, `description`, `permissions`, `host_permissions`, `content_scripts`, and `web_accessible_resources`.
5. **Privacy & zero secrets:**
   - Never hardcode real cookies, `ndus` tokens, API keys, or secrets.
   - Only read active-tab cookies (`ext.cookies.getAll`) when the user **explicitly** clicks *Send Cookie to HOA Admin* or enables *Forward cookies during Server Resolve*.
   - Never log raw cookies or API keys to `console.*` or send telemetry to third parties.
6. **Website-only updates (zero GitHub API calls):**
   - Update checks run strictly against the user's configured HOA server (`GET <serverUrl>/api/extension/version`, cached 6 hours in `updater.js`).
   - Always bump `version` in **both** `manifest.json` and `manifest.firefox.json` when shipping user-facing changes so 1-click updaters detect the release.
7. **Multi-platform & dynamic-host parity:**
   - Every supported platform (YouTube, TeraBox, Facebook, xHamster, XNXX, Instagram, TikTok, X) must stay aligned across `background.js`, `page-bridge.js`, `content.js`, `popup.js`, and server `ExtensionController::version()` (`supported_hosts`).
   - Admin-added domains (e.g., `xnxx.example`) must flow automatically through `hoa_update_state.supportedHosts` into `detectPlatformFromUrl()`, `matchesDynamicSupportedHost()`, and `page-bridge.js` (`dynamicHosts`).
8. **Production-grade DOM & XSS safety:**
   - Always build UI nodes with `document.createElement()` / `textContent` (never inject untrusted page titles, URLs, or server error strings via raw `innerHTML`).
   - Keep the floating drawer isolated inside a Shadow DOM (`content.js` + `drawer-styles.js`) so host-page CSS cannot break it and extension CSS cannot break host pages.
   - Validate all external URLs to `http:` / `https:` before fetching or opening tabs.

---

## 2. Extension Repository Map

| File | Approx. Lines | Responsibility |
|---|---:|---|
| `manifest.json` | 75 | Chromium MV3 manifest (Chrome, Edge, Brave, Opera, Vivaldi, Arc) |
| `manifest.firefox.json` | 84 | Firefox 121+ MV3 manifest (`background.scripts` + `update_url`) |
| `background.js` | 951 | MV3 service worker / event page: `webRequest` sniffer, DNR `Referer`/`Origin` rules, native `downloads` bridge, HOA Server API client (`/api/media/resolve`, `/api/cookies/submit`, `/api/health`), YouTube InnerTube direct resolver, HLS fetch proxy |
| `content.js` | 931 | Isolated-world Shadow DOM floating pill (`↓ HOA Download`) & drawer UI, per-button inline progress bars, quality/category rendering, dynamic host loading, Server Resolve & cookie submission triggers |
| `page-bridge.js` | 728 | `MAIN`-world read-only extractor (`ytInitialPlayerResponse`, `window.initials`/`xplayerSettings`, XNXX `html5player.setVideoUrl*`, TeraBox same-origin API, social inline JSON, HTML5 `<video>`/`<audio>`/`<source>` tags) |
| `hls-grabber.js` | 372 | Client-side HLS (`.m3u8`) master/variant resolver & segment downloader |
| `drawer-styles.js` | 198 | Scoped CSS injected inside the `content.js` Shadow DOM |
| `updater.js` | 125 | 6-hour cached version checker (`GET /api/extension/version`), `supportedHosts` cache, and 1-click PowerShell/Bash command fallbacks |
| `popup.html` / `popup.js` / `popup.css` | 47 / 270 / 194 | Toolbar popup: Streams & Downloads tabs (Pause/Resume/Cancel/Open Folder), Server Resolve shortcut, Settings link |
| `options.html` / `options.js` / `options.css` | 187 / 223 / 136 | Settings page: Server URL, `hoa_live_...` API key, Live Health Test, Update Manager (with Copy 1-Click Update Command), format/sniffer/WASM/cookie toggles |
| `icons/icon{16,48,128}.png` | — | Extension toolbar & store icons |
| `README.md` | — | End-user install, 1-click update, settings, and troubleshooting guide |

---

## 3. Architecture, Message Bus & Storage Keys

### Cross-Context Communication
- **`page-bridge.js` (`MAIN`) ↔ `content.js` (Isolated):** `window.postMessage`
  - `content.js → page-bridge.js`: `{ source: 'HOA_EXT_REQUEST_EXTRACT', dynamicHosts }`
  - `page-bridge.js → content.js`: `{ source: 'HOA_EXT_PAGE_MEDIA', url, platform, meta, items }`
- **UI (`content.js`, `popup.js`, `options.js`) → `background.js`:** `ext.runtime.sendMessage({ type, ... })`
  - Core types: `HOA_GET_SETTINGS`, `HOA_RESOLVE_VIA_SERVER`, `HOA_RESOLVE_YOUTUBE_DIRECT`, `HOA_SUBMIT_COOKIE_TO_ADMIN`, `HOA_TEST_SERVER`, `HOA_CHECK_UPDATE`, `HOA_DISMISS_UPDATE`, `HOA_FETCH_HLS_RESOURCE`, `HOA_OPEN_OPTIONS`, `HOA_OPEN_URL`.

### Storage Keys
- **`ext.storage.local`:**
  - Settings keys (`serverUrl`, `apiKey`, `showFloatingButton`, `enableNetworkSniffer`, `forwardCookieOnServerResolve`, `preferredFormat`, `autoOpenWasm`)
  - `hoa_update_state` (cached version info, release notes, 1-click commands, **`supportedHosts`** from `/api/extension/version`)
  - `hoa_drawer_pos`, `hoa_fab_pos` (persisted drag positions)
- **`ext.storage.session`:** Per-tab sniffed media registry (survives MV3 service worker sleep without writing browsing history to disk).

### DeclarativeNetRequest (`declarativeNetRequest`) Rule IDs (`background.js`)
Always assign **unique numeric IDs** when adding CDN `Referer` / `Origin` rules (prevents HTTP `403` hotlink/CORS rejections):

| Rule ID | URL Filter | Headers Set | Purpose |
|---:|---|---|---|
| `9101` | `\|\|googlevideo.com/` | `Referer`, `Origin` (`youtube.com`) | YouTube media chunks |
| `9102`–`9104` | `\|\|xhmediacdn.com/`, `\|\|xhcdn.com/`, `\|\|ahcdn.com/` | `Referer` (`xhamster.com`) | xHamster CDNs |
| `9105`–`9106`, `9109`–`9110` | `teraboxcdn.com`, `baidupcs.com`, `pcs.baidu.com`, `teraboxdata.com` | `Referer` (`terabox.com`) | TeraBox download CDNs |
| `9107` | `\|\|fbcdn.net/` | `Referer` (`facebook.com`) | Facebook video/audio CDNs |
| `9108` | `\|\|youtube.com/youtubei/v1/player` | `Referer`, `Origin` (`youtube.com`) | Prevents `Origin: chrome-extension://` `HTTP 403` |
| `9111`–`9112` | `\|\|xnxx-cdn.com/`, `\|\|xvideos-cdn.com/` | `Referer` (`xnxx.com`) | XNXX CDNs |

---

## 4. Checklist: Adding a New Platform to `hoa-extension/`

1. **`background.js`:**
   - Add host regex to `detectPlatformFromUrl()`.
   - Add unique DNR `Referer` rule IDs (`9113+`) inside `installHeaderRules()` for the platform's media CDN(s).
2. **`page-bridge.js`:**
   - Add host check in `detectPlatform()` (regex + `matchesDynamicHost(h, '<platform>')`).
   - Add `extract<Platform>(items, seen)` (read-only; never throw into host page) and call it in `runExtraction()`.
3. **`content.js`:**
   - Add `<platform>: '<Label>'` to `PLATFORM_LABELS`.
   - Add host regex to `SUPPORTED_HOSTS_RE`.
4. **Server sync (`../app/Http/Controllers/ExtensionController.php`):**
   - Publish `<platform>` hosts under `supported_hosts` in `/api/extension/version` so admin-added domains propagate automatically.
5. **Manifests & Docs:**
   - Update `description` and bump `version` in **both** `manifest.json` and `manifest.firefox.json`.
   - Update `hoa-extension/README.md` and the DNR table above.
6. **Verify:** Run all syntax & line-count checks below, reload unpacked in browser, and test both **in-browser extraction** and **Resolve via HOA Server**.

---

## 5. Hard-Won Extension Pitfalls (Avoid Repeat Bugs!)

- **MV3 Service Worker Sleep:** Chromium terminates idle service workers after ~30s. Never rely solely on in-memory Maps (`memTabMedia`) — always mirror per-tab sniffed streams to `ext.storage.session` and settings/update state to `ext.storage.local`.
- **YouTube `Origin: chrome-extension://` `HTTP 403`:** Chrome injects `Origin: chrome-extension://...` on background `fetch()` calls, which YouTube InnerTube rejects with `403`. Keep DNR rule `9108` intact.
- **No Raw `.m3u8` / Fragment Spam in Clean Streams:** Keep `popup.js` and `content.js` filtering out tiny sniffed segments (`< 5 MB` video fragments) and unwanted raw containers (`mpd`, `mkv`, `webm`, `mov`, `avi`) so the user sees clean downloadable MP4/audio entries instead of `99+` fragments.
- **Scroll Reset & Inline Progress:** Per-button inline progress bars (`createProgressSlot`) must update in place without re-rendering the entire drawer list (re-rendering resets scroll position!).
- **Single-File Size Pressure:** `background.js` (`951`) and `content.js` (`931`) are close to `1,000` lines. Before adding >40 lines to either, extract a clean helper ES module (e.g. `youtube-resolver.js` or `dnr-rules.js`).
- **Dynamic Host Cache Refresh:** `updater.js` caches `supportedHosts` for 6 hours. After adding a new mirror domain in `/admin`, click **Check for Updates** inside Extension **Options** to pull the new domain list immediately.
- **In-Place Updates Keep Extension ID:** Never instruct users to delete and re-upload the extension folder — `update-hoa.bat` / `update-hoa.sh` extract directly over the existing folder so the Extension ID and saved `storage.local` settings are preserved.
- **PowerShell/Windows Note:** Keep `hoa-extension/manifest.json` valid JSON (no trailing commas, no `//` comments).

---

## 6. Verification Checklist (Before Finishing Any Task)

Run these checks after your final edit and report exact results:

```powershell
# 1. JavaScript syntax check on all modified/core extension scripts
node --check hoa-extension/background.js
node --check hoa-extension/content.js
node --check hoa-extension/page-bridge.js
node --check hoa-extension/hls-grabber.js
node --check hoa-extension/updater.js
node --check hoa-extension/popup.js
node --check hoa-extension/options.js

# 2. Validate both manifests parse as strict JSON and versions match
node -e "const c=JSON.parse(require('fs').readFileSync('hoa-extension/manifest.json','utf8')); const f=JSON.parse(require('fs').readFileSync('hoa-extension/manifest.firefox.json','utf8')); if(c.version!==f.version) throw new Error('Version mismatch: '+c.version+' vs '+f.version); console.log('manifests ok v'+c.version);"

# 3. Line-count check (every file must stay < 1,000 lines)
Get-ChildItem -Recurse -File hoa-extension |
  ForEach-Object { [PSCustomObject]@{ Lines = (Get-Content $_.FullName).Count; File = $_.Name } } |
  Where-Object { $_.Lines -ge 1000 }
```

- When changing `ExtensionController.php` or the update feed, also run:
  ```powershell
  php vendor/bin/phpunit tests/Feature/XnxxDownloaderTest.php
  ```
- **Manual smoke check:** Reload unpacked extension → open a supported video tab → verify floating pill mounts, stream list populates without scroll jump, download starts to disk, and **Options → Test Server Connection** succeeds against your HOA server.
