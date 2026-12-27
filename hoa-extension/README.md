# HOA Downloader — Browser-First Hybrid Extension (`v2.2.0`)

A fast, zero-build, privacy-first browser extension for **Chrome, Edge, Brave, Opera, Vivaldi, Arc, and Firefox 121+**.

Because extraction runs **inside your own browser tab** (using your own IP and active login session), it automatically bypasses most server datacenter blocks:
- **YouTube `LOGIN_REQUIRED`?** Resolved directly from your logged-in tab (`ytInitialPlayerResponse`) + optional InnerTube fallback.
- **xHamster / XNXX UK `HTTP 451`?** Extracted straight from the loaded page (`window.initials` / `html5player.setVideoUrl*`) + live `.mp4` / `.m3u8` network sniffer.
- **TeraBox, Facebook, Instagram, TikTok, X & generic HTML5 sites?** Live detection + optional **HOA Server fallback** + native disk downloads (`chrome.downloads` — supports **5h+ multi-GB files** with Pause/Resume and zero tab RAM crashes).

> **Developers & AI Agents:** Read [`AGENTS.md`](./AGENTS.md) inside this folder before modifying any extension files.

---

## What's New in `v2.2.0`
- **Full XNXX Support:** Dedicated `html5player.setVideoUrlHigh/Low/HLS` extractor (`page-bridge.js`), platform detection, and CDN `Referer` rules (`xnxx-cdn.com`, `xvideos-cdn.com`) to prevent `HTTP 403`.
- **Automatic Dynamic Host Sync:** Admin-added mirror domains (e.g., `xnxx.example` configured in `/admin#xnxx`) sync automatically from your HOA server's `/api/extension/version` endpoint.
- **Upgraded Options & 1-Click Updater:** Copy-paste PowerShell/Bash commands and bundled `update-hoa.bat` / `update-hoa.sh` scripts keep your Extension ID and saved settings intact.

---

## Supported Platforms

| Platform | Extraction Mode | Key Features |
|---|---|---|
| **YouTube** | In-tab player + InnerTube + Server | `240p`–`8K`, native `M4A`/`Opus` audio, Shorts & Music |
| **TeraBox** | Same-origin API + Server | Direct `dlink` MP4, subfolder support, mirror domains |
| **Facebook** | Inline JSON + Server | Watch, Reels, `fb.watch`, HD/SD MP4 |
| **xHamster** | `window.initials` + Sniffer + Server | Direct MP4, HLS M3U8, numbered mirrors & embed fallback |
| **XNXX** | `html5player` + Sniffer + Server | High/Low MP4, HLS M3U8, multi-domain mirrors + dynamic sync |
| **Instagram / TikTok / X** | Inline JSON / OpenGraph + Server | Public MP4 reels, clips, and videos |
| **Any HTML5 Site** | DOM `<video>`/`<audio>` + Network Sniffer | Generic direct `.mp4` / audio detection |

---

## 1. Install on Chrome, Edge, Brave, Opera, Vivaldi, or Arc

1. Download the extension ZIP from **`https://downloader.helpofai.com/extension`** (or use the **`hoa-extension/`** folder from this repository) and unzip it to a permanent folder (for example `C:\HOA-Extension\hoa-extension`).
2. Open your browser's Extensions page:
   - **Chrome:** `chrome://extensions`
   - **Edge:** `edge://extensions`
   - **Brave:** `brave://extensions`
   - **Opera / Vivaldi:** `opera://extensions` / `vivaldi://extensions`
3. Turn **ON** **Developer mode** (top-right toggle).
4. Click **Load unpacked** and select the **`hoa-extension/`** folder.
5. Pin **HOA Downloader** to your browser toolbar!

---

## 2. Install on Firefox 121+

### Temporary (Dev / Testing)
1. In a separate copy of `hoa-extension/`, rename/copy **`manifest.firefox.json`** over **`manifest.json`**.
2. Open **`about:debugging#/runtime/this-firefox`**.
3. Click **Load Temporary Add-on...** and select `manifest.json`.

