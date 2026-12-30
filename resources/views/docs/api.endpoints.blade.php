{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="card" id="terabox-endpoints">
                <h2>5. TeraBox Direct, Batch &amp; Streaming Proxy Endpoints</h2>
                <p class="sub">High-level endpoints for folder browsing, bulk bots, and byte-range video playback.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Method &amp; Scope</th>
                            <th>Key Parameters / Headers</th>
                            <th>Behavior</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>/api/resolve</code></td>
                            <td><span class="pill post">GET|POST</span> <code>resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), <code>dir</code>, <code>pwd</code> (or <code>password</code>), <code>fs_id</code>, <code>page</code>, <code>limit</code>, <code>cookie</code>, <code>bypass_cache</code></td>
                            <td class="sub">Resolves TeraBox share directory &amp; files and enriches each file with <code>stream_url</code>, <code>download_url</code>, and <code>hls_url</code>. Accepts <code>X-Terabox-Cookie</code> when <code>allow_custom_cookie=true</code>.</td>
                        </tr>
                        <tr>
                            <td><code>/api/batch</code></td>
                            <td><span class="pill post">POST</span> <code>resolve</code></td>
                            <td><code>links[]</code> (1–8 items), optional <code>pwd</code>, <code>cookie</code></td>
                            <td class="sub">Resolves up to 8 TeraBox share links in one call, returning per-item <code>status: "success" | "error"</code> without failing the whole batch if one link is dead.</td>
                        </tr>
                        <tr>
                            <td><code>/api/stream</code> &amp; <code>/api/media/stream</code></td>
                            <td><span class="pill get">GET|HEAD</span> <code>stream</code></td>
                            <td><code>url</code> + <code>fs_id</code> (or signed <code>token</code>), HTTP <code>Range</code> header</td>
                            <td class="sub">Returns <code>200</code> or <code>206 Partial Content</code>, <code>X-Total-Bytes</code>, <code>Accept-Ranges: bytes</code>, and auto-retries expired CDN links on <code>403`/`404`/`410</code>. Add <code>&amp;download=1</code> to force download.</td>
                        </tr>
                        <tr>
                            <td><code>/api/download</code> &amp; <code>/api/media/download</code></td>
                            <td><span class="pill get">GET|HEAD</span> <code>download</code></td>
                            <td><code>url</code> + <code>fs_id</code> (or signed <code>token</code>)</td>
                            <td class="sub">Forces <code>Content-Disposition: attachment</code> with <code>X-Total-Bytes</code> header so progress bars know exact byte size immediately.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid-2" style="margin-top:14px;">
                    <div>
                        <h3>Sample Batch Request (<code>POST /api/batch</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exBatchReq">Copy</button>
                            <pre id="exBatchReq">{
  "links": [
    "https://terabox.com/s/1ExampleShareA",
    "https://dm.1024terabox.com/sharing/link?surl=ExampleB"
  ],
  "pwd": "optional_passcode"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Sample Batch Response (<code>POST /api/batch</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exBatchRes">Copy</button>
                            <pre id="exBatchRes">{
  "success": true,
  "status": "success",
  "request_id": "1d4c9a12-71ab-42b0-9f5c-34b8a7712e90",
  "total": 2,
  "succeeded": 1,
  "failed": 1,
  "results": [
    {
      "status": "success",
      "url": "https://terabox.com/s/1ExampleShareA",
      "strategy": "signed_api",
      "files": [ { "fs_id": "12345", "filename": "clip.mp4", "size": 10485760 } ]
    },
    {
      "status": "error",
      "url": "https://dm.1024terabox.com/sharing/link?surl=ExampleB",
      "error": { "code": "not_found", "message": "Share link is expired, deleted, or not found.", "errno": -7 }
    }
  ]
}</pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5B. DEDICATED FACEBOOK VIDEO & REELS API --}}
            <section class="card" id="facebook-api">
                <div class="card-head">
                    <div>
                        <h2>Dedicated Facebook Video &amp; Reels API (<code>/api/facebook/*</code>)</h2>
                        <div class="sub">Supports Watch videos, Facebook Reels (<code>/reel/</code>, <code>/share/r/</code>), <code>fb.watch</code> short links, and desktop/mobile URLs. Dedicated Studio UI: <a href="{{ route('facebook.index') }}" style="color:#93c5fd;">/facebook</a>.</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="pill {{ $facebookEnabled ? 'get' : 'err' }}">{{ $facebookEnabled ? 'Facebook API: ON' : 'Facebook API: OFF' }}</span>
                        <span class="pill {{ $facebookReelsEnabled ? 'get' : 'warn' }}">Reels: {{ $facebookReelsEnabled ? 'Allowed' : 'Blocked' }}</span>
                        <span class="pill post">Limit: {{ $facebookRateLimit }}/min</span>
                        <span class="pill warn">Scopes: resolve / stream / download</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Parameters</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>POST|GET /api/facebook/resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), optional <code>human_pass</code></td>
                            <td class="sub">Extracts HD (<code>1080p</code>), SD (<code>360p</code>), DASH, and MP3/audio options and mints signed Facebook stream/download tokens. Allowed hosts: <code>{{ implode(', ', array_slice($facebookAllowedHosts, 0, 5)) }}{{ count($facebookAllowedHosts) > 5 ? ' (+'.(count($facebookAllowedHosts) - 5).' more)' : '' }}</code>.</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/facebook/stream</code></td>
                            <td><code>token</code> (optional <code>&amp;download=1</code>)</td>
                            <td class="sub">Range-seekable video stream proxy (<code>206 Partial Content</code>, <code>X-Total-Bytes</code>).</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/facebook/download</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Attachment download proxy for Facebook HD/SD MP4 &amp; native DASH audio files.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <h3>Supported URL Formats</h3>
                <p class="sub" style="margin:0 0 8px;">
                    <code>https://www.facebook.com/reel/987654321098765</code> &bull;
                    <code>https://www.facebook.com/share/r/1AbCdEfGhI/</code> &bull;
                    <code>https://www.facebook.com/watch/?v=123456789012345</code> &bull;
                    <code>https://www.facebook.com/NASA/videos/123456789012345/</code> &bull;
                    <code>https://fb.watch/demoVideo12/</code>
                </p>

                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <h3>Example Request (<code>POST /api/facebook/resolve</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exFbReq">Copy</button>
                            <pre id="exFbReq">{
  "url": "https://www.facebook.com/reel/987654321098765"
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Example JSON Response</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exFbRes">Copy</button>
                            <pre id="exFbRes">{
  "success": true,
  "data": {
    "platform": "facebook",
    "platform_label": "Facebook",
    "strategy": "facebook_desktop_html",
    "metadata": {
      "title": "Sunset Ocean Timelapse Reel",
      "author": "NatureClips",
      "duration_formatted": "0:38",
      "content_type": "reel"
    },
    "video_qualities": [
      {
        "quality": "1080p HD",
        "format": "mp4",
        "stream_url": "{{ url('/api/facebook/stream') }}?token=fb_tok_hd",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_tok_hd"
      }
    ],
    "audio_formats": [
      {
        "bitrate": "128kbps",
        "format": "m4a",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_tok_m4a"
      }
    ]
  }
}</pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5C. XHAMSTER HYBRID VIDEO & HLS API --}}
            <section class="card" id="xhamster-api">
                <div class="card-head">
                    <div>
                        <h2>Dedicated xHamster Hybrid Video &amp; HLS API (<code>/api/xhamster/*</code>)</h2>
                        <div class="sub">Extracts MP4 qualities (<code>2160p</code>–<code>240p</code>), adaptive HLS M3U8 variants, embed fallbacks, and mirror domains (<code>xhamster.com</code>, <code>xhamster19.com</code>). Studio UI: <a href="{{ route('xhamster.index') }}" style="color:#93c5fd;">/xhamster</a>.</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="pill {{ $xhamsterEnabled ? 'get' : 'err' }}">{{ $xhamsterEnabled ? 'xHamster API: ON' : 'xHamster API: OFF' }}</span>
                        <span class="pill {{ $xhamsterHlsEnabled ? 'get' : 'warn' }}">HLS: {{ $xhamsterHlsEnabled ? 'On' : 'Off' }}</span>
                        <span class="pill post">Limit: {{ $xhamsterRateLimit }}/min</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Parameters</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>POST|GET /api/xhamster/resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), optional <code>human_pass</code></td>
                            <td class="sub">Runs multi-strategy extraction (<code>window.initials</code> JSON, <code>/embed/&lt;id&gt;</code>, mirrors) and returns signed MP4 + HLS M3U8 + Hybrid FFmpeg conversion options.</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xhamster/stream</code></td>
                            <td><code>token</code> (optional <code>&amp;download=1</code>)</td>
                            <td class="sub">Range-seekable MP4 stream proxy (<code>206 Partial Content</code>).</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xhamster/download</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Attachment download proxy for direct MP4 streams.</td>
                        </tr>
                        <tr>
                            <td><code>GET /api/xhamster/hls</code> &amp; <code>/segment</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Rewrites master/media HLS M3U8 playlists so every segment routes through signed <code>/api/xhamster/segment?token=...</code> URLs.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exXhReq">Copy</button>
                    <pre id="exXhReq">curl -X POST "{{ url('/api/xhamster/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_YOUR_TOKEN" \
  -d '{"url":"https://xhamster19.com/videos/sample-clip-xh12345"}'</pre>
                </div>
            </section>

            {{-- 5C-1b. XNXX MULTI-DOMAIN VIDEO & HLS API --}}
            <section class="card" id="xnxx-api">
                <div class="card-head">
                    <div>
                        <h2>Dedicated XNXX Multi-Domain Video &amp; HLS API (<code>/api/xnxx/*</code>)</h2>
                        <div class="sub">Supports <code>xnxx.com</code>, numbered/regional mirrors (<code>xnxx2.com</code>, <code>xnxx3.com</code>, <code>xnxx.tv</code>), admin-added domains, embed fallbacks, and rewritten HLS M3U8 playlists. Studio UI: <a href="{{ route('xnxx.index') }}" style="color:#93c5fd;">/xnxx</a>.</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <span class="pill {{ $xnxxEnabled ? 'get' : 'err' }}">{{ $xnxxEnabled ? 'XNXX API: ON' : 'XNXX API: OFF' }}</span>
                        <span class="pill {{ $xnxxHlsEnabled ? 'get' : 'warn' }}">HLS: {{ $xnxxHlsEnabled ? 'On' : 'Off' }}</span>
                        <span class="pill post">Limit: {{ $xnxxRateLimit }}/min</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Parameters</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>POST|GET /api/xnxx/resolve</code></td>
                            <td><code>url</code> (or <code>link</code>), optional <code>human_pass</code></td>
                            <td class="sub">Resolves <code>html5player</code> MP4 high/low + HLS M3U8 variants across allowed domains ({{ count($xnxxAllowedHosts ?? []) }} configured), <code>/embedframe/&lt;id&gt;</code>, and mirrors.</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xnxx/stream</code></td>
                            <td><code>token</code> (optional <code>&amp;download=1</code>)</td>
                            <td class="sub">Range-seekable MP4 stream proxy (<code>206 Partial Content</code>).</td>
                        </tr>
                        <tr>
                            <td><code>GET|HEAD /api/xnxx/download</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Attachment download proxy (direct MP4 or live FFmpeg HLS-to-MP4 mux).</td>
                        </tr>
                        <tr>
                            <td><code>GET /api/xnxx/hls</code> &amp; <code>/segment</code></td>
                            <td><code>token</code></td>
                            <td class="sub">Rewrites master/media HLS M3U8 playlists into signed <code>/api/xnxx/segment?token=...</code> URLs.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exXnxxReq">Copy</button>
                    <pre id="exXnxxReq">curl -X POST "{{ url('/api/xnxx/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_YOUR_TOKEN" \
  -d '{"url":"https://www.xnxx.com/video-abc123/example-title"}'</pre>
                </div>
            </section>

            {{-- 5C-2. YOUTUBE VIDEO, SHORTS & MUSIC API --}}
            <section class="card" id="youtube-api">
                <div class="card-head">
                    <div>
                        <h2>YouTube Video, Shorts &amp; Music API</h2>
                        <div class="sub">Dedicated multi-strategy pipeline: Watch HTML &rarr; InnerTube ANDROID &rarr; iOS &rarr; TV Embedded &rarr; oEmbed metadata fallback.</div>
                    </div>
                    <span class="pill post">YouTube</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr><th>Method</th><th>Endpoint</th><th>Scope</th><th>Description</th></tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><span class="pill post">POST</span> <span class="pill get">GET</span></td>
                            <td><code>/api/youtube/resolve</code></td>
                            <td><code>resolve</code></td>
                            <td>Accepts Watch, Shorts, Live, Embed, Music, <code>youtu.be</code>, or bare 11-char ID. Returns MP4/WebM qualities, native M4A/Opus audio, FFmpeg MP3/container options, and embeddable <code>player</code> iframe.</td>
                        </tr>
                        <tr>
                            <td><span class="pill get">GET</span></td>
                            <td><code>/api/youtube/stream?token=...</code></td>
                            <td><code>stream</code></td>
                            <td>Byte-range seekable inline video/audio proxy with signed expiring token.</td>
                        </tr>
                        <tr>
                            <td><span class="pill get">GET</span></td>
                            <td><code>/api/youtube/download?token=...</code></td>
                            <td><code>download</code></td>
                            <td>Direct attachment download proxy with filename sanitization.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exYtReq">Copy</button>
                    <pre id="exYtReq">curl -X POST "{{ url('/api/youtube/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_YOUR_TOKEN" \
  -d '{"url":"https://www.youtube.com/watch?v=dQw4w9WgXcQ"}'</pre>
                </div>
            </section>

            {{-- 5D. EMBEDDABLE PRO VIDEO PLAYER --}}
            <section class="card" id="embed-player">
                <div class="card-head">
                    <div>
                        <h2>Embeddable Pro HLS / MP4 Video Player (<code>/player</code> &amp; <code>/embed</code>)</h2>
                        <div class="sub">Every resolve endpoint returns a signed <code>data.player</code> object with a ready-to-use <code>embed_url</code> and <code>iframe_html</code> powered by our self-hosted <code>hls.js</code> + MP4 Range player.</div>
                    </div>
                    <span class="pill get">iframe Ready</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Query Parameter</th>
                            <th>Default</th>
                            <th>Description</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>token</code></td>
                            <td>Required</td>
                            <td class="sub">HMAC-SHA256 signed player token returned by <code>/api/resolve</code>, <code>/api/media/resolve</code>, <code>/api/facebook/resolve</code>, or <code>/api/xhamster/resolve</code> (60-minute TTL).</td>
                        </tr>
                        <tr>
                            <td><code>autoplay</code></td>
                            <td><code>0</code></td>
                            <td class="sub">Set <code>autoplay=1</code> to start playback immediately when the iframe opens.</td>
                        </tr>
                        <tr>
                            <td><code>download</code></td>
                            <td><code>1</code></td>
                            <td class="sub">Set <code>download=0</code> to hide the in-player Download button for view-only embeds.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <div class="code-wrap" style="margin-top:12px;">
                    <button type="button" class="copy-btn" data-copy-target="exPlayerEmbed">Copy</button>
                    <pre id="exPlayerEmbed">// Returned automatically inside data.player on every resolve response
{
  "embed_url": "{{ url('/player') }}?token=SIGNED_PLAYER_TOKEN",
  "iframe_html": "&lt;iframe src=\"{{ url('/player') }}?token=SIGNED_PLAYER_TOKEN\" width=\"100%\" height=\"420\" frameborder=\"0\" allowfullscreen allow=\"autoplay; fullscreen; picture-in-picture\"&gt;&lt;/iframe&gt;"
}</pre>
                </div>
            </section>

            {{-- 6. HLS & HYBRID FFMPEG TRANSCODE --}}
            <section class="card" id="hls-transcode">
                <h2>6. HLS Adaptive Streaming &amp; Hybrid FFmpeg Transcoding</h2>
                <div class="grid-2">
                    <div>
                        <h3>HLS Playlist &amp; Segment Proxy</h3>
                        <p class="sub">
                            <code>GET /api/hls?url=...&amp;fs_id=...&amp;quality=720</code> rewrites upstream M3U8 playlists so every video chunk routes securely through signed <code>GET /api/segment?token=...</code> URLs (HMAC-SHA256 verified, 60-minute TTL).
                        </p>
                        <div class="code-wrap">
                            <pre>#EXTM3U
#EXT-X-VERSION:3
#EXT-X-TARGETDURATION:10
#EXTINF:10.000,
{{ url('/api/segment') }}?token=abcd1234.hmac_signature_here</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Server Transcode &amp; Clip Range (<code>GET /api/media/transcode</code>)</h3>
                        <p class="sub">
                            Available when server FFmpeg + <code>proc_open()</code> are active (<code>ffmpeg_status.server_ready = true</code>). Supported target formats: <code>mp3</code> (<code>128</code>–<code>360</code> kbps), <code>m4a</code>, <code>opus</code>, <code>wav</code>, <code>mp4</code>, <code>mkv</code>, <code>webm</code>, <code>avi</code>, <code>mov</code>. On shared hosting without FFmpeg, the client converts via <code>public/vendor/ffmpeg/</code> WASM automatically.
                        </p>
                        <p class="sub" style="margin-top:8px;">
                            <strong>Optional Time-Range Clipping (10h+ safe):</strong> Pass <code>start</code> and/or <code>end</code> as seconds (<code>90</code>) or <code>MM:SS</code> / <code>HH:MM:SS</code> (<code>01:30</code>, <code>05:30:00</code>). FFmpeg applies fast input seeking (<code>-ss</code> before <code>-i</code>) and streams fragmented MP4/MKV/audio directly via <code>pipe:1</code> with header <code>X-HOA-Clip-Range</code>. Invalid ranges return HTTP <code>422</code> (<code>invalid_clip_range</code>).
                        </p>
                        <div class="code-wrap">
                            <pre>curl -L -o clip.mp4 \
  "{{ url('/api/media/transcode') }}?token=EXAMPLE_TOKEN.hmac_sig&amp;start=01:30&amp;end=03:00"</pre>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 7. BOT PROTECTION & HISTORY API --}}
            <section class="card" id="activity-bot">
                <h2>7. Guest Human Verification &amp; Activity History API</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Method &amp; Path</th>
                            <th>Payload / Params</th>
                            <th>Sample Output / Purpose</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>GET /api/human/challenge</code></td>
                            <td>Session cookie</td>
                            <td class="sub">Returns <code>{"challenge": {"token": "...", "question": "What is 6 + 3?"}}</code></td>
                        </tr>
                        <tr>
                            <td><code>POST /api/human/verify</code></td>
                            <td><code>{"token": "...", "answer": "9"}</code></td>
                            <td class="sub">Returns <code>{"success": true, "human_pass": "..."}</code> valid for unauthenticated web resolve requests</td>
                        </tr>
                        <tr>
                            <td><code>GET /api/media/history</code></td>
                            <td>Session cookie</td>
                            <td class="sub">Returns scoped <code>recent_played</code>, <code>recent_downloaded</code>, and clickable <code>platforms</code> counts</td>
                        </tr>
                        <tr>
                            <td><code>POST /api/media/activity</code></td>
                            <td><code>platform</code>, <code>action_type</code> (<code>played|downloaded</code>), <code>title</code>, <code>source_url</code></td>
                            <td class="sub">Logs playback or client-side Blob download completion and returns updated <code>history</code></td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 8. ADMIN COOKIE POOL API --}}
            <section class="card" id="cookie-api">
                <div class="card-head">
                    <div>
                        <h2>8. Admin Cookie Pool Monitoring API</h2>
                        <div class="sub">Requires a master API key or developer token holding the <code>admin</code> scope.</div>
                    </div>
                    <span class="pill warn">Scope: admin</span>
                </div>
                <div class="grid-2">
                    <div>
                        <h3>Inspect Pool (<code>GET /api/cookies/status</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exCookieRes">Copy</button>
                            <pre id="exCookieRes">{
  "success": true,
  "request_id": "77fa1021-e0d1-4a4e-8f2a-9a10c11b2099",
  "cookies": {
    "total": 2,
    "healthy": 1,
    "in_cooldown": 1,
    "strategy": "round_robin",
    "entries": [
      { "masked": "ndus=YTFg...XXcV", "status": "healthy", "hits": 18, "reason": null },
      { "masked": "ndus=Qm9w...kP21", "status": "cooldown", "hits": 42, "reason": "captcha_400210" }
    ]
  }
}</pre>
                        </div>
                    </div>
                    <div>
                        <h3>Reset Cooldowns (<code>POST /api/cookies/reset</code>)</h3>
                        <div class="code-wrap">
                            <button type="button" class="copy-btn" data-copy-target="exCookieReset">Copy</button>
                            <pre id="exCookieReset">curl -X POST {{ url('/api/cookies/reset') }} \
  -H "X-API-Key: YOUR_ADMIN_OR_MASTER_KEY"</pre>
                        </div>
                        <p class="sub" style="margin-top:10px;">
                            Clears all cached cooldown timers and usage hit counters across the configured TeraBox cookie pool immediately.
                        </p>
                    </div>
                </div>
            </section>

            {{-- 9. MULTI-LANGUAGE CODE EXAMPLES --}}
