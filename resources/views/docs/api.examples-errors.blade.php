            <section class="card" id="code-examples">
                <h2>9. Multi-Language Code Examples</h2>
                <p class="sub">Copy and paste any snippet below into your project and swap in your API key.</p>

                <div class="tabs" id="sdkTabs">
                    <button type="button" class="btn tab-btn active" data-tab="curl">cURL</button>
                    <button type="button" class="btn tab-btn" data-tab="js">JavaScript (Fetch)</button>
                    <button type="button" class="btn tab-btn" data-tab="php">PHP (Laravel / cURL)</button>
                    <button type="button" class="btn tab-btn" data-tab="python">Python (Requests)</button>
                </div>

                <div class="tab-panel active" data-tab-panel="curl">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codeCurl">Copy</button>
                        <pre id="codeCurl"># 1. Resolve video metadata and download links
curl -X POST "{{ url('/api/media/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_YOUR_TOKEN" \
  -d '{"url":"https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA","platform":"auto"}'

# 2. Download file via proxy (follows Range requests automatically)
curl -L -o "video.mp4" \
  -H "X-API-Key: hoa_live_YOUR_TOKEN" \
  "{{ url('/api/download') }}?url=https%3A%2F%2Fterabox.com%2Fs%2F1xxxx&fs_id=123456"</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="js">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codeJs">Copy</button>
                        <pre id="codeJs">async function resolveVideo(shareUrl, apiKey) {
  const response = await fetch('{{ url('/api/media/resolve') }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(apiKey ? { 'X-API-Key': apiKey } : {}),
    },
    body: JSON.stringify({ url: shareUrl, platform: 'auto' }),
  });

  const payload = await response.json();
  if (!response.ok || !payload.success) {
    throw new Error(`[${payload.error_code || response.status}] ${payload.error}`);
  }

  console.log('Title:', payload.data.metadata.title);
  console.log('Download URL:', payload.data.video_qualities[0]?.download_url);
  return payload.data;
}</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="php">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codePhp">Copy</button>
                        <pre id="codePhp">&lt;?php

use Illuminate\Support\Facades\Http;

$response = Http::withHeaders([
    'X-API-Key' => 'hoa_live_YOUR_TOKEN',
    'Accept' => 'application/json',
])->post('{{ url('/api/media/resolve') }}', [
    'url' => 'https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA',
    'platform' => 'auto',
]);

$result = $response->throw()->json('data');
$downloadUrl = $result['video_qualities'][0]['download_url'] ?? null;</pre>
                    </div>
                </div>

                <div class="tab-panel" data-tab-panel="python">
                    <div class="code-wrap">
                        <button type="button" class="copy-btn" data-copy-target="codePython">Copy</button>
                        <pre id="codePython">import requests

API_BASE = "{{ url('/api') }}"
HEADERS = {"X-API-Key": "hoa_live_YOUR_TOKEN"}

res = requests.post(
    f"{API_BASE}/media/resolve",
    headers=HEADERS,
    json={"url": "https://terabox.com/s/1xxxx", "platform": "auto"},
    timeout=30,
)
res.raise_for_status()
data = res.json()["data"]

