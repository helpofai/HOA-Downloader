{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    <aside class="sidebar" id="docsSidebar">
        <a href="{{ route('home') }}" class="sb-head">
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 52, 'maxWidth' => '236px'])->render() !!}
        </a>
        <nav class="sb-nav" aria-label="Documentation Sections">
            <div class="sb-label">For Beginners</div>
            <a href="#quick-start" class="toc-link"><span>Quick Start (4 Steps)</span><span class="level-tag">Easy</span></a>
            <a href="#playground" class="toc-link"><span>Live API Playground</span><span class="level-tag">Try</span></a>
            <a href="#authentication" class="toc-link"><span>API Keys &amp; Scopes</span><span class="level-tag">Auth</span></a>

            <div class="sb-label">Endpoints &amp; Payloads</div>
            <a href="#multi-platform" class="toc-link"><span>Multi-Platform Resolve</span><span class="level-tag">Core</span></a>
            <a href="#terabox-endpoints" class="toc-link"><span>TeraBox, Batch &amp; Stream</span><span class="level-tag adv">Pro</span></a>
            <a href="#facebook-api" class="toc-link"><span>Facebook Video &amp; Reels</span><span class="level-tag">FB</span></a>
            <a href="#xhamster-api" class="toc-link"><span>xHamster Hybrid API</span><span class="level-tag">XH</span></a>
            <a href="#xnxx-api" class="toc-link"><span>XNXX Multi-Domain API</span><span class="level-tag">XNXX</span></a>
            <a href="#youtube-api" class="toc-link"><span>YouTube Video &amp; Shorts</span><span class="level-tag">YT</span></a>
            <a href="#embed-player" class="toc-link"><span>Embed Pro Player</span><span class="level-tag">New</span></a>
            <a href="#hls-transcode" class="toc-link"><span>HLS &amp; Hybrid FFmpeg</span><span class="level-tag adv">Pro</span></a>
            <a href="#activity-bot" class="toc-link"><span>Human Check &amp; History</span><span class="level-tag">Web</span></a>
            <a href="#cookie-api" class="toc-link"><span>Admin Cookie Pool API</span><span class="level-tag adv">Admin</span></a>

            <div class="sb-label">Integration</div>
            <a href="#code-examples" class="toc-link"><span>cURL / JS / PHP / Python</span><span class="level-tag">SDK</span></a>
            <a href="#errors" class="toc-link"><span>Error Codes &amp; Fixes</span><span class="level-tag">Docs</span></a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">&#9776;</button>
                <div>
                    <div class="topbar-title">{{ config('app.name', 'HOA Downloader') }} &mdash; Developer API Docs</div>
                    <div class="sub">Plain-English guide for beginners + full technical reference with example JSON payloads</div>
                </div>
            </div>
            <nav class="nav-bar" aria-label="Header Navigation">
                {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
                <a href="{{ route('home') }}" class="btn">Open Downloader</a>
                <a href="{{ route('welcome') }}" class="btn">Guide</a>
                <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn">OpenAPI 3.1</a>
                @auth
                    @if (auth()->user()->isActive())
                        <a href="{{ route('portal.index') }}" class="btn btn-primary">My Account &amp; Keys</a>
                    @else
                        <a href="{{ route('auth.pending') }}" class="btn">Account Pending</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn">Admin</a>
                    @endif
                @else
                    <a href="{{ route('auth.login') }}" class="btn">Sign In</a>
                    <a href="{{ route('auth.register') }}" class="btn btn-primary">Register Free</a>
                @endauth
            </nav>
        </header>

        <div class="content">
            {{-- HERO --}}
            <section class="hero-box">
                <span class="eyebrow">REST API v2.1 &bull; OpenAPI 3.1.0</span>
                <h1>Complete Developer API Documentation</h1>
                <p class="sub" style="color:#cbd5e1; max-width:74ch; margin:0 0 14px;">
                    Whether you are connecting a simple Telegram bot or building a full production video app, use this API to extract direct links, metadata, qualities, audio tracks, Range-seekable video streams, and HLS playlists from TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, and XNXX.
                </p>
                <div class="grid-4">
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">BASE URL</div>
                        <code>{{ url('/api') }}</code>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">API KEY ENFORCEMENT</div>
                        <strong>{{ $apiKeyRequired ? 'Required' : 'Optional (Open)' }}</strong>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">GLOBAL RATE LIMIT</div>
                        <strong>{{ $rateLimitPerMinute }} req / min</strong>
                    </div>
                    <div class="tile">
                        <div class="sub" style="font-size:0.72rem;">DEFAULT APP QUOTA</div>
                        <strong>{{ $defaultDailyQuota > 0 ? number_format($defaultDailyQuota).' / day' : 'Unlimited' }}</strong>
                    </div>
                </div>
            </section>

            {{-- 1. QUICK START (BEGINNER FRIENDLY) --}}
            <section class="card" id="quick-start">
                <h2>1. Quick Start for Beginners (No Experience Needed)</h2>
                <p class="sub">Follow these 4 simple steps to test your first request in under 2 minutes:</p>
                <div class="grid-4" style="margin-top:12px;">
                    <div class="tile">
                        <span class="step-badge">1</span>
                        <h3 style="margin-top:2px;">Create an Account</h3>
                        <p class="sub" style="margin:0;">Register at <a href="{{ route('auth.register') }}" style="color:#93c5fd;">/register</a> and sign in to your <a href="{{ route('portal.index') }}" style="color:#93c5fd;">Developer Portal</a>.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">2</span>
                        <h3 style="margin-top:2px;">Create an App &amp; Key</h3>
                        <p class="sub" style="margin:0;">Inside <code>/portal#apps</code>, create an app with <code>resolve</code>, <code>stream</code>, and <code>download</code> scopes and copy your <code>hoa_live_...</code> token.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">3</span>
                        <h3 style="margin-top:2px;">Send Any Video URL</h3>
                        <p class="sub" style="margin:0;">Send a <code>POST</code> request to <code>/api/media/resolve</code> with <code>{"url": "..."}</code> and your <code>X-API-Key</code> header.</p>
                    </div>
                    <div class="tile">
                        <span class="step-badge">4</span>
                        <h3 style="margin-top:2px;">Use Proxy URLs</h3>
                        <p class="sub" style="margin:0;">Play the returned <code>stream_url</code> inside <code>&lt;video&gt;</code> or save the file via <code>download_url</code>.</p>
                    </div>
                </div>
            </section>

            {{-- 2. INTERACTIVE PLAYGROUND --}}
            <section class="card" id="playground">
                <div class="card-head">
                    <div>
                        <h2>2. Live Interactive API Playground</h2>
                        <div class="sub">Test real endpoints on this server right from your browser and copy the auto-generated cURL command.</div>
                    </div>
                    <span class="pill get">Live Tester</span>
                </div>

                <form id="apiPlaygroundForm">
                    <div class="form-grid">
                        <div>
                            <label for="pgEndpoint">Endpoint</label>
                            <select id="pgEndpoint">
                                <option value="health">GET /api/health (Public Server Health)</option>
                                <option value="media_resolve">POST /api/media/resolve (Multi-Platform)</option>
                                <option value="fb_resolve">POST /api/facebook/resolve (Facebook Video &amp; Reels)</option>
                                <option value="xh_resolve">POST /api/xhamster/resolve (xHamster Hybrid MP4 + HLS)</option>
                                <option value="yt_resolve">POST /api/youtube/resolve (YouTube Video, Shorts &amp; Music)</option>
                                <option value="tb_resolve">POST /api/resolve (TeraBox Direct)</option>
                                <option value="cookies_status">GET /api/cookies/status (Admin Scope)</option>
                            </select>
                        </div>
                        <div>
                            <label for="pgApiKey">API Key (optional unless required)</label>
                            <input type="text" id="pgApiKey" placeholder="hoa_live_... or master key">
                        </div>
                        <div id="pgUrlWrap" style="display:none;">
                            <label for="pgUrl">Share / Video URL</label>
                            <input type="text" id="pgUrl" value="https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA" placeholder="https://...">
                        </div>
                        <div id="pgPwdWrap" style="display:none;">
                            <label for="pgPwd">Passcode (optional)</label>
                            <input type="text" id="pgPwd" placeholder="4-digit passcode if protected">
                        </div>
                    </div>
                    <div style="margin-top:12px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                        <button type="submit" class="btn btn-ok" id="pgRunBtn">Send Request</button>
                        <span class="sub" id="pgStatusText">Ready. Click Send Request to run.</span>
                    </div>
                </form>

                <h3>Generated cURL Request</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="pgCurlOut">Copy</button>
                    <pre id="pgCurlOut">curl {{ url('/api/health') }}</pre>
                </div>

                <h3>Live JSON Response</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="pgJsonOut">Copy</button>
                    <pre id="pgJsonOut">// Click "Send Request" above to inspect the live response</pre>
                </div>
            </section>

            {{-- 3. AUTHENTICATION & SCOPES --}}
            <section class="card" id="authentication">
                <h2>3. Authentication, Token Scopes &amp; Rate Limits</h2>
                <p class="sub">
                    Every protected endpoint accepts credentials in three ways. Tokens generated from <a href="{{ route('portal.index') }}" style="color:#93c5fd;">/portal</a> start with <code>hoa_live_</code> and are stored as SHA-256 hashes.
                </p>

                <div class="grid-3" style="margin:12px 0;">
                    <div class="tile">
                        <strong>Option A: Header (Recommended)</strong>
                        <div class="code-wrap"><pre>X-API-Key: hoa_live_xxxxxxxx</pre></div>
                    </div>
                    <div class="tile">
                        <strong>Option B: Bearer Auth</strong>
                        <div class="code-wrap"><pre>Authorization: Bearer hoa_live_xxxxxxxx</pre></div>
                    </div>
                    <div class="tile">
                        <strong>Option C: Query Parameter</strong>
                        <div class="code-wrap"><pre>?api_key=hoa_live_xxxxxxxx</pre></div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Scope Name</th>
                            <th>Allowed Endpoints</th>
                            <th>Recommended For</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>resolve</code></td>
                            <td><code>/api/media/resolve</code>, <code>/api/facebook/resolve</code>, <code>/api/xhamster/resolve</code>, <code>/api/resolve</code>, <code>/api/batch</code></td>
                            <td class="sub">Metadata lookup, quality/format listing, bot link previews</td>
                        </tr>
                        <tr>
                            <td><code>stream</code></td>
                            <td><code>/api/stream</code>, <code>/api/media/stream</code>, <code>/api/facebook/stream</code>, <code>/api/xhamster/stream</code>, <code>/api/xhamster/hls</code>, <code>/api/hls</code></td>
                            <td class="sub">HTML5 video players and HTTP Range byte streaming</td>
                        </tr>
                        <tr>
                            <td><code>download</code></td>
                            <td><code>/api/download</code>, <code>/api/media/download</code>, <code>/api/facebook/download</code>, <code>/api/xhamster/download</code>, <code>/api/media/transcode</code></td>
                            <td class="sub">Direct attachment saving &amp; server FFmpeg audio/container conversion</td>
                        </tr>
                        <tr>
                            <td><code>admin</code></td>
                            <td><code>/api/cookies/status</code>, <code>/api/cookies/reset</code></td>
                            <td class="sub">Monitoring cookie pool health &amp; resetting cooldowns remotely</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <p class="sub" style="margin:10px 0 0;">
                    <strong>Facebook Policy Note:</strong> <code>/api/facebook/*</code> also respects independent Admin controls in <code>/admin#facebook</code> &mdash; currently <strong>{{ $facebookEnabled ? 'Enabled' : 'Disabled' }}</strong>, Reels <strong>{{ $facebookReelsEnabled ? 'Allowed' : 'Blocked' }}</strong>, Facebook API Key <strong>{{ $facebookRequireApiKey ? 'Required' : 'Follows Global' }}</strong>, Rate Limit <strong>{{ $facebookRateLimit }} req/min</strong>.
                </p>
            </section>

            {{-- 4. MULTI-PLATFORM RESOLVE ENDPOINT --}}
            <section class="card" id="multi-platform">
                <div class="card-head">
                    <div>
                        <h2>4. Multi-Platform Resolve Endpoint (<code>/api/media/resolve</code>)</h2>
                        <div class="sub">Single unified endpoint for TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, and XNXX.</div>
                    </div>
                    <div>
                        <span class="pill post">POST / GET</span>
                        <span class="pill warn">Scope: resolve</span>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Parameter</th>
                            <th>Type</th>
                            <th>Required</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr><td><code>url</code></td><td>string</td><td>Yes</td><td class="sub">Full share or video URL from any supported platform.</td></tr>
                        <tr><td><code>platform</code></td><td>string</td><td>No</td><td class="sub"><code>auto</code> (default), <code>terabox</code>, <code>youtube</code>, <code>facebook</code>, <code>instagram</code>, <code>twitter</code>, <code>xhamster</code>, or <code>xnxx</code>.</td></tr>
                        <tr><td><code>pwd</code></td><td>string</td><td>No</td><td class="sub">Share passcode for password-protected TeraBox links.</td></tr>
                        <tr><td><code>dir</code></td><td>string</td><td>No</td><td class="sub">Folder path inside a multi-file TeraBox share (default <code>/</code>).</td></tr>
                        <tr><td><code>human_pass</code></td><td>string</td><td>Guest only</td><td class="sub">Pass token from <code>POST /api/human/verify</code> when guest CAPTCHA protection is active (bypassed when using an API key or logged-in user session).</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid-2" style="margin-top:14px;">
                    <div>
                        <h3>Example Request Body</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exMediaReq">Copy</button>
                            <pre id="exMediaReq">{
  "url": "https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA",
  "platform": "auto",
  "dir": "/"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Example Health Check Response (<code>GET /api/health</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exHealthRes">Copy</button>
                            <pre id="exHealthRes">{
  "success": true,
  "status": "ok",
  "request_id": "4e19c88a-9c5b-4a34-bc12-8b91e044110f",
  "service": "HOA Downloader",
  "api_key_required": false,
  "allow_custom_cookie": true,
  "cookies_configured": 2,
  "rate_limit_per_minute": 60
}</pre>
                        </div>
                    </div>
                </div>

                <h3>Complete Sample Response (<code>POST /api/media/resolve</code>)</h3>
                <div class="code-wrap">
                    <button type="button" class="copy-btn" data-copy-target="exMediaRes">Copy</button>
                    <pre id="exMediaRes">{
  "success": true,
  "data": {
    "platform": "terabox",
    "platform_label": "TeraBox",
    "url": "https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA",
    "dir": "/",
    "strategy": "signed_api",
    "cached": false,
    "ffmpeg_available": false,
    "ffmpeg_status": {
      "server_ready": false,
      "binary_path": null,
      "proc_open_available": true,
      "browser_wasm_ready": true,
      "mode": "browser_wasm"
    },
    "metadata": {
      "title": "sample-video-1080p.mp4",
      "author": "UK 43990123",
      "thumbnail": "https://data.1024terabox.com/thumb/example.jpg",
      "size_formatted": "33.72 MB",
      "mime_type": "video/mp4",
      "share_id": "1098451234",
      "file_count": 1
    },
    "video_qualities": [
      {
        "quality": "original",
        "label": "Original (33.72 MB)",
        "format": "mp4",
        "size_bytes": 35362412,
        "size_formatted": "33.72 MB",
        "source_type": "terabox_direct",
        "stream_url": "{{ url('/api/stream') }}?url=...&fs_id=338905612831670",
        "download_url": "{{ url('/api/download') }}?url=...&fs_id=338905612831670"
      },
      {
        "quality": "720p",
        "label": "720p (HLS Adaptive)",
        "format": "m3u8",
        "source_type": "terabox_hls",
        "stream_url": "{{ url('/api/hls') }}?url=...&fs_id=338905612831670&quality=720",
        "download_url": "{{ url('/api/hls') }}?url=...&fs_id=338905612831670&quality=720"
      }
    ],
    "audio_formats": [
      {
        "format": "mp3",
        "bitrate": "192kbps",
        "label": "MP3 (192 kbps)",
        "transcode_mode": "browser_wasm",
        "available": true,
        "source_download_url": "{{ url('/api/download') }}?url=...&fs_id=338905612831670",
        "filename": "sample-video-1080p_192kbps.mp3"
      }
    ],
    "video_containers": [
      { "format": "mp4", "label": "MP4 (Native)", "native": true, "available": true },
      { "format": "mkv", "label": "MKV (Browser FFmpeg)", "native": false, "transcode_mode": "browser_wasm", "available": true }
    ]
  }
}</pre>
                </div>
            </section>

            {{-- 5. TERABOX DIRECT, BATCH & STREAMING --}}
