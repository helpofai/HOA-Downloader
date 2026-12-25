# HOA Downloader — Browser-First Hybrid Extension (`v2.0.0`)

Works on **Chrome, Edge, Brave, Opera, Vivaldi, Arc, and Firefox 121+** — zero build step required.

Because extraction runs **inside your own browser tab** (using your own IP and active login session), it bypasses most server datacenter blocks automatically:
- **YouTube `LOGIN_REQUIRED`?** Resolved directly from your logged-in tab (`ytInitialPlayerResponse`).
- **xHamster UK `HTTP 451` / `sources_keys: null`?** Extracted directly from the loaded page & live `.m3u8`/`.mp4` network sniffer.
- **TeraBox, Facebook, Instagram, TikTok, X & generic HTML5 sites?** Live detection + optional **HOA Server fallback** + native `chrome.downloads` straight to disk (supports **5h+ GB files** with Pause/Resume and zero tab RAM crashes).

---

## Install on Chrome, Edge, Brave, Opera or Vivaldi (1 Minute)

1. Open your browser's Extensions page:
   - **Chrome:** `chrome://extensions`
   - **Edge:** `edge://extensions`
   - **Brave:** `brave://extensions`
   - **Opera / Vivaldi:** `opera://extensions` / `vivaldi://extensions`
2. Turn **ON** **Developer mode** (top-right toggle).
3. Click **Load unpacked**.
4. Select the **`hoa-extension/`** folder from this repository.
5. Pin **HOA Downloader** to your toolbar!

*(Tip: Open Extension **Settings** `⚙` to point to your own HOA server URL — e.g. `https://downloader.helpofai.com` or `http://127.0.0.1:8000` — and optionally add a `hoa_live_...` API key.)*

---

## Install on Firefox 121+

1. Copy `manifest.firefox.json` over `manifest.json` (in a separate copy of the folder if you also use Chrome).
2. Open **`about:debugging#/runtime/this-firefox`**.
3. Click **Load Temporary Add-on...** and select `manifest.json`.
   *(For permanent installation on Firefox, sign it for free via [addons.mozilla.org](https://addons.mozilla.org/developers/) as a self-distributed unlisted `.xpi`.)*

---

## How to Use

1. Browse any supported site (**YouTube, xHamster, TeraBox, Facebook, Instagram, TikTok, X**) or any HTML5 video page and sign in to your account normally.
2. Click the floating draggable **`↓ HOA Download`** pill (bottom-right) **or** the toolbar extension icon.
3. Choose from **All**, **Video / HLS**, **Audio**, **Sniffed** (live network streams), or **Server** (HOA API fallback).
4. Click **Download** to save directly to disk (pause/resume/open folder in the **Downloads** tab of the toolbar popup).
5. Optional: click **Send Cookie to HOA Admin** to explicitly submit the active site's cookie (masked immediately) into your HOA Admin review queue (`#cookies`, `#facebook`, `#xhamster`, or `#youtube`).

---

## Honest Notes & Limitations

- **Chrome Web Store:** Google blocks extensions that download from YouTube, so distribute this as a `.zip` (*Load unpacked*) for Chromium browsers (or unlisted `.xpi` for Firefox).
- **DRM / encrypted sites** (Netflix, Prime, Disney+, Hotstar) cannot be downloaded by any browser extension.
- **MP3 conversion for 5h+ videos:** Direct native `M4A`/`Opus` audio downloads instantly with zero RAM/server usage; true MP3 transcoding uses your HOA Server's live-piped FFmpeg.
- **Privacy:** Zero hardcoded secrets or tracking. Cookies are only read when you explicitly click **Send Cookie to HOA Admin** or enable cookie forwarding in Settings.
