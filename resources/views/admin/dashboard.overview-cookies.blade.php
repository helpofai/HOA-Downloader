{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- SECTION: OVERVIEW --}}
            <section class="section-panel active" data-section-panel="overview" data-title="System Overview & Quick Controls">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Cookie Pool</div>
                        <div class="stat-val">{{ $cookieSummary['healthy'] }} / {{ $cookieSummary['total'] }} healthy</div>
                        <div class="stat-sub">Strategy: {{ $general['rotation_strategy'] }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Pending Approvals</div>
                        <div class="stat-val">{{ $pendingUsersCount }} users &bull; {{ $pendingAppsCount }} apps</div>
                        <div class="stat-sub">{{ $users->count() }} total users &bull; {{ $apps->count() }} apps</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">API-Key Protection</div>
                        <div class="stat-val">{{ $general['require_api_key'] ? 'Required' : 'Open' }}</div>
                        <div class="stat-sub">{{ count(array_filter($apiKeys, fn($k) => $k['enabled'])) }} master keys active</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Randomization</div>
                        <div class="stat-val">UA: {{ $general['randomize_user_agent'] ? 'Random' : 'Fixed' }}</div>
                        <div class="stat-sub">Rate limit: {{ $general['rate_limit_per_minute'] }}/min</div>
                    </div>
                </div>

                @php
                    $__ovPlatforms = [
                        (bool) config('terabox.platforms_enabled.terabox', true),
                        ! empty($youtubeSettings['enabled']),
                        ! empty($facebookSettings['enabled']),
                        ! empty($instagramSettings['enabled']),
                        ! empty($twitterSettings['enabled']),
                        ! empty($xhamsterSettings['enabled']),
                        ! empty($xnxxSettings['enabled']),
                    ];
                    $__ovPlatOn = count(array_filter($__ovPlatforms));
                    $__ovFf = app(\App\Services\FfmpegService::class)->status();
                @endphp
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Platforms Active</div>
                        <div class="stat-val">{{ $__ovPlatOn }} / {{ count($__ovPlatforms) }}</div>
                        <div class="stat-sub">TB, YT, FB, IG, X, XH, XNXX</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Proxy &amp; Relay Pool</div>
                        <div class="stat-val">{{ ! empty($proxySettings['enabled']) ? 'Active' : 'Off' }} &bull; {{ $proxySummary['healthy'] ?? 0 }}/{{ $proxySummary['total'] ?? 0 }}</div>
                        <div class="stat-sub">Strategy: {{ $proxySettings['strategy'] ?? 'fastest' }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">FFmpeg Engine</div>
                        <div class="stat-val">{{ strtoupper((string) ($__ovFf['mode'] ?? 'unavailable')) }}</div>
                        <div class="stat-sub">Server: {{ ! empty($__ovFf['server_ready']) ? 'Ready' : 'No' }} &bull; WASM: {{ ! empty($__ovFf['browser_wasm_ready']) ? 'Ready' : 'No' }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">yt-dlp Engine</div>
                        <div class="stat-val">{{ ! empty($ytdlpStatus['ready']) ? 'Ready' : (! empty($ytdlpStatus['enabled']) ? 'Missing Bin' : 'Disabled') }}</div>
                        <div class="stat-sub">Fallback extractor engine</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Quick Actions</h2>
                            <div class="sub">Jump directly to any control section or run common maintenance tasks.</div>
                        </div>
                    </div>
                    <div class="row-actions">
                        <button type="button" class="btn-sm" data-jump="cookies">Manage Cookies</button>
                        <button type="button" class="btn-sm" data-jump="proxies">Proxy Pool</button>
                        <button type="button" class="btn-sm btn-sec" data-jump="ytdlp">yt-dlp Engine</button>
                        <button type="button" class="btn-sm btn-sec" data-jump="branding">Branding &amp; SEO</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="users">Review Users ({{ $pendingUsersCount }})</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="apps">Review Apps ({{ $pendingAppsCount }})</button>
                        <button type="button" class="btn-sm btn-sec" data-jump="runtime">Settings &amp; Policies</button>
                        <button type="button" class="btn-sm btn-warn" data-jump="diagnostics">Diagnostics Logs ({{ count($diagnosticsLog['entries']) }})</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="updater">System Updater (v{{ $updater['version']['version'] ?? '2.1.0' }})</button>
                        <form method="POST" action="{{ route('admin.cookies.randomize') }}">
                            @csrf
                            <button type="submit" class="btn-warn btn-sm">Randomize Cookie Order</button>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Clear Cache</button>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.sync_env') }}">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Sync to .env</button>
                        </form>
                    </div>
                </div>
                {!! view()->file(resource_path('views/admin/dashboard.platforms-toggle.blade.php'), $__data)->render() !!}
            </section>

            {{-- SECTION: COOKIE POOL --}}
            <section class="section-panel" data-section-panel="cookies" data-title="TeraBox Cookie Pool & Rotation">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>TeraBox <code>ndus</code> Cookie Pool</h2>
                            <div class="sub">Manage multiple TeraBox accounts. Unhealthy cookies automatically cool down and rotate.</div>
                        </div>
                        <div class="row-actions">
                            <form method="POST" action="{{ route('admin.cookies.randomize') }}">
                                @csrf
                                <button type="submit" class="btn-warn btn-sm">Randomize Order</button>
                            </form>
                            <form method="POST" action="{{ route('admin.cookies.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Cooldowns &amp; Hits</button>
                            </form>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Add Single or Bulk Cookies (<code>||</code> or newline-separated)</summary>
                        <form method="POST" action="{{ route('admin.cookies.add') }}">
                            @csrf
                            <div class="grid-2">
                                <div>
                                    <label for="cookieLabel">Label (optional)</label>
                                    <input type="text" id="cookieLabel" name="label" placeholder="e.g. Account 1">
                                </div>
                                <div>
                                    <label for="cookieValue">Cookie String or Raw <code>ndus</code> Token</label>
                                    <textarea id="cookieValue" name="cookie" required placeholder="ndus=YOUR_TOKEN; lang=en"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn-ok" style="margin-top:10px;">Add Cookie(s)</button>
                        </form>
                    </details>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Label</th>
                                <th>Cookie (Masked)</th>
                                <th>Status</th>
                                <th>Hits</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($cookies as $c)
                                <tr>
                                    <td>{{ $c['label'] }}</td>
                                    <td><code>{{ $c['masked'] }}</code></td>
                                    <td>
                                        @if (!$c['enabled'])
                                            <span class="pill off">Disabled</span>
                                        @elseif ($c['in_cooldown'])
                                            <span class="pill warn" title="{{ $c['reason'] ?? '' }}">Cooldown</span>
                                        @else
                                            <span class="pill ok">Healthy</span>
                                        @endif
                                    </td>
                                    <td>{{ $c['hits'] }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <form method="POST" action="{{ route('admin.cookies.toggle', $c['id']) }}">
                                                @csrf
                                                <button type="submit" class="btn-sec btn-sm">{{ $c['enabled'] ? 'Disable' : 'Enable' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cookies.delete', $c['id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="sub">No cookies added yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- User-Submitted TeraBox Cookies Review Queue --}}
                {!! view()->file(resource_path('views/admin/dashboard.submitted-cookies-card.blade.php'), array_merge($__data, ['queuePlatform' => 'terabox']))->render() !!}

                {{-- Live Cookie Configuration & Complete Documentation --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Cookie Configuration Data &amp; Documentation</h2>
                            <div class="sub">Live runtime values from <code>config('terabox.*')</code>, database settings, and complete setup reference for <code>#cookies</code>.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sec btn-sm" data-jump="runtime">Edit Cookie Policies</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="tester">Sync to .env</button>
                        </div>
                    </div>

                    @php
                        $activeCookieList = config('terabox.cookies', []);
                        $activeCookieCount = is_array($activeCookieList) ? count($activeCookieList) : 0;
                        $cooldownCount = max(0, (int) ($cookieSummary['total'] ?? 0) - (int) ($cookieSummary['healthy'] ?? 0));
                    @endphp

                    <div class="stats" style="margin-bottom:14px;">
                        <div class="stat-card">
                            <div class="stat-label">Active / Healthy Pool</div>
                            <div class="stat-val">{{ $cookieSummary['healthy'] }} / {{ $cookieSummary['total'] }}</div>
                            <div class="sub" style="margin-top:4px;">{{ $cooldownCount }} in cooldown &bull; {{ $activeCookieCount }} enabled in runtime config</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Rotation Strategy</div>
                            <div class="stat-val"><code>{{ $general['rotation_strategy'] }}</code></div>
                            <div class="sub" style="margin-top:4px;"><code>round_robin</code>, <code>random</code>, or <code>least_used</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Cooldown Window</div>
                            <div class="stat-val">{{ $general['cookie_cooldown_seconds'] }}s</div>
                            <div class="sub" style="margin-top:4px;">Auto-skip duration on rate-limit / verify failure</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Custom Override &amp; UA</div>
                            <div class="stat-val">{{ $general['allow_custom_cookie'] ? 'Custom On' : 'Pool Only' }}</div>
                            <div class="sub" style="margin-top:4px;">UA Randomize: {{ $general['randomize_user_agent'] ? 'Enabled' : 'Disabled' }}</div>
                        </div>
                    </div>

                    <div class="table-wrap" style="margin-bottom:14px;">
                        <table>
                            <thead>
                            <tr>
                                <th>Config Key (<code>config('terabox.*')</code>)</th>
                                <th><code>.env</code> Variable</th>
                                <th>Default</th>
                                <th>Live Runtime Value</th>
                                <th>Description &amp; Accepted Formats</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>terabox.cookies</code></td>
                                <td><code>TERABOX_COOKIES</code><br><span class="sub">Fallback: <code>TERABOX_COOKIE</code>, <code>TERABOX_NDUS</code></span></td>
                                <td><code>[]</code></td>
                                <td>
                                    <span class="pill {{ $activeCookieCount > 0 ? 'ok' : 'warn' }}">
                                        {{ $activeCookieCount }} active {{ $activeCookieCount === 1 ? 'cookie' : 'cookies' }}
                                    </span>
                                    @if (count($cookies) > 0)
                                        <div class="sub" style="margin-top:4px;">
                                            @foreach (array_slice($cookies, 0, 3) as $idx => $entry)
                                                <code>{{ $entry['masked'] }}</code>@if ($idx < min(2, count($cookies) - 1)), @endif
                                            @endforeach
                                            @if (count($cookies) > 3)
                                                +{{ count($cookies) - 3 }} more
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="sub">Accepts <code>||</code>-separated strings (<code>ndus=A; lang=en||ndus=B; lang=en</code>), a JSON array (<code>["ndus=A","ndus=B"]</code>), comma-separated tokens (when no <code>expires=</code>), or raw <code>ndus</code> tokens (auto-normalized to <code>lang=en; ndus=...</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.rotation_strategy</code></td>
                                <td><code>TERABOX_COOKIE_ROTATION_STRATEGY</code></td>
                                <td><code>round_robin</code></td>
                                <td><code>{{ (string) config('terabox.rotation_strategy', 'round_robin') }}</code></td>
                                <td class="sub"><strong>round_robin</strong> cycles evenly through healthy cookies via cache index; <strong>random</strong> shuffles healthy cookies per request; <strong>least_used</strong> sorts by lowest recorded hit counter first.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cookie_cooldown_seconds</code></td>
                                <td><code>TERABOX_COOKIE_COOLDOWN_SECONDS</code></td>
                                <td><code>300</code></td>
                                <td><code>{{ (int) config('terabox.cookie_cooldown_seconds', 300) }}</code>s</td>
                                <td class="sub">How long a cookie stays in cache cooldown after failing (CAPTCHA/verify <code>400210</code>/<code>400310</code>, invalid auth <code>-6</code>, or upstream rate-limit). Cooling cookies are only tried after all healthy cookies are exhausted.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.allow_custom_cookie</code></td>
                                <td><code>TERABOX_ALLOW_CUSTOM_COOKIE</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ config('terabox.allow_custom_cookie', true) ? 'true' : 'false' }}</code></td>
                                <td class="sub">When <code>true</code>, callers can supply a one-off cookie via query/JSON <code>cookie</code> / <code>ndus</code> or HTTP header <code>X-TeraBox-Cookie</code>. When <code>false</code>, only admin-managed pool cookies are used.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.randomize_user_agent</code></td>
                                <td><code>TERABOX_RANDOMIZE_USER_AGENT</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.randomize_user_agent', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Rotates browser <code>User-Agent</code> strings from <code>config('terabox.user_agents')</code> ({{ count((array) config('terabox.user_agents', [])) }} presets) per request to reduce fingerprint correlation on shared cookies.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.api_base_url</code> &amp; <code>mirror_origins</code></td>
                                <td><code>TERABOX_API_BASE_URL</code></td>
                                <td><code>https://www.terabox.com</code></td>
                                <td><code>{{ (string) config('terabox.api_base_url') }}</code> <span class="sub">({{ count((array) config('terabox.mirror_origins', [])) }} mirrors)</span></td>
                                <td class="sub">Cookies are sent cleanly across TeraBox mirrors (e.g. <code>1024terabox.com</code>, <code>dm.1024terabox.com</code>, <code>dm.terabox.app</code>) during Strategy 1–3 resolution &amp; transfer/download fallback.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Beginner Step-by-Step Guide: How to Get TeraBox Cookies (<code>ndus</code> &amp; <code>ndut_fmt</code>)</summary>
                        <div style="display:flex;flex-direction:column;gap:14px;padding-top:6px;">
                            <div style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);border-radius:10px;padding:10px 12px;font-size:0.83rem;line-height:1.55;">
                                <strong>Important Safety Tip:</strong> Always use a <strong>spare/secondary TeraBox account</strong> (not your personal files account). Never share your <code>ndus</code> token publicly, in screenshots, or on GitHub. <strong>Do NOT click "Log Out"</strong> in your browser after copying the cookie — logging out immediately cancels the token!
                            </div>

                            {{-- Method 1: Chrome / Edge / Brave --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#93c5fd;">Method 1: Chrome, Edge, or Brave (Recommended for Beginners)</h3>
                                <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                    <li>Open <a href="https://www.1024terabox.com" target="_blank" rel="noopener">1024terabox.com</a> or <a href="https://dm.terabox.app" target="_blank" rel="noopener">dm.terabox.app</a> and <strong>sign in</strong> to your TeraBox account. <em>(Note: it may auto-redirect to <code>dm.1024terabox.com</code> — that's normal!)</em></li>
                                    <li>Open Developer Tools: press <code>F12</code> (or <code>Ctrl + Shift + I</code> on Windows, <code>Cmd + Option + I</code> on Mac). You can also right-click anywhere on the page &rarr; <strong>Inspect</strong>.</li>
                                    <li>Click the <strong>Application</strong> tab at the top (if hidden, click <code>&gt;&gt;</code>).</li>
                                    <li>In the left sidebar, expand <strong>Storage &rarr; Cookies</strong> and click the TeraBox domain (for example <code>https://dm.1024terabox.com</code>).</li>
                                    <li>Find the row named <strong><code>ndus</code></strong> in the table. Click it, copy the full <strong>Value</strong> from the bottom box. <em>(Example shape: <code>YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE</code>)</em></li>
                                    <li><em>Optional (recommended):</em> Also find <strong><code>ndut_fmt</code></strong> and copy its Value.</li>
                                    <li>Scroll up on this page to <strong>Add Cookie</strong>, enter a label like <code>Account 1</code>, paste your cookie, and click <strong>Add Cookie(s)</strong>!</li>
                                </ol>
                            </div>

                            {{-- Method 2: Network Tab Full Cookie --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#6ee7b7;">Method 2: Copy Full Browser Cookie via Network Tab (Best Against Errors &amp; CAPTCHA)</h3>
                                <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                    <li>While signed in on TeraBox, press <code>F12</code> and click the <strong>Network</strong> tab.</li>
                                    <li>Press <code>F5</code> to reload the page so requests appear.</li>
                                    <li>Click <strong>Fetch/XHR</strong> filter, then click any TeraBox request (for example <code>list</code>, <code>user</code>, or <code>main</code>).</li>
                                    <li>On the right, open <strong>Headers &rarr; Request Headers</strong>, find the line starting with <strong><code>cookie:</code></strong> (or <code>Cookie:</code>), right-click its value &rarr; <strong>Copy value</strong>.</li>
                                    <li>Paste the copied string into the <strong>Cookie Formatter &amp; Checker</strong> below to remove any extra <code>Cookie: </code> prefix, then add it to the pool!</li>
                                </ol>
                            </div>

                            {{-- Method 3: Firefox & Mobile --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#c4b5fd;">Method 3: Firefox &amp; Mobile Phones</h3>
                                <ul style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.7;color:#dbe7f7;">
                                    <li><strong>Firefox (Desktop):</strong> Log in &rarr; press <code>F12</code> &rarr; click <strong>Storage</strong> tab (instead of Application) &rarr; <strong>Cookies</strong> &rarr; copy the <strong>Value</strong> of <code>ndus</code> and <code>ndut_fmt</code>.</li>
                                    <li><strong>Android / Mobile:</strong> Install <em>Kiwi Browser</em> (or <em>Firefox</em>) + the <em>Cookie-Editor</em> extension, log in to TeraBox, open Cookie-Editor, tap <strong><code>ndus</code></strong>, copy its Value, and paste it here.</li>
                                </ul>
                            </div>

                            {{-- Copy-Paste Examples --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#f8fafc;">Valid Cookie Format Examples (Copy &amp; Replace With Your Values)</h3>
                                <pre style="margin:0;font-size:0.78rem;line-height:1.6;"># Example 1 — Bare ndus token ONLY (easiest — app auto-adds "lang=en; ndus=")
YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN

# Example 2 — Standard ndus + lang (recommended minimum)
lang=en; ndus=YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN

# Example 3 — ndus + ndut_fmt (stronger session match)
lang=en; ndus=YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN; ndut_fmt=9D9DB80F5DE5FEC3F0337C41B59613B9_EXAMPLE

# Example 4 — Full browser cookie header (best against errno 460030)
lang=en; ndus=EXAMPLE_NDUS; ndut_fmt=EXAMPLE_NDUT_FMT; browserid=EXAMPLE_ID; csrfToken=EXAMPLE_CSRF

# Example 5 — Bulk import MULTIPLE accounts at once (use || or one per line)
lang=en; ndus=ACCOUNT_1_TOKEN||lang=en; ndus=ACCOUNT_2_TOKEN||lang=en; ndus=ACCOUNT_3_TOKEN</pre>
                                <div class="sub" style="margin-top:8px;">
                                    <strong>Automatic normalization:</strong> <code>CookiePoolService::normalizeCookie()</code> ensures every entry includes <code>lang=en</code> and <code>ndus=...</code> before sending upstream, and masks tokens in UI/health outputs.
                                </div>
                            </div>

                            {{-- Interactive Local Cookie Formatter & Checker --}}
                            <div style="background:rgba(59,130,246,0.08);border:1px solid rgba(96,165,250,0.35);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;color:#bfdbfe;">Interactive Cookie Formatter &amp; Checker (100% Private — Runs in Your Browser)</h3>
                                <div class="sub" style="margin-bottom:8px;">Paste anything from DevTools below to clean it and check if <code>ndus</code> / <code>ndut_fmt</code> are valid before saving. Nothing is uploaded or sent anywhere.</div>
                                <textarea id="cookieHelperInput" rows="3" placeholder="Paste raw ndus token, full Cookie: header, or ndus=...; ndut_fmt=..." style="width:100%;margin-bottom:8px;"></textarea>
                                <div class="row-actions">
                                    <button type="button" class="btn-sm" id="cookieHelperCheckBtn">Format &amp; Check</button>
                                    <button type="button" class="btn-sm btn-ok" id="cookieHelperCopyBtn" style="display:none;">Copy Clean Cookie</button>
                                    <button type="button" class="btn-sm btn-sec" id="cookieHelperSendBtn" style="display:none;">Use in Add Cookie Form</button>
                                </div>
                                <div id="cookieHelperResult" class="sub" style="margin-top:8px;line-height:1.6;"></div>
                            </div>

                            {{-- Troubleshooting Table --}}
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                    <tr>
                                        <th style="width:180px;">Error / Symptom</th>
                                        <th>What It Means</th>
                                        <th>How to Fix It</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><code>errno: -6</code></td>
                                        <td class="sub">Cookie is expired, invalid, or you logged out in the browser.</td>
                                        <td class="sub">Sign in again, copy a fresh <code>ndus</code> (+ <code>ndut_fmt</code>), and do <strong>not</strong> log out.</td>
                                    </tr>
                                    <tr>
                                        <td><code>errno: 460030</code> / <code>400210</code></td>
                                        <td class="sub">TeraBox asked for CAPTCHA because the server IP is shared or flagged.</td>
                                        <td class="sub">Try a <strong>full cookie</strong> (Method 2), add 2&ndash;3 spare accounts for rotation, or configure a clean proxy in <strong>Proxy &amp; Runtime</strong>.</td>
                                    </tr>
                                    <tr>
                                        <td><code>errno: 2</code></td>
                                        <td class="sub">Signature/API parameters rejected on that mirror or IP.</td>
                                        <td class="sub">Check <strong>Diagnostics Logs</strong>, refresh the cookie, and test switching the share domain (e.g. <code>dm.1024terabox.com</code>).</td>
                                    </tr>
                                    <tr>
                                        <td><code>did not return a download link</code></td>
                                        <td class="sub">Metadata resolved anonymously, but no <code>dlink</code> was returned.</td>
                                        <td class="sub">Make sure at least 1 cookie is <strong>Enabled</strong> and <strong>Healthy</strong>, and open <strong>Diagnostics Logs</strong> to see which step failed.</td>
                                    </tr>
                                    <tr>
                                        <td>Corrupted tiny MP4 (e.g. 101 B)</td>
                                        <td class="sub">TeraBox CDN returned a JSON/HTML error instead of video bytes.</td>
                                        <td class="sub">Refresh the cookie and retry; recent updates now return the exact upstream HTTP error instead of a broken file.</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Rotation Lifecycle, Persistence (<code>terabox_settings</code> DB vs <code>.env</code>) &amp; Failover</summary>
                        <div class="sub" style="line-height:1.65;">
                            <strong>Database Priority:</strong> Any cookie added, toggled, randomized, or removed here is saved in the <code>terabox_settings</code> database table and applied at boot by <code>SettingsService::applyToConfig()</code>, overriding static <code>.env</code> entries immediately.<br>
                            <strong>Sync to <code>.env</code>:</strong> Use <strong>Live Tester &amp; .env Sync</strong> to export enabled cookies and cookie policy keys back into <code>.env</code>.<br>
                            <strong>Cache Keys:</strong> Rotation state and cooldowns live in Laravel cache under <code>terabox:cookie:rr_index</code>, <code>terabox:cookie:hits:&lt;sha1&gt;</code>, and <code>terabox:cookie:cooldown:&lt;sha1&gt;</code>. Clicking <strong>Reset Cooldowns &amp; Hits</strong> clears all active cooldown flags and counters immediately.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Sample <code>.env</code> Config, API Requests &amp; Artisan CLI Commands</summary>
                        <pre># .env multi-cookie configuration
TERABOX_COOKIES="lang=en; ndus=ACCOUNT_1_TOKEN||lang=en; ndus=ACCOUNT_2_TOKEN"
TERABOX_COOKIE_ROTATION_STRATEGY={{ $general['rotation_strategy'] }}
TERABOX_COOKIE_COOLDOWN_SECONDS={{ $general['cookie_cooldown_seconds'] }}
TERABOX_ALLOW_CUSTOM_COOKIE={{ $general['allow_custom_cookie'] ? 'true' : 'false' }}
TERABOX_RANDOMIZE_USER_AGENT={{ $general['randomize_user_agent'] ? 'true' : 'false' }}

# API cookie management & per-request custom cookie override
GET  {{ url('/api/cookies/status') }}
POST {{ url('/api/cookies/reset') }}
GET  {{ url('/api/resolve') }}?url=https://dm.terabox.app/sharing/link?surl=...   # Header: X-TeraBox-Cookie: ndus=...

# Artisan CLI commands
php artisan terabox:cookies
php artisan terabox:cookies --reset
php artisan terabox:download "https://dm.terabox.app/sharing/link?surl=..." --cookie="ndus=YOUR_TOKEN"</pre>
                    </details>
                </div>
            </section>

            {{-- SECTION: PROXY, POLICIES & RUNTIME --}}
