{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- SECTION: SELF-HOSTED YT-DLP ENGINE --}}
            <section class="section-panel" data-section-panel="ytdlp" data-title="Self-Hosted yt-dlp Engine &amp; Docs">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Engine Status</div>
                        <div class="stat-val" id="ydStatReady">{{ !empty($ytdlpStatus['ready']) ? 'Ready' : (!empty($ytdlpStatus['enabled']) ? 'Missing Bin' : 'Disabled') }}</div>
                        <div class="stat-sub">Mode: <code id="ydStatMode">{{ $ytdlpSettings['mode'] ?? 'fallback' }}</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Binary &amp; Version</div>
                        <div class="stat-val" id="ydStatVersion">{{ $ytdlpStatus['version'] ?? 'Not Found' }}</div>
                        <div class="stat-sub" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" id="ydStatPath">{{ $ytdlpStatus['binary_path'] ?? 'Place in bin/yt-dlp' }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">JS Runtime / PO-Token</div>
                        <div class="stat-val" id="ydStatJs">{{ $ytdlpStatus['js_runtime'] ?? 'None' }}</div>
                        <div class="stat-sub">PO-Token: <code>{{ !empty($ytdlpSettings['pot_provider_url']) ? 'Configured' : 'Not Set' }}</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Log Summary</div>
                        <div class="stat-val">{{ $ytdlpLogs['total'] ?? 0 }}</div>
                        <div class="stat-sub">{{ $ytdlpLogs['info'] ?? 0 }} ok &bull; {{ $ytdlpLogs['warnings'] ?? 0 }} warn &bull; {{ $ytdlpLogs['errors'] ?? 0 }} err</div>
                    </div>
                </div>

                <div class="card" style="margin-top:16px; border-color:rgba(56,189,248,0.35);">
                    <h2 style="margin-bottom:6px;">What Is <code>yt-dlp</code>? (100% Your Own API — Zero Paid Services)</h2>
                    <div class="muted" style="line-height:1.6;">
                        <strong><code>yt-dlp</code> is NOT a paid API and NOT a third-party service.</strong>
                        It is a <strong>free, open-source helper program</strong> (just like <code>ffmpeg</code>) that runs locally inside <strong>your own server</strong>.
                        Zero API keys, zero monthly fees, zero rate-limit quotas from another company. Your existing routes (<code>/api/youtube/*</code>, <code>/api/xhamster/*</code>, <code>/api/xnxx/*</code>, <code>/api/instagram/*</code>, <code>/api/twitter/*</code>), API keys (<code>hoa_live_...</code>), player, and Download Manager stay 100% unchanged.
                    </div>
                </div>

                <div class="grid-2" style="margin-top:16px;">
                    {{-- Controls & Settings --}}
                    <div class="card">
                        <h2>1. Engine Controls &amp; Settings</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Changes save immediately to <code>terabox_settings</code> (no DB migration needed). When disabled or missing binary, pure PHP runs with <strong>zero overhead</strong>.
                        </div>

                        <form method="POST" action="{{ route('admin.ytdlp.settings') }}">
                            @csrf
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <label class="check">
                                    <input type="checkbox" name="enabled" value="1" {{ !empty($ytdlpSettings['enabled']) ? 'checked' : '' }}>
                                    <strong>Enable self-hosted <code>yt-dlp</code> engine</strong> (master switch)
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="use_proxy_pool" value="1" {{ !empty($ytdlpSettings['use_proxy_pool']) ? 'checked' : '' }}>
                                    Forward healthy non-relay proxy from <strong>Proxy Pool</strong> / legacy <code>TERABOX_HTTP_PROXY</code>
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="use_platform_cookies" value="1" {{ !empty($ytdlpSettings['use_platform_cookies']) ? 'checked' : '' }}>
                                    Forward saved platform cookies via temporary <code>0600</code> file (auto-deleted immediately)
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="auto_geo_bypass" value="1" {{ !empty($ytdlpSettings['auto_geo_bypass']) ? 'checked' : '' }}>
                                    Pass <code>--geo-bypass</code> (helps soft region checks; does not bypass hard UK 451 IP bans)
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="use_impersonate" value="1" {{ !empty($ytdlpSettings['use_impersonate']) ? 'checked' : '' }}>
                                    Pass <code>--impersonate</code> when <code>curl_cffi</code> is available (matches real browser TLS fingerprint; safe no-op if absent)
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="log_enabled" value="1" {{ !empty($ytdlpSettings['log_enabled']) ? 'checked' : '' }}>
                                    Write redacted execution logs to <code>storage/logs/ytdlp.log</code>
                                </label>
                            </div>

                            <label for="ydMode">Execution Mode</label>
                            <select id="ydMode" name="mode" style="margin-bottom:12px;">
                                @foreach ($ytdlpModes as $m)
                                    <option value="{{ $m }}" {{ ($ytdlpSettings['mode'] ?? 'fallback') === $m ? 'selected' : '' }}>
                                        {{ strtoupper($m) }}
                                        @if ($m === 'fallback') &mdash; Pure PHP first, yt-dlp only if PHP fails (Recommended) @endif
                                        @if ($m === 'always') &mdash; yt-dlp first, pure PHP fallback if yt-dlp fails @endif
                                        @if ($m === 'off') &mdash; Completely off (never spawn binary) @endif
                                    </option>
                                @endforeach
                            </select>

                            <label style="margin-bottom:6px; display:block;">Enabled Platforms</label>
                            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                                @foreach ($ytdlpPlatforms as $plat)
                                    <label class="check" style="background:rgba(15,23,42,0.55); padding:5px 9px; border-radius:8px; border:1px solid rgba(148,163,184,0.2);">
                                        <input type="checkbox" name="platforms[]" value="{{ $plat }}" {{ in_array($plat, $ytdlpSettings['platforms'] ?? [], true) ? 'checked' : '' }}>
                                        <span>{{ ucfirst($plat) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="grid-2" style="margin-bottom:10px;">
                                <div>
                                    <label for="ydBinPath">Custom Binary Path (optional)</label>
                                    <input type="text" id="ydBinPath" name="binary_path" value="{{ $ytdlpSettings['binary_path'] ?? '' }}" placeholder="Auto-detect bin/yt-dlp">
                                </div>
                                <div>
                                    <label for="ydTimeout">Timeout (seconds, 10&ndash;180)</label>
                                    <input type="number" id="ydTimeout" name="timeout" min="10" max="180" value="{{ (int) ($ytdlpSettings['timeout'] ?? 45) }}">
                                </div>
                            </div>

                            <div class="grid-2" style="margin-bottom:10px;">
                                <div>
                                    <label for="ydJsRuntime">JS Runtime Override (optional)</label>
                                    <input type="text" id="ydJsRuntime" name="js_runtime" value="{{ $ytdlpSettings['js_runtime'] ?? '' }}" placeholder="Auto: deno, node, bun">
                                </div>
                                <div>
                                    <label for="ydMaxLogs">Max Log Entries (20&ndash;500)</label>
                                    <input type="number" id="ydMaxLogs" name="max_log_entries" min="20" max="500" value="{{ (int) ($ytdlpSettings['max_log_entries'] ?? 150) }}">
                                </div>
                            </div>

                            <div class="grid-2" style="margin-bottom:12px;">
                                <div>
                                    <label for="ydPotUrl">PO-Token Provider URL (optional)</label>
                                    <input type="url" id="ydPotUrl" name="pot_provider_url" value="{{ $ytdlpSettings['pot_provider_url'] ?? '' }}" placeholder="http://127.0.0.1:4416">
                                    <div class="muted" style="font-size:11px; margin-top:3px;">Example: <code>http://127.0.0.1:4416</code>. Leave blank if you do not run a PO-Token helper.</div>
                                </div>
                                <div>
                                    <label for="ydClients">YouTube Player Clients (optional)</label>
                                    <input type="text" id="ydClients" name="player_clients" value="{{ $ytdlpSettings['player_clients'] ?? '' }}" placeholder="Leave blank for yt-dlp default">
                                    <div class="muted" style="font-size:11px; margin-top:3px;">Example: <code>ios,android_vr</code>. Blank uses yt-dlp defaults.</div>
                                </div>
                            </div>

                            <div style="margin-bottom:12px;">
                                <label for="ydImpersonate">TLS Impersonate Target (optional, requires <code>curl_cffi</code>)</label>
                                <input type="text" id="ydImpersonate" name="impersonate" value="{{ $ytdlpSettings['impersonate'] ?? '' }}" placeholder="chrome (default when enabled)">
                                <div class="muted" style="font-size:11px; margin-top:3px;">Safe example: <code>chrome</code> or <code>chrome-131</code>. Only applied when the preflight table reports <code>curl_cffi</code> Ready. Leaving blank defaults to <code>chrome</code> when the checkbox above is on.</div>
                            </div>

                            <div class="row-actions" style="flex-wrap:wrap; gap:8px;">
                                <button type="submit" class="btn-ok">Save yt-dlp Settings</button>
                                <button type="button" class="btn-sec btn-sm" id="ydInstallBtn">Install Official Binary</button>
                                <button type="button" class="btn-sec btn-sm" id="ydProbeBtn">Refresh Probe</button>
                                <button type="button" class="btn-sec btn-sm" id="ydUpdateBtn">Update Binary (<code>yt-dlp -U</code>)</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.ytdlp.reset') }}" style="margin-top:10px;">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Reset to Defaults</button>
                        </form>
                        <div id="ydActionOut" class="muted" style="margin-top:10px; font-size:12px;"></div>
                    </div>

                    {{-- Preflight Health Table + Live Tester --}}
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div class="card">
                            <h2>2. System Preflight Check</h2>
                            <div class="muted" style="margin-bottom:10px;">
                                Quick health check showing what your current hosting supports right now.
                            </div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Requirement</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody id="ydPreflightBody">
                                    <tr>
                                        <td>PHP <code>proc_open()</code></td>
                                        @php
                                            $poEnabled = !empty($ytdlpStatus['proc_open']);
                                            $poSpawn = !empty($ytdlpStatus['proc_open_spawn']);
                                        @endphp
                                        <td><span class="pill {{ $poEnabled && $poSpawn ? 'ok' : 'bad' }}">{{ ! $poEnabled ? 'Disabled' : ($poSpawn ? 'Enabled' : 'Blocked') }}</span></td>
                                        <td class="muted">{{ ! $poEnabled ? 'Blocked by php.ini disable_functions' : ($poSpawn ? 'Verified: can spawn helper binaries' : 'OS/host sandbox blocks proc_open() spawning (common on 20i/StackCP)') }}</td>
                                    </tr>
                                    <tr>
                                        <td><code>yt-dlp</code> Binary</td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['binary_path']) ? 'ok' : (!empty($ytdlpStatus['binary_not_executable']) ? 'bad' : 'warn') }}">{{ !empty($ytdlpStatus['binary_path']) ? 'Found' : (!empty($ytdlpStatus['binary_not_executable']) ? 'No Exec' : 'Missing') }}</span></td>
                                        <td class="muted"><code>{{ $ytdlpStatus['binary_path'] ?? ($ytdlpStatus['binary_not_executable'] ? $ytdlpStatus['binary_not_executable'].' (not executable)' : 'bin/yt-dlp') }}</code></td>
                                    </tr>
                                    <tr>
                                        <td><code>yt-dlp</code> Version</td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['version']) ? 'ok' : 'warn' }}">{{ $ytdlpStatus['version'] ?? 'Unknown' }}</span></td>
                                        <td class="muted">Update monthly via <code>yt-dlp -U</code></td>
                                    </tr>
                                    <tr>
                                        <td>JS Runtime</td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['js_runtime']) ? 'ok' : 'warn' }}">{{ $ytdlpStatus['js_runtime'] ?? 'Not Found' }}</span></td>
                                        <td class="muted">Recommended: <code>deno</code> or <code>node</code> for YT challenges</td>
                                    </tr>
                                    <tr>
                                        <td><code>curl_cffi</code> TLS Impersonate</td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['impersonate_ready']) ? 'ok' : 'warn' }}">{{ !empty($ytdlpStatus['impersonate_ready']) ? 'Ready' : 'Optional' }}</span></td>
                                        <td class="muted">Enables <code>--impersonate chrome</code> for strict TLS checks</td>
                                    </tr>
                                    <tr>
                                        <td>Server <code>ffmpeg</code></td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['ffmpeg_ready']) ? 'ok' : 'warn' }}">{{ !empty($ytdlpStatus['ffmpeg_ready']) ? 'Ready' : 'Optional' }}</span></td>
                                        <td class="muted">Merges 1080p/4K + converts MP3 on server</td>
                                    </tr>
                                    <tr>
                                        <td>Temp Cookie Dir</td>
                                        <td><span class="pill {{ !empty($ytdlpStatus['tmp_writable']) ? 'ok' : 'bad' }}">{{ !empty($ytdlpStatus['tmp_writable']) ? 'Writable' : 'Read-only' }}</span></td>
                                        <td class="muted"><code>storage/app/ytdlp-tmp</code> (auto-cleaned)</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="card">
                            <h2>3. Live Extraction Tester</h2>
                            <div class="muted" style="margin-bottom:10px;">
                                Runs <code>yt-dlp --dump-json</code> directly on a URL and reports timing, format count, and redacted stderr without touching live user cache.
                            </div>
                            <div class="grid-2" style="margin-bottom:10px;">
                                <div>
                                    <label for="ydTestUrl">Test Media URL</label>
                                    <input type="url" id="ydTestUrl" placeholder="https://www.youtube.com/watch?v=EXAMPLE_ID">
                                </div>
                                <div>
                                    <label for="ydTestPlatform">Platform</label>
                                    <select id="ydTestPlatform">
                                        @foreach ($ytdlpPlatforms as $plat)
                                            <option value="{{ $plat }}">{{ ucfirst($plat) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <button type="button" class="btn-ok btn-sm" id="ydTestBtn">Run Live yt-dlp Test</button>
                            <pre id="ydTestResult" style="display:none; margin-top:10px; max-height:260px; overflow:auto; font-size:11.5px; background:#070d1c; border:1px solid rgba(148,163,184,0.22); border-radius:8px; padding:10px; color:#cbd5e1; white-space:pre-wrap;"></pre>
                        </div>
                    </div>
                </div>

                {{-- Dedicated Redacted Logs --}}
                <div class="card" style="margin-top:16px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                        <div>
                            <h2 style="margin:0;">4. Dedicated <code>yt-dlp</code> Diagnostic Logs</h2>
                            <div class="muted">Stored at <code>storage/logs/ytdlp.log</code> &mdash; proxy passwords, cookies, and PO tokens are automatically masked.</div>
                        </div>
                        <div class="row-actions">
                            <select id="ydLogFilter" style="width:auto; padding:5px 10px; font-size:12px;">
                                <option value="ALL">All Levels</option>
                                <option value="INFO">INFO</option>
                                <option value="WARNING">WARNING</option>
                                <option value="ERROR">ERROR</option>
                            </select>
                            <form method="POST" action="{{ route('admin.ytdlp.logs.clear') }}">
                                @csrf
                                <button type="submit" class="btn-bad btn-sm">Clear Logs</button>
                            </form>
                        </div>
                    </div>

                    @if (empty($ytdlpLogs['entries']))
                        <div class="muted" style="padding:14px 4px;">No <code>yt-dlp</code> log entries recorded yet. Save settings, refresh probe, or run a live test above to generate entries.</div>
                    @else
                        <div style="overflow-x:auto;">
                            <table id="ydLogsTable">
                                <thead>
                                    <tr>
                                        <th>Timestamp (UTC)</th>
                                        <th>Level</th>
                                        <th>Platform</th>
                                        <th>Action</th>
                                        <th>Time</th>
                                        <th>Message &amp; Redacted Context</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($ytdlpLogs['entries'] as $entry)
                                        @php
                                            $lvl = strtoupper((string) ($entry['level'] ?? 'INFO'));
                                            $pillCls = $lvl === 'ERROR' ? 'bad' : ($lvl === 'WARNING' ? 'warn' : 'ok');
                                        @endphp
                                        <tr data-level="{{ $lvl }}">
                                            <td style="white-space:nowrap; font-size:11.5px;">{{ $entry['ts'] ?? '-' }}</td>
                                            <td><span class="pill {{ $pillCls }}">{{ $lvl }}</span></td>
                                            <td><code>{{ $entry['platform'] ?? 'system' }}</code></td>
                                            <td><code>{{ $entry['action'] ?? '-' }}</code></td>
                                            <td style="white-space:nowrap;">{{ isset($entry['duration_ms']) && $entry['duration_ms'] !== null ? $entry['duration_ms'].' ms' : '-' }}</td>
                                            <td style="font-size:12px; max-width:520px; word-break:break-word;">
                                                {{ $entry['message'] ?? '' }}
                                                @if (!empty($entry['context']))
                                                    <div class="muted" style="font-size:11px; margin-top:2px;"><code>{{ json_encode($entry['context'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code></div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Beginner-Friendly Complete Documentation --}}
                <div class="card" style="margin-top:16px;">
                    <h2>5. Beginner Setup &amp; Documentation Guide</h2>
                    <div class="muted" style="margin-bottom:14px;">Step-by-step instructions for every setting above. All examples use safe fake placeholders &mdash; never paste real cookies or passwords in screenshots or tickets.</div>

                    <details open style="margin-bottom:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">A. Mode Guide &mdash; Which Execution Mode Should I Pick?</summary>
                        <ul style="margin:10px 0 0 18px; line-height:1.65; color:#cbd5e1; font-size:13px;">
                            <li><strong><code>fallback</code> (Recommended):</strong> Your existing fast pure-PHP extractor runs first. <code>yt-dlp</code> runs <strong>only</strong> when pure PHP gets zero streams (e.g. YouTube PO-Token 403, ciphered formats, or changed xHamster player layout).</li>
                            <li><strong><code>always</code>:</strong> Tries <code>yt-dlp</code> first for the checked platforms, falling back to pure PHP if <code>yt-dlp</code> fails. Best on a dedicated VPS with fast CPU + <code>bgutil</code> PO-Token server.</li>
                            <li><strong><code>off</code>:</strong> Never spawns the binary. Same as unchecking the master switch.</li>
                        </ul>
                    </details>

                    <details style="margin-bottom:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">B. Shared Hosting Setup (cPanel / SSH Terminal &mdash; No Root Needed)</summary>
                        <ol style="margin:10px 0 0 18px; line-height:1.7; color:#cbd5e1; font-size:13px;">
                            <li>Check the <strong>System Preflight Check</strong> table above: <code>PHP proc_open()</code> must show <span class="pill ok">Enabled</span>. If it says <span class="pill bad">Disabled</span>, shared hosting blocks binaries (ask support or move to a small VPS later).</li>
                            <li>Open cPanel <strong>Terminal</strong> / SSH, go to your project folder, and place the official Linux binary inside <code>bin/yt-dlp</code>:
<pre style="margin:6px 0; background:#070d1c; border:1px solid rgba(148,163,184,0.2); border-radius:8px; padding:9px; overflow-x:auto; color:#93c5fd;">mkdir -p bin
curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp_linux -o bin/yt-dlp
chmod +x bin/yt-dlp
./bin/yt-dlp --version</pre>
                            </li>
                            <li>Leave <strong>Custom Binary Path</strong> blank (auto-detects <code>bin/yt-dlp</code>), check <strong>Enable</strong>, choose <code>fallback</code>, and click <strong>Save yt-dlp Settings</strong>.</li>
                            <li>Click <strong>Refresh Probe</strong> &mdash; status should flip to <span class="pill ok">Ready</span>.</li>
                        </ol>
                    </details>

                    <details style="margin-bottom:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">C. Linux VPS Setup (Best Fix for YouTube PO-Token 403 &amp; 4K/MP3)</summary>
                        <ol style="margin:10px 0 0 18px; line-height:1.7; color:#cbd5e1; font-size:13px;">
                            <li>Install <code>yt-dlp</code>, <code>ffmpeg</code>, and a JS runtime (<code>deno</code> or <code>node</code>):
<pre style="margin:6px 0; background:#070d1c; border:1px solid rgba(148,163,184,0.2); border-radius:8px; padding:9px; overflow-x:auto; color:#93c5fd;">sudo apt update &amp;&amp; sudo apt install -y ffmpeg python3 curl
sudo curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp
sudo chmod a+rx /usr/local/bin/yt-dlp
yt-dlp --version</pre>
                            </li>
                            <li><strong>Optional PO-Token Provider (fixes strict <code>HTTP 403 text/plain</code> videos):</strong> Run self-hosted <code>bgutil-ytdlp-pot-provider</code> bound strictly to localhost (never expose publicly!), e.g.:
<pre style="margin:6px 0; background:#070d1c; border:1px solid rgba(148,163,184,0.2); border-radius:8px; padding:9px; overflow-x:auto; color:#93c5fd;"># After starting bgutil HTTP server locally on port 4416:
# Paste in "PO-Token Provider URL" above:
http://127.0.0.1:4416</pre>
                            </li>
                            <li>Keep <strong>Update Binary</strong> clicked monthly so YouTube extractor patches stay fresh.</li>
                        </ol>
                    </details>

                    <details style="margin-bottom:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">D. Windows Local Dev PC Setup (Free, $0/month)</summary>
                        <ol style="margin:10px 0 0 18px; line-height:1.7; color:#cbd5e1; font-size:13px;">
                            <li>Install via PowerShell:
<pre style="margin:6px 0; background:#070d1c; border:1px solid rgba(148,163,184,0.2); border-radius:8px; padding:9px; overflow-x:auto; color:#93c5fd;">winget install yt-dlp.yt-dlp
winget install Gyan.FFmpeg</pre>
                            </li>
                            <li>Restart PowerShell, then click <strong>Refresh Probe</strong> here &mdash; HOA Downloader auto-detects <code>yt-dlp</code> from Windows PATH or <code>bin/yt-dlp.exe</code>.</li>
                        </ol>
                    </details>

                    <details style="margin-bottom:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">E. Proxy, Cookie &amp; Security Notes (Safe Fake Examples)</summary>
                        <ul style="margin:10px 0 0 18px; line-height:1.65; color:#cbd5e1; font-size:13px;">
                            <li><strong>Proxy forwarding:</strong> Only HTTP/SOCKS5 proxies from <code>/admin#proxies</code> (not Cloudflare Worker relay URLs) are passed to <code>--proxy</code>. Example format: <code>http://YOUR_USER:YOUR_PASS@proxy.example.com:8080</code>. Passwords are always masked as <code>YOUR_USER:****@host</code> in logs.</li>
                            <li><strong>Cookie safety:</strong> When enabled, cookies from <code>/admin#youtube</code>, <code>/admin#xhamster</code>, or <code>/admin#facebook</code> are written into a random file inside <code>storage/app/ytdlp-tmp/</code> with permission <code>0600</code> and <strong>deleted immediately</strong> inside <code>finally {}</code> when the command finishes.</li>
                            <li><strong>Zero shell injection:</strong> Commands run using PHP array <code>proc_open([...])</code> with <code>--</code> before the user URL &mdash; never concatenated into a shell string.</li>
                        </ul>
                    </details>

                    <details style="background:rgba(15,23,42,0.5); border:1px solid rgba(148,163,184,0.18); border-radius:10px; padding:12px 14px;">
                        <summary style="cursor:pointer; font-weight:700; color:#e2e8f0;">F. Troubleshooting Table (Logs &amp; Common Errors)</summary>
                        <table style="margin-top:10px;">
                            <thead>
                                <tr>
                                    <th>Symptom / Error</th>
                                    <th>Real Cause</th>
                                    <th>How to Fix</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>PHP proc_open() is disabled</code></td>
                                    <td>Shared hosting blocks spawning external binaries in <code>php.ini</code></td>
                                    <td>Ask host to enable <code>proc_open</code>, or use pure PHP + extension on shared hosting / move to a VPS</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 403 / PO-Token / Sign in to confirm you're not a bot</code></td>
                                    <td>YouTube BotGuard / PO-Token gate on datacenter IP</td>
                                    <td>Add a throwaway YT cookie in <code>/admin#youtube</code>, install a JS runtime (<code>node</code>/<code>deno</code>), and/or run <code>bgutil</code> on <code>http://127.0.0.1:4416</code></td>
                                </tr>
                                <tr>
                                    <td><code>xHamster HTTP 451</code></td>
                                    <td>Server IP is in a restricted country (e.g. UK Online Safety Act)</td>
                                    <td><code>yt-dlp</code> cannot bypass IP law blocks alone &mdash; attach a non-UK HTTP/SOCKS5 proxy (<code>US</code>, <code>DE</code>, <code>NL</code>, <code>SG</code>) in <code>/admin#proxies</code></td>
                                </tr>
                                <tr>
                                    <td><code>Process timed out after 45s</code></td>
                                    <td>Slow proxy or large playlist/network stall</td>
                                    <td>Increase Timeout (e.g. <code>60&ndash;90s</code>) or disable slow proxies in <code>/admin#proxies</code></td>
                                </tr>
                                <tr>
                                    <td><code>yt-dlp</code> suddenly fails on YT after working</td>
                                    <td>YouTube rotated player JS/cipher rules</td>
                                    <td>Click <strong>Update Binary (<code>yt-dlp -U</code>)</strong> above and re-test</td>
                                </tr>
                            </tbody>
                        </table>
                    </details>
                </div>
            </section>

            <script>
                (() => {
                    const csrf = '{{ csrf_token() }}';
                    const outEl = document.getElementById('ydActionOut');
                    const installBtn = document.getElementById('ydInstallBtn');
                    const probeBtn = document.getElementById('ydProbeBtn');
                    const updBtn = document.getElementById('ydUpdateBtn');
                    const testBtn = document.getElementById('ydTestBtn');
                    const testUrl = document.getElementById('ydTestUrl');
                    const testPlat = document.getElementById('ydTestPlatform');
                    const testRes = document.getElementById('ydTestResult');
                    const logFilter = document.getElementById('ydLogFilter');

                    if (logFilter) {
                        logFilter.addEventListener('change', () => {
                            const val = logFilter.value;
                            document.querySelectorAll('#ydLogsTable tbody tr').forEach((tr) => {
                                tr.style.display = (val === 'ALL' || tr.dataset.level === val) ? '' : 'none';
                            });
                        });
                    }

                    async function postJson(url, body = {}) {
                        const resp = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                            body: JSON.stringify(body),
                        });
                        return { ok: resp.ok, json: await resp.json().catch(() => ({})) };
                    }

                    if (installBtn) {
                        installBtn.addEventListener('click', async () => {
                            installBtn.disabled = true;
                            if (outEl) outEl.textContent = 'Downloading official yt-dlp binary for this OS into bin/ (may take 15-60s)...';
                            const { ok, json } = await postJson('{{ route('admin.ytdlp.install') }}');
                            installBtn.disabled = false;
                            if (outEl) {
                                outEl.textContent = `${ok ? 'Installed' : 'Install failed'} (${json.duration_ms || 0} ms) — ${json.message || 'Done.'}`;
                            }
                            if (ok) {
                                const setTxt = (id, v) => { const n = document.getElementById(id); if (n) n.textContent = v; };
                                setTxt('ydStatVersion', json.version || 'Installed');
                                setTxt('ydStatPath', json.path || 'bin/yt-dlp');
                                if (probeBtn) probeBtn.click();
                            }
                        });
                    }

                    if (probeBtn) {
                        probeBtn.addEventListener('click', async () => {
                            probeBtn.disabled = true;
                            if (outEl) outEl.textContent = 'Probing yt-dlp binary, version & JS runtime...';
                            const { ok, json } = await postJson('{{ route('admin.ytdlp.probe') }}');
                            probeBtn.disabled = false;
                            if (ok && json.status) {
                                const s = json.status;
                                const setTxt = (id, v) => { const n = document.getElementById(id); if (n) n.textContent = v; };
                                setTxt('ydStatReady', s.ready ? 'Ready' : (s.enabled ? 'Missing Bin' : 'Disabled'));
                                setTxt('ydStatMode', s.mode || 'fallback');
                                setTxt('ydStatVersion', s.version || 'Not Found');
                                setTxt('ydStatPath', s.binary_path || 'Place in bin/yt-dlp');
                                setTxt('ydStatJs', s.js_runtime || 'None');
                                if (outEl) outEl.textContent = `Probe complete: ${s.ready ? 'Ready' : 'Not ready'} (binary: ${s.binary_path || 'none'}, js: ${s.js_runtime || 'none'}). Reload page to refresh preflight table.`;
                            } else if (outEl) {
                                outEl.textContent = 'Probe failed.';
                            }
                        });
                    }

                    if (updBtn) {
                        updBtn.addEventListener('click', async () => {
                            updBtn.disabled = true;
                            if (outEl) outEl.textContent = 'Running yt-dlp -U (may take up to 60s)...';
                            const { ok, json } = await postJson('{{ route('admin.ytdlp.update') }}');
                            updBtn.disabled = false;
                            if (outEl) {
                                outEl.textContent = `${ok ? 'Updated' : 'Update failed'} (${json.duration_ms || 0} ms) — ${json.version ? 'v' + json.version + ': ' : ''}${json.output || ''}`;
                            }
                        });
                    }

                    if (testBtn) {
                        testBtn.addEventListener('click', async () => {
                            const u = (testUrl?.value || '').trim();
                            if (!u) {
                                testRes.style.display = 'block';
                                testRes.textContent = 'Please paste an http:// or https:// test URL first.';
                                return;
                            }
                            testBtn.disabled = true;
                            testRes.style.display = 'block';
                            testRes.textContent = 'Running yt-dlp --dump-json...';
                            const { json } = await postJson('{{ route('admin.ytdlp.test') }}', { url: u, platform: testPlat?.value || 'youtube' });
                            testBtn.disabled = false;
                            testRes.textContent = JSON.stringify(json, null, 2);
                        });
                    }
                })();
            </script>
