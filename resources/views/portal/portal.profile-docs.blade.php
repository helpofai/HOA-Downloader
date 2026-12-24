            <section class="section-panel" data-section-panel="profile" data-title="Edit Profile &amp; Account Settings">
                <div class="grid-2">
                    <div class="card">
                        <h2>Edit Profile</h2>
                        <div class="sub" style="margin-bottom:12px;">Update your display name and login email address.</div>
                        <form method="POST" action="{{ route('portal.profile.update') }}">
                            @csrf
                            <div style="margin-bottom:12px;">
                                <label for="profileName">Full Name</label>
                                <input type="text" id="profileName" name="name" value="{{ old('name', $user->name) }}" required>
                            </div>
                            <div style="margin-bottom:12px;">
                                <label for="profileEmail">Email Address</label>
                                <input type="email" id="profileEmail" name="email" value="{{ old('email', $user->email) }}" required>
                            </div>
                            <button type="submit" class="btn-ok">Save Profile</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>Account Security &amp; Change Password</h2>
                        <div class="sub" style="margin-bottom:12px;">Use at least 8 characters with both letters and numbers.</div>
                        <form method="POST" action="{{ route('portal.password.update') }}">
                            @csrf
                            <div style="margin-bottom:10px;">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            <div class="form-grid">
                                <div>
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="password" required>
                                </div>
                                <div>
                                    <label for="password_confirmation">Confirm New Password</label>
                                    <input type="password" id="password_confirmation" name="password_confirmation" required>
                                </div>
                            </div>
                            <button type="submit" class="btn-sec" style="margin-top:12px;">Update Password</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <h2>Recent Account Security Log</h2>
                    <div class="sub">Latest authentication, profile, and API key actions on your account.</div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Event</th>
                                <th>IP Address</th>
                                <th>Details</th>
                                <th>Time</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($auditLogs as $log)
                                <tr>
                                    <td><code>{{ $log->event }}</code></td>
                                    <td>{{ $log->ip_address ?? '-' }}</td>
                                    <td class="sub">{{ $log->context ? json_encode($log->context) : '-' }}</td>
                                    <td class="sub">{{ $log->created_at?->diffForHumans() ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="sub">No security events logged yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- SECTION 5: API DOCUMENTATION --}}
            <section class="section-panel" data-section-panel="api-docs" data-title="API Documentation">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>REST API Reference ({{ config('app.name', 'HOA Downloader') }})</h2>
                            <div class="sub">Integrate multi-platform resolving, Range-seekable streaming, HLS playlists, and file downloads into bots or apps.</div>
                        </div>
                        <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn btn-sec btn-sm">OpenAPI 3.1 JSON</a>
                    </div>

                    <h3>Authentication &amp; Scopes</h3>
                    <div class="sub" style="margin-bottom:10px;">
                        Pass your app token via header <code>X-API-Key: YOUR_TOKEN</code>, <code>Authorization: Bearer YOUR_TOKEN</code>, or query <code>?api_key=YOUR_TOKEN</code>.
                        Available scopes: <code>resolve</code>, <code>stream</code>, <code>download</code>, <code>admin</code>.
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Method &amp; Endpoint</th>
                                <th>Required Scope</th>
                                <th>Parameters / Body</th>
                                <th>Description</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>GET /api/health</code></td>
                                <td><span class="pill ok">Public</span></td>
                                <td>None</td>
                                <td class="sub">Health status and masked cookie pool summary.</td>
                            </tr>
                            <tr>
                                <td><code>POST /api/media/resolve</code></td>
                                <td><code>resolve</code></td>
                                <td><code>url</code>, <code>platform</code>, <code>pwd</code></td>
                                <td class="sub">Multi-platform extraction (TeraBox, YouTube, Facebook, Instagram, TikTok, X) returning metadata, quality ladder, audio &amp; signed proxy links.</td>
                            </tr>
                            <tr>
                                <td><code>GET|POST /api/resolve</code></td>
                                <td><code>resolve</code></td>
                                <td><code>url</code> / <code>link</code>, <code>pwd</code>, <code>dir</code>, <code>fs_id</code></td>
                                <td class="sub">Resolve a TeraBox share folder or file into direct <code>stream_url</code>, <code>download_url</code>, and <code>hls_url</code>.</td>
                            </tr>
                            <tr>
                                <td><code>POST /api/batch</code></td>
                                <td><code>resolve</code></td>
                                <td><code>links[]</code> (max 8)</td>
                                <td class="sub">Resolve multiple TeraBox URLs in a single call.</td>
                            </tr>
                            <tr>
                                <td><code>GET|HEAD /api/stream</code> &amp; <code>/api/media/stream</code></td>
                                <td><code>stream</code></td>
                                <td><code>url</code> + <code>fs_id</code> or <code>token</code></td>
                                <td class="sub">HTTP <code>Range</code>-seekable video stream proxy with <code>X-Total-Bytes</code> header and 403/410 self-healing retry.</td>
                            </tr>
                            <tr>
                                <td><code>GET|HEAD /api/download</code> &amp; <code>/api/media/download</code></td>
                                <td><code>download</code></td>
                                <td><code>url</code> + <code>fs_id</code> or <code>token</code></td>
                                <td class="sub">Attachment file download proxy with <code>Content-Disposition: attachment</code> and <code>X-Total-Bytes</code>.</td>
                            </tr>
                            <tr>
                                <td><code>GET /api/hls</code></td>
                                <td><code>stream</code></td>
                                <td><code>url</code>, <code>fs_id</code>, <code>quality</code> (480|720|1080)</td>
                                <td class="sub">Rewritten HLS <code>.m3u8</code> playlist proxying signed <code>.ts</code> segments.</td>
                            </tr>
                            <tr>
                                <td><code>GET /api/media/history</code></td>
                                <td><span class="pill info">Session</span></td>
                                <td>None</td>
                                <td class="sub">Fetch your recently played, downloaded, and used platforms summary.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <h3>JavaScript (Fetch) Example</h3>
                        <pre>const res = await fetch('{{ url('/api/media/resolve') }}', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-API-Key': 'hoa_live_YOUR_TOKEN'
  },
  body: JSON.stringify({ url: 'https://dm.terabox.app/sharing/link?surl=...', platform: 'auto' })
});
const data = await res.json();
console.log(data.data.video_qualities);</pre>
                    </div>
                    <div class="card">
                        <h3>PHP / Python Examples</h3>
                        <pre>// PHP (Laravel Http Client)
