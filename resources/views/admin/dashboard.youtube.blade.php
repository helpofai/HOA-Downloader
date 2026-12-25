            {{-- SECTION: YOUTUBE API --}}
            <section class="section-panel" data-section-panel="youtube" data-title="YouTube Video, Shorts &amp; Music API">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">API Status</div>
                        <div class="stat-val">{{ !empty($youtubeSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="stat-sub">Kill-switch for <code>/api/youtube/*</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Resolved</div>
                        <div class="stat-val">{{ $youtubeStats['resolved'] ?? 0 }}</div>
                        <div class="stat-sub">Watch, Shorts, Live &amp; Music</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Played</div>
                        <div class="stat-val">{{ $youtubeStats['played'] ?? 0 }}</div>
                        <div class="stat-sub">Streamed via HOA Pro Player</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Downloaded</div>
                        <div class="stat-val">{{ $youtubeStats['downloaded'] ?? 0 }}</div>
                        <div class="stat-sub">MP4, WebM, M4A, Opus &amp; MP3</div>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:16px;">
                    <div class="card">
                        <h2>YouTube Engine &amp; Security Settings</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Multi-strategy pipeline: Watch HTML &rarr; InnerTube ANDROID &rarr; iOS &rarr; TV Embedded &rarr; oEmbed metadata safety net.
                            Dedicated page: <a href="{{ route('youtube.index') }}" target="_blank" style="color:#93c5fd;">/youtube</a>.
                        </div>

                        <form method="POST" action="{{ route('admin.youtube.settings') }}">
                            @csrf
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <label class="check"><input type="checkbox" name="enabled" value="1" {{ !empty($youtubeSettings['enabled']) ? 'checked' : '' }}> <strong>Enable YouTube API</strong> (master switch)</label>
                                <label class="check"><input type="checkbox" name="enable_shorts" value="1" {{ !empty($youtubeSettings['enable_shorts']) ? 'checked' : '' }}> Enable YouTube Shorts (<code>/shorts/</code>)</label>
                                <label class="check"><input type="checkbox" name="enable_innertube_android" value="1" {{ !empty($youtubeSettings['enable_innertube_android']) ? 'checked' : '' }}> InnerTube ANDROID client fallback</label>
                                <label class="check"><input type="checkbox" name="enable_innertube_ios" value="1" {{ !empty($youtubeSettings['enable_innertube_ios']) ? 'checked' : '' }}> InnerTube iOS client fallback</label>
                                <label class="check"><input type="checkbox" name="enable_tv_embed_fallback" value="1" {{ !empty($youtubeSettings['enable_tv_embed_fallback']) ? 'checked' : '' }}> TV Embedded fallback (age-gated public clips)</label>
                                <label class="check"><input type="checkbox" name="prefer_hd" value="1" {{ !empty($youtubeSettings['prefer_hd']) ? 'checked' : '' }}> Prefer highest HD/4K/8K quality first</label>
                                <label class="check"><input type="checkbox" name="require_api_key" value="1" {{ !empty($youtubeSettings['require_api_key']) ? 'checked' : '' }}> Require <code>hoa_live_...</code> API key for external apps (built-in UI stays open)</label>
                            </div>

                            <label for="ytRateLimit">Rate Limit (requests / minute)</label>
                            <input type="number" id="ytRateLimit" name="rate_limit_per_minute" min="1" max="10000" value="{{ (int) ($youtubeSettings['rate_limit_per_minute'] ?? 60) }}" style="margin-bottom:12px;">

                            <label for="ytAllowedHosts">Allowed YouTube Domains (comma or newline separated)</label>
                            <textarea id="ytAllowedHosts" name="allowed_hosts" rows="3" style="margin-bottom:12px;">{{ implode("\n", (array) ($youtubeSettings['allowed_hosts'] ?? [])) }}</textarea>

                            <label for="ytUserAgent">Custom User-Agent (optional)</label>
                            <input type="text" id="ytUserAgent" name="user_agent" value="{{ $youtubeSettings['user_agent'] ?? '' }}" placeholder="Leave blank to use global default" style="margin-bottom:12px;">

                            <label for="ytCookie">Optional YouTube Cookie (<code>Cookie: ...</code> header — age/bot-check help)</label>
                            <textarea id="ytCookie" name="cookie" rows="2" placeholder="{{ !empty($youtubeSettings['cookie']) ? 'Cookie saved (leave blank to keep existing)' : 'Optional: SAPISID=...; __Secure-1PSID=...' }}" style="margin-bottom:8px;"></textarea>
                            @if (!empty($youtubeSettings['cookie']))
                                <label class="check" style="margin-bottom:12px;"><input type="checkbox" name="clear_cookie" value="1"> Clear saved YouTube cookie</label>
                            @endif

                            <div class="row-actions" style="margin-top:10px;">
                                <button type="submit" class="btn btn-ok">Save YouTube Settings</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.youtube.reset') }}" style="margin-top:10px;">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">Reset YouTube Defaults</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>Live YouTube URL Tester</h2>
                        <div class="muted" style="margin-bottom:12px;">Test any public Watch, Shorts, Live, Music, or <code>youtu.be</code> link directly on the server.</div>
                        <form method="POST" action="{{ route('admin.youtube.test') }}">
                            @csrf
                            <label for="ytTestUrl">YouTube URL or 11-char Video ID</label>
                            <input type="text" id="ytTestUrl" name="yt_test_url" placeholder="https://www.youtube.com/watch?v=dQw4w9WgXcQ" required style="margin-bottom:10px;">
                            <button type="submit" class="btn btn-primary">Run YouTube Test</button>
                        </form>

                        <div style="margin-top:18px; padding:12px; border-radius:10px; background:var(--surface-2); border:1px solid var(--border); font-size:0.82rem; line-height:1.6;">
                            <strong style="display:block; margin-bottom:6px; color:#93c5fd;">Dedicated REST Endpoints</strong>
                            <div><code>POST /api/youtube/resolve</code> &mdash; Extract video, Shorts &amp; audio qualities</div>
                            <div><code>GET /api/youtube/stream?token=...</code> &mdash; Range-seekable inline stream</div>
                            <div><code>GET /api/youtube/download?token=...</code> &mdash; Direct attachment download</div>
                            <hr style="border:none; border-top:1px solid var(--border); margin:10px 0;">
                            <strong style="display:block; margin-bottom:4px; color:#fcd34d;">Beginner Tips</strong>
                            <div class="muted">
                                1. Public videos &amp; Shorts usually resolve immediately with zero cookies.<br>
                                2. If your server IP hits YouTube bot/sign-in prompts on some videos, set an HTTP proxy in <strong>Proxy &amp; Runtime</strong> or enable an optional cookie above.<br>
                                3. External developer apps use <code>X-API-Key: hoa_live_...</code> when <strong>Require API key</strong> is enabled.
                            </div>
                        </div>
                    </div>
                </div>
            </section>
