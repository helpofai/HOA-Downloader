{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="runtime" data-title="Rotation, Auth Policies & Runtime Controls">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Rotation, Randomization &amp; Approval Policies</h2>
                            <div class="sub">All changes persist in the database and apply immediately across API &amp; Web UI.</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.settings.save') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ $general['require_api_key'] ? 'checked' : '' }}>
                                <span>Require API Key (<code>TERABOX_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_user_approval" value="1" {{ $general['require_user_approval'] ? 'checked' : '' }}>
                                <span>Require Admin Approval for New Users</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_app_approval" value="1" {{ $general['require_app_approval'] ? 'checked' : '' }}>
                                <span>Require Admin Approval for User Apps</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_guest_human_verify" value="1" {{ $general['require_guest_human_verify'] ? 'checked' : '' }}>
                                <span>Bot Protection: Require Human Check for Guests</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="randomize_user_agent" value="1" {{ $general['randomize_user_agent'] ? 'checked' : '' }}>
                                <span>Randomize User-Agent per Request</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="allow_custom_cookie" value="1" {{ $general['allow_custom_cookie'] ? 'checked' : '' }}>
                                <span>Allow Per-Request Custom Cookie</span>
                            </label>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label for="rotation_strategy">Cookie Rotation Strategy</label>
                                <select id="rotation_strategy" name="rotation_strategy">
                                    <option value="round_robin" {{ $general['rotation_strategy'] === 'round_robin' ? 'selected' : '' }}>Round Robin</option>
                                    <option value="random" {{ $general['rotation_strategy'] === 'random' ? 'selected' : '' }}>Randomize (Random)</option>
                                    <option value="least_used" {{ $general['rotation_strategy'] === 'least_used' ? 'selected' : '' }}>Least Used</option>
                                </select>
                            </div>
                            <div>
                                <label for="cookie_cooldown_seconds">Cookie Cooldown (seconds)</label>
                                <input type="number" id="cookie_cooldown_seconds" name="cookie_cooldown_seconds" value="{{ $general['cookie_cooldown_seconds'] }}" min="10" max="86400">
                            </div>
                            <div>
                                <label for="default_app_rate_limit">Default App Rate Limit (req/min)</label>
                                <input type="number" id="default_app_rate_limit" name="default_app_rate_limit" value="{{ $general['default_app_rate_limit'] }}" min="1" max="10000">
                            </div>
                            <div>
                                <label for="default_app_daily_quota">Default App Daily Quota (0 = unlimited)</label>
                                <input type="number" id="default_app_daily_quota" name="default_app_daily_quota" value="{{ $general['default_app_daily_quota'] }}" min="0" max="10000000">
                            </div>
                            <div>
                                <label for="rate_limit_per_minute">Global API Rate Limit (req/min)</label>
                                <input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" value="{{ $general['rate_limit_per_minute'] }}" min="1" max="10000">
                            </div>
                            <div>
                                <label for="cache_ttl">Share Cache TTL (seconds, 0 = off)</label>
                                <input type="number" id="cache_ttl" name="cache_ttl" value="{{ $general['cache_ttl'] }}" min="0" max="86400">
                            </div>
                            <div>
                                <label for="timeout">Upstream Timeout (seconds)</label>
                                <input type="number" id="timeout" name="timeout" value="{{ $general['timeout'] }}" min="5" max="120">
                            </div>
                            <div>
                                <label for="api_base_url">TeraBox Base URL</label>
                                <input type="url" id="api_base_url" name="api_base_url" value="{{ $general['api_base_url'] }}">
                            </div>
                            <div>
                                <label for="http_proxy">HTTP Proxy (optional)</label>
                                <input type="text" id="http_proxy" name="http_proxy" value="{{ $general['http_proxy'] ?? '' }}" placeholder="http://user:pass@host:port">
                            </div>
                            <div>
                                <label for="download_dir">CLI Download Directory</label>
                                <input type="text" id="download_dir" name="download_dir" value="{{ $general['download_dir'] }}">
                            </div>
                            <div>
                                <label for="ffmpeg_mode">Global FFmpeg Engine Mode (TB, YT, FB, IG, TT, X, XH)</label>
                                <select id="ffmpeg_mode" name="ffmpeg_mode">
                                    <option value="auto" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'auto' ? 'selected' : '' }}>Auto Hybrid (Server FFmpeg + Browser WASM)</option>
                                    <option value="server" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'server' ? 'selected' : '' }}>Server Binary Only</option>
                                    <option value="browser_wasm" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'browser_wasm' ? 'selected' : '' }}>Browser WASM Only (Shared Hosting)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" style="margin-top:14px;">Save All Settings</button>
                    </form>

                    <details class="collapse-box">
                        <summary>Session, Cache &amp; Admin Password Security</summary>
                        <div class="row-actions" style="margin-bottom:14px;">
                            <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Clear Share &amp; Config Cache</button>
                            </form>
                            <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                                @csrf
                                <input type="hidden" name="regenerate_session" value="1">
                                <button type="submit" class="btn-warn btn-sm">Randomize / Regenerate Session ID</button>
                            </form>
                        </div>

                        @if (!$isEnvAdminPassword)
                            <form method="POST" action="{{ route('admin.settings.password') }}">
                                @csrf
                                <label for="new_password">Change Admin Password</label>
                                <div class="form-grid" style="margin-bottom:8px;">
                                    <input type="password" id="new_password" name="password" placeholder="New password (min 8 chars)" required>
                                    <input type="password" name="password_confirmation" placeholder="Confirm new password" required>
                                </div>
                                <button type="submit" class="btn-sec btn-sm">Update Admin Password</button>
                            </form>
                        @else
                            <div class="sub">Admin password is managed by <code>TERABOX_ADMIN_PASSWORD</code> in <code>.env</code>.</div>
                        @endif
                    </details>
                </div>

                {{-- Hybrid FFmpeg Engine Status --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Global Hybrid FFmpeg Engine (TB, YT, FB, IG, TT, X, XH)</h2>
                            <div class="sub">Automatically works across TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, and XNXX using server FFmpeg when available (<code>TERABOX_FFMPEG_PATH</code> or <code>bin/ffmpeg</code>) or self-hosted browser <code>ffmpeg.wasm</code>.</div>
                        </div>
                        <span class="pill {{ ($ffmpegStatus['mode'] ?? 'unavailable') !== 'unavailable' ? 'ok' : 'warn' }}">
                            Mode: {{ strtoupper(str_replace('_', ' ', (string) ($ffmpegStatus['mode'] ?? 'unavailable'))) }}
                        </span>
                    </div>
                    <div class="stats" style="margin-bottom:10px;">
                        <div class="stat-card">
                            <div class="stat-label">Server FFmpeg Binary</div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['server_ready']) ? 'Ready' : 'Not Ready' }}</div>
                            <div class="sub" style="margin-top:4px;"><code>{{ $ffmpegStatus['binary_path'] ?: 'Not found (place at bin/ffmpeg or set TERABOX_FFMPEG_PATH)' }}</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">PHP <code>proc_open()</code></div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['proc_open_available']) ? 'Enabled' : 'Disabled' }}</div>
                            <div class="sub" style="margin-top:4px;">Required for server-side <code>/api/media/transcode</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Browser <code>ffmpeg.wasm</code></div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['browser_wasm_ready']) ? 'Ready' : 'Missing' }}</div>
                            <div class="sub" style="margin-top:4px;">Self-hosted in <code>public/vendor/ffmpeg/</code> (0 server CPU)</div>
                        </div>
                    </div>
                </div>
                {{-- Beginner Step-by-Step Guide: Runtime, Proxy & FFmpeg --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: Runtime, Proxy &amp; Hybrid FFmpeg</h2>
                            <div class="sub">Recommended settings for shared hosting, VPS servers, and fixing blocked live IPs (no coding needed).</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Quick Recommended Presets (Pick What Matches Your Site)</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th style="width:190px;">Site Type</th>
                                    <th>Recommended Toggles</th>
                                    <th>Why It Works Best</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><strong>Public Free Downloader</strong></td>
                                    <td class="sub"><code>API Key: OFF</code> &bull; <code>Guest Human Verify: ON</code> &bull; <code>Rotation: round_robin</code> &bull; <code>Cache TTL: 300s</code></td>
                                    <td class="sub">Visitors can download easily while bot spam is blocked by the human check.</td>
                                </tr>
                                <tr>
                                    <td><strong>Paid / Developer API</strong></td>
                                    <td class="sub"><code>API Key: ON</code> &bull; <code>User Approval: ON</code> &bull; <code>App Approval: ON</code> &bull; <code>Rate Limit: 60/min</code></td>
                                    <td class="sub">Protects your cookies and bandwidth — only approved users with valid keys can call APIs.</td>
                                </tr>
                                <tr>
                                    <td><strong>Shared Hosting (cPanel)</strong></td>
                                    <td class="sub"><code>FFmpeg Mode: auto</code> (falls back to Browser WASM) &bull; <code>Timeout: 25s</code> &bull; <code>Randomize UA: ON</code></td>
                                    <td class="sub">Zero server CPU spikes — MP3/MKV conversion runs directly inside the visitor's browser.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Step-by-Step: How to Set Up <code>TERABOX_HTTP_PROXY</code> (Fixes Live IP Blocks)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>If your live host's IP gets hit with <strong>TeraBox CAPTCHA (<code>errno: 460030</code>)</strong> or <strong>xHamster UK restrictions</strong>, get a small non-UK VPS (Germany, Netherlands, Singapore, US, or India) or an authenticated HTTP proxy.</li>
                            <li>Format the proxy URL like this:
                                <pre style="margin:6px 0;font-size:0.78rem;"># Authenticated HTTP proxy (recommended)
http://username:password@123.45.67.89:3128

# Unauthenticated proxy (only if IP-whitelisted to your hosting server)
http://123.45.67.89:3128

# SOCKS5 proxy (if supported by your server's cURL)
socks5h://username:password@123.45.67.89:1080</pre>
                            </li>
                            <li>Paste it into the <strong>HTTP Proxy</strong> field above (in <strong>Proxy &amp; Runtime</strong>) and click <strong>Save Runtime Settings</strong>.</li>
                            <li>Open <strong>Diagnostics Logs</strong> (<code>#diagnostics</code>), test a TeraBox or xHamster link once, and verify errors are gone.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>Step-by-Step: Understanding &amp; Fixing Hybrid FFmpeg (Server vs Browser)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li><strong>On shared hosting (no FFmpeg binary):</strong> Leave mode on <code>auto</code> (or <code>browser_wasm</code>). Ensure <code>public/vendor/ffmpeg/</code> contains <code>ffmpeg.js</code>, <code>814.ffmpeg.js</code>, <code>ffmpeg-core.js</code>, and <code>ffmpeg-core.wasm</code>.</li>
                            <li><strong>If browser shows <code>Failed to load /vendor/ffmpeg/ffmpeg.js</code>:</strong> Confirm your root <code>.htaccess</code> allows <code>vendor/(ffmpeg|hls)/</code> before blocking PHP's <code>vendor/</code> folder, and open <code>/vendor/ffmpeg/ffmpeg.js</code> directly in a browser tab (it must show JS code, not <code>403 Forbidden</code>).</li>
                            <li><strong>On a VPS / Dedicated server:</strong> Install FFmpeg (<code>apt install ffmpeg</code>) or upload a static binary to <code>bin/ffmpeg</code> (<code>chmod +x bin/ffmpeg</code>) and ensure <code>proc_open</code> is enabled in PHP. The status cards above will switch to <strong>HYBRID</strong> automatically.</li>
                        </ol>
                    </details>
                </div>
            </section>

            {{-- SECTION: DOMAINS & CLOUDFLARE --}}
            <section class="section-panel" data-section-panel="domains" data-title="Multi-Domain Support & Cloudflare Anti-Blocking">
                <div class="grid-2">
                    {{-- Supported Share Domains --}}
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Supported TeraBox Domains ({{ count($supportedDomains) }})</h2>
                                <div class="sub">Add new TeraBox domains (e.g. <code>dm.terabox.app</code>, subdomains are matched automatically).</div>
                            </div>
                            <form method="POST" action="{{ route('admin.domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.domains.add') }}" class="row-actions" style="margin-bottom:12px;">
                            @csrf
                            <input type="text" name="domain" placeholder="dm.terabox.app or https://newdomain.com" required style="flex:1;">
                            <button type="submit" class="btn-ok btn-sm">Add Domain</button>
                        </form>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            @foreach ($supportedDomains as $dom)
                                <form method="POST" action="{{ route('admin.domains.delete') }}" style="display:inline-flex; align-items:center; gap:5px; background:var(--surface-2); border:1px solid var(--border); padding:4px 8px; border-radius:8px;">
                                    @csrf
                                    <input type="hidden" name="domain" value="{{ $dom }}">
                                    <code style="border:none; padding:0; background:transparent;">{{ $dom }}</code>
                                    <button type="submit" style="background:transparent; color:#fca5a5; padding:0 4px; font-size:0.85rem;" title="Remove">&times;</button>
                                </form>
                            @endforeach
                        </div>
                    </div>

                    {{-- Upstream API Mirror Origins --}}
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Upstream API Mirror Origins ({{ count($mirrorOrigins) }})</h2>
                                <div class="sub">Origins swept during share resolution and signature hydration.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.mirrors.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.mirrors.add') }}" class="row-actions" style="margin-bottom:12px;">
                            @csrf
                            <input type="text" name="origin" placeholder="https://dm.terabox.app" required style="flex:1;">
                            <button type="submit" class="btn-ok btn-sm">Add Mirror</button>
                        </form>
                        <div class="table-wrap">
                            <table>
                                <tbody>
                                @foreach ($mirrorOrigins as $mirror)
                                    <tr>
                                        <td><code>{{ $mirror }}</code></td>
                                        <td style="text-align:right;">
                                            <form method="POST" action="{{ route('admin.mirrors.delete') }}">
                                                @csrf
                                                <input type="hidden" name="origin" value="{{ $mirror }}">
                                                <button type="submit" class="btn-danger btn-sm">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Multi-Platform Domain & Subdomain Allowlist (Auto-Synced to cloudflare-worker/relay.js) --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>All-Platform Domain &amp; Subdomain Manager ({{ $relaySuffixCount }} synced to <code>cloudflare-worker/relay.js</code>)</h2>
                            <div class="sub">Add or remove any domain or subdomain for <strong>TB, YT, FB, IG, TT, X, XH</strong>. Every change automatically updates <code>ALLOWED_TARGET_SUFFIXES</code> in <code>cloudflare-worker/relay.js</code>.</div>
                        </div>
                        <div class="row-actions">
                            <form method="POST" action="{{ route('admin.relay.sync') }}">
                                @csrf
                                <button type="submit" class="btn-ok btn-sm">Sync Now to relay.js</button>
                            </form>
                            <form method="POST" action="{{ route('admin.platform_domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset YT/IG/X</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.platform_domains.add') }}" class="row-actions" style="margin-bottom:14px;">
                        @csrf
                        <select name="platform" aria-label="Platform" style="max-width:210px;">
                            <option value="terabox">TB &mdash; TeraBox</option>
                            <option value="youtube">YT &mdash; YouTube</option>
                            <option value="facebook">FB &mdash; Facebook</option>
                            <option value="instagram">IG &mdash; Instagram</option>
                            <option value="twitter">X &mdash; X / Twitter</option>
                            <option value="xhamster">XH &mdash; xHamster</option>
                            <option value="xnxx">XNXX &mdash; XNXX</option>
                        </select>
                        <input type="text" name="domain" placeholder="Add domain or subdomain (e.g. fxtwitter.com, xhamster21.com, dm.terabox.app)" required style="flex:1;">
                        <button type="submit" class="btn-ok btn-sm">Add &amp; Sync to relay.js</button>
                    </form>

                    @php
                        $allPlatformDomMap = [
                            'terabox' => ['label' => 'TB (TeraBox)', 'hosts' => $supportedDomains],
                            'youtube' => ['label' => 'YT (YouTube)', 'hosts' => $platformDomains['youtube'] ?? []],
                            'facebook' => ['label' => 'FB (Facebook)', 'hosts' => $facebookSettings['allowed_hosts'] ?? []],
                            'instagram' => ['label' => 'IG (Instagram)', 'hosts' => $instagramSettings['allowed_hosts'] ?? ($platformDomains['instagram'] ?? [])],
                            'twitter' => ['label' => 'X (Twitter)', 'hosts' => $twitterSettings['allowed_hosts'] ?? ($platformDomains['twitter'] ?? [])],
                            'xhamster' => ['label' => 'XH (xHamster)', 'hosts' => $xhamsterSettings['allowed_hosts'] ?? []],
                            'xnxx' => ['label' => 'XNXX (XNXX)', 'hosts' => $xnxxSettings['allowed_hosts'] ?? []],
                        ];
                    @endphp
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th style="width:155px;">Platform</th>
                                <th>Configured Domains &amp; Subdomains</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($allPlatformDomMap as $platKey => $platInfo)
                                <tr>
                                    <td><strong>{{ $platInfo['label'] }}</strong></td>
                                    <td>
                                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                            @foreach ($platInfo['hosts'] as $pHost)
                                                <form method="POST" action="{{ route('admin.platform_domains.delete') }}" style="display:inline-flex; align-items:center; gap:5px; background:var(--surface-2); border:1px solid var(--border); padding:3px 8px; border-radius:8px;">
                                                    @csrf
                                                    <input type="hidden" name="platform" value="{{ $platKey }}">
                                                    <input type="hidden" name="domain" value="{{ $pHost }}">
                                                    <code style="border:none; padding:0; background:transparent;">{{ $pHost }}</code>
                                                    <button type="submit" style="background:transparent; color:#fca5a5; padding:0 3px; font-size:0.85rem;" title="Remove">&times;</button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Cloudflare Anti-Blocking & Proxy Controls --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Cloudflare Anti-Blocking &amp; Edge Relay</h2>
                            <div class="sub">Route upstream TeraBox lookups through a free Cloudflare Worker (to avoid shared-hosting IP bans) and trust Cloudflare proxy headers.</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.settings.cloudflare') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="try_incoming_origin_first" value="1" {{ $general['try_incoming_origin_first'] ? 'checked' : '' }}>
                                <span>Try Incoming Link's Own Origin First (e.g. <code>dm.terabox.app</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="use_cloudflare_relay" value="1" {{ $general['use_cloudflare_relay'] ? 'checked' : '' }}>
                                <span>Route Upstream Requests via Cloudflare Worker Relay</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="trust_cloudflare_proxy" value="1" {{ $general['trust_cloudflare_proxy'] ? 'checked' : '' }}>
                                <span>Trust Cloudflare <code>CF-Connecting-IP</code> Header</span>
                            </label>
                        </div>
                        <div class="form-grid">
                            <div>
                                <label for="cloudflare_relay_url">Cloudflare Worker Relay URL (optional)</label>
                                <input type="url" id="cloudflare_relay_url" name="cloudflare_relay_url" value="{{ $general['cloudflare_relay_url'] ?? '' }}" placeholder="https://terabox-cf-relay.your-name.workers.dev">
                            </div>
                            <div>
                                <label for="cloudflare_relay_secret">Relay Secret (<code>X-Relay-Secret</code>)</label>
                                <input type="password" id="cloudflare_relay_secret" name="cloudflare_relay_secret" value="{{ $general['cloudflare_relay_secret'] ?? '' }}" placeholder="Matches wrangler RELAY_SECRET">
                            </div>
                        </div>
                        <button type="submit" style="margin-top:12px;">Save Domain &amp; Cloudflare Settings</button>
                    </form>

                    <details class="collapse-box">
                        <summary>How Cloudflare Helps Prevent Blocking (Worker Relay + Proxy WAF)</summary>
                        <div class="sub" style="line-height:1.6;">
                            <strong>1. Outbound (Cloudflare Worker Relay — <code>cloudflare-worker/relay.js</code>):</strong> Shared hosting uses one static IP shared by many sites, which TeraBox often CAPTCHA-walls (<code>errno 400210</code>). Deploying <code>cloudflare-worker/relay.js</code> on Cloudflare Workers (free 100k req/day) routes TeraBox API calls through Cloudflare's global edge IPs.<br>
                            <strong>2. Inbound (Cloudflare DNS Proxy + WAF):</strong> Placing your domain behind Cloudflare hides your shared-hosting origin IP, blocks bot/scraper floods at the edge before they burn your PHP workers or TeraBox cookies, and enabling <em>Trust CF-Connecting-IP</em> keeps Laravel rate-limiting, audit logs, and app IP allowlists accurate.
                        </div>
                    </details>
                </div>

                {{-- Domains, Mirrors & Cloudflare Configuration Data & Complete Documentation --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Domains, Mirrors &amp; Cloudflare Config Data &amp; Documentation</h2>
                            <div class="sub">Live runtime configuration from <code>config('terabox.*')</code>, mirror sweep order, and Cloudflare Worker setup guide for <code>#domains</code>.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sec btn-sm" data-jump="runtime">Edit Timeout &amp; Base URL</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="tester">Test Share URL</button>
                        </div>
                    </div>

                    @php
                        $relayUrlVal = trim((string) config('terabox.cloudflare_relay_url', ''));
                        $relaySecretConfigured = trim((string) config('terabox.cloudflare_relay_secret', '')) !== '';
                        $relayActive = (bool) config('terabox.use_cloudflare_relay', false) && $relayUrlVal !== '';
                    @endphp

                    <div class="stats" style="margin-bottom:14px;">
                        <div class="stat-card">
                            <div class="stat-label">Supported Domains</div>
                            <div class="stat-val">{{ count($supportedDomains) }}</div>
                            <div class="sub" style="margin-top:4px;">Accepted share hosts + subdomains</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Mirror Sweep Pool</div>
                            <div class="stat-val">{{ count($mirrorOrigins) }}</div>
                            <div class="sub" style="margin-top:4px;">Ordered failover origins</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Cloudflare Worker Relay</div>
                            <div class="stat-val">{{ $relayActive ? 'Active' : 'Disabled' }}</div>
                            <div class="sub" style="margin-top:4px;">Secret: {{ $relaySecretConfigured ? 'Configured' : 'Not set' }}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Origin &amp; Proxy Policy</div>
                            <div class="stat-val">{{ $general['try_incoming_origin_first'] ? 'Incoming 1st' : 'Mirror Order' }}</div>
                            <div class="sub" style="margin-top:4px;">CF-Connecting-IP: {{ $general['trust_cloudflare_proxy'] ? 'Trusted' : 'Ignored' }}</div>
                        </div>
                    </div>

                    <div class="table-wrap" style="margin-bottom:14px;">
                        <table>
                            <thead>
                            <tr>
                                <th>Config Key (<code>config('terabox.*')</code>)</th>
                                <th><code>.env</code> Variable / Persistence</th>
                                <th>Default</th>
                                <th>Live Runtime Value</th>
                                <th>Description &amp; Behavior</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>terabox.supported_domains</code></td>
                                <td>DB: <code>terabox_settings</code><br><span class="sub">(seeded from <code>config/terabox.php</code>)</span></td>
                                <td>23 domains</td>
                                <td>
                                    <span class="pill ok">{{ count($supportedDomains) }} domains</span>
                                    <div class="sub" style="margin-top:4px;">
                                        @foreach (array_slice($supportedDomains, 0, 4) as $idx => $d)
                                            <code>{{ $d }}</code>@if ($idx < min(3, count($supportedDomains) - 1)), @endif
                                        @endforeach
                                        @if (count($supportedDomains) > 4)
                                            +{{ count($supportedDomains) - 4 }} more
                                        @endif
                                    </div>
                                </td>
                                <td class="sub">Share URL parser matches these root domains and any subdomain (e.g. <code>dm.terabox.app</code>, <code>www.1024terabox.com</code>). Rejects untrusted hosts to prevent SSRF.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.mirror_origins</code></td>
                                <td>DB: <code>terabox_settings</code><br><span class="sub">(seeded from <code>config/terabox.php</code>)</span></td>
                                <td>7 mirrors</td>
                                <td>
                                    <span class="pill ok">{{ count($mirrorOrigins) }} origins</span>
                                    @if (count($mirrorOrigins) > 0)
                                        <div class="sub" style="margin-top:4px;">1st: <code>{{ $mirrorOrigins[0] }}</code></div>
                                    @endif
                                </td>
                                <td class="sub">Ordered list of HTTPS origins swept during share list extraction, <code>tplconfig</code> signing, and download-link resolution whenever a mirror times out or challenges a cookie.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.api_base_url</code></td>
                                <td><code>TERABOX_API_BASE_URL</code></td>
                                <td><code>https://www.terabox.com</code></td>
                                <td><code>{{ (string) config('terabox.api_base_url') }}</code></td>
                                <td class="sub">Primary fallback base URL when incoming share URL origin is disabled or non-origin input (e.g. bare <code>surl</code>) is provided.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.try_incoming_origin_first</code></td>
                                <td><code>TERABOX_TRY_INCOMING_ORIGIN_FIRST</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ config('terabox.try_incoming_origin_first', true) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Attempts the exact host from the submitted share link (such as <code>https://dm.1024terabox.com</code>) first before iterating <code>mirror_origins</code>.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.use_cloudflare_relay</code></td>
                                <td><code>TERABOX_USE_CLOUDFLARE_RELAY</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.use_cloudflare_relay', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">When enabled (with a valid relay URL), routes upstream TeraBox API lookups and proxied media streams (<code>StreamProxyService</code>) via your Cloudflare Worker instead of direct server IP.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cloudflare_relay_url</code></td>
                                <td><code>TERABOX_CLOUDFLARE_RELAY_URL</code></td>
                                <td><code>null</code></td>
                                <td><code>{{ $relayUrlVal !== '' ? $relayUrlVal : 'Not configured' }}</code></td>
                                <td class="sub">HTTPS URL of your deployed <code>cloudflare-worker/relay.js</code> Worker endpoint (e.g. <code>https://terabox-cf-relay.name.workers.dev</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cloudflare_relay_secret</code></td>
                                <td><code>TERABOX_CLOUDFLARE_RELAY_SECRET</code></td>
                                <td><code>null</code></td>
                                <td>
                                    <span class="pill {{ $relaySecretConfigured ? 'ok' : 'off' }}">
                                        {{ $relaySecretConfigured ? 'Configured (masked)' : 'Not set' }}
                                    </span>
                                </td>
                                <td class="sub">Shared secret sent in the <code>X-Relay-Secret</code> request header; must match <code>RELAY_SECRET</code> in Cloudflare Worker Variables/Secrets.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.trust_cloudflare_proxy</code></td>
                                <td><code>TERABOX_TRUST_CLOUDFLARE_PROXY</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.trust_cloudflare_proxy', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Controls <code>TrustCloudflareProxy</code> middleware so rate limiters, audit logs, and developer API IP allowlists read the real visitor IP from <code>CF-Connecting-IP</code>.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Deploying <code>cloudflare-worker/relay.js</code> &amp; Required Worker Allowlist</summary>
                        <div class="sub" style="line-height:1.65;">
                            <strong>1. Create Worker:</strong> In Cloudflare Dashboard &rarr; <strong>Workers &amp; Pages</strong> &rarr; Create Worker &rarr; paste the full code from <code>cloudflare-worker/relay.js</code> and Deploy.<br>
                            <strong>2. Set Secret / Variable:</strong> Open Worker <strong>Settings &rarr; Variables &amp; Secrets</strong> &rarr; Add <code>RELAY_SECRET</code> (Type: Secret or Encrypted Variable, or run <code>wrangler secret put RELAY_SECRET</code>) and paste the same string into <em>Relay Secret</em> above.<br>
                            <strong>3. Dual-Mode Proxy:</strong> The Worker validates HTTPS targets against <code>ALLOWED_TARGET_SUFFIXES</code> (blocking open-proxy/SSRF abuse) and supports both JSON API metadata calls and <code>stream: true</code> binary Range pass-through for video downloads.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Sample <code>.env</code> Domain/Cloudflare Config &amp; Worker Verification Check</summary>
                        <pre># Domain &amp; Cloudflare .env settings
TERABOX_API_BASE_URL={{ (string) config('terabox.api_base_url') }}
TERABOX_TRY_INCOMING_ORIGIN_FIRST={{ config('terabox.try_incoming_origin_first', true) ? 'true' : 'false' }}
TERABOX_TRUST_CLOUDFLARE_PROXY={{ config('terabox.trust_cloudflare_proxy', false) ? 'true' : 'false' }}
TERABOX_USE_CLOUDFLARE_RELAY={{ config('terabox.use_cloudflare_relay', false) ? 'true' : 'false' }}
TERABOX_CLOUDFLARE_RELAY_URL={{ $relayUrlVal !== '' ? $relayUrlVal : 'https://terabox-cf-relay.your-name.workers.dev' }}
TERABOX_CLOUDFLARE_RELAY_SECRET=your-32-char-random-secret

# Quick GET health check against your deployed Cloudflare Worker
curl -i {{ $relayUrlVal !== '' ? $relayUrlVal : 'https://terabox-cf-relay.your-name.workers.dev' }}
# Expected: {"ok":true,"service":"terabox-cf-relay"}</pre>
                    </details>
                </div>
            </section>

            {{-- SECTION: FACEBOOK VIDEO & REELS API CONTROL --}}
