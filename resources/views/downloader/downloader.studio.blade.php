{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- ROW 2: Resolved Player, Metadata & List-Wise 3-Column Download Section --}}
            <div class="studio-section" id="studioSection">
                {{-- Top 2-Column: Pro Video Player + Metadata & Embed Inspector --}}
                <div class="card">
                    <div class="player-meta-grid">
                        <div class="player-stage-card">
                            <div class="player-wrap" id="playerWrap">
                                <div class="player-header">
                                    <div class="player-title-wrap">
                                        <span class="pill ok">HOA Pro Player</span>
                                        <div class="player-title-text" id="playerTitle">Video Player</div>
                                    </div>
                                    <div class="dl-row-actions">
                                        <a href="#" id="playerDownloadBtn" class="btn btn-success btn-sm btn-dl" rel="noopener">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                            <span class="dl-btn-label">Download</span>
                                        </a>
                                        <button type="button" id="closePlayerBtn" class="btn btn-secondary btn-sm">Close</button>
                                    </div>
                                </div>
                                <div id="hoaPlayerContainer"></div>
                            </div>

                            <div class="player-idle-banner" id="playerIdleBanner" role="button" tabindex="0" aria-label="Play video preview">
                                <img id="playerIdleImg" alt="" style="display:none;" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                <div class="player-idle-overlay">
                                    <div class="player-idle-play" aria-hidden="true">
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                    </div>
                                    <div class="player-idle-caption">Click to Play in Pro HLS / MP4 Player</div>
                                </div>
                            </div>

                            <div class="player-features-strip">
                                <span class="pill ok">HLS.js Adaptive</span>
                                <span class="pill">Quality Switcher</span>
                                <span class="pill">0.5x – 2x Speed</span>
                                <span class="pill">PiP &amp; Fullscreen</span>
                                <span class="pill">Keyboard Shortcuts</span>
                            </div>

                            @if (! empty($ffmpegStatus['server_ready']))
                            <details class="dl-hls-collapse" id="clipRangeBox" style="margin-top:10px;">
                                <summary class="dl-hls-summary">
                                    <span>Clip Time Range (Cut 10h+ Videos Fast)</span>
                                    <span class="pill off" id="clipRangeBadge">Full video</span>
                                </summary>
                                <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; padding-top:8px;">
                                    <label style="display:flex; flex-direction:column; gap:3px; font-size:0.75rem; color:var(--muted); flex:1; min-width:130px;">
                                        <span>From (sec or HH:MM:SS)</span>
                                        <div style="display:flex; gap:5px;">
                                            <input type="text" id="clipStartInput" placeholder="e.g. 01:30 or 90" style="flex:1; min-width:0; padding:7px 9px; border-radius:8px; border:1px solid var(--border); background:rgba(15,23,42,0.75); color:#e2e8f0; font-size:0.82rem;">
                                            <button type="button" class="btn btn-secondary btn-sm" id="clipSetStartBtn" title="Capture current player time as start">Now</button>
                                        </div>
                                    </label>
                                    <label style="display:flex; flex-direction:column; gap:3px; font-size:0.75rem; color:var(--muted); flex:1; min-width:130px;">
                                        <span>To (sec or HH:MM:SS)</span>
                                        <div style="display:flex; gap:5px;">
                                            <input type="text" id="clipEndInput" placeholder="e.g. 03:00 or 180" style="flex:1; min-width:0; padding:7px 9px; border-radius:8px; border:1px solid var(--border); background:rgba(15,23,42,0.75); color:#e2e8f0; font-size:0.82rem;">
                                            <button type="button" class="btn btn-secondary btn-sm" id="clipSetEndBtn" title="Capture current player time as end">Now</button>
                                        </div>
                                    </label>
                                    <button type="button" class="btn btn-secondary btn-sm" id="clipClearBtn">Clear</button>
                                </div>
                                <div class="muted" style="font-size:0.74rem; margin-top:6px;">
                                    Applies automatically to Server FFmpeg downloads (HD+Audio MP4, MP3, M4A, Opus, WAV, MKV, MOV). Leave blank to download the full video.
                                </div>
                            </details>
                            @endif
                        </div>

                        <div class="meta-inspector-col">
                            <div id="playerPlaceholder" class="meta-head" style="margin-bottom:0;">
                                <div id="metaThumbWrap"></div>
                                <div style="min-width:0; flex:1;">
                                    <div class="meta-tags" id="metaTags"></div>
                                    <h2 class="meta-title" id="metaTitle">-</h2>
                                    <div class="muted" id="metaDesc"></div>
                                </div>
                            </div>

                            <div class="meta-kv" id="metaKv"></div>

                            <div class="embed-share-box" id="embedShareBox">
                                <div class="embed-share-head">
                                    <strong style="font-size:0.8rem; color:#c7d2fe;">Developer Embed Player (<code>&lt;iframe&gt;</code>)</strong>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button type="button" class="btn btn-secondary btn-sm" id="copyEmbedBtn">Copy Iframe</button>
                                        <a href="#" id="openEmbedLink" target="_blank" rel="noopener" class="btn btn-sm">Open Player</a>
                                    </div>
                                </div>
                                <div class="embed-share-code" id="embedIframePreview"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3-Column List-Wise Download Matrix --}}
                <div class="download-3col" id="resultsCard">
                    {{-- Column 1: Video Downloads (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Video Qualities (Original – 8K)</h3>
                            <span class="pill ok">MP4</span>
                        </div>
                        <div class="dl-list" id="qualityList"></div>

                        <details class="dl-hls-collapse" id="formatsCollapseBox">
                            <summary class="dl-hls-summary">
                                <span>Video Formats (MP4, MKV, AVI, WEBM, MOV)</span>
                                <span class="pill off" id="containerCountBadge">0</span>
                            </summary>
                            <div class="dl-list" id="containerList" style="margin-top:8px;"></div>
                        </details>

                        <details class="dl-hls-collapse" id="hlsCollapseBox" hidden>
                            <summary class="dl-hls-summary">
                                <span>HLS / M3U8 Streams</span>
                                <span class="pill off" id="hlsCountBadge">0</span>
                            </summary>
                            <div class="dl-list" id="hlsList" style="margin-top:8px;"></div>
                        </details>
                    </div>

                    {{-- Column 2: Audio Only Downloads (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Audio &amp; MP3 (128 – 360 kbps)</h3>
                            <span class="pill ok">Col 2</span>
                        </div>
                        @php
                            $ffMode = (string) ($ffmpegStatus['mode'] ?? ($ffmpegAvailable ? 'server' : 'unavailable'));
                            $ffNote = match ($ffMode) {
                                'hybrid' => 'Hybrid FFmpeg ready (Server + Browser WASM)',
                                'server' => 'Server FFmpeg ready',
                                'browser_wasm' => 'Browser FFmpeg WASM ready (runs in your browser)',
                                default => 'FFmpeg not installed on this host',
                            };
                        @endphp
                        <div class="muted">Native audio tracks download directly. MP3 &amp; format conversion: <strong>{{ $ffNote }}</strong>.</div>
                        <div class="dl-list" id="audioList"></div>
                    </div>

                    {{-- Column 3: Files & Folders (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Files &amp; Folders</h3>
                            <span class="pill ok">Col 3</span>
                        </div>
                        <div class="breadcrumbs" id="breadcrumbs"></div>
                        <div class="dl-list" id="fileList"></div>
                    </div>
                </div>
            </div>

            {{-- ROW 3: Recently Used Platforms (Clickable Video Counts) --}}
            <div class="card" id="recentPlatformsCard">
                <div class="card-head">
                    <div>
                        <h3 class="card-title-sm">Recently Used Platforms</h3>
                        <div class="muted">Click any platform below to browse and re-open its resolved videos.</div>
                    </div>
                </div>
                <div class="platform-cards-grid" id="platformCardsGrid"></div>
                <div class="plat-drawer" id="platformDrawer">
                    <div class="card-head" style="margin-bottom:6px;">
                        <strong id="platformDrawerTitle">Platform Videos</strong>
                        <button type="button" class="btn btn-secondary btn-sm" id="closeDrawerBtn">Close</button>
                    </div>
                    <div class="plat-video-grid" id="platformDrawerList"></div>
                </div>
            </div>

            {{-- ROW 4: Recently Played & Recently Downloaded Videos (2-Column) --}}
            <div class="activity-2col">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3 class="card-title-sm">Recently Played Videos</h3>
                            <div class="muted">Videos played in the inline player.</div>
                        </div>
                    </div>
                    <div class="dl-list" id="recentPlayedList"></div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3 class="card-title-sm">Recently Downloaded Videos</h3>
                            <div class="muted">Files and streams downloaded from this workspace.</div>
                        </div>
                    </div>
                    <div class="dl-list" id="recentDownloadedList"></div>
                </div>
            </div>

            {{-- ROW 5: Simple Quick Guide, Dedicated Platform Links & Developer API --}}
            <div class="bottom-row">
                <div class="card">
                    <h3 class="card-title-sm">Supported Platforms</h3>
                    <div class="muted">Tap any platform to open its dedicated downloader page.</div>
                    <div class="plat-support-list">
                        <div class="plat-support-row"><span><strong>TeraBox</strong> (folders, mirrors &amp; HLS)</span><span class="pill ok">Original + HLS</span></div>
                        <a class="plat-support-row" href="{{ route('youtube.index') }}" style="text-decoration:none; color:inherit;"><span><strong>YouTube</strong> (videos, shorts &amp; music)</span><span class="pill ok">HD–4K + M4A</span></a>
                        <a class="plat-support-row" href="{{ route('facebook.index') }}" style="text-decoration:none; color:inherit;"><span><strong>Facebook</strong> (watch, reels &amp; fb.watch)</span><span class="pill ok">HD / SD MP4</span></a>
                        <a class="plat-support-row" href="{{ route('instagram.index') }}" style="text-decoration:none; color:inherit;"><span><strong>Instagram</strong> (reels, posts &amp; IGTV)</span><span class="pill ok">MP4 + Audio</span></a>
                        <a class="plat-support-row" href="{{ route('twitter.index') }}" style="text-decoration:none; color:inherit;"><span><strong>X / Twitter</strong> (videos &amp; GIFs)</span><span class="pill ok">HD MP4</span></a>
                        <a class="plat-support-row" href="{{ route('xhamster.index') }}" style="text-decoration:none; color:inherit;"><span><strong>xHamster</strong> (mirrors &amp; embed)</span><span class="pill ok">MP4 + HLS</span></a>
                        <a class="plat-support-row" href="{{ route('xnxx.index') }}" style="text-decoration:none; color:inherit;"><span><strong>XNXX</strong> (multi-domain &amp; mirrors)</span><span class="pill ok">MP4 + HLS</span></a>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">REST API Endpoints</h3>
                    <div class="muted">Connect your bots, mobile apps, or scripts directly.</div>
                    <pre>POST {{ url('/api/media/resolve') }}
{{ $apiKeyRequired ? "Header: X-API-Key: YOUR_API_KEY\n" : '' }}Body: {"url": "https://terabox.com/s/1xxxx", "platform": "auto"}

POST {{ url('/api/batch') }}
Body: {"links": ["https://terabox.com/s/1A", "..."]}</pre>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">Streaming, HLS &amp; OpenAPI</h3>
                    <div class="muted">Seekable video streaming with pause, resume &amp; OpenAPI spec.</div>
                    <pre># Stream inline or force download (&amp;download=1)
GET {{ url('/api/stream') }}?url=...&amp;fs_id=...

# HLS playlist &amp; live OpenAPI 3.1 spec
GET {{ url('/api/hls') }}?url=...&amp;quality=720
GET {{ url('/api/openapi.json') }}</pre>
                </div>
            </div>

            {{-- ROW 6: Simple How-It-Works & SEO FAQ Section --}}
            <section class="card" aria-labelledby="homeFaqTitle" style="display:flex; flex-direction:column; gap:14px;">
                <div class="card-head" style="margin-bottom:0;">
                    <div>
                        <h2 class="card-title-sm" id="homeFaqTitle" style="font-size:1.08rem;">How to Download Videos &amp; Common Questions</h2>
                        <div class="muted">Three quick steps on any phone, tablet, or computer &mdash; no app install required.</div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="{{ route('welcome') }}" class="btn btn-secondary btn-sm">Full Guide</a>
                        <a href="{{ route('extension.index') }}" class="btn btn-secondary btn-sm">Get Extension</a>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:10px;">
                    <div style="background:rgba(15,23,42,0.55); border:1px solid var(--border); border-radius:11px; padding:12px;">
                        <strong style="font-size:0.84rem; color:#6ee7b7;">1. Copy &amp; Paste Link</strong>
                        <p class="muted" style="margin:4px 0 0; font-size:0.8rem;">Copy a public link from any supported site and tap <strong>Paste</strong> above.</p>
                    </div>
                    <div style="background:rgba(15,23,42,0.55); border:1px solid var(--border); border-radius:11px; padding:12px;">
                        <strong style="font-size:0.84rem; color:#7dd3fc;">2. Tap Resolve Link</strong>
                        <p class="muted" style="margin:4px 0 0; font-size:0.8rem;">We fetch available video sizes (360p&ndash;4K), folders, and MP3 audio tracks.</p>
                    </div>
                    <div style="background:rgba(15,23,42,0.55); border:1px solid var(--border); border-radius:11px; padding:12px;">
                        <strong style="font-size:0.84rem; color:#c4b5fd;">3. Preview or Save</strong>
                        <p class="muted" style="margin:4px 0 0; font-size:0.8rem;">Play inside the browser first or save with live speed, pause &amp; resume.</p>
                    </div>
                </div>
                <div class="home-faq-list">
                    <details class="home-faq-item" open>
                        <summary><span class="home-faq-left"><span class="home-faq-num">01</span><span>How do I download a video from a link?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Copy a public link from TeraBox, YouTube, Facebook, Instagram, X (Twitter), xHamster, or XNXX, paste it in the box above, tap <strong>Resolve Link</strong>, pick your quality or MP3 audio, and tap <strong>Download</strong>.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">02</span><span>Can I convert a video to MP3 audio?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Yes. After resolving a video link, open the <strong>Audio &amp; MP3</strong> column to save native audio directly or convert to MP3 (128&ndash;360 kbps), M4A, Opus, or WAV.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">03</span><span>Does it work on Android, iPhone, and desktop?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Yes. Every page is mobile-first and works in Chrome, Safari, Edge, and Firefox with background downloads, pause and resume, and live speed tracking.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">04</span><span>Can I pause and resume large downloads?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Yes. The built-in Download Manager supports pause and resume on seekable files, keeps running when minimized, and hands very large files (&gt;500 MB) straight to your browser disk downloader.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">05</span><span>Which video formats and qualities are supported?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Save Original quality, 8K, 4K, 2K, 1080p HD, 720p, 480p, or 360p MP4, merged HLS&rarr;MP4 streams, plus MKV, WEBM, AVI, MOV, MP3, M4A, Opus, and WAV where available.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">06</span><span>Why did a link say private, blocked, or not found?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Only public links work without a login. Private, deleted, region-locked, or captcha-gated links may need an optional session cookie or the <a href="{{ route('extension.index') }}" style="color:#93c5fd;">Browser Extension</a>.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">07</span><span>Are my links or passwords saved?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">You never share your account password. Optional cookies sent for review are masked in Admin logs and views. Read our <a href="{{ route('pages.privacy') }}" style="color:#93c5fd;">Privacy Policy</a> and <a href="{{ route('pages.terms') }}" style="color:#93c5fd;">Terms</a> for full details.</p>
                    </details>
                    <details class="home-faq-item">
                        <summary><span class="home-faq-left"><span class="home-faq-num">08</span><span>Is there a free API or browser extension?</span></span><span class="home-faq-chev" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
                        <p class="home-faq-ans">Yes. Register a free account to open the <a href="{{ route('portal.index') }}" style="color:#93c5fd;">Developer Portal</a> and create API keys, or install the <a href="{{ route('extension.index') }}" style="color:#93c5fd;">HOA Browser Extension</a> for one-click downloads.</p>
                    </details>
                </div>

                {{-- Supported Formats & Example Link Patterns (SEO Reference) --}}
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; padding-top:6px; border-top:1px solid var(--border);">
                    <div style="font-size:0.79rem; color:var(--muted); line-height:1.5;">
                        <strong style="color:#e2e8f0; display:block; margin-bottom:2px;">Video Qualities</strong>
                        Original, 8K, 4K, 2K, 1080p HD, 720p, 480p, 360p MP4 &amp; HLS&rarr;MP4 streams.
                    </div>
                    <div style="font-size:0.79rem; color:var(--muted); line-height:1.5;">
                        <strong style="color:#e2e8f0; display:block; margin-bottom:2px;">Audio &amp; Containers</strong>
                        MP3 (128&ndash;360 kbps), M4A, Opus, WAV, MKV, AVI, WEBM, and MOV.
                    </div>
                    <div style="font-size:0.79rem; color:var(--muted); line-height:1.5;">
                        <strong style="color:#e2e8f0; display:block; margin-bottom:2px;">Safe Example Links</strong>
                        <code>terabox.com/s/1...</code>, <code>youtu.be/...</code>, <code>fb.watch/...</code>, <code>instagram.com/reel/...</code>, <code>x.com/user/status/...</code>.
                    </div>
                </div>
            </section>

            {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
        </div>
    </div>
</div>

