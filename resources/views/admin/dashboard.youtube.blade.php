{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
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

                {{-- Complete Beginner Guide: Optional YouTube Cookie & Custom User-Agent --}}
                <div class="card" style="margin-top:16px;">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: YouTube Cookie &amp; Custom User-Agent</h2>
                            <div class="sub">How to fix <code>LOGIN_REQUIRED: Sign in to confirm you&rsquo;re not a bot</code>, when to use a custom User-Agent, and what a cookie can (and cannot) fix.</div>
                        </div>
                        <span class="pill {{ !empty($youtubeSettings['cookie']) ? 'ok' : 'warn' }}">
                            Cookie: {{ !empty($youtubeSettings['cookie']) ? 'Saved (masked)' : 'Not set' }}
                        </span>
                    </div>

                    <details class="collapse-box" open>
                        <summary>1. How to Get a YouTube Cookie (Step-by-Step, Beginner Friendly)</summary>
                        <div class="sub" style="line-height:1.7;">
                            <strong>Important safety rule first:</strong> Create a <strong>free secondary / throwaway Google account</strong>. Never paste cookies from your main personal Google / Gmail account.
                            <br><br>
                            <strong>Step 1:</strong> Open an <strong>Incognito / Private browser window</strong> (Chrome, Edge, or Brave) and sign in to <code>https://www.youtube.com</code> with your secondary account.<br>
                            <strong>Step 2:</strong> Press <strong><code>F12</code></strong> (or right-click anywhere &rarr; <strong>Inspect</strong>) to open DevTools.<br>
                            <strong>Step 3:</strong> Click the <strong>Network</strong> tab &rarr; filter by <strong>Fetch/XHR</strong> &rarr; reload the YouTube page (<code>F5</code>).<br>
                            <strong>Step 4:</strong> Click any request to <code>www.youtube.com</code> (for example <code>player?</code> or <code>browse?</code> or the first document request).<br>
                            <strong>Step 5:</strong> In the right panel under <strong>Headers &rarr; Request Headers</strong>, find the line starting with <strong><code>cookie:</code></strong>.<br>
                            <strong>Step 6:</strong> Right-click the value after <code>cookie:</code> &rarr; <strong>Copy value</strong> (do NOT copy the word <code>cookie:</code> itself).<br>
                            <strong>Step 7:</strong> Paste it into <strong>Optional YouTube Cookie</strong> above and click <strong>Save YouTube Settings</strong>.
                            <br><br>
                            <strong>Example format (fake placeholder values):</strong>
                            <pre style="margin:6px 0 8px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>CONSENT=YES+cb.20210328-17-p0.en+FX+917; SID=EXAMPLE_SID; HSID=EXAMPLE_HSID; SSID=EXAMPLE_SSID; APISID=EXAMPLE_APISID; SAPISID=EXAMPLE_SAPISID; __Secure-1PSID=EXAMPLE_1PSID; __Secure-3PSID=EXAMPLE_3PSID</code></pre>
                            <em>Tip:</em> Close the Incognito window <strong>without clicking Sign Out</strong>. If you click Sign Out, Google immediately invalidates the cookie! (You can also export cookies using a trusted browser extension in <em>Header String</em> format.)
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>2. Custom User-Agent (Optional) &mdash; When to Change It</summary>
                        <div class="sub" style="line-height:1.7;">
                            <strong>Most users should leave this blank.</strong> When blank, the server automatically sends the matching native InnerTube User-Agent (e.g. iOS / Android VR) for API resolves and the global browser User-Agent for HTML watch pages.
                            <br><br>
                            <strong>Only set a Custom User-Agent if:</strong><br>
                            &bull; You want your HTML/embed requests to match the exact desktop browser where you exported your YouTube cookie.<br>
                            &bull; To copy yours: open <code>chrome://version</code> (or Console &rarr; type <code>navigator.userAgent</code>) and paste the single line below.
                            <br><br>
                            <strong>Example Desktop Chrome User-Agent:</strong>
                            <pre style="margin:6px 0 8px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36</code></pre>
                            <em>Note:</em> InnerTube <code>IOS</code> / <code>ANDROID_VR</code> calls still override with their native client User-Agent automatically so YouTube keeps returning unencrypted playable streams.
                        </div>
                    </details>

                    <details class="collapse-box" open>
                        <summary>3. Honest Answer: Will a YouTube Cookie Fix <em>All</em> Issues?</summary>
                        <div class="sub" style="line-height:1.7;">
                            <div class="table-wrap" style="margin-top:6px;">
                                <table>
                                    <thead>
                                    <tr>
                                        <th>Issue / Error</th>
                                        <th>Fixed by Cookie?</th>
                                        <th>What Actually Fixes It</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><code>LOGIN_REQUIRED: Sign in to confirm you&rsquo;re not a bot</code></td>
                                        <td><span class="pill ok">Usually YES</span></td>
                                        <td>Secondary YouTube cookie clears most bot-score gates immediately.</td>
                                    </tr>
                                    <tr>
                                        <td>Age-restricted public videos</td>
                                        <td><span class="pill ok">Usually YES</span></td>
                                        <td>Requires a signed-in 18+ Google account cookie.</td>
                                    </tr>
                                    <tr>
                                        <td><code>The uploader has not made this video available in your country</code></td>
                                        <td><span class="pill off">NO</span></td>
                                        <td>Geo-block is based on <strong>IP country</strong>. Add a relay/proxy in an allowed region (e.g. <code>IN</code>, <code>SG</code>, <code>US</code>) in <strong>Proxy &amp; Relay Pool</strong>.</td>
                                    </tr>
                                    <tr>
                                        <td><code>HTTP 403</code> on download (<code>googlevideo.com</code>)</td>
                                        <td><span class="pill off">NO</span></td>
                                        <td>IP mismatch between resolve &amp; download (already matched automatically by our extractor; re-resolve for a fresh token).</td>
                                    </tr>
                                    <tr>
                                        <td>Members-only / private / deleted / DRM videos</td>
                                        <td><span class="pill off">NO</span></td>
                                        <td>Not publicly accessible without ownership/membership or DRM decryption.</td>
                                    </tr>
                                    <tr>
                                        <td>Cookie stops working after days/weeks</td>
                                        <td><span class="pill warn">Needs Refresh</span></td>
                                        <td>Google rotates <code>__Secure-1PSID</code> periodically or after heavy traffic. Re-copy from a fresh session &amp; update here.</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div style="margin-top:10px;">
                                <strong>Best production combination:</strong> Secondary YouTube cookie (here) + 2&ndash;3 multi-region relays in <strong>Proxy &amp; Relay Pool</strong> (<code>/admin#proxies</code>) with a small Tier 2 residential proxy backup.
                            </div>
                        </div>
                    </details>
                </div>
                {!! view()->file(resource_path('views/admin/dashboard.submitted-cookies-card.blade.php'), array_merge($__data, ['queuePlatform' => 'youtube']))->render() !!}
            </section>
