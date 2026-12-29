{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- SECTION: INSTAGRAM REELS & POSTS API --}}
            <section class="section-panel" data-section-panel="instagram" data-title="Instagram Reels, Posts &amp; IGTV API">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Instagram API</div>
                        <div class="stat-val">{{ !empty($instagramSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="stat-sub"><code>/api/instagram/*</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Allowed Hosts</div>
                        <div class="stat-val">{{ count($instagramSettings['allowed_hosts'] ?? []) }}</div>
                        <div class="stat-sub">Auto-synced to relays</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Resolved / Played</div>
                        <div class="stat-val">{{ ($instagramStats['resolved'] ?? 0) }} / {{ ($instagramStats['played'] ?? 0) }}</div>
                        <div class="stat-sub">Tracked via MediaActivity</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Downloads</div>
                        <div class="stat-val">{{ $instagramStats['downloaded'] ?? 0 }}</div>
                        <div class="stat-sub">Cookie: <code>{{ !empty($instagramSettings['cookie']) ? 'Set' : 'None' }}</code></div>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:16px;">
                    <div class="card">
                        <h2>1. Instagram API Controls</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Extracts public Reels, Posts, IGTV &amp; Stories via <code>video_versions</code>, <code>video_url</code>, <code>/embed/captioned/</code> fallback, and optional self-hosted <code>yt-dlp</code>.
                        </div>
                        <form method="POST" action="{{ route('admin.instagram.settings') }}">
                            @csrf
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <label class="check"><input type="checkbox" name="enabled" value="1" {{ !empty($instagramSettings['enabled']) ? 'checked' : '' }}> <strong>Enable Instagram API</strong> (master toggle for <code>/api/instagram/*</code> and UI)</label>
                                <label class="check"><input type="checkbox" name="enable_reels" value="1" {{ !empty($instagramSettings['enable_reels']) ? 'checked' : '' }}> Allow <strong>/reel/</strong> &amp; <strong>/reels/</strong> links</label>
                                <label class="check"><input type="checkbox" name="enable_embed_fallback" value="1" {{ !empty($instagramSettings['enable_embed_fallback']) ? 'checked' : '' }}> Enable <code>/embed/captioned/</code> fallback (bypasses many soft login walls)</label>
                                <label class="check"><input type="checkbox" name="enable_hls" value="1" {{ !empty($instagramSettings['enable_hls']) ? 'checked' : '' }}> Include adaptive HLS (<code>.m3u8</code>) streams when exposed</label>
                                <label class="check"><input type="checkbox" name="prefer_hd" value="1" {{ !empty($instagramSettings['prefer_hd']) ? 'checked' : '' }}> Sort highest resolution (1080p / 720p) first</label>
                                <label class="check"><input type="checkbox" name="require_api_key" value="1" {{ !empty($instagramSettings['require_api_key']) ? 'checked' : '' }}> Require <code>hoa_live_...</code> API key for external API callers</label>
                            </div>

                            <label for="igRateLimit">Rate Limit (requests per minute per IP / API key)</label>
                            <input type="number" id="igRateLimit" name="rate_limit_per_minute" min="1" max="10000" value="{{ (int) ($instagramSettings['rate_limit_per_minute'] ?? 60) }}">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Recommended: <code>30&ndash;120</code>. Example: <code>60</code> allows 60 resolves/min.</div>

                            <label for="igCookie">Optional Secondary Instagram Cookie (<code>IG_COOKIE</code>)</label>
                            <input type="password" id="igCookie" name="cookie" placeholder="{{ !empty($instagramSettings['cookie']) ? 'Cookie saved (leave blank to keep)' : 'sessionid=EXAMPLE_SESSION_ID; ds_user_id=123456' }}" autocomplete="off">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 6px;">Fixes Instagram login walls on Reels/Stories. Use a <strong>throwaway</strong> account cookie only; leaving blank keeps the saved value.</div>
                            @if (!empty($instagramSettings['cookie']))
                                <label class="check" style="margin-bottom:10px;"><input type="checkbox" name="clear_cookie" value="1"> Clear saved Instagram cookie</label>
                            @endif

                            <label for="igUa">Custom User-Agent Override (optional)</label>
                            <input type="text" id="igUa" name="user_agent" value="{{ $instagramSettings['user_agent'] ?? '' }}" placeholder="Leave blank for default browser UA">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Example: <code>Mozilla/5.0 (Windows NT 10.0; Win64; x64) ... Chrome/131.0.0.0</code>. Blank uses <code>TERABOX_USER_AGENT</code>.</div>

                            <label for="igHosts">Allowed Instagram Domains (comma or newline separated)</label>
                            <textarea id="igHosts" name="allowed_hosts" rows="3" style="font-family:monospace; font-size:12px;">{{ implode("\n", $instagramSettings['allowed_hosts'] ?? []) }}</textarea>
                            <div class="muted" style="font-size:11.5px; margin:4px 0 12px;">Example: <code>instagram.com</code>, <code>www.instagram.com</code>, <code>instagr.am</code>. Auto-syncs relay allowlists on save.</div>

                            <div class="row-actions">
                                <button type="submit" class="btn-ok">Save Instagram Settings</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.instagram.reset') }}" style="margin-top:8px;">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                        </form>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div class="card">
                            <h2>2. Live Instagram Tester</h2>
                            <form method="POST" action="{{ route('admin.instagram.test') }}">
                                @csrf
                                <label for="igTestUrl">Public Reel or Post URL</label>
                                <input type="url" id="igTestUrl" name="instagram_test_url" placeholder="https://www.instagram.com/reel/EXAMPLE_CODE/" required>
                                <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Tests the full extraction chain (HTML JSON &rarr; Embed fallback &rarr; optional yt-dlp).</div>
                                <button type="submit" class="btn-ok btn-sm">Test Instagram URL</button>
                            </form>
                        </div>

                        <div class="card">
                            <h2>3. Allowed Hosts ({{ count($instagramSettings['allowed_hosts'] ?? []) }})</h2>
                            <form method="POST" action="{{ route('admin.instagram.domains.add') }}" style="display:flex; gap:8px; margin-bottom:10px;">
                                @csrf
                                <input type="text" name="domain" placeholder="e.g. m.instagram.com" required>
                                <button type="submit" class="btn-ok btn-sm">Add</button>
                            </form>
                            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px;">
                                @foreach (($instagramSettings['allowed_hosts'] ?? []) as $host)
                                    <form method="POST" action="{{ route('admin.instagram.domains.delete') }}" style="display:inline-flex; align-items:center; gap:4px; background:rgba(15,23,42,0.7); border:1px solid rgba(148,163,184,0.22); border-radius:999px; padding:3px 9px; font-size:12px;">
                                        @csrf
                                        <input type="hidden" name="domain" value="{{ $host }}">
                                        <code>{{ $host }}</code>
                                        <button type="submit" style="background:none; border:none; color:#f87171; cursor:pointer; padding:0 2px;" title="Remove">&times;</button>
                                    </form>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('admin.instagram.domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Default Hosts</button>
                            </form>
                        </div>
                    </div>
                </div>

                @if (!empty($submittedCookiesByPlatform['instagram']))
                    <div class="card" style="margin-top:16px;">
                        <h2>4. User-Submitted Instagram Cookies</h2>
                        <div class="muted" style="margin-bottom:8px;">Masked cookies awaiting review. Click Verify, then Approve to store into <code>IG_COOKIE</code>.</div>
                        <table>
                            <thead><tr><th>From</th><th>Masked Cookie</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                @foreach ($submittedCookiesByPlatform['instagram'] as $sc)
                                    <tr>
                                        <td>{{ $sc['user_label'] }}</td>
                                        <td><code>{{ $sc['masked'] }}</code></td>
                                        <td><span class="pill {{ $sc['status'] === 'approved' ? 'ok' : ($sc['status'] === 'rejected' ? 'bad' : 'warn') }}">{{ ucfirst($sc['status']) }}</span></td>
                                        <td class="row-actions">
                                            <form method="POST" action="{{ route('admin.submitted_cookies.verify', $sc['id']) }}">@csrf<button class="btn-sec btn-sm">Verify</button></form>
                                            <form method="POST" action="{{ route('admin.submitted_cookies.approve', $sc['id']) }}">@csrf<button class="btn-ok btn-sm">Approve</button></form>
                                            <form method="POST" action="{{ route('admin.submitted_cookies.delete', $sc['id']) }}">@csrf @method('DELETE')<button class="btn-bad btn-sm">Delete</button></form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <details class="card" style="margin-top:16px;">
                    <summary style="cursor:pointer; font-weight:700;">Advanced Reference &amp; cURL Examples (Instagram API)</summary>
                    <div class="muted" style="margin-top:10px; line-height:1.65;">
                        <p><strong>Resolve endpoint:</strong> <code>POST {{ url('/api/instagram/resolve') }}</code></p>
                        <pre style="background:#070d1c; padding:10px; border-radius:8px; overflow:auto; font-size:12px;">curl -X POST "{{ url('/api/instagram/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_EXAMPLE_KEY" \
  -d '{"url":"https://www.instagram.com/reel/EXAMPLE_CODE/"}'</pre>
                        <table>
                            <thead><tr><th>Issue</th><th>Cause</th><th>Fix</th></tr></thead>
                            <tbody>
                                <tr><td>0 streams / login wall</td><td>Instagram gated datacenter IP</td><td>Add secondary <code>sessionid=...</code> cookie or enable Proxy Pool / <code>yt-dlp</code></td></tr>
                                <tr><td>HTTP 429</td><td>Burst rate limit from server IP</td><td>Route <code>instagram</code> through Proxy Pool Tier 1/2</td></tr>
                                <tr><td><code>unsupported_host</code></td><td>New mirror/shortener domain</td><td>Add host in Allowed Hosts above (syncs relays automatically)</td></tr>
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
