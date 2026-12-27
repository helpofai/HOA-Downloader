{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="facebook" data-title="Facebook Video &amp; Reels API Control">
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-label">Facebook API Status</div>
                        <div class="stat-val">{{ !empty($facebookSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="sub" style="margin-top:4px;">Reels: {{ !empty($facebookSettings['enable_reels']) ? 'Allowed' : 'Blocked' }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">API Auth Policy</div>
                        <div class="stat-val">{{ !empty($facebookSettings['require_api_key']) ? 'Key Required' : 'Follows Global' }}</div>
                        <div class="sub" style="margin-top:4px;">Endpoints: <code>/api/facebook/*</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Facebook Rate Limit</div>
                        <div class="stat-val">{{ $facebookSettings['rate_limit_per_minute'] }} / min</div>
                        <div class="sub" style="margin-top:4px;">Throttle: <code>facebook-api</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Facebook Activity</div>
                        <div class="stat-val">{{ $facebookStats['downloaded'] ?? 0 }} saved</div>
                        <div class="sub" style="margin-top:4px;">{{ $facebookStats['resolved'] ?? 0 }} resolved &bull; {{ $facebookStats['played'] ?? 0 }} played</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Facebook Video &amp; Reels Settings &amp; API Controls</h2>
                            <div class="sub">Control extraction strategies, Reels toggle, optional cookie/UA override, allowed hosts, and API key enforcement for <code>/api/facebook/*</code>.</div>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('facebook.index') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Open /facebook UI</a>
                            <form method="POST" action="{{ route('admin.facebook.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.facebook.settings') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="enabled" value="1" {{ !empty($facebookSettings['enabled']) ? 'checked' : '' }}>
                                <span>Enable Facebook Video &amp; Reels API (<code>FB_DOWNLOADER_ENABLED</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_reels" value="1" {{ !empty($facebookSettings['enable_reels']) ? 'checked' : '' }}>
                                <span>Allow Facebook Reels (<code>/reel/</code>, <code>/share/r/</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ !empty($facebookSettings['require_api_key']) ? 'checked' : '' }}>
                                <span>Require API Key on <code>/api/facebook/*</code> (<code>FB_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="prefer_hd" value="1" {{ !empty($facebookSettings['prefer_hd']) ? 'checked' : '' }}>
                                <span>Prefer 1080p HD Stream First (<code>FB_PREFER_HD</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_dash" value="1" {{ !empty($facebookSettings['enable_dash']) ? 'checked' : '' }}>
                                <span>Extract Embedded DASH Video &amp; Audio Manifests</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_embed_fallback" value="1" {{ !empty($facebookSettings['enable_embed_fallback']) ? 'checked' : '' }}>
                                <span>Enable Embed Plugin Fallback (<code>plugins/video.php</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_mbasic_fallback" value="1" {{ !empty($facebookSettings['enable_mbasic_fallback']) ? 'checked' : '' }}>
                                <span>Enable Mobile <code>mbasic.facebook.com</code> Redirect Fallback</span>
                            </label>
                        </div>

                        <div class="form-grid" style="margin-bottom:12px;">
                            <div>
                                <label for="fb_rate_limit">Facebook API Rate Limit (req/min)</label>
                                <input type="number" id="fb_rate_limit" name="rate_limit_per_minute" value="{{ $facebookSettings['rate_limit_per_minute'] }}" min="1" max="10000" required>
                            </div>
                            <div>
                                <label for="fb_user_agent">Custom Facebook User-Agent (optional)</label>
                                <input type="text" id="fb_user_agent" name="user_agent" value="{{ $facebookSettings['user_agent'] ?? '' }}" placeholder="Leave empty to use default desktop UA">
                            </div>
                            <div>
                                <label for="fb_cookie">Optional Facebook Cookie (<code>c_user=...; xs=...;</code>)</label>
                                <input type="password" id="fb_cookie" name="cookie" value="" placeholder="{{ !empty($facebookSettings['cookie']) ? 'Configured (enter new cookie to replace)' : 'Optional for restricted public videos' }}">
                                @if (!empty($facebookSettings['cookie']))
                                    <label style="display:inline-flex; align-items:center; gap:6px; margin-top:6px; font-size:0.78rem;">
                                        <input type="checkbox" name="clear_cookie" value="1" style="width:auto;"> Clear saved Facebook cookie
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="fb_allowed_hosts">Allowed Facebook Hosts (comma or newline separated)</label>
                            <textarea id="fb_allowed_hosts" name="allowed_hosts" placeholder="facebook.com, www.facebook.com, m.facebook.com, fb.watch">{{ implode(', ', $facebookSettings['allowed_hosts'] ?? []) }}</textarea>
                        </div>

                        <button type="submit" class="btn-ok" style="margin-top:12px;">Save Facebook API Settings</button>
                    </form>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <h2>Live Facebook Video / Reel Tester</h2>
                        <div class="sub">Test active Facebook extraction rules and strategies immediately.</div>
                        <form method="POST" action="{{ route('admin.facebook.test') }}" style="margin-top:12px;">
                            @csrf
                            <label for="fb_test_url">Facebook Watch, Reel, or <code>fb.watch</code> URL</label>
                            <input type="text" id="fb_test_url" name="fb_test_url" placeholder="https://www.facebook.com/reel/..." required>
                            <button type="submit" style="margin-top:10px;">Test Facebook Extraction</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>Facebook API Endpoints &amp; Live Config</h2>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th>Setting / Endpoint</th>
                                    <th>Value / Scope</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>POST|GET /api/facebook/resolve</code></td>
                                    <td>Scope: <code>resolve</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/facebook/stream</code></td>
                                    <td>Scope: <code>stream</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/facebook/download</code></td>
                                    <td>Scope: <code>download</code></td>
                                </tr>
                                <tr>
                                    <td><code>FB_DOWNLOADER_ENABLED</code></td>
                                    <td><code>{{ !empty($facebookSettings['enabled']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>FB_REQUIRE_API_KEY</code></td>
                                    <td><code>{{ !empty($facebookSettings['require_api_key']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>FB_COOKIE</code></td>
                                    <td><span class="pill {{ !empty($facebookSettings['cookie']) ? 'ok' : 'off' }}">{{ !empty($facebookSettings['cookie']) ? 'Configured (masked)' : 'Not set' }}</span></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Complete Facebook Video & Reels Documentation & Example Data --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Complete Facebook Video &amp; Reels Documentation &amp; Example Data</h2>
                            <div class="sub">Step-by-step setup for beginners, complete live <code>config('terabox.facebook.*')</code> table, request/response examples, and error troubleshooting for <code>/admin#facebook</code>.</div>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('facebook.index') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Open /facebook UI</a>
                            <a href="{{ route('docs') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Developer API Docs</a>
                            <button type="button" class="btn-sec btn-sm" data-jump="apps">Manage API Apps</button>
                        </div>
                    </div>

                    @php
                        $fbHostList = is_array($facebookSettings['allowed_hosts'] ?? null) ? $facebookSettings['allowed_hosts'] : [];
                        $fbUaValue = trim((string) ($facebookSettings['user_agent'] ?? ''));
                        $fbCookieIsSet = trim((string) ($facebookSettings['cookie'] ?? '')) !== '';
                    @endphp

                    <details class="collapse-box" open>
                        <summary>1. Beginner Quick-Start Guide (No Coding Required)</summary>
                        <div class="sub" style="line-height:1.7;">
                            <strong>Step 1 &mdash; Paste any public link:</strong> Open <a href="{{ route('facebook.index') }}" target="_blank" rel="noopener">/facebook</a> (or select <strong>Facebook</strong> on the main homepage) and paste a public Facebook Watch URL, Reel URL, share link, or <code>fb.watch</code> short link.<br>
                            <strong>Step 2 &mdash; Control access above:</strong> Keep <em>Enable Facebook Video &amp; Reels API</em> checked to allow extraction. Uncheck <em>Allow Facebook Reels</em> anytime if you only want standard long-form Watch/Video links.<br>
                            <strong>Step 3 &mdash; Optional Cookie for restricted public clips:</strong> Most public Reels &amp; Watch videos work with zero cookies. If Facebook shows a login prompt on public age-checked videos, open Facebook in your browser &rarr; press <code>F12</code> &rarr; <strong>Application &rarr; Cookies</strong> &rarr; copy <code>c_user</code> and <code>xs</code> as <code>c_user=123456; xs=abc...;</code> and paste into <em>Optional Facebook Cookie</em> above. Use a dedicated secondary account, never your primary personal login.<br>
                            <strong>Step 4 &mdash; Verify immediately:</strong> Paste a link into the <em>Live Facebook Video / Reel Tester</em> box above and click <strong>Test Facebook Extraction</strong> to verify title, detected strategy, and HD/SD streams without leaving Admin.
                        </div>
                    </details>

                    <div class="table-wrap" style="margin:14px 0;">
                        <table>
                            <thead>
                            <tr>
                                <th>Config Key (<code>config('terabox.facebook.*')</code>)</th>
                                <th><code>.env</code> Variable</th>
                                <th>Default</th>
                                <th>Live Value</th>
                                <th>Behavior &amp; Admin Effect</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>terabox.facebook.enabled</code></td>
                                <td><code>FB_DOWNLOADER_ENABLED</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['enabled']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Master switch. When <code>false</code>, all <code>/api/facebook/*</code> endpoints return HTTP <code>503</code> (<code>facebook_disabled</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.enable_reels</code></td>
                                <td><code>FB_ENABLE_REELS</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['enable_reels']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Allows <code>/reel/...</code> and <code>/share/r/...</code> URLs. Disabling blocks Reels with HTTP <code>403</code> (<code>facebook_reels_disabled</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.require_api_key</code></td>
                                <td><code>FB_REQUIRE_API_KEY</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ !empty($facebookSettings['require_api_key']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Enforces <code>X-API-Key</code> / <code>Authorization: Bearer</code> strictly on <code>/api/facebook/*</code> even when global <code>TERABOX_REQUIRE_API_KEY=false</code>.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.prefer_hd</code></td>
                                <td><code>FB_PREFER_HD</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['prefer_hd']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Places <code>1080p HD</code> / <code>720p HD</code> qualities first in <code>video_qualities[]</code> and chooses HD as the default <code>files[0]</code> stream.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.enable_dash</code></td>
                                <td><code>FB_ENABLE_DASH</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['enable_dash']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Parses embedded XML DASH manifests (<code>BaseURL</code> video &amp; <code>m4a</code> audio tracks) when Facebook omits progressive MP4 tags.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.enable_embed_fallback</code></td>
                                <td><code>FB_ENABLE_EMBED_FALLBACK</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['enable_embed_fallback']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Strategy 2 fallback via <code>facebook.com/plugins/video.php</code> if desktop HTML lacks playable streams.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.enable_mbasic_fallback</code></td>
                                <td><code>FB_ENABLE_MBASIC_FALLBACK</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ !empty($facebookSettings['enable_mbasic_fallback']) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Strategy 3 fallback via <code>mbasic.facebook.com</code> extracting classic <code>/video_redirect/?src=</code> links.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.rate_limit_per_minute</code></td>
                                <td><code>FB_RATE_LIMIT_PER_MINUTE</code></td>
                                <td><code>60</code></td>
                                <td><code>{{ (int) ($facebookSettings['rate_limit_per_minute'] ?? 60) }} req/min</code></td>
                                <td class="sub">Enforced by Laravel rate limiter <code>facebook-api</code> per API key or visitor IP on <code>/api/facebook/*</code>.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.cookie</code></td>
                                <td><code>FB_COOKIE</code></td>
                                <td><code>null</code></td>
                                <td><span class="pill {{ $fbCookieIsSet ? 'ok' : 'off' }}">{{ $fbCookieIsSet ? 'Configured (masked)' : 'Not set' }}</span></td>
                                <td class="sub">Stored encrypted/masked in <code>terabox_settings</code> DB and sent on Facebook upstream requests when configured.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.user_agent</code></td>
                                <td><code>FB_USER_AGENT</code></td>
                                <td><code>null</code></td>
                                <td><code>{{ $fbUaValue !== '' ? $fbUaValue : 'Default desktop UA' }}</code></td>
                                <td class="sub">Overrides the HTTP <code>User-Agent</code> header used while fetching Facebook desktop, embed, and mbasic pages.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.facebook.allowed_hosts</code></td>
                                <td><code>FB_ALLOWED_HOSTS</code></td>
                                <td>9 hosts</td>
                                <td>
                                    <span class="pill ok">{{ count($fbHostList) }} hosts</span>
                                    <div class="sub" style="margin-top:4px;">
                                        @foreach (array_slice($fbHostList, 0, 4) as $hIdx => $fbHost)
                                            <code>{{ $fbHost }}</code>@if ($hIdx < min(3, count($fbHostList) - 1)), @endif
                                        @endforeach
                                        @if (count($fbHostList) > 4)
                                            +{{ count($fbHostList) - 4 }} more
                                        @endif
                                    </div>
                                </td>
                                <td class="sub">Strict SSRF host allowlist validated in <code>FacebookUrlParser</code> before any outbound HTTP connection runs.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <details class="collapse-box">
                        <summary>2. Supported Facebook URL Formats &amp; Example Links</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th>Format Type</th>
                                    <th>Detected <code>content_type</code></th>
                                    <th>Example URL Accepted by API</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td>Facebook Reels</td>
                                    <td><code>reel</code></td>
                                    <td><code>https://www.facebook.com/reel/987654321098765</code></td>
                                </tr>
                                <tr>
                                    <td>Reels / Video Share Redirect</td>
                                    <td><code>reel</code> / <code>video</code></td>
                                    <td><code>https://www.facebook.com/share/r/1AbCdEfGhI/</code> &bull; <code>https://www.facebook.com/share/v/9XyZaBcDeF/</code></td>
                                </tr>
                                <tr>
                                    <td>Facebook Watch Query</td>
                                    <td><code>video</code></td>
                                    <td><code>https://www.facebook.com/watch/?v=123456789012345</code></td>
                                </tr>
                                <tr>
                                    <td>Page / Profile Video</td>
                                    <td><code>video</code></td>
                                    <td><code>https://www.facebook.com/NASA/videos/123456789012345/</code></td>
                                </tr>
                                <tr>
                                    <td>Short Link</td>
                                    <td><code>short_link</code></td>
                                    <td><code>https://fb.watch/demoVideo12/</code></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>3. API Endpoints &amp; Live Developer Examples (cURL, JavaScript, PHP, Python)</summary>
                        <div class="sub" style="margin-bottom:8px;">
                            Send <code>X-API-Key: hoa_live_your_token</code> (or <code>Authorization: Bearer hoa_live_your_token</code>) when API key protection is enabled. Public guests from browsers without an API key must pass <code>human_challenge_id</code> + <code>human_answer</code> from <code>GET {{ url('/api/human/challenge') }}</code> (logged-in users &amp; valid API keys bypass human verification).
                        </div>
                        <pre># 1) Resolve a Facebook Video or Reel (POST JSON)
curl -X POST "{{ url('/api/facebook/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_example_key_12345" \
  -d '{"url":"https://www.facebook.com/reel/987654321098765"}'

# 2) Quick GET Resolve (also accepts ?link=... alias)
curl "{{ url('/api/facebook/resolve') }}?url=https%3A%2F%2Fwww.facebook.com%2Fwatch%2F%3Fv%3D123456789012345" \
  -H "X-API-Key: hoa_live_example_key_12345"

# 3) Stream inline (HTTP 206 Range supported) or Download as attachment
curl -L "{{ url('/api/facebook/stream') }}?token=SIGNED_TOKEN_FROM_RESOLVE" -o preview.mp4
curl -L "{{ url('/api/facebook/download') }}?token=SIGNED_TOKEN_FROM_RESOLVE" -o facebook-hd.mp4</pre>

                        <pre style="margin-top:10px;">// JavaScript (Browser / Node 18+ fetch)
const res = await fetch("{{ url('/api/facebook/resolve') }}", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    "X-API-Key": "hoa_live_example_key_12345"
  },
  body: JSON.stringify({ url: "https://www.facebook.com/reel/987654321098765" })
});
const payload = await res.json();
console.log(payload.data.metadata.title, payload.data.video_qualities[0].download_url);</pre>

                        <pre style="margin-top:10px;">// PHP (Laravel HTTP Client)
$response = Illuminate\Support\Facades\Http::withHeaders([
    'X-API-Key' => 'hoa_live_example_key_12345',
])->post('{{ url('/api/facebook/resolve') }}', [
    'url' => 'https://www.facebook.com/watch/?v=123456789012345',
]);
$hdUrl = $response->json('data.video_qualities.0.download_url');</pre>

                        <pre style="margin-top:10px;"># Python (requests)
import requests

r = requests.post(
    "{{ url('/api/facebook/resolve') }}",
    headers={"X-API-Key": "hoa_live_example_key_12345"},
    json={"url": "https://fb.watch/demoVideo12/"},
    timeout=30,
)
print(r.json()["data"]["video_qualities"][0]["download_url"])</pre>
                    </details>

                    <details class="collapse-box">
                        <summary>4. Example JSON Response Payload (<code>POST /api/facebook/resolve</code>)</summary>
                        <pre>{
  "success": true,
  "data": {
    "platform": "facebook",
    "platform_label": "Facebook",
    "url": "https://www.facebook.com/reel/987654321098765",
    "strategy": "facebook_desktop_html",
    "metadata": {
      "title": "Sunset Ocean Timelapse Reel",
      "author": "NatureClips",
      "duration_seconds": 38,
      "duration_formatted": "0:38",
      "thumbnail": "https://scontent.fxxx.fbcdn.net/v/t15.5256-10/thumb.jpg",
      "content_type": "reel",
      "video_id": "987654321098765"
    },
    "files": [
      {
        "filename": "Sunset_Ocean_Timelapse_Reel_1080p HD.mp4",
        "quality": "1080p HD",
        "mime_type": "video/mp4",
        "stream_url": "{{ url('/api/facebook/stream') }}?token=fb_signed_token_hd",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_signed_token_hd"
      }
    ],
    "video_qualities": [
      {
        "quality": "1080p HD",
        "label": "1080p HD MP4",
        "format": "mp4",
        "mime_type": "video/mp4",
        "stream_url": "{{ url('/api/facebook/stream') }}?token=fb_signed_token_hd",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_signed_token_hd"
      },
      {
        "quality": "480p SD",
        "label": "480p SD MP4",
        "format": "mp4",
        "mime_type": "video/mp4",
        "stream_url": "{{ url('/api/facebook/stream') }}?token=fb_signed_token_sd",
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_signed_token_sd"
      }
    ],
    "audio_formats": [
      {
        "bitrate": "128kbps",
        "format": "m4a",
        "mime_type": "audio/mp4",
        "available": true,
        "download_url": "{{ url('/api/facebook/download') }}?token=fb_signed_token_audio"
      },
      {
        "bitrate": "192kbps",
        "format": "mp3",
        "requires_ffmpeg": true,
        "transcode_mode": "browser_wasm",
        "available": true,
        "source_download_url": "{{ url('/api/facebook/download') }}?token=fb_signed_token_hd"
      }
    ],
    "video_containers": [
      { "format": "mp4", "native": true, "available": true },
      { "format": "mkv", "native": false, "available": true, "transcode_mode": "browser_wasm" }
    ]
  },
  "history": {
    "totals": { "resolved": 12, "downloaded": 5, "played": 4 }
  }
}</pre>
                    </details>

                    <details class="collapse-box">
                        <summary>5. Sample <code>.env</code> Block &amp; Error Codes / Troubleshooting Reference</summary>
                        <pre style="margin-bottom:12px;"># Sample Facebook Downloader .env configuration (database overrides apply at boot)
FB_DOWNLOADER_ENABLED={{ !empty($facebookSettings['enabled']) ? 'true' : 'false' }}
FB_ENABLE_REELS={{ !empty($facebookSettings['enable_reels']) ? 'true' : 'false' }}
FB_ENABLE_DASH={{ !empty($facebookSettings['enable_dash']) ? 'true' : 'false' }}
FB_ENABLE_EMBED_FALLBACK={{ !empty($facebookSettings['enable_embed_fallback']) ? 'true' : 'false' }}
FB_ENABLE_MBASIC_FALLBACK={{ !empty($facebookSettings['enable_mbasic_fallback']) ? 'true' : 'false' }}
FB_PREFER_HD={{ !empty($facebookSettings['prefer_hd']) ? 'true' : 'false' }}
FB_REQUIRE_API_KEY={{ !empty($facebookSettings['require_api_key']) ? 'true' : 'false' }}
FB_RATE_LIMIT_PER_MINUTE={{ (int) ($facebookSettings['rate_limit_per_minute'] ?? 60) }}
FB_ALLOWED_HOSTS="{{ implode(',', $fbHostList) }}"
FB_COOKIE={{ $fbCookieIsSet ? '"c_user=YOUR_UID; xs=YOUR_XS_TOKEN;" # currently set in DB (masked)' : '""' }}</pre>

                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th>HTTP</th>
                                    <th><code>error_code</code></th>
                                    <th>Cause &amp; Fix</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>400</code></td>
                                    <td><code>missing_parameter</code> / <code>invalid_url</code></td>
                                    <td class="sub">Empty or malformed URL. Send a valid HTTP/HTTPS Facebook URL in <code>url</code> or <code>link</code>.</td>
                                </tr>
                                <tr>
                                    <td><code>401</code></td>
                                    <td><code>unauthorized</code></td>
                                    <td class="sub">Missing or invalid API key while <code>FB_REQUIRE_API_KEY=true</code> or <code>TERABOX_REQUIRE_API_KEY=true</code>. Pass <code>X-API-Key</code> or <code>Bearer</code> token.</td>
                                </tr>
                                <tr>
                                    <td><code>403</code></td>
                                    <td><code>facebook_reels_disabled</code></td>
                                    <td class="sub">Reels are turned off above (<code>FB_ENABLE_REELS=false</code>). Check <em>Allow Facebook Reels</em> to re-enable.</td>
                                </tr>
                                <tr>
                                    <td><code>403</code></td>
                                    <td><code>human_verification_required</code></td>
                                    <td class="sub">Guest request without session verification or API key. Solve the challenge via <code>/api/human/verify</code> or authenticate.</td>
                                </tr>
                                <tr>
                                    <td><code>403</code></td>
                                    <td><code>forbidden</code></td>
                                    <td class="sub">App API token lacks required scope (<code>resolve</code>, <code>stream</code>, or <code>download</code>). Update scopes under <em>Developer Apps</em>.</td>
                                </tr>
                                <tr>
                                    <td><code>422</code></td>
                                    <td><code>invalid_url</code></td>
                                    <td class="sub">Host is not in <em>Allowed Facebook Hosts</em> (SSRF guard). Add valid domains like <code>fb.watch</code> above if needed.</td>
                                </tr>
                                <tr>
                                    <td><code>429</code></td>
                                    <td>Rate limited</td>
                                    <td class="sub">Exceeded <code>FB_RATE_LIMIT_PER_MINUTE</code> or app quota. Raise the per-minute limit above or throttle client retries.</td>
                                </tr>
                                <tr>
                                    <td><code>502</code></td>
                                    <td><code>upstream_unavailable</code></td>
                                    <td class="sub">Video is private, deleted, or gated by Facebook login wall. Ensure Embed/mbasic fallbacks are checked or configure an optional <code>FB_COOKIE</code>.</td>
                                </tr>
                                <tr>
                                    <td><code>503</code></td>
                                    <td><code>facebook_disabled</code></td>
                                    <td class="sub">Master kill-switch is off (<code>FB_DOWNLOADER_ENABLED=false</code>). Enable it in the form above and click Save.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>

                {{-- Beginner Step-by-Step Guide: Facebook Video & Reels --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: Facebook Setup &amp; Optional Cookie (<code>FB_COOKIE</code>)</h2>
                            <div class="sub">Public Facebook Videos &amp; Reels work without any login or cookie. Only add <code>FB_COOKIE</code> for age-restricted or login-gated videos.</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>How to Get Started in 4 Simple Steps (No Cookie Needed for Public Videos)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>Keep <strong>Enable Facebook API</strong>, <strong>Allow Reels</strong>, <strong>Embed Fallback</strong>, and <strong>mbasic Fallback</strong> turned <strong>ON</strong> in the form above.</li>
                            <li>Copy any <strong>public</strong> Facebook link — Watch (<code>facebook.com/watch/?v=...</code>), Reel (<code>facebook.com/reel/...</code>), Share (<code>fb.watch/...</code>), or Page video URL.</li>
                            <li>Paste it into the <strong>Live Facebook Video / Reel Tester</strong> above and click <strong>Test Facebook Extraction</strong>.</li>
                            <li>When it succeeds, visit <code>{{ url('/facebook') }}</code> to download HD/SD MP4 or copy embed codes from the API response.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>Optional: How to Copy <code>FB_COOKIE</code> (<code>c_user</code> &amp; <code>xs</code>) Safely</summary>
                        <div style="display:flex;flex-direction:column;gap:10px;padding-top:6px;">
                            <div style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);border-radius:10px;padding:10px 12px;font-size:0.82rem;line-height:1.55;">
                                <strong>Safety Warning:</strong> Use a <strong>spare/secondary Facebook account</strong> only — never your main account. Never share <code>c_user</code> or <code>xs</code> publicly, and do <strong>not</strong> log out in the browser after copying.
                            </div>
                            <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                <li>Log in to <a href="https://www.facebook.com" target="_blank" rel="noopener">facebook.com</a> in Chrome, Edge, or Brave.</li>
                                <li>Press <code>F12</code> (DevTools) &rarr; click <strong>Application</strong> &rarr; left sidebar <strong>Storage &rarr; Cookies &rarr; <code>https://www.facebook.com</code></strong>.</li>
                                <li>Copy the <strong>Value</strong> of <strong><code>c_user</code></strong> and <strong><code>xs</code></strong> (and optionally <code>datr</code>).</li>
                                <li>Combine them on one line like this example, paste into <strong>Optional Facebook Cookie</strong> above, and click <strong>Save Facebook Settings</strong>:
                                    <pre style="margin:6px 0 0;font-size:0.78rem;">c_user=100000000000000; xs=EXAMPLE_XS_TOKEN; datr=EXAMPLE_DATR_VALUE</pre>
                                </li>
                            </ol>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Copy-Paste API Examples (Facebook Resolve, Stream &amp; Download)</summary>
                        <pre style="margin:8px 0 0;font-size:0.78rem;line-height:1.6;"># Resolve any Facebook Video or Reel
curl -X POST "{{ url('/api/facebook/resolve') }}" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://www.facebook.com/watch/?v=1234567890"}'

# Stream or Download directly (use stream_url / download_url returned above)
GET {{ url('/api/facebook/stream') }}?token=SIGNED_TOKEN
GET {{ url('/api/facebook/download') }}?token=SIGNED_TOKEN</pre>
                    </details>
                </div>
                {!! view()->file(resource_path('views/admin/dashboard.submitted-cookies-card.blade.php'), array_merge($__data, ['queuePlatform' => 'facebook']))->render() !!}
            </section>

            {{-- SECTION: XHAMSTER HYBRID VIDEO & HLS API CONTROL --}}
