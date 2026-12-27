{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="xhamster" data-title="xHamster Hybrid Video &amp; HLS API Control">
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-label">xHamster API Status</div>
                        <div class="stat-val">{{ !empty($xhamsterSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="sub" style="margin-top:4px;">HLS M3U8: {{ !empty($xhamsterSettings['enable_hls']) ? 'Enabled' : 'Disabled' }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">API Auth Policy</div>
                        <div class="stat-val">{{ !empty($xhamsterSettings['require_api_key']) ? 'Key Required' : 'Follows Global' }}</div>
                        <div class="sub" style="margin-top:4px;">Endpoints: <code>/api/xhamster/*</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">xHamster Rate Limit</div>
                        <div class="stat-val">{{ $xhamsterSettings['rate_limit_per_minute'] }} / min</div>
                        <div class="sub" style="margin-top:4px;">Throttle: <code>xhamster-api</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">xHamster Activity</div>
                        <div class="stat-val">{{ $xhamsterStats['downloaded'] ?? 0 }} saved</div>
                        <div class="sub" style="margin-top:4px;">{{ $xhamsterStats['resolved'] ?? 0 }} resolved &bull; {{ $xhamsterStats['played'] ?? 0 }} played</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>xHamster Hybrid Downloader Settings &amp; API Controls</h2>
                            <div class="sub">Control hybrid MP4 + HLS M3U8 extraction, embed/mirror failover (<code>xhamster.com</code>, <code>xhamster19.com</code>), optional Cookie/UA override, and API security for <code>/api/xhamster/*</code>.</div>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('xhamster.index') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Open /xhamster UI</a>
                            <form method="POST" action="{{ route('admin.xhamster.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.xhamster.settings') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="enabled" value="1" {{ !empty($xhamsterSettings['enabled']) ? 'checked' : '' }}>
                                <span>Enable xHamster Hybrid API (<code>XH_DOWNLOADER_ENABLED</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_hls" value="1" {{ !empty($xhamsterSettings['enable_hls']) ? 'checked' : '' }}>
                                <span>Enable Adaptive HLS M3U8 Extraction (<code>XH_ENABLE_HLS</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ !empty($xhamsterSettings['require_api_key']) ? 'checked' : '' }}>
                                <span>Require API Key on <code>/api/xhamster/*</code> (<code>XH_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="prefer_hd" value="1" {{ !empty($xhamsterSettings['prefer_hd']) ? 'checked' : '' }}>
                                <span>Prefer 4K / 1080p HD Stream First (<code>XH_PREFER_HD</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_embed_fallback" value="1" {{ !empty($xhamsterSettings['enable_embed_fallback']) ? 'checked' : '' }}>
                                <span>Enable Embed Player Fallback (<code>/embed/&lt;id&gt;</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_mirror_fallback" value="1" {{ !empty($xhamsterSettings['enable_mirror_fallback']) ? 'checked' : '' }}>
                                <span>Enable Automatic Mirror Failover (<code>xhamster.com</code> / <code>xhamster19.com</code>)</span>
                            </label>
                        </div>

                        <div class="form-grid" style="margin-bottom:12px;">
                            <div>
                                <label for="xh_rate_limit">xHamster API Rate Limit (req/min)</label>
                                <input type="number" id="xh_rate_limit" name="rate_limit_per_minute" value="{{ $xhamsterSettings['rate_limit_per_minute'] }}" min="1" max="10000" required>
                            </div>
                            <div>
                                <label for="xh_user_agent">Custom xHamster User-Agent (optional)</label>
                                <input type="text" id="xh_user_agent" name="user_agent" value="{{ $xhamsterSettings['user_agent'] ?? '' }}" placeholder="Leave empty to use default desktop UA">
                            </div>
                            <div>
                                <label for="xh_cookie">Optional xHamster Cookie (optional)</label>
                                <input type="password" id="xh_cookie" name="cookie" value="" placeholder="{{ !empty($xhamsterSettings['cookie']) ? 'Configured (enter new cookie to replace)' : 'Optional session cookie' }}">
                                @if (!empty($xhamsterSettings['cookie']))
                                    <label style="display:inline-flex; align-items:center; gap:6px; margin-top:6px; font-size:0.78rem;">
                                        <input type="checkbox" name="clear_cookie" value="1" style="width:auto;"> Clear saved xHamster cookie
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label for="xh_allowed_hosts">Allowed xHamster Hosts (comma or newline separated)</label>
                                <textarea id="xh_allowed_hosts" name="allowed_hosts" placeholder="xhamster.com, xhamster19.com, m.xhamster.com">{{ implode(', ', $xhamsterSettings['allowed_hosts'] ?? []) }}</textarea>
                            </div>
                            <div>
                                <label for="xh_mirror_origins">Failover Mirror Origins (one HTTPS origin per line)</label>
                                <textarea id="xh_mirror_origins" name="mirror_origins" placeholder="https://xhamster.com&#10;https://xhamster19.com">{{ implode("\n", $xhamsterSettings['mirror_origins'] ?? []) }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn-ok" style="margin-top:12px;">Save xHamster API Settings</button>
                    </form>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <h2>Live xHamster Video / Mirror Tester</h2>
                        <div class="sub">Test extraction directly across HTML JSON, embed fallback, and mirrors.</div>
                        <form method="POST" action="{{ route('admin.xhamster.test') }}" style="margin-top:12px;">
                            @csrf
                            <label for="xh_test_url">xHamster, <code>xhamster19.com</code>, Moment, or Embed URL</label>
                            <input type="text" id="xh_test_url" name="xh_test_url" placeholder="https://xhamster.com/videos/..." required>
                            <button type="submit" style="margin-top:10px;">Test xHamster Extraction</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>xHamster Hybrid Endpoints &amp; Live Config</h2>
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
                                    <td><code>POST|GET /api/xhamster/resolve</code></td>
                                    <td>Scope: <code>resolve</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xhamster/stream</code></td>
                                    <td>Scope: <code>stream</code> (Range proxy)</td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xhamster/download</code></td>
                                    <td>Scope: <code>download</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET /api/xhamster/hls</code> &amp; <code>/segment</code></td>
                                    <td>Scope: <code>stream</code> (Signed M3U8 + TS)</td>
                                </tr>
                                <tr>
                                    <td><code>XH_DOWNLOADER_ENABLED</code></td>
                                    <td><code>{{ !empty($xhamsterSettings['enabled']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XH_REQUIRE_API_KEY</code></td>
                                    <td><code>{{ !empty($xhamsterSettings['require_api_key']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XH_COOKIE</code></td>
                                    <td><span class="pill {{ !empty($xhamsterSettings['cookie']) ? 'ok' : 'off' }}">{{ !empty($xhamsterSettings['cookie']) ? 'Configured (masked)' : 'Not set' }}</span></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Beginner Step-by-Step Guide: xHamster Hybrid Setup, Mirrors & Troubleshooting --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: xHamster Setup, <code>XH_COOKIE</code> &amp; Live Hosting Fix</h2>
                            <div class="sub">Complete guide covering numbered mirrors (like <code>xhamster46.desi</code>), optional cookies, UK IP restrictions, and troubleshooting via <strong>Diagnostics Logs</strong>.</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Quick Setup in 4 Steps (Mirrors &amp; Embed Fallbacks)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>Keep <strong>Enable xHamster API</strong>, <strong>Enable HLS (M3U8)</strong>, <strong>Embed Fallback</strong>, and <strong>Mirror Fallback</strong> turned <strong>ON</strong>.</li>
                            <li>Numbered official mirrors like <code>xhamster19.com</code>, <code>xhamster42.com</code>, and <code>xhamster46.desi</code> are <strong>automatically supported</strong> by both the parser and <code>cloudflare-worker/relay.js</code>.</li>
                            <li>Paste any video, moment, or embed URL into the <strong>Live xHamster Video / Mirror Tester</strong> above and click <strong>Test xHamster Extraction</strong>.</li>
                            <li>If it fails on live hosting, open <strong>Diagnostics Logs</strong> (<code>#diagnostics</code>) and read the newest <code>xHamster page fetch diagnostic</code> row — it shows <code>http_status</code>, <code>via_relay</code>, <code>sources_keys</code>, <code>has_m3u8</code>, and <code>soft_block</code>.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>How to Copy an Optional <code>XH_COOKIE</code> (Helps With Age-Gated Videos)</summary>
                        <div style="display:flex;flex-direction:column;gap:10px;padding-top:6px;">
                            <div style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);border-radius:10px;padding:10px 12px;font-size:0.82rem;line-height:1.55;">
                                <strong>Auto-default:</strong> Even with <code>XH_COOKIE</code> empty, the extractor automatically sends <code>age_verified=1; lang=en</code>. Only add a custom cookie from a spare verified account if your hosting IP requires session verification. Do <strong>not</strong> log out after copying.
                            </div>
                            <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                <li>Open your working mirror (e.g. <code>xhamster19.com</code> or <code>xhamster46.desi</code>) and pass any 18+ prompt (or sign in to a spare account).</li>
                                <li>Press <code>F12</code> &rarr; <strong>Network</strong> &rarr; reload (<code>F5</code>) &rarr; click the video page request &rarr; <strong>Request Headers</strong> &rarr; copy the <strong><code>cookie:</code></strong> value.</li>
                                <li>Example format to paste into <strong>Optional Cookie</strong> above:
                                    <pre style="margin:6px 0 0;font-size:0.78rem;">age_verified=1; lang=en; prs=EXAMPLE_PRS_TOKEN; uid=EXAMPLE_UID</pre>
                                </li>
                            </ol>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Troubleshooting Live Server Errors (UK IPs, HTTP 410, 503 &amp; <code>sources_keys: null</code>)</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th style="width:200px;">Diagnostic / Error</th>
                                    <th>What It Means</th>
                                    <th>Best Fix</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>sources_keys: null</code> &amp; <code>has_m3u8: false</code></td>
                                    <td class="sub">Real page returned (<code>HTTP 200</code>), but video URLs were stripped (common on <strong>UK hosting IPs</strong>).</td>
                                    <td class="sub">Add a <strong>non-UK HTTP proxy</strong> in <strong>Proxy &amp; Runtime</strong> (Germany, Netherlands, Singapore, US, India) or a verified <code>XH_COOKIE</code>.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 410</code> (direct)</td>
                                    <td class="sub">xHamster blocked the shared hosting server's datacenter IP.</td>
                                    <td class="sub">Configure a non-UK <code>TERABOX_HTTP_PROXY</code> or try another mirror domain.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 503</code> / <code>530</code> (via relay)</td>
                                    <td class="sub">xHamster actively rejected Cloudflare Workers edge traffic.</td>
                                    <td class="sub">Use a private non-UK VPS HTTP proxy instead of Cloudflare Workers for xHamster.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 403</code> (via relay)</td>
                                    <td class="sub">Older <code>relay.js</code> deployed on Cloudflare does not allow that mirror (e.g. <code>xhamster46.desi</code>).</td>
                                    <td class="sub">Re-deploy the latest <code>cloudflare-worker/relay.js</code> from this repo to Cloudflare.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 401</code> (via relay)</td>
                                    <td class="sub"><code>RELAY_SECRET</code> in Cloudflare doesn't match <strong>Relay Secret</strong> in <code>#domains</code>.</td>
                                    <td class="sub">Copy the exact same secret into both Cloudflare Worker and <strong>Admin &rarr; Domains &amp; Cloudflare</strong>.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Copy-Paste API Examples (xHamster Hybrid MP4 &amp; HLS)</summary>
                        <pre style="margin:8px 0 0;font-size:0.78rem;line-height:1.6;"># Resolve any xHamster video, mirror, moment, or embed
curl -X POST "{{ url('/api/xhamster/resolve') }}" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://xhamster19.com/videos/example-video-xhTG9Ta"}'

# Stream MP4, download full MP4, or play rewritten HLS M3U8
GET {{ url('/api/xhamster/stream') }}?token=SIGNED_TOKEN
GET {{ url('/api/xhamster/download') }}?token=SIGNED_TOKEN
GET {{ url('/api/xhamster/hls') }}?token=SIGNED_TOKEN</pre>
                    </details>
                </div>
                {!! view()->file(resource_path('views/admin/dashboard.submitted-cookies-card.blade.php'), array_merge($__data, ['queuePlatform' => 'xhamster']))->render() !!}
            </section>

            {{-- SECTION: LIVE TESTER & .ENV --}}
            <section class="section-panel" data-section-panel="tester" data-title="Live Share Tester & .env Sync">
                <div class="grid-2">
                    <div class="card">
                        <h2>Live Share URL Tester</h2>
                        <div class="sub">Test cookie resolution directly against TeraBox (bypasses cache).</div>
                        <form method="POST" action="{{ route('admin.test_share') }}" style="margin-top:12px;">
                            @csrf
                            <label for="test_url">TeraBox Share URL</label>
                            <input type="text" id="test_url" name="test_url" placeholder="https://terabox.com/s/1..." required>
                            <button type="submit" style="margin-top:10px;">Test Resolve</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Sync &amp; Preview <code>.env</code></h2>
                                <div class="sub">Write active database settings back into <code>.env</code>.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.settings.sync_env') }}">
                                @csrf
                                <button type="submit" class="btn-ok btn-sm">Sync Settings to .env</button>
                            </form>
                        </div>
                        <details class="collapse-box" open>
                            <summary>View Equivalent <code>.env</code> Block</summary>
                            <pre>@foreach ($envValues as $k => $v){{ $k }}={{ str_contains($v, ' ') || str_contains($v, '|') ? '"'.$v.'"' : $v }}
@endforeach</pre>
                        </details>
                    </div>
                </div>
            </section>

            {{-- SECTION: USERS & APPROVALS --}}