dl_url = data["video_qualities"][0]["download_url"]
with requests.get(dl_url, headers=HEADERS, stream=True, timeout=120) as r:
    r.raise_for_status()
    with open("video.mp4", "wb") as f:
        for chunk in r.iter_content(chunk_size=65536):
            if chunk:
                f.write(chunk)</pre>
                    </div>
                </div>
            </section>

            {{-- 10. ERROR CODES --}}
            <section class="card" id="errors">
                <h2>10. Complete Error Codes &amp; Troubleshooting</h2>
                <p class="sub">Every failed API call returns structured JSON containing <code>success: false</code>, <code>error_code</code>, <code>error</code>, optional upstream <code>errno</code>, and <code>request_id</code>.</p>

                <div class="code-wrap" style="margin-bottom:14px;">
                    <pre>{
  "success": false,
  "status": "error",
  "error_code": "verification_required",
  "error": "TeraBox is requesting CAPTCHA verification on this request.",
  "error_detail": {
    "code": "verification_required",
    "message": "TeraBox is requesting CAPTCHA verification on this request.",
    "errno": 400210
  },
  "errno": 400210,
  "request_id": "92c11d65-f446-45c9-8066-2b34946335f0"
}</pre>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>HTTP</th>
                            <th><code>error_code</code></th>
                            <th>TeraBox <code>errno</code></th>
                            <th>Cause &amp; Recommended Fix</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>400 / 422</code></td>
                            <td><code>missing_parameter</code> / <code>invalid_url</code></td>
                            <td>—</td>
                            <td class="sub">Ensure <code>url</code> is provided and its host matches <code>supported_domains</code> in <code>/admin#domains</code>.</td>
                        </tr>
                        <tr>
                            <td><code>401</code></td>
                            <td><code>unauthorized</code></td>
                            <td>—</td>
                            <td class="sub">Missing, invalid, revoked, or expired key. Check your key inside <code>/portal#apps</code>.</td>
                        </tr>
                        <tr>
                            <td><code>401</code></td>
                            <td><code>password_required</code></td>
                            <td><code>-9</code>, <code>-12</code></td>
                            <td class="sub">Share requires a valid passcode; resend request with <code>pwd</code> set.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>forbidden</code></td>
                            <td>—</td>
                            <td class="sub">App awaiting admin approval, token missing scope (<code>resolve</code>/<code>stream</code>/<code>download</code>), or IP/Origin blocked by allowlist.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>human_verification_required</code></td>
                            <td>—</td>
                            <td class="sub">Guest user hasn't solved the human check. Use an API key, sign in, or verify via <code>POST /api/human/verify</code>.</td>
                        </tr>
                        <tr>
                            <td><code>403</code></td>
                            <td><code>facebook_reels_disabled</code></td>
                            <td>—</td>
                            <td class="sub">Facebook Reels extraction is disabled in <code>/admin#facebook</code> (<code>FB_ENABLE_REELS=false</code>). Enable Reels or submit a standard Watch video URL.</td>
                        </tr>
                        <tr>
                            <td><code>404</code></td>
                            <td><code>not_found</code></td>
                            <td><code>-7</code>, <code>-10</code>, <code>105</code>, <code>31066</code></td>
                            <td class="sub">Link expired, deleted, or file doesn't exist in that folder path.</td>
                        </tr>
                        <tr>
                            <td><code>429</code></td>
                            <td><code>rate_limited</code> / Quota Exceeded</td>
                            <td>—</td>
                            <td class="sub">Per-minute limit or daily quota reached. Honor the <code>Retry-After</code> HTTP response header.</td>
                        </tr>
                        <tr>
                            <td><code>502</code></td>
                            <td><code>cookie_invalid</code> / <code>upstream_unexpected</code> / <code>upstream_unavailable</code></td>
                            <td><code>-6</code>, <code>400141</code></td>
                            <td class="sub">TeraBox cookie rejected/expired (refresh in <code>/admin#cookies</code>) or public Facebook video blocked/private (enable Embed/mbasic fallbacks or optional <code>FB_COOKIE</code> in <code>/admin#facebook</code>).</td>
                        </tr>
                        <tr>
                            <td><code>503</code></td>
                            <td><code>verification_required</code> / <code>ffmpeg_unavailable</code> / <code>facebook_disabled</code> / <code>xhamster_disabled</code></td>
                            <td><code>400210</code>, <code>400310</code></td>
                            <td class="sub">Upstream CAPTCHA challenge (enable Cloudflare Worker relay in <code>/admin#domains</code>), server FFmpeg unavailable (use browser WASM), or platform API kill-switch disabled in Admin.</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <footer class="card" style="padding:14px 18px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:0.8rem; color:var(--muted);">
                <div>
                    <strong style="color:var(--text);">{{ config('app.name', 'HOA Downloader') }}</strong>
                    &mdash; {{ config('app.description') }}
                </div>
                <div>
                    By <a href="{{ config('app.author_uri', 'https://helpofai.com') }}" target="_blank" rel="noopener" style="color:#93c5fd; text-decoration:none; font-weight:600;">{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}</a>
                    &bull; Text Domain: {{ config('app.text_domain', 'helpofai') }}
                </div>
            </footer>