### Permanent (Self-Distributed `.xpi`)
Sign the package for free as an **unlisted add-on** on [addons.mozilla.org/developers](https://addons.mozilla.org/developers/). Set `EXTENSION_FIREFOX_XPI_URL` on your HOA server so Firefox auto-updates via `/api/extension/firefox-updates.json`.

---

## 3. Connect to Your HOA Server (`options.html`)

Click the toolbar icon → **Settings** (⚙) to configure:

| Setting | Example Value | Notes |
|---|---|---|
| **Server URL (Live)** | `https://downloader.helpofai.com` | Default public/self-hosted server |
| **Server URL (Local PC)** | `http://127.0.0.1:8000` | Use when testing against local `php artisan serve` |
| **API Key** | `hoa_live_EXAMPLE_KEY` | Leave blank unless *Require API Key* is ON in `/admin#runtime` |
| **Floating Button** | Enabled | Shows draggable `↓ HOA Download` pill on video pages |
| **Network Sniffer** | Enabled | Detects live `.mp4` / audio / HLS streams automatically |
| **Auto-Open WASM** | Enabled | Opens browser FFmpeg converter when server FFmpeg is absent |
| **Forward Cookies on Resolve** | Disabled (opt-in) | Only enable if you explicitly want the server to reuse your active tab cookie |

Click **Test Server Connection** → confirm it shows **`Connected — API OK`**, then click **Save Settings**.

---

## 4. 1-Click In-Place Updates (No Manual Re-Upload!)

Downloaded ZIPs from `/extension/download` include tiny updater scripts that extract straight over your existing folder — **preserving your Extension ID and all saved settings**:

- **Windows:** Double-click **`update-hoa.bat`** inside your extension folder (or click **Copy Windows Update Command** in **Options** and paste in PowerShell inside that folder).
- **macOS / Linux:** Run **`bash update-hoa.sh`** (or click **Copy Unix Update Command** in **Options**).
- Then open `chrome://extensions` (or `edge://extensions`) and click **↻ Reload** once on **HOA Downloader**.

*(Tip: Click **Check for Updates** in **Options** to immediately pull both new releases and newly added Admin mirror domains like `xnxx.example`.)*

---

## 5. How to Use

1. Open any supported video page (sign in normally if the video requires login or age check).
2. Click the floating draggable **`↓ HOA Download`** pill **or** the toolbar extension icon.
3. Choose a clean **MP4** or **Audio** quality and click **Download** (inline progress bar appears right below the selected button without jumping your scroll position).
4. If the page hides direct URLs, click **Resolve via HOA Server** to run the server's multi-strategy/proxy extractor.
5. Optional: click **Send Cookie to HOA Admin** to submit the active site's cookie (stored masked) into your Admin review queue (`#cookies`, `#youtube`, `#facebook`, `#xhamster`, or `#xnxx`).

---

## 6. Troubleshooting

| Problem | Cause | Fix |
|---|---|---|
| **Only 1 low-quality stream or missing buttons** | Video hadn't started playing yet, or page hides URLs in JS | Play the video for 2–3 seconds, refresh the drawer, or click **Resolve via HOA Server**. |
| **`HTTP 403` when downloading directly** | CDN checks `Referer` header or URL expired | Reload the extension so DNR rules (`9101`–`9112`) refresh, then re-extract the stream. |
| **New mirror domain (e.g. `xnxx.example`) not detected** | Cached `supportedHosts` list is up to 6h old | Add the domain in `/admin#xnxx`, then open Extension **Options → Check for Updates**. |
| **YouTube PO-Token / `LOGIN_REQUIRED`** | Server datacenter IP is bot-gated | Use the extension's **in-browser streams** directly (uses your logged-in tab), or add a YouTube cookie in `/admin#youtube`. |
| **Server Connection Failed on `127.0.0.1:8000`** | Local `php artisan serve` stopped or hung | Restart `php artisan serve --host=127.0.0.1 --port=8000` and click **Test Server Connection**. |
| **Extension stops updating after changes** | Forgot to click Reload in browser | Open `chrome://extensions` and click **↻ Reload** once on **HOA Downloader**. |

---

## 7. Honest Notes & Privacy

- **Chrome Web Store:** Google blocks extensions that download from YouTube, so distribute this as a `.zip` (*Load unpacked*) for Chromium browsers (or self-signed unlisted `.xpi` for Firefox).
- **DRM / encrypted sites** (Netflix, Prime Video, Disney+, Hotstar) cannot be downloaded by any browser extension.
- **Large / 5h+ files:** Direct MP4 and native `M4A`/`Opus` audio stream straight to disk via `chrome.downloads` with zero tab RAM overhead. True MP3 transcoding for multi-hour videos uses your HOA Server's live-piped FFmpeg.
- **Privacy:** Zero hardcoded secrets, zero third-party analytics, and zero background cookie exfiltration. Cookies are read only when you explicitly trigger *Send Cookie to HOA Admin* or turn on cookie forwarding in **Options**.
