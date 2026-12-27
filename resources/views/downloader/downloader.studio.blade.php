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

            {{-- ROW 5: 3-Column Platform Support & REST API Reference --}}
            <div class="bottom-row">
                <div class="card">
                    <h3 class="card-title-sm">Supported Platforms</h3>
                    <div class="muted">Self-hosted direct extraction without external API dependencies.</div>
                    <div class="plat-support-list">
                        <div class="plat-support-row"><span><strong>TeraBox</strong> (all mirrors + dm.terabox.app)</span><span class="pill ok">3-Strategy + HLS</span></div>
                        <div class="plat-support-row"><span><strong>YouTube</strong> (watch, shorts, live)</span><span class="pill ok">240p–8K + M4A</span></div>
                        <div class="plat-support-row"><span><strong>Facebook</strong> (watch, reels)</span><span class="pill ok">HD / SD MP4</span></div>
                        <div class="plat-support-row"><span><strong>xHamster</strong> (mirrors + embed)</span><span class="pill ok">MP4 + HLS</span></div>
                        <div class="plat-support-row"><span><strong>XNXX</strong> (multi-domain + mirrors)</span><span class="pill ok">MP4 + HLS</span></div>
                        <div class="plat-support-row"><span><strong>Instagram / TikTok / X</strong></span><span class="pill ok">Public MP4</span></div>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">REST API Endpoints</h3>
                    <div class="muted">Use your server from bots, mobile apps, or scripts.</div>
                    <pre>POST {{ url('/api/media/resolve') }}
{{ $apiKeyRequired ? "Header: X-API-Key: YOUR_API_KEY\n" : '' }}Body: {"url": "https://terabox.com/s/1xxxx", "platform": "auto"}

POST {{ url('/api/batch') }}
Body: {"links": ["https://terabox.com/s/1A", "..."]}</pre>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">Streaming, HLS &amp; OpenAPI</h3>
                    <div class="muted">Range-seekable proxy with automatic 403/410 self-healing.</div>
                    <pre># Stream inline or force download (&amp;download=1)
GET {{ url('/api/stream') }}?url=...&amp;fs_id=...

# HLS playlist &amp; live OpenAPI 3.1 spec
GET {{ url('/api/hls') }}?url=...&amp;quality=720
GET {{ url('/api/openapi.json') }}</pre>
                </div>
            </div>

            {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
        </div>
    </div>
</div>

