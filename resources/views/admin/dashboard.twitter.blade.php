{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- SECTION: X / TWITTER VIDEO & GIF API --}}
            <section class="section-panel" data-section-panel="twitter" data-title="X / Twitter Video &amp; GIF API">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">X / Twitter API</div>
                        <div class="stat-val">{{ !empty($twitterSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="stat-sub"><code>/api/twitter/*</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Allowed Hosts</div>
                        <div class="stat-val">{{ count($twitterSettings['allowed_hosts'] ?? []) }}</div>
                        <div class="stat-sub">Auto-synced to relays</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Resolved / Played</div>
                        <div class="stat-val">{{ ($twitterStats['resolved'] ?? 0) }} / {{ ($twitterStats['played'] ?? 0) }}</div>
                        <div class="stat-sub">Tracked via MediaActivity</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Downloads</div>
                        <div class="stat-val">{{ $twitterStats['downloaded'] ?? 0 }}</div>
                        <div class="stat-sub">Cookie: <code>{{ !empty($twitterSettings['cookie']) ? 'Set' : 'None' }}</code></div>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:16px;">
                    <div class="card">
                        <h2>1. X / Twitter API Controls</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Uses X's public syndication JSON (<code>cdn.syndication.twimg.com</code>) first for fast multi-bitrate MP4 links with zero login, then falls back to status HTML and optional self-hosted <code>yt-dlp</code>.
                        </div>
                        <form method="POST" action="{{ route('admin.twitter.settings') }}">
                            @csrf
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <label class="check"><input type="checkbox" name="enabled" value="1" {{ !empty($twitterSettings['enabled']) ? 'checked' : '' }}> <strong>Enable X / Twitter API</strong> (master toggle for <code>/api/twitter/*</code> and UI)</label>
                                <label class="check"><input type="checkbox" name="enable_syndication" value="1" {{ !empty($twitterSettings['enable_syndication']) ? 'checked' : '' }}> Enable public syndication JSON (recommended &mdash; fastest direct MP4s)</label>
                                <label class="check"><input type="checkbox" name="enable_hls" value="1" {{ !empty($twitterSettings['enable_hls']) ? 'checked' : '' }}> Include adaptive HLS (<code>.m3u8</code>) variant alongside MP4 qualities</label>
                                <label class="check"><input type="checkbox" name="prefer_hd" value="1" {{ !empty($twitterSettings['prefer_hd']) ? 'checked' : '' }}> Sort highest bitrate / resolution (1080p / 720p) first</label>
                                <label class="check"><input type="checkbox" name="require_api_key" value="1" {{ !empty($twitterSettings['require_api_key']) ? 'checked' : '' }}> Require <code>hoa_live_...</code> API key for external API callers</label>
                            </div>

                            <label for="twRateLimit">Rate Limit (requests per minute per IP / API key)</label>
                            <input type="number" id="twRateLimit" name="rate_limit_per_minute" min="1" max="10000" value="{{ (int) ($twitterSettings['rate_limit_per_minute'] ?? 60) }}">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Recommended: <code>30&ndash;120</code>. Example: <code>60</code> allows 60 resolves/min.</div>

                            <label for="twCookie">Optional Secondary X Cookie (<code>X_COOKIE</code>)</label>
                            <input type="password" id="twCookie" name="cookie" placeholder="{{ !empty($twitterSettings['cookie']) ? 'Cookie saved (leave blank to keep)' : 'auth_token=EXAMPLE_AUTH_TOKEN; ct0=EXAMPLE_CT0' }}" autocomplete="off">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 6px;">Helps age-gated posts only. Never attached to third-party syndication CDN requests. Leave blank to keep saved value.</div>
                            @if (!empty($twitterSettings['cookie']))
                                <label class="check" style="margin-bottom:10px;"><input type="checkbox" name="clear_cookie" value="1"> Clear saved X / Twitter cookie</label>
                            @endif

                            <label for="twUa">Custom User-Agent Override (optional)</label>
                            <input type="text" id="twUa" name="user_agent" value="{{ $twitterSettings['user_agent'] ?? '' }}" placeholder="Leave blank for default browser UA">
                            <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Blank uses <code>TERABOX_USER_AGENT</code>.</div>

                            <label for="twHosts">Allowed X / Twitter Domains (comma or newline separated)</label>
                            <textarea id="twHosts" name="allowed_hosts" rows="3" style="font-family:monospace; font-size:12px;">{{ implode("\n", $twitterSettings['allowed_hosts'] ?? []) }}</textarea>
                            <div class="muted" style="font-size:11.5px; margin:4px 0 12px;">Example: <code>x.com</code>, <code>twitter.com</code>, <code>fxtwitter.com</code>, <code>vxtwitter.com</code>. Auto-syncs relay allowlists on save.</div>

                            <div class="row-actions">
                                <button type="submit" class="btn-ok">Save X / Twitter Settings</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.twitter.reset') }}" style="margin-top:8px;">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                        </form>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div class="card">
                            <h2>2. Live X / Twitter Tester</h2>
                            <form method="POST" action="{{ route('admin.twitter.test') }}">
                                @csrf
                                <label for="twTestUrl">Public X / Twitter Status URL</label>
                                <input type="url" id="twTestUrl" name="twitter_test_url" placeholder="https://x.com/EXAMPLE_USER/status/1234567890123456789" required>
                                <div class="muted" style="font-size:11.5px; margin:4px 0 10px;">Tests syndication JSON &rarr; HTML meta fallback &rarr; optional yt-dlp.</div>
                                <button type="submit" class="btn-ok btn-sm">Test X / Twitter URL</button>
                            </form>
                        </div>

                        <div class="card">
                            <h2>3. Allowed Hosts ({{ count($twitterSettings['allowed_hosts'] ?? []) }})</h2>
                            <form method="POST" action="{{ route('admin.twitter.domains.add') }}" style="display:flex; gap:8px; margin-bottom:10px;">
                                @csrf
                                <input type="text" name="domain" placeholder="e.g. vxtwitter.com" required>
                                <button type="submit" class="btn-ok btn-sm">Add</button>
                            </form>
                            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px;">
                                @foreach (($twitterSettings['allowed_hosts'] ?? []) as $host)
                                    <form method="POST" action="{{ route('admin.twitter.domains.delete') }}" style="display:inline-flex; align-items:center; gap:4px; background:rgba(15,23,42,0.7); border:1px solid rgba(148,163,184,0.22); border-radius:999px; padding:3px 9px; font-size:12px;">
                                        @csrf
                                        <input type="hidden" name="domain" value="{{ $host }}">
                                        <code>{{ $host }}</code>
                                        <button type="submit" style="background:none; border:none; color:#f87171; cursor:pointer; padding:0 2px;" title="Remove">&times;</button>
                                    </form>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('admin.twitter.domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Default Hosts</button>
                            </form>
                        </div>
                    </div>
                </div>

                @if (!empty($submittedCookiesByPlatform['twitter']))
                    <div class="card" style="margin-top:16px;">
                        <h2>4. User-Submitted X / Twitter Cookies</h2>
                        <div class="muted" style="margin-bottom:8px;">Masked cookies awaiting review. Click Verify, then Approve to store into <code>X_COOKIE</code>.</div>
                        <table>
                            <thead><tr><th>From</th><th>Masked Cookie</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                @foreach ($submittedCookiesByPlatform['twitter'] as $sc)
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
                    <summary style="cursor:pointer; font-weight:700;">Advanced Reference &amp; cURL Examples (X / Twitter API)</summary>
                    <div class="muted" style="margin-top:10px; line-height:1.65;">
                        <p><strong>Resolve endpoint:</strong> <code>POST {{ url('/api/twitter/resolve') }}</code> (also works via <code>/api/media/resolve</code>)</p>
                        <pre style="background:#070d1c; padding:10px; border-radius:8px; overflow:auto; font-size:12px;">curl -X POST "{{ url('/api/twitter/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_EXAMPLE_KEY" \
  -d '{"url":"https://x.com/EXAMPLE_USER/status/1234567890123456789"}'</pre>
                        <table>
                            <thead><tr><th>Issue</th><th>Cause</th><th>Fix</th></tr></thead>
                            <tbody>
                                <tr><td>0 streams found</td><td>Text/image-only, deleted, or protected post</td><td>Confirm the tweet contains a public video or GIF</td></tr>
                                <tr><td>HTTP 429</td><td>Syndication or X rate limit hit</td><td>Enable Proxy Pool rotation for <code>twitter</code></td></tr>
                                <tr><td>Age-restricted post</td><td>Requires logged-in session</td><td>Add optional throwaway <code>auth_token=...; ct0=...</code> cookie above</td></tr>
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
