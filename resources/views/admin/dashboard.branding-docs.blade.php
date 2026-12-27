{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<style>
    .brd-adv-details {
        margin-top: 14px;
        background: rgba(9, 14, 26, 0.72);
        border: 1px solid rgba(56, 189, 248, 0.24);
        border-radius: 12px;
        overflow: hidden;
    }
    .brd-adv-details > summary {
        cursor: pointer;
        padding: 11px 15px;
        font-size: 0.84rem;
        font-weight: 700;
        color: #7dd3fc;
        background: rgba(15, 23, 42, 0.65);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        list-style: none;
    }
    .brd-adv-details > summary::-webkit-details-marker { display: none; }
    .brd-adv-body { padding: 14px 15px; font-size: 0.8rem; line-height: 1.55; color: #cbd5e1; display: grid; gap: 12px; }
    .brd-adv-pre {
        margin: 6px 0 0;
        padding: 10px 12px;
        border-radius: 8px;
        background: #050811;
        border: 1px solid rgba(148, 163, 184, 0.18);
        color: #a7f3d0;
        font-size: 0.74rem;
        line-height: 1.5;
        overflow-x: auto;
        white-space: pre;
    }
    .brd-ex-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 10px; }
    .brd-ex-card { padding: 10px 12px; border-radius: 9px; background: rgba(15, 23, 42, 0.58); border: 1px solid rgba(148, 163, 184, 0.16); }
    .brd-ex-good { border-color: rgba(16, 185, 129, 0.35); }
    .brd-ex-bad { border-color: rgba(239, 68, 68, 0.35); }
    .brd-ex-badge { display: inline-block; font-size: 0.66rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; padding: 2px 7px; border-radius: 999px; margin-bottom: 5px; }
    .brd-ex-good .brd-ex-badge { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
    .brd-ex-bad .brd-ex-badge { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
</style>

@if (($section ?? 'all') === 'assets')
    <details class="brd-adv-details" open>
        <summary>
            <span>Advanced Field-by-Field Reference: Logos, Favicons &amp; Brand Identity</span>
            <span class="sub" style="font-size:0.72rem;font-weight:600;">Examples &amp; HTML output</span>
        </summary>
        <div class="brd-adv-body">
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Field</th>
                        <th>Recommended Value</th>
                        <th>Safe Fake Example</th>
                        <th>Where It Renders / Notes</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><strong>Brand / Site Name</strong></td>
                        <td>2–30 chars</td>
                        <td><code>Acme Media Saver</code></td>
                        <td>Page titles, footer, Organization JSON-LD <code>name</code>, PWA <code>name</code>.</td>
                    </tr>
                    <tr>
                        <td><strong>Short Name / Monogram</strong></td>
                        <td>2–4 chars</td>
                        <td><code>AMS</code></td>
                        <td>Compact fallback badge when logo image fails or space is tight.</td>
                    </tr>
                    <tr>
                        <td><strong>Logo Height (px)</strong></td>
                        <td><code>36–46</code> px</td>
                        <td><code>40</code></td>
                        <td>Navbar CSS height (aspect ratio preserved automatically). Min <code>20</code>, max <code>80</code>.</td>
                    </tr>
                    <tr>
                        <td><strong>Browser Theme Color</strong></td>
                        <td>6-digit hex</td>
                        <td><code>#070b14</code></td>
                        <td><code>&lt;meta name="theme-color"&gt;</code> + mobile Chrome/Safari address bar tint.</td>
                    </tr>
                    <tr>
                        <td><strong>Accent Color</strong></td>
                        <td>6-digit hex</td>
                        <td><code>#2563eb</code></td>
                        <td>Primary UI highlight color stored in brand config &amp; manifest theme hints.</td>
                    </tr>
                    <tr>
                        <td><strong>Brand Tagline</strong></td>
                        <td>40–110 chars</td>
                        <td><code>Fast HD video &amp; MP3 saver for your favorite sites</code></td>
                        <td>Footer tagline, welcome summaries, fallback description if SEO desc is blank.</td>
                    </tr>
                    <tr>
                        <td><strong>Show site name beside logo</strong></td>
                        <td>OFF for wordmark SVG</td>
                        <td><code>Unchecked</code></td>
                        <td>Turn <strong>ON</strong> only for icon-only logos (e.g., 40&times;40 symbol) so text doesn&rsquo;t double up.</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <strong>Safe Example: Exact <code>&lt;head&gt;</code> &amp; SVG Output Generated From This Tab</strong>
                <pre class="brd-adv-pre">&lt;!-- Auto-injected on every page via site-head-branding.blade.php --&gt;
&lt;link rel="icon" type="image/svg+xml" href="https://example.com/uploads/branding/favicon.svg?v=1735000000"&gt;
&lt;link rel="apple-touch-icon" sizes="180x180" href="https://example.com/uploads/branding/apple_touch_icon.png?v=1735000000"&gt;
&lt;meta name="theme-color" content="#070b14"&gt;
&lt;meta property="og:image" content="https://example.com/uploads/branding/og_image.webp?v=1735000000"&gt;</pre>
            </div>

            <div class="brd-ex-grid">
                <div class="brd-ex-card brd-ex-good">
                    <span class="brd-ex-badge">Good SVG / Favicon</span>
                    <div>Square <code>viewBox="0 0 64 64"</code>, transparent background, clean vector shapes, under 50 KB. Automatically sanitized on upload.</div>
                </div>
                <div class="brd-ex-card brd-ex-bad">
                    <span class="brd-ex-badge">Common Mistake</span>
                    <div>Uploading a 4000&times;4000 px unoptimized PNG as a favicon, or leaving <em>Show site name</em> checked with a wide logo that already contains your brand name text.</div>
                </div>
            </div>
        </div>
    </details>
@elseif (($section ?? 'all') === 'seo')
    <details class="brd-adv-details" open>
        <summary>
            <span>Advanced Field-by-Field Reference: SEO, Open Graph, Twitter Cards &amp; Schema.org</span>
            <span class="sub" style="font-size:0.72rem;font-weight:600;">Good vs Bad examples</span>
        </summary>
        <div class="brd-adv-body">
            <div class="brd-ex-grid">
                <div class="brd-ex-card brd-ex-good">
                    <span class="brd-ex-badge">Good SEO Title (53 chars)</span>
                    <code>Acme Saver — Free HD Video &amp; MP3 Downloader Online</code>
                    <div class="sub" style="margin-top:4px;font-size:0.73rem;">Fits fully on desktop &amp; mobile Google results with clear benefit + brand name.</div>
                </div>
                <div class="brd-ex-card brd-ex-bad">
                    <span class="brd-ex-badge">Bad SEO Title (Too Short / Spammy)</span>
                    <code>Home | Best Free Download Video Download Fast 2026 Free Free Free</code>
                    <div class="sub" style="margin-top:4px;font-size:0.73rem;">Gets truncated and rewritten by Google for keyword stuffing.</div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Field</th>
                        <th>Safe Fake Example</th>
                        <th>Impact &amp; Best Practice</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><strong>Inner Page Title Suffix</strong></td>
                        <td><code>— Acme Saver</code></td>
                        <td>Produces <code>Privacy Policy — Acme Saver</code>, <code>API Docs — Acme Saver</code>.</td>
                    </tr>
                    <tr>
                        <td><strong>Meta Description</strong></td>
                        <td><code>Save public videos and extract MP3/M4A audio in HD with fast range streaming and zero watermarks. Works on mobile and desktop browsers.</code></td>
                        <td><strong>120–155 chars</strong>. Used under Google title and inside WhatsApp/Telegram cards.</td>
                    </tr>
                    <tr>
                        <td><strong>Meta Keywords</strong></td>
                        <td><code>video saver, hd mp4 downloader, mp3 audio extractor</code></td>
                        <td>Optional comma-separated list (Google ignores it; minor engines may read it).</td>
                    </tr>
                    <tr>
                        <td><strong>Author / Publisher</strong></td>
                        <td><code>Acme Media Team</code></td>
                        <td>Outputs <code>&lt;meta name="author"&gt;</code>.</td>
                    </tr>
                    <tr>
                        <td><strong>Robots Directive</strong></td>
                        <td><code>index, follow</code> (live) / <code>noindex, nofollow</code> (staging)</td>
                        <td><strong>Warning:</strong> Never leave <code>noindex</code> on production unless you want zero search traffic.</td>
                    </tr>
                    <tr>
                        <td><strong>Canonical Base URL</strong></td>
                        <td><code>https://example.com</code> (no trailing slash)</td>
                        <td>Merges <code>http://</code>, <code>www.</code>, and apex traffic to one canonical URL. Leave blank to auto-detect current host.</td>
                    </tr>
                    <tr>
                        <td><strong>Open Graph Type</strong></td>
                        <td><code>website</code> (or <code>webapp</code>)</td>
                        <td>Sets <code>og:type</code> for Facebook, WhatsApp, Discord, LinkedIn, Telegram.</td>
                    </tr>
                    <tr>
                        <td><strong>Twitter / X Card &amp; Handle</strong></td>
                        <td><code>summary_large_image</code> + <code>@example_handle</code></td>
                        <td>Shows large 1200&times;630 preview card on X/Twitter with <code>twitter:site</code> attribution.</td>
                    </tr>
                    <tr>
                        <td><strong>Schema.org Toggles</strong></td>
                        <td>All 5 enabled on public sites</td>
                        <td>Emits one unified <code>@graph</code> linking <code>Organization</code>, <code>WebSite</code>, <code>WebApplication</code>, <code>BreadcrumbList</code>, and <code>FAQPage</code>.</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <strong>Example Generated Social Meta Tags (Paste Into Preview Debuggers After Saving)</strong>
                <pre class="brd-adv-pre">&lt;title&gt;Acme Saver — Free HD Video &amp;amp; MP3 Downloader Online&lt;/title&gt;
&lt;meta name="description" content="Save public videos and extract MP3/M4A audio in HD..."&gt;
&lt;meta name="robots" content="index, follow"&gt;
&lt;link rel="canonical" href="https://example.com/"&gt;
&lt;meta property="og:type" content="website"&gt;
&lt;meta property="og:title" content="Acme Saver — Free HD Video &amp;amp; MP3 Downloader Online"&gt;
&lt;meta property="og:image" content="https://example.com/uploads/branding/og_image.webp"&gt;
&lt;meta name="twitter:card" content="summary_large_image"&gt;
&lt;meta name="twitter:site" content="@example_handle"&gt;</pre>
            </div>
        </div>
    </details>
@elseif (($section ?? 'all') === 'verify')
    <details class="brd-adv-details" open>
        <summary>
            <span>Advanced Field-by-Field Reference: Verification Codes, GA4, Social Links &amp; PWA Manifest</span>
            <span class="sub" style="font-size:0.72rem;font-weight:600;">Exact copy-paste format</span>
        </summary>
        <div class="brd-adv-body">
            <div class="brd-ex-grid">
                <div class="brd-ex-card brd-ex-good">
                    <span class="brd-ex-badge">Paste ONLY the token value</span>
                    <div style="font-size:0.75rem;">
                        If Google gives you:<br>
                        <code>&lt;meta name="google-site-verification" content="EXAMPLE_ABC123" /&gt;</code><br>
                        Paste only: <code>EXAMPLE_ABC123</code>
                    </div>
                </div>
                <div class="brd-ex-card brd-ex-bad">
                    <span class="brd-ex-badge">Do NOT paste the full tag</span>
                    <div style="font-size:0.75rem;">
                        Pasting the entire <code>&lt;meta ...&gt;</code> tag breaks the output HTML and causes verification to fail.
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Field</th>
                        <th>Safe Fake Example</th>
                        <th>Output / Where to Find It</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><strong>Google Search Console</strong></td>
                        <td><code>EXAMPLE_GOOGLE_TOKEN_42</code></td>
                        <td>Outputs <code>google-site-verification</code>. Found under <em>Add Property &rarr; URL Prefix &rarr; HTML tag</em>.</td>
                    </tr>
                    <tr>
                        <td><strong>Bing Webmaster</strong></td>
                        <td><code>EXAMPLE_BING_HEX_99</code></td>
                        <td>Outputs <code>msvalidate.01</code>. Found under <em>Site Verification &rarr; HTML Meta Tag</em>.</td>
                    </tr>
                    <tr>
                        <td><strong>Yandex Webmaster</strong></td>
                        <td><code>EXAMPLE_YANDEX_88</code></td>
                        <td>Outputs <code>yandex-verification</code>. Found under <em>Verification &rarr; Meta tag</em>.</td>
                    </tr>
                    <tr>
                        <td><strong>Pinterest Verify</strong></td>
                        <td><code>EXAMPLE_PINTEREST_77</code></td>
                        <td>Outputs <code>p:domain_verify</code>. Found under <em>Settings &rarr; Claimed accounts</em>.</td>
                    </tr>
                    <tr>
                        <td><strong>Google Analytics 4 ID</strong></td>
                        <td><code>G-EXAMPLE123</code></td>
                        <td>Format must start with <code>G-</code>. Found under <em>GA4 Admin &rarr; Data Streams &rarr; Web</em>. Blank = zero tracking scripts loaded.</td>
                    </tr>
                    <tr>
                        <td><strong>Social Profile URLs</strong></td>
                        <td><code>https://x.com/example_handle</code><br><code>https://t.me/example_channel</code></td>
                        <td>Full <code>https://</code> URLs. Emitted inside <code>Organization.sameAs</code> in JSON-LD so Google links your brand profiles.</td>
                    </tr>
                    <tr>
                        <td><strong>PWA Short Name</strong></td>
                        <td><code>Acme DL</code></td>
                        <td>Appears below the phone home-screen icon (keep &le; 12 chars so Android/iOS doesn&rsquo;t truncate it).</td>
                    </tr>
                    <tr>
                        <td><strong>PWA Splash Background</strong></td>
                        <td><code>#070b14</code></td>
                        <td>6-digit hex color displayed briefly during standalone app launch.</td>
                    </tr>
                    <tr>
                        <td><strong>PWA Description</strong></td>
                        <td><code>Fast HD video and audio saver with live progress.</code></td>
                        <td>Included in <code>/manifest.webmanifest</code> for browser install prompts.</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <strong>Safe Example: Generated <code>/manifest.webmanifest</code> JSON</strong>
                <pre class="brd-adv-pre">{
  "name": "Acme Media Saver",
  "short_name": "Acme DL",
  "description": "Fast HD video and audio saver with live progress.",
  "start_url": "/",
  "display": "standalone",
  "background_color": "#070b14",
  "theme_color": "#070b14",
  "icons": [
    { "src": "https://example.com/uploads/branding/pwa_icon_192.png", "sizes": "192x192", "type": "image/png" },
    { "src": "https://example.com/uploads/branding/pwa_icon_512.png", "sizes": "512x512", "type": "image/png" }
  ]
}</pre>
            </div>
        </div>
    </details>
@endif