$res = Http::withHeaders(['X-API-Key' => 'hoa_live_YOUR_TOKEN'])
    ->post('{{ url('/api/resolve') }}', ['url' => 'https://terabox.com/s/1xxxx']);

# Python (requests)
r = requests.post('{{ url('/api/resolve') }}',
    headers={'X-API-Key': 'hoa_live_YOUR_TOKEN'},
    json={'url': 'https://terabox.com/s/1xxxx'})</pre>
                    </div>
                </div>
            </section>

            {{-- SECTION 6: ERROR REFERENCE & TROUBLESHOOTING --}}
            <section class="section-panel" data-section-panel="errors" data-title="Error Reference &amp; Troubleshooting">
                <div class="card">
                    <h2>API Error Codes &amp; Upstream Status Reference</h2>
                    <div class="sub">All error responses return JSON with <code>success: false</code>, HTTP status, <code>error_code</code>, human-readable <code>error</code>, and optional TeraBox <code>errno</code>.</div>

                    <pre>{
  "success": false,
  "status": "error",
  "error_code": "rate_limited",
  "error": "App rate limit exceeded.",
  "request_id": "92c11d65-f446-45c9-8066-2b34946335f0"
}</pre>

                    <div class="table-wrap" style="margin-top:12px;">
                        <table>
                            <thead>
                            <tr>
                                <th>HTTP</th>
                                <th><code>error_code</code> / <code>errno</code></th>
                                <th>Cause</th>
                                <th>How to Fix</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>400 / 422</code></td>
                                <td><code>missing_parameter</code> / <code>invalid_url</code></td>
                                <td class="sub">Missing share URL or domain is not in <code>terabox.supported_domains</code>.</td>
                                <td class="sub">Send a valid full URL and ensure any custom TeraBox mirror domain is enabled in Admin.</td>
                            </tr>
                            <tr>
                                <td><code>401</code></td>
                                <td><code>unauthorized</code></td>
                                <td class="sub">Missing, invalid, expired, or revoked API token.</td>
                                <td class="sub">Pass an active token from <strong>My Apps &amp; Keys</strong> or rotate expired keys.</td>
                            </tr>
                            <tr>
                                <td><code>401</code></td>
                                <td><code>password_required</code> (<code>errno -9 / -12</code>)</td>
                                <td class="sub">Protected share link requires a passcode or wrong passcode entered.</td>
                                <td class="sub">Include the share passcode in the <code>pwd</code> field.</td>
                            </tr>
                            <tr>
                                <td><code>403</code></td>
                                <td><code>forbidden</code> / Scope / IP / Origin</td>
                                <td class="sub">App pending/suspended, missing token scope, or caller IP/Origin blocked by allowlist.</td>
                                <td class="sub">Wait for admin approval, enable the required scope, or update IP/Origin restrictions.</td>
                            </tr>
                            <tr>
                                <td><code>403</code></td>
                                <td><code>human_verification_required</code></td>
                                <td class="sub">Guest browser exceeded unverified resolve check.</td>
                                <td class="sub">Sign in or solve <code>POST /api/human/verify</code> first.</td>
                            </tr>
                            <tr>
                                <td><code>404</code></td>
                                <td><code>not_found</code> (<code>errno -7 / -10 / 31066</code>)</td>
                                <td class="sub">Share link expired, deleted by owner, or file does not exist.</td>
                                <td class="sub">Verify the link opens in a browser and is still public.</td>
                            </tr>
                            <tr>
                                <td><code>429</code></td>
                                <td><code>rate_limited</code> / Quota Exceeded</td>
                                <td class="sub">App exceeded per-minute rate limit or daily request quota. Check <code>Retry-After</code> header.</td>
                                <td class="sub">Back off using <code>Retry-After</code> seconds or request a higher quota from Admin.</td>
                            </tr>
                            <tr>
                                <td><code>502</code></td>
                                <td><code>cookie_invalid</code> / <code>upstream_unexpected</code> (<code>errno -6 / 400141</code>)</td>
                                <td class="sub">Upstream rejected or expired TeraBox session cookie, or omitted direct link.</td>
                                <td class="sub">Pool auto-rotates; admin can refresh <code>ndus</code> cookies or enable Cloudflare Worker relay.</td>
                            </tr>
                            <tr>
                                <td><code>503</code></td>
                                <td><code>verification_required</code> (<code>errno 400210 / 400310</code>)</td>
                                <td class="sub">TeraBox flagged server/cookie IP with a CAPTCHA verification wall.</td>
                                <td class="sub">Cookie enters cooldown automatically; route upstream traffic via Cloudflare Worker relay.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <footer class="card" style="padding:13px 18px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:0.8rem; color:var(--muted);">
                <div>
                    <strong style="color:var(--text);">{{ config('app.name', 'HOA Downloader') }}</strong>
                    &mdash; {{ config('app.description') }}
                </div>
                <div>
                    By <a href="{{ config('app.author_uri', 'https://helpofai.com') }}" target="_blank" rel="noopener" style="color:#93c5fd; text-decoration:none; font-weight:600;">{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}</a>
                    &bull; Text Domain: {{ config('app.text_domain', 'helpofai') }}
                </div>
            </footer>
