{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOA Downloader Extension (v{{ $version }}) — Chrome, Edge, Brave, Opera &amp; Firefox</title>
    <meta name="description" content="Install the free HOA Downloader browser-first hybrid extension (Manifest V3). Download videos, audio &amp; HLS streams from YouTube, xHamster, TeraBox, Facebook, Instagram, TikTok &amp; X right inside your own browser.">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'))->render() !!}
    <style>
{!! view()->file(resource_path('views/extension/styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
<div class="bg-fx" aria-hidden="true"></div>

<header class="nav">
    <div class="wrap nav-inner">
        <a href="{{ route('home') }}" class="brand">
            @php $__exBrandSvc = app(\App\Services\SiteBrandingService::class); $__exBrand = $__exBrandSvc->get(); $__exCustom = $__exBrandSvc->assetUrl('logo') !== null; @endphp
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 40])->render() !!}
            @if ($__exCustom && ! empty($__exBrand['show_logo_text']))
                <span>{{ $__exBrand['brand_name'] ?? 'HOA Downloader' }}</span>
            @endif
        </a>
        <nav class="nav-links" aria-label="Extension navigation">
            <a href="#features" class="nav-link hide-sm">Features</a>
            <a href="#compare" class="nav-link hide-sm">Why Hybrid</a>
            <a href="#install" class="nav-link">Install</a>
            <a href="#faq" class="nav-link hide-sm">FAQ</a>
            <a href="{{ route('home') }}" class="nav-link hide-sm">Web App</a>
            {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
            <a href="{{ $chromiumUrl }}" class="nav-cta">Download v{{ $version }}</a>
        </nav>
    </div>
</header>

<main class="wrap">
    {{-- HERO --}}
    <section class="hero">
        <div>
            <span class="badge">
                <i class="pulse"></i>
                Manifest V3 &bull; v{{ $version }} &bull; Browser-First Hybrid
            </span>
            <h1>One Extension.<br><span class="grad-text">Zero Server Blocks.</span></h1>
            <p class="hero-sub">
                Browse <strong>YouTube, xHamster, TeraBox, Facebook, Instagram, TikTok &amp; X</strong> using your own login &amp; IP.
                Click the floating <strong>HOA Download</strong> button on any video page to save MP4, 4K, M4A, Opus &amp; HLS streams straight to disk.
            </p>
            <div class="cta-group">
                <a href="{{ $chromiumUrl }}" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Download for Chrome / Edge / Brave / Opera</span>
                </a>
                <a href="{{ $firefoxUrl }}" class="btn btn-glass">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8"/><path d="M12 3a14 14 0 0 0 0 18"/><path d="M12 3a14 14 0 0 1 0 18"/></svg>
                    <span>Download for Firefox 121+</span>
                </a>
            </div>
            <div class="stats-row">
                <div class="stat"><b>7+ Sites</b><span>Dedicated + HTML5 sniffer</span></div>
                <div class="stat"><b>{{ $sizeFormatted }}</b><span>{{ $fileCount }} files, zero bloat</span></div>
                <div class="stat"><b>5h+ Files</b><span>Direct-to-disk downloads</span></div>
                <div class="stat"><b>0 Tracking</b><span>100% opt-in cookies</span></div>
            </div>
        </div>

        {{-- LAYERED BROWSER PREVIEW --}}
        <div class="stage" aria-label="Interactive preview of the HOA Downloader floating extension popup">
            <div class="stage-glow"></div>
            <div class="browser">
                <div class="browser-top">
                    <div class="lights">
                        <i style="background:#ef4444;"></i>
                        <i style="background:#f59e0b;"></i>
                        <i style="background:#10b981;"></i>
                    </div>
                    <div class="addr">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <span>youtube.com/watch?v=demo</span>
                    </div>
                    <span class="ext-ico">&darr;</span>
                </div>
                <div class="viewport">
                    <div class="fake-player">
                        <div class="play-btn">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                        <div class="fake-progress"><i></i></div>
                    </div>
                    <div class="fake-lines">
                        <i class="w70"></i>
                        <i class="w45"></i>
                    </div>

                    <div class="popup-card">
                        <div class="pc-head">
                            <span>HOA Downloader</span>
                            <span class="tag-mini">YOUTUBE</span>
                        </div>
                        <div class="pc-tabs">
                            <span class="pc-tab on">All (4)</span>
                            <span class="pc-tab">Video</span>
                            <span class="pc-tab">Audio</span>
                            <span class="pc-tab">Sniffed</span>
                        </div>
                        <div class="pc-list">
                            <div class="pc-row">
                                <div><b>1080p MP4</b><small>Video &bull; 148.2 MB</small></div>
                                <span class="pc-dl">Download</span>
                            </div>
                            <div class="pc-row">
                                <div><b>720p MP4</b><small>Audio + Video &bull; 84.5 MB</small></div>
                                <span class="pc-dl">Download</span>
                            </div>
                            <div class="pc-row">
                                <div><b>160 kbps OPUS</b><small>Native Audio &bull; 12.1 MB</small></div>
                                <span class="pc-dl">Download</span>
                            </div>
                            <div class="pc-row">
                                <div><b>HLS Master (M3U8)</b><small>Live Sniffed</small></div>
                                <span class="tag-mini warn">SAVE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SUPPORTED PLATFORMS STRIP --}}
    <div class="plat-strip">
        <span class="plat-label">Works natively on</span>
        <div class="plat-list">
            <span class="plat-chip"><i style="background:#ef4444;"></i>YouTube</span>
            <span class="plat-chip"><i style="background:#38bdf8;"></i>TeraBox</span>
            <span class="plat-chip"><i style="background:#3b82f6;"></i>Facebook</span>
            <span class="plat-chip"><i style="background:#f97316;"></i>xHamster</span>
            <span class="plat-chip"><i style="background:#ec4899;"></i>Instagram</span>
            <span class="plat-chip"><i style="background:#2dd4bf;"></i>TikTok</span>
            <span class="plat-chip"><i style="background:#e2e8f0;"></i>X / Twitter</span>
            <span class="plat-chip"><i style="background:#10b981;"></i>Any HTML5 Site</span>
        </div>
    </div>

    {{-- FEATURES BENTO GRID --}}
    <section class="section" id="features">
        <div class="sec-head">
            <span class="sec-kicker">Architecture</span>
            <h2>Built Like a Pro Tool. Ready in 60 Seconds.</h2>
            <p>No npm build step, no Python, no <code>yt-dlp</code> — unzip once and load directly in any modern browser.</p>
        </div>

        <div class="bento">
            <div class="b-card wide">
                <span class="ico-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </span>
                <h3>Live Network Stream Sniffer</h3>
                <p>Monitors response headers in real time to catch <code>.mp4</code>, <code>.webm</code>, <code>.m4a</code>, <code>.opus</code>, <code>.mp3</code>, HLS <code>.m3u8</code>, and DASH <code>.mpd</code> streams automatically as videos start playing — ignoring ads and tiny segments.</p>
            </div>

            <div class="b-card wide">
                <span class="ico-box green">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                </span>
                <h3>Direct-to-Disk Native Downloads</h3>
                <p>Saves straight through your browser&rsquo;s native download engine with Pause, Resume, Cancel, and Show in Folder. Handles massive 5-hour+ video files with zero tab RAM crashes and zero server bandwidth.</p>
            </div>

            <div class="b-card">
                <span class="ico-box">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 3v18"/><path d="M3 9h18"/></svg>
                </span>
                <h3>Isolated Shadow DOM UI</h3>
                <p>Draggable floating pill &amp; popup drawer rendered in a closed Shadow DOM so host site CSS never breaks the layout.</p>
            </div>

            <div class="b-card">
                <span class="ico-box amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </span>
                <h3>Hybrid HOA Server Sync</h3>
                <p>One-click fallback to your HOA Downloader server (<code>{{ $appUrl }}</code>) with optional <code>hoa_live_...</code> API key.</p>
            </div>

            <div class="b-card">
                <span class="ico-box green">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </span>
                <h3>Strict Opt-In Privacy</h3>
                <p>Zero analytics or hidden uploads. Active tab cookies are only sent when you explicitly click <strong>Send Cookie to HOA Admin</strong>.</p>
            </div>
        </div>
    </section>

    {{-- COMPARISON --}}
    <section class="section" id="compare">
        <div class="sec-head">
            <span class="sec-kicker">Why Hybrid</span>
            <h2>Solve Datacenter Blocks at the Source</h2>
            <p>Web servers on shared hosting get flagged by IP checks and regional laws. Running inside your own browser skips all of them.</p>
        </div>
        <div class="compare-wrap">
            <table>
                <thead>
                <tr>
                    <th>Common Failure</th>
                    <th>Server-Only Website</th>
                    <th class="hi">HOA Hybrid Extension</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>YouTube <code>LOGIN_REQUIRED</code> (bot check)</td>
                    <td><span class="warn-txt">Needs server cookie</span></td>
                    <td class="hi"><span class="ok-txt">&#10003; Fixed</span> &mdash; reads your logged-in tab</td>
                </tr>
                <tr>
                    <td>YouTube <code>googlevideo.com</code> <code>HTTP 403</code></td>
                    <td><span class="warn-txt">IP-lock mismatch risk</span></td>
                    <td class="hi"><span class="ok-txt">&#10003; Fixed</span> &mdash; resolves &amp; downloads from same IP</td>
                </tr>
                <tr>
                    <td>xHamster UK <code>HTTP 451</code> / stripped streams</td>
                    <td><span class="warn-txt">Needs non-UK relay</span></td>
                    <td class="hi"><span class="ok-txt">&#10003; Fixed</span> &mdash; sniffs live streams right in tab</td>
                </tr>
                <tr>
                    <td>Facebook / IG / TikTok / X login gates</td>
                    <td><span class="warn-txt">Frequently blocked</span></td>
                    <td class="hi"><span class="ok-txt">&#10003; Fixed</span> &mdash; uses your active session</td>
                </tr>
                <tr>
                    <td>5h+ videos &amp; shared-hosting timeouts</td>
                    <td><span class="warn-txt">60&ndash;300s host cap</span></td>
                    <td class="hi"><span class="ok-txt">&#10003; Fixed</span> &mdash; direct disk download + Pause/Resume</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- INSTALLATION GUIDE --}}
    <section class="section" id="install">
        <div class="sec-head">
            <span class="sec-kicker">Install</span>
            <h2>Step-by-Step Installation Guide</h2>
            <p>Choose your browser family and finish setup in under a minute.</p>
        </div>

        <div class="seg-wrap">
            <div class="seg" role="tablist">
                <button type="button" class="tab-btn active" data-install-tab="chromium">Chrome / Edge / Brave / Opera / Vivaldi</button>
                <button type="button" class="tab-btn" data-install-tab="firefox">Firefox 121+</button>
            </div>
        </div>

        <div id="tab-chromium" class="tab-panel active">
            <div class="steps-4">
                <div class="step-card">
                    <span class="step-num">1</span>
                    <h3>Download &amp; Unzip</h3>
                    <p>Grab the Chromium bundle and extract it to a permanent folder like <code>Documents/hoa-extension</code>.</p>
                    <a href="{{ $chromiumUrl }}" class="chip-act">&darr; Chromium ZIP</a>
                </div>
                <div class="step-card">
                    <span class="step-num">2</span>
                    <h3>Open Extensions</h3>
                    <p>Click to copy the URL for your browser and paste it in the address bar:</p>
                    <button type="button" class="chip-act" data-copy="chrome://extensions">chrome://extensions</button>
                    <button type="button" class="chip-act" data-copy="edge://extensions">edge://extensions</button>
                    <button type="button" class="chip-act" data-copy="brave://extensions">brave://extensions</button>
                </div>
                <div class="step-card">
                    <span class="step-num">3</span>
                    <h3>Turn On Developer Mode</h3>
                    <p>Enable the <strong>Developer mode</strong> switch (top-right in Chrome/Brave/Opera, left bar in Edge).</p>
                </div>
                <div class="step-card">
                    <span class="step-num">4</span>
                    <h3>Load Unpacked &amp; Pin</h3>
                    <p>Click <strong>Load unpacked</strong>, select the extracted <code>hoa-extension</code> folder, and pin the icon.</p>
                </div>
            </div>
        </div>

        <div id="tab-firefox" class="tab-panel">
            <div class="steps-4">
                <div class="step-card">
                    <span class="step-num">1</span>
                    <h3>Download Firefox ZIP</h3>
                    <p>Pre-packaged with Firefox&rsquo;s MV3 <code>manifest.json</code> for Gecko 121+.</p>
                    <a href="{{ $firefoxUrl }}" class="chip-act">&darr; Firefox ZIP</a>
                </div>
                <div class="step-card">
                    <span class="step-num">2</span>
                    <h3>Extract Archive</h3>
                    <p>Unzip into a folder such as <code>Documents/hoa-extension-firefox</code>.</p>
                </div>
                <div class="step-card">
                    <span class="step-num">3</span>
                    <h3>Open Debugging</h3>
                    <p>Copy and open Firefox&rsquo;s temporary add-on loader:</p>
                    <button type="button" class="chip-act" data-copy="about:debugging#/runtime/this-firefox">Copy Debugging URL</button>
                </div>
                <div class="step-card">
                    <span class="step-num">4</span>
                    <h3>Select Manifest</h3>
                    <p>Click <strong>Load Temporary Add-on&hellip;</strong> and pick <code>manifest.json</code> inside the folder.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="section" id="faq">
        <div class="sec-head">
            <span class="sec-kicker">FAQ</span>
            <h2>Honest Answers Before You Install</h2>
            <p>Everything about store policies, privacy, DRM, and connecting your own server.</p>
        </div>
        <div class="faq">
            <details open>
                <summary>Why isn&rsquo;t it on the Chrome Web Store?</summary>
                <p>Google&rsquo;s Web Store policy prohibits extensions that download from YouTube. Downloading the ZIP directly from this page lets Chrome, Edge, Brave, Opera, and Vivaldi users load the full unrestricted version safely via Developer Mode &rarr; Load unpacked.</p>
            </details>
            <details>
                <summary>Does it work on Netflix, Prime Video, or Hotstar?</summary>
                <p>No. Paid streaming services encrypt video with hardware/Widevine DRM, which cannot be downloaded by any browser extension or server.</p>
            </details>
            <details>
                <summary>Are my cookies or browsing history sent anywhere automatically?</summary>
                <p>No. Everything runs locally with zero tracking. Your active tab cookies are only sent to your configured HOA Server URL when you explicitly click <strong>Send Cookie to HOA Admin</strong> or turn on cookie forwarding in Settings.</p>
            </details>
            <details>
                <summary>Can I connect it to my own self-hosted HOA Downloader server?</summary>
                <p>Yes. Click the extension toolbar icon &rarr; <strong>Settings</strong>, enter your server URL (default: <code>{{ $appUrl }}</code>), optionally enter a <code>hoa_live_...</code> API key, and click <strong>Test Server Connection</strong>.</p>
            </details>
            <details>
                <summary>How do I update without manually re-uploading the ZIP?</summary>
                <p>Every downloaded ZIP includes built-in 1-click updaters: double-click <code>update-hoa.bat</code> (Windows) or run <code>bash update-hoa.sh</code> (macOS/Linux) inside your extension folder. It updates files in place, preserves your Extension ID &amp; saved settings, and then you just click <strong>Reload</strong> once. You can also copy the 1-click command straight from the in-popup Update banner or Settings page.</p>
            </details>
            <details>
                <summary>Can it handle 5-hour+ videos or MP3 conversion?</summary>
                <p>Direct video and native audio downloads (<code>MP4</code>, <code>M4A</code>, <code>Opus</code>) stream straight to disk with no tab RAM limit. For true MP3 transcoding of long files, use <strong>Resolve via HOA Server</strong> with Server FFmpeg enabled.</p>
            </details>
        </div>
    </section>

    {{-- CTA BANNER --}}
    <section class="section">
        <div class="cta-banner">
            <h2>Ready to Download Without Blocks?</h2>
            <p>Install HOA Downloader Extension v{{ $version }} once and save video or audio directly from every supported site.</p>
            <div class="cta-group" style="justify-content:center;">
                <a href="{{ $chromiumUrl }}" class="btn btn-primary">&darr; Download Chromium ZIP</a>
                <a href="{{ $firefoxUrl }}" class="btn btn-glass">Download Firefox ZIP</a>
                <a href="{{ route('docs') }}" class="btn btn-glass">API Docs</a>
            </div>
        </div>
    </section>
</main>

<div class="wrap" style="padding-bottom:28px;">
    {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
</div>

<script>
(() => {
    document.querySelectorAll('[data-install-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.installTab;
            document.querySelectorAll('[data-install-tab]').forEach((b) => b.classList.toggle('active', b === btn));
            document.getElementById('tab-chromium').classList.toggle('active', key === 'chromium');
            document.getElementById('tab-firefox').classList.toggle('active', key === 'firefox');
        });
    });
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copy;
            const prev = btn.textContent;
            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = '✓ Copied';
                setTimeout(() => { btn.textContent = prev; }, 1400);
            } catch {
                btn.textContent = text;
            }
        });
    });
})();
</script>
</body>
</html>
