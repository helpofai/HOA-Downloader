{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="xnxx" data-title="XNXX Multi-Domain Video &amp; HLS API Control">
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-label">XNXX API Status</div>
                        <div class="stat-val">{{ !empty($xnxxSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="sub" style="margin-top:4px;">HLS M3U8: {{ !empty($xnxxSettings['enable_hls']) ? 'Enabled' : 'Disabled' }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active Domains / Mirrors</div>
                        <div class="stat-val">{{ count($xnxxSettings['allowed_hosts'] ?? []) }} / {{ count($xnxxSettings['mirror_origins'] ?? []) }}</div>
                        <div class="sub" style="margin-top:4px;">Auto-synced to relays</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">XNXX Rate Limit</div>
                        <div class="stat-val">{{ $xnxxSettings['rate_limit_per_minute'] }} / min</div>
                        <div class="sub" style="margin-top:4px;">Throttle: <code>xnxx-api</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">XNXX Activity</div>
                        <div class="stat-val">{{ $xnxxStats['downloaded'] ?? 0 }} saved</div>
                        <div class="sub" style="margin-top:4px;">{{ $xnxxStats['resolved'] ?? 0 }} resolved &bull; {{ $xnxxStats['played'] ?? 0 }} played</div>
                    </div>
                </div>

                {{-- Core Engine & API Controls --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>XNXX Multi-Domain API Settings &amp; Controls</h2>
                            <div class="sub">Manage MP4 + adaptive HLS M3U8 extraction, embed/mirror failover, optional cookie/UA override, rate limits, and API key enforcement for <code>/api/xnxx/*</code>.</div>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('xnxx.index') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Open /xnxx UI</a>
                            <form method="POST" action="{{ route('admin.xnxx.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.xnxx.settings') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="enabled" value="1" {{ !empty($xnxxSettings['enabled']) ? 'checked' : '' }}>
                                <span>Enable XNXX Multi-Domain API (<code>XNXX_DOWNLOADER_ENABLED</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_hls" value="1" {{ !empty($xnxxSettings['enable_hls']) ? 'checked' : '' }}>
                                <span>Enable Adaptive HLS M3U8 Extraction (<code>XNXX_ENABLE_HLS</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ !empty($xnxxSettings['require_api_key']) ? 'checked' : '' }}>
                                <span>Require API Key on <code>/api/xnxx/*</code> (<code>XNXX_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="prefer_hd" value="1" {{ !empty($xnxxSettings['prefer_hd']) ? 'checked' : '' }}>
                                <span>Prefer Highest HD Quality First (<code>XNXX_PREFER_HD</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_embed_fallback" value="1" {{ !empty($xnxxSettings['enable_embed_fallback']) ? 'checked' : '' }}>
                                <span>Enable Embed Player Fallback (<code>/embedframe/&lt;id&gt;</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_mirror_fallback" value="1" {{ !empty($xnxxSettings['enable_mirror_fallback']) ? 'checked' : '' }}>
                                <span>Enable Automatic Multi-Domain Mirror Failover</span>
                            </label>
                        </div>

                        <div class="form-grid" style="margin-bottom:12px;">
                            <div>
                                <label for="xnxx_rate_limit">XNXX API Rate Limit (req/min)</label>
                                <input type="number" id="xnxx_rate_limit" name="rate_limit_per_minute" value="{{ $xnxxSettings['rate_limit_per_minute'] }}" min="1" max="10000" required>
                            </div>
                            <div>
                                <label for="xnxx_user_agent">Custom XNXX User-Agent (optional)</label>
                                <input type="text" id="xnxx_user_agent" name="user_agent" value="{{ $xnxxSettings['user_agent'] ?? '' }}" placeholder="Leave empty to use default desktop UA">
                            </div>
                            <div>
                                <label for="xnxx_cookie">Optional XNXX Cookie (masked)</label>
                                <input type="password" id="xnxx_cookie" name="cookie" value="" placeholder="{{ !empty($xnxxSettings['cookie']) ? 'Configured (enter new cookie to replace)' : 'Optional session cookie' }}">
                                @if (!empty($xnxxSettings['cookie']))
                                    <label style="display:inline-flex; align-items:center; gap:6px; margin-top:6px; font-size:0.78rem;">
                                        <input type="checkbox" name="clear_cookie" value="1" style="width:auto;"> Clear saved XNXX cookie
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label for="xnxx_allowed_hosts">Bulk Allowed Domains (comma or newline separated)</label>
                                <textarea id="xnxx_allowed_hosts" name="allowed_hosts" placeholder="xnxx.com, xnxx2.com, xnxx.tv">{{ implode(', ', $xnxxSettings['allowed_hosts'] ?? []) }}</textarea>
                            </div>
                            <div>
                                <label for="xnxx_mirror_origins">Bulk Failover Mirror Origins (one HTTPS origin per line)</label>
                                <textarea id="xnxx_mirror_origins" name="mirror_origins" placeholder="https://www.xnxx.com&#10;https://www.xnxx2.com">{{ implode("\n", $xnxxSettings['mirror_origins'] ?? []) }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn-ok" style="margin-top:12px;">Save XNXX API Settings</button>
                    </form>
                </div>

                {{-- Multi-Domain & Mirror Managers (Add / Delete / Reset + Auto Relay Sync) --}}
                <div class="grid-2">
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Allowed XNXX Domains ({{ count($xnxxSettings['allowed_hosts'] ?? []) }})</h2>
                                <div class="sub">Every domain added or removed here automatically syncs into <code>cloudflare-worker/relay.js</code>.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.xnxx.domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.xnxx.domains.add') }}" style="display:flex; gap:8px; margin-bottom:12px;">
                            @csrf
                            <input type="text" name="domain" placeholder="e.g. xnxx4.com, mirror.xnxx.tv" required>
                            <button type="submit" class="btn-ok btn-sm" style="white-space:nowrap;">+ Add Domain</button>
                        </form>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            @forelse ($xnxxSettings['allowed_hosts'] ?? [] as $host)
                                <form method="POST" action="{{ route('admin.xnxx.domains.delete') }}" style="display:inline-flex; align-items:center; gap:4px; background:rgba(148,163,184,0.1); border:1px solid rgba(148,163,184,0.22); border-radius:999px; padding:4px 8px 4px 10px;">
                                    @csrf
                                    <input type="hidden" name="domain" value="{{ $host }}">
                                    <code style="font-size:0.78rem;">{{ $host }}</code>
                                    <button type="submit" class="btn-sec btn-sm" style="padding:0 6px; min-height:20px; border-radius:999px; font-size:0.72rem;" title="Remove {{ $host }}">&times;</button>
                                </form>
                            @empty
                                <div class="sub">No allowed domains configured.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Failover Mirror Origins ({{ count($xnxxSettings['mirror_origins'] ?? []) }})</h2>
                                <div class="sub">Tried in order when a primary domain is blocked or times out. Adding a mirror also whitelists its host.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.xnxx.mirrors.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.xnxx.mirrors.add') }}" style="display:flex; gap:8px; margin-bottom:12px;">
                            @csrf
                            <input type="text" name="origin" placeholder="https://www.xnxx2.com" required>
                            <button type="submit" class="btn-ok btn-sm" style="white-space:nowrap;">+ Add Mirror</button>
                        </form>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            @forelse ($xnxxSettings['mirror_origins'] ?? [] as $origin)
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; background:rgba(148,163,184,0.08); border:1px solid rgba(148,163,184,0.2); border-radius:9px; padding:6px 10px;">
                                    <code style="font-size:0.8rem;">{{ $origin }}</code>
                                    <form method="POST" action="{{ route('admin.xnxx.mirrors.delete') }}">
                                        @csrf
                                        <input type="hidden" name="origin" value="{{ $origin }}">
                                        <button type="submit" class="btn-sec btn-sm" title="Remove mirror">Remove</button>
                                    </form>
                                </div>
                            @empty
                                <div class="sub">No mirror origins configured.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Live Tester & Endpoints Reference --}}
                <div class="grid-2">
                    <div class="card">
                        <h2>Live XNXX Multi-Domain Tester</h2>
                        <div class="sub">Test extraction across <code>html5player</code>, <code>/embedframe/&lt;id&gt;</code> fallback, and configured mirrors.</div>
                        <form method="POST" action="{{ route('admin.xnxx.test') }}" style="margin-top:12px;">
                            @csrf
                            <label for="xnxx_test_url">XNXX Video, Mirror, or Embed URL</label>
                            <input type="text" id="xnxx_test_url" name="xnxx_test_url" placeholder="https://www.xnxx.com/video-abc123/sample-title" required>
                            <button type="submit" style="margin-top:10px;">Test XNXX Extraction</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>XNXX API Endpoints &amp; Live Config</h2>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th>Endpoint / Config</th>
                                    <th>Scope / Live Value</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>POST|GET /api/xnxx/resolve</code></td>
                                    <td>Scope: <code>resolve</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xnxx/stream</code></td>
                                    <td>Scope: <code>stream</code> (Range proxy)</td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xnxx/download</code></td>
                                    <td>Scope: <code>download</code> (MP4 / live FFmpeg HLS)</td>
                                </tr>
                                <tr>
                                    <td><code>GET /api/xnxx/hls</code> &amp; <code>/segment</code></td>
                                    <td>Scope: <code>stream</code> (Signed M3U8 + TS)</td>
                                </tr>
                                <tr>
                                    <td><code>XNXX_DOWNLOADER_ENABLED</code></td>
                                    <td><code>{{ !empty($xnxxSettings['enabled']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XNXX_REQUIRE_API_KEY</code></td>
                                    <td><code>{{ !empty($xnxxSettings['require_api_key']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XNXX_COOKIE</code></td>
                                    <td><span class="pill {{ !empty($xnxxSettings['cookie']) ? 'ok' : 'off' }}">{{ !empty($xnxxSettings['cookie']) ? 'Configured (masked)' : 'Not set' }}</span></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Beginner Step-by-Step Guide --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: Multi-Domain Setup &amp; Troubleshooting</h2>
                            <div class="sub">How to add new XNXX mirror domains, route around regional <code>HTTP 451</code> blocks, and copy-paste API requests.</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Quick Setup in 4 Steps</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>Keep <strong>Enable XNXX Multi-Domain API</strong>, <strong>Enable Adaptive HLS</strong>, <strong>Embed Fallback</strong>, and <strong>Mirror Failover</strong> turned <strong>ON</strong>.</li>
                            <li>Add any regional mirror domain in <strong>Allowed XNXX Domains</strong> or <strong>Failover Mirror Origins</strong> above — the app automatically updates <code>cloudflare-worker/relay.js</code>.</li>
                            <li>If your server is in a restricted region (for example UK <code>HTTP 451</code>), add a non-UK relay or proxy in <strong>Proxy &amp; Relay Pool</strong> (<code>#proxies</code>) targeting <code>xnxx</code> or <code>all</code>.</li>
                            <li>Test any video URL in the <strong>Live XNXX Multi-Domain Tester</strong> above. If it fails, check <strong>Diagnostics Logs</strong> (<code>#diagnostics</code>) for the latest <code>XNXX page fetch diagnostic</code> row.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>Troubleshooting Common Errors</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th style="width:210px;">Error / Code</th>
                                    <th>Cause</th>
                                    <th>Fix</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>Unsupported XNXX host</code></td>
                                    <td class="sub">Mirror domain is not in your Allowed Domains list.</td>
                                    <td class="sub">Add it in <strong>Allowed XNXX Domains</strong> above (auto-syncs relays).</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 451</code> / <code>upstream_geo_blocked</code></td>
                                    <td class="sub">Server IP is legally/regionally blocked (e.g. UK Online Safety Act).</td>
                                    <td class="sub">Enable a US, DE, NL, or SG relay/proxy in <code>#proxies</code> for <code>xnxx</code>.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 403</code> (via relay)</td>
                                    <td class="sub">Deployed Cloudflare Worker / VPS relay has an older allowlist.</td>
                                    <td class="sub">Re-deploy <code>cloudflare-worker/relay.js</code>, <code>relay-nodes/server.mjs</code>, or <code>relay-nodes/relay.php</code>.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Copy-Paste API Examples (Placeholder Values)</summary>
                        <pre style="margin:8px 0 0;font-size:0.78rem;line-height:1.6;"># Resolve any XNXX video, mirror, or embedframe URL
curl -X POST "{{ url('/api/xnxx/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_EXAMPLE_KEY" \
  -d '{"url":"https://www.xnxx.com/video-abc123/example-title"}'

# Stream MP4, download full MP4 (live FFmpeg HLS mux), or fetch rewritten HLS playlist
GET {{ url('/api/xnxx/stream') }}?token=SIGNED_TOKEN
GET {{ url('/api/xnxx/download') }}?token=SIGNED_TOKEN
GET {{ url('/api/xnxx/hls') }}?token=SIGNED_TOKEN</pre>
                    </details>
                </div>

                {!! view()->file(resource_path('views/admin/dashboard.submitted-cookies-card.blade.php'), array_merge($__data, ['queuePlatform' => 'xnxx']))->render() !!}
            </section>
