{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
                {{-- Complete Multi-Region Relay & Proxy Pool Documentation --}}
                <div class="card" style="margin-top:16px;">
                    <div class="card-head">
                        <div>
                            <h2>Complete Setup Guide: VPS, Shared Hosting &amp; <code>relay-nodes/</code></h2>
                            <div class="sub">Beginner-friendly, step-by-step instructions with copy-paste examples for deploying <code>relay-nodes/relay.php</code>, <code>relay-nodes/server.mjs</code>, and Tier 2 proxies &mdash; then linking them in this dashboard.</div>
                        </div>
                        <div class="row-actions">
                            <span class="pill {{ !empty($proxySettings['enabled']) ? 'ok' : 'warn' }}">Pool: {{ !empty($proxySettings['enabled']) ? 'Active' : 'Off' }}</span>
                            <span class="pill">{{ $proxySummary['healthy'] ?? 0 }} Healthy</span>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>0. How It Works (Read This First &mdash; 60 Seconds)</summary>
                        <div class="sub" style="line-height:1.7;">
                            Platforms like <strong>YouTube</strong>, <strong>xHamster</strong>, <strong>TeraBox</strong>, and <strong>Facebook</strong> often block or rate-limit a single hosting server IP with <code>HTTP 403</code>, <code>429</code>, or <code>530</code>. This pool solves that automatically:
                            <br><br>
                            <strong>Request Flow:</strong> <code>Your App &rarr; Tier 1 Free Relays (Cloudflare / VPS / Shared Host PHP) &rarr; Tier 2 Paid Proxy (only if all Tier 1 fail) &rarr; Legacy Relay / Direct Fallback</code>
                            <br><br>
                            &bull; <strong>Control-plane only:</strong> Only tiny metadata/resolve calls (~50 KB/video) go through the pool &mdash; keeping free tiers huge and making <strong>1 GB of paid Tier 2 residential data last ~15,000&ndash;20,000 resolves</strong>.<br>
                            &bull; <strong>Auto-healing:</strong> When a node hits <code>403</code>, <code>407</code>, <code>429</code>, <code>502</code>, <code>503</code>, <code>504</code>, or <code>530</code>, it is placed on cooldown for <strong>{{ (int) ($proxySettings['cooldown_seconds'] ?? 180) }}s</strong> and the next healthy node is tried automatically.<br>
                            &bull; <strong>Sticky per video:</strong> The same healthy node stays paired with a video/share URL for 15 minutes so follow-up API calls see a consistent IP.<br>
                            &bull; <strong>Which option should I pick?</strong>
                            <div class="table-wrap" style="margin-top:8px;">
                                <table>
                                    <thead>
                                    <tr>
                                        <th>Option</th>
                                        <th>File(s) in Repo</th>
                                        <th>Best For</th>
                                        <th>Difficulty</th>
                                        <th>Cost</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><strong>Option 1: Shared Hosting PHP</strong></td>
                                        <td><code>relay-nodes/relay.php</code></td>
                                        <td>Any cPanel / DirectAdmin / shared hosting in US/EU/SG/IN</td>
                                        <td><span class="pill ok">Easiest (2 min)</span></td>
                                        <td>Free (existing hosting)</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Option 2: Shared Hosting Node.js</strong></td>
                                        <td><code>relay-nodes/server.mjs</code> + <code>package.json</code></td>
                                        <td>cPanel &ldquo;Setup Node.js App&rdquo; / CloudLinux / Hostinger (Node 18+)</td>
                                        <td><span class="pill ok">Easy (5 min)</span></td>
                                        <td>Free (existing hosting)</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Option 3: VPS + PM2 + Caddy SSL</strong></td>
                                        <td><code>relay-nodes/server.mjs</code></td>
                                        <td>Oracle Cloud Always Free, Hetzner, Vultr, DigitalOcean</td>
                                        <td><span class="pill warn">Medium (10 min)</span></td>
                                        <td>$0&ndash;$5/month</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Option 4: Tier 2 Residential Proxy</strong></td>
                                        <td>No file needed (gateway URL)</td>
                                        <td>Last-resort fallback when all Tier 1 relays get blocked</td>
                                        <td><span class="pill ok">Easiest (1 min)</span></td>
                                        <td>Pay-as-you-go / GB</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </details>

                    <details class="collapse-box" open>
                        <summary>1. Option 1 &mdash; Cheap Shared Hosting (PHP: <code>relay-nodes/relay.php</code>) &mdash; Easiest</summary>
                        <div class="sub" style="line-height:1.7;">
                            Works on <strong>any shared hosting account with PHP 8.0+ and cURL enabled</strong>. No SSH, no npm, no background process, zero idle RAM.
                            <br><br>
                            <strong>Step 1 &mdash; Create a subdomain in cPanel (optional but recommended):</strong><br>
                            Example: <code>us-relay.yourdomain.com</code> (enable free AutoSSL / Let&rsquo;s Encrypt so it uses <code>https://</code>).
                            <br><br>
                            <strong>Step 2 &mdash; Upload 1 file:</strong><br>
                            Open <strong>cPanel &rarr; File Manager</strong>, go to the subdomain folder (e.g. <code>public_html/us-relay/</code>), and upload <code>relay-nodes/relay.php</code> from this project.
                            <br><br>
                            <strong>Step 3 &mdash; Set your secret key (pick one method):</strong><br>
                            &bull; <em>Method A (Quickest):</em> Right-click <code>relay.php</code> &rarr; <strong>Edit</strong>, find line 15, and paste a random 24+ character password:<br>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>const RELAY_SECRET_FALLBACK = 'CHANGE_TO_LONG_RANDOM_SECRET';</code></pre>
                            &bull; <em>Method B (Environment Variables &mdash; recommended if your host supports it):</em> Set <code>HOA_RELAY_SECRET</code> to your secret and optional <code>HOA_RELAY_REGION=US</code>. Leave <code>RELAY_SECRET_FALLBACK</code> empty.
                            <br><br>
                            <strong>Step 4 &mdash; Test in your browser:</strong><br>
                            Open <code>https://us-relay.yourdomain.com/relay.php</code>. You should immediately see:
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>{"ok":true,"service":"hoa-php-relay","region":"PHP","allowlist_count":61}</code></pre>
                            <strong>Step 5 &mdash; Add to this Dashboard (scroll up to &ldquo;Add Proxy or Multi-Region Relay Node&rdquo;):</strong><br>
                            &bull; <strong>Node Label:</strong> <code>Shared US PHP Relay</code><br>
                            &bull; <strong>Type:</strong> <code>RELAY</code><br>
                            &bull; <strong>Endpoint URL:</strong> <code>https://us-relay.yourdomain.com/relay.php</code><br>
                            &bull; <strong>Relay Secret:</strong> exact same secret you set in Step 3<br>
                            &bull; <strong>Region:</strong> <code>US</code> (match the server&rsquo;s country)<br>
                            &bull; <strong>Priority Tier:</strong> <code>Tier 1 (Default / Free)</code><br>
                            &bull; <strong>Allowed Platforms:</strong> check <code>ALL</code> &rarr; click <strong>Add Node to Pool</strong> &rarr; click <strong>Test</strong> in the table.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>2. Option 2 &mdash; Shared Hosting with Node.js App Panel (cPanel / CloudLinux / Hostinger)</summary>
                        <div class="sub" style="line-height:1.7;">
                            <code>relay-nodes/server.mjs</code> and <code>relay-nodes/package.json</code> support both numeric <code>PORT</code> and Phusion Passenger Unix sockets automatically. Requires <strong>Node.js 18+</strong>.
                            <br><br>
                            <strong>Step 1 &mdash; Upload 2 files:</strong><br>
                            In File Manager, create a folder outside <code>public_html</code> such as <code>/home/youruser/hoa-relay/</code> and upload:<br>
                            &bull; <code>relay-nodes/server.mjs</code><br>
                            &bull; <code>relay-nodes/package.json</code><br>
                            <em>No <code>npm install</code> is needed &mdash; there are zero external packages.</em>
                            <br><br>
                            <strong>Step 2 &mdash; Create the Node.js App in cPanel (&ldquo;Setup Node.js App&rdquo;):</strong><br>
                            &bull; <strong>Node.js version:</strong> <code>18.x</code>, <code>20.x</code>, or <code>22.x</code> (do NOT pick 14 or 16)<br>
                            &bull; <strong>Application mode:</strong> <code>Production</code><br>
                            &bull; <strong>Application root:</strong> <code>hoa-relay</code><br>
                            &bull; <strong>Application URL:</strong> <code>de-relay.yourdomain.com</code><br>
                            &bull; <strong>Application startup file:</strong> <code>server.mjs</code>
                            <br><br>
                            <strong>Step 3 &mdash; Add Environment Variables inside the same screen:</strong><br>
                            &bull; <code>RELAY_SECRET</code> = <code>CHANGE_TO_LONG_RANDOM_SECRET</code><br>
                            &bull; <code>REGION</code> = <code>DE</code>
                            <br><br>
                            <strong>Step 4 &mdash; Click &ldquo;Create&rdquo; / &ldquo;Restart&rdquo; and verify:</strong><br>
                            Open <code>https://de-relay.yourdomain.com/</code> in your browser. Expected response:
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>{"ok":true,"service":"hoa-vps-relay","region":"DE","allowlist_count":61}</code></pre>
                            <em>Tip:</em> If your panel refuses a <code>.mjs</code> startup file name, rename <code>server.mjs</code> to <code>app.js</code>, change <code>"main": "app.js"</code> in <code>package.json</code>, and set Startup File to <code>app.js</code>.
                            <br><br>
                            <strong>Step 5 &mdash; Add to this Dashboard:</strong> Same as Option 1, using Endpoint <code>https://de-relay.yourdomain.com</code> (no trailing slash needed), Type <code>RELAY</code>, matching <strong>Relay Secret</strong>, and Region <code>DE</code>.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>3. Option 3 &mdash; VPS Deployment (Oracle Cloud Free / Hetzner / Vultr / DigitalOcean)</summary>
                        <div class="sub" style="line-height:1.7;">
                            A VPS gives you a dedicated IP in a specific country (great for <strong>Singapore <code>SG</code></strong>, <strong>Germany <code>DE</code></strong>, <strong>Netherlands <code>NL</code></strong>, or <strong>US</strong>) and the fastest latency.
                            <br><br>
                            <strong>Step 1 &mdash; Check Node.js 18+ on your VPS (SSH in as root or sudo user):</strong>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>node -v
# If missing or older than v18, install Node 20 LTS (Ubuntu/Debian):
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs</code></pre>
                            <strong>Step 2 &mdash; Create folder &amp; upload <code>server.mjs</code>:</strong>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>mkdir -p ~/hoa-relay &amp;&amp; cd ~/hoa-relay
# Upload relay-nodes/server.mjs via SFTP/SCP, or paste with: nano server.mjs
node --check server.mjs</code></pre>
                            <strong>Step 3 &mdash; Generate a strong secret &amp; run permanently with PM2:</strong>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>openssl rand -hex 24   # copy this generated secret!

sudo npm install -g pm2
HOST=127.0.0.1 PORT=8787 REGION=SG RELAY_SECRET="PASTE_YOUR_SECRET_HERE" \
  pm2 start server.mjs --name hoa-relay-sg
pm2 save
pm2 startup   # run the exact command PM2 prints so it auto-starts after reboot</code></pre>
                            <em>Notice <code>HOST=127.0.0.1</code>:</em> keeping port <code>8787</code> bound to localhost is safest because Caddy handles public HTTPS traffic on port <code>443</code>.
                            <br><br>
                            <strong>Step 4 &mdash; Add free HTTPS (auto-SSL) with Caddy:</strong><br>
                            First point a DNS <strong>A record</strong> (e.g. <code>relay-sg.yourdomain.com</code>) to your VPS IP, then install Caddy and open ports <code>80</code> &amp; <code>443</code>:
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>sudo apt install -y caddy
sudo ufw allow 80/tcp &amp;&amp; sudo ufw allow 443/tcp

sudo tee /etc/caddy/Caddyfile &gt;/dev/null &lt;&lt;'EOF'
relay-sg.yourdomain.com {
    reverse_proxy 127.0.0.1:8787
}
EOF
sudo systemctl reload caddy</code></pre>
                            <strong>Step 5 &mdash; Verify both Health Check &amp; Authenticated Relay POST:</strong>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code># 1) Public health check (must return ok:true)
curl -s https://relay-sg.yourdomain.com/

# 2) Wrong secret test (must return HTTP 401 Unauthorized)
curl -i -s -X POST https://relay-sg.yourdomain.com/ \
  -H "Content-Type: application/json" \
  -H "X-Relay-Secret: wrong" \
  -d '{"method":"GET","url":"https://www.youtube.com/"}' | head -n 1

# 3) Correct secret test (must return JSON with "status":200)
curl -s -X POST https://relay-sg.yourdomain.com/ \
  -H "Content-Type: application/json" \
  -H "X-Relay-Secret: PASTE_YOUR_SECRET_HERE" \
  -d '{"method":"GET","url":"https://www.youtube.com/"}' | head -c 200</code></pre>
                            <strong>Step 6 &mdash; Add to this Dashboard:</strong> Label <code>Oracle SG Relay</code>, Type <code>RELAY</code>, Endpoint <code>https://relay-sg.yourdomain.com</code>, Secret = your generated secret, Region <code>SG</code>, Tier <code>1</code>, Platforms <code>ALL</code> &rarr; click <strong>Add Node to Pool</strong> &rarr; click <strong>Test</strong>.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>4. Option 4 &mdash; Adding a Tier 2 Rotating Residential / ISP Proxy (Optional Paid Fallback)</summary>
                        <div class="sub" style="line-height:1.7;">
                            Only needed if all your Tier 1 relays occasionally get challenged at the same time (e.g. heavy YouTube bot checks).
                            <br><br>
                            &bull; <strong>Supported formats:</strong><br>
                            <pre style="margin:6px 0 10px; padding:10px 12px; border-radius:8px; background:rgba(0,0,0,0.28); overflow:auto;"><code>http://YOUR_USER:YOUR_PASS@geo.provider.com:12321
https://YOUR_USER:YOUR_PASS@geo.provider.com:12321
socks5://YOUR_USER:YOUR_PASS@geo.provider.com:1080
socks5h://YOUR_USER:YOUR_PASS@geo.provider.com:1080   # Best for SOCKS5 (resolves DNS on proxy)</code></pre>
                            &bull; <strong>Set Priority Tier to <code>Tier 2 (Fallback / Paid)</code>:</strong> Your paid proxy will <em>never</em> be touched as long as at least one Tier 1 relay is healthy.<br>
                            &bull; <strong>Password safety:</strong> The password is automatically masked as <code>http://YOUR_USER:****@geo.provider.com:12321</code> everywhere in the UI and error logs.<br>
                            &bull; <strong>Testing:</strong> Clicking <strong>Test</strong> on a proxy node calls <code>api.ipify.org</code> through that proxy and shows the exact outbound IP and latency in milliseconds.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>5. Complete Example Multi-Region Setup (Copy This Blueprint)</summary>
                        <div class="sub" style="line-height:1.7;">
                            <div class="table-wrap" style="margin-top:6px;">
                                <table>
                                    <thead>
                                    <tr>
                                        <th>Label</th>
                                        <th>Type</th>
                                        <th>Endpoint Example</th>
                                        <th>Region</th>
                                        <th>Tier</th>
                                        <th>Platforms</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><strong>CF Worker Edge</strong></td>
                                        <td><code>RELAY</code></td>
                                        <td><code>https://hoa-relay.yourname.workers.dev</code></td>
                                        <td><code>AUTO</code></td>
                                        <td><code>T1</code></td>
                                        <td><code>ALL</code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Oracle SG VPS</strong></td>
                                        <td><code>RELAY</code></td>
                                        <td><code>https://relay-sg.yourdomain.com</code></td>
                                        <td><code>SG</code></td>
                                        <td><code>T1</code></td>
                                        <td><code>TERABOX</code>, <code>YOUTUBE</code>, <code>FACEBOOK</code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Hetzner DE VPS</strong></td>
                                        <td><code>RELAY</code></td>
                                        <td><code>https://relay-de.yourdomain.com</code></td>
                                        <td><code>DE</code></td>
                                        <td><code>T1</code></td>
                                        <td><code>XHAMSTER</code>, <code>YOUTUBE</code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Shared US PHP</strong></td>
                                        <td><code>RELAY</code></td>
                                        <td><code>https://us-relay.yourdomain.com/relay.php</code></td>
                                        <td><code>US</code></td>
                                        <td><code>T1</code></td>
                                        <td><code>ALL</code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Residential Backup</strong></td>
                                        <td><code>HTTP</code></td>
                                        <td><code>http://USER:PASS@geo.provider.com:12321</code></td>
                                        <td><code>US</code></td>
                                        <td><code>T2</code></td>
                                        <td><code>YOUTUBE</code>, <code>XHAMSTER</code></td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div style="margin-top:8px;">
                                <strong>Recommended Pool Settings:</strong> Enable Pool = <strong>ON</strong>, Strategy = <strong>FASTEST</strong> (or <strong>ROUND ROBIN</strong> for even IP spread), Cooldown = <strong>180s</strong>, Max Failover Attempts = <strong>3&ndash;4</strong>, Sticky per Target = <strong>ON</strong>, Fallback to Direct = <strong>ON</strong>.
                            </div>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>6. Troubleshooting &amp; Security Checklist</summary>
                        <div class="sub" style="line-height:1.7;">
                            <div class="table-wrap" style="margin-top:6px;">
                                <table>
                                    <thead>
                                    <tr>
                                        <th>Error / Symptom</th>
                                        <th>Likely Cause</th>
                                        <th>Exact Fix</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><code>HTTP 401 Unauthorized</code></td>
                                        <td><code>X-Relay-Secret</code> mismatch between relay &amp; Admin form</td>
                                        <td>Re-check for trailing spaces. Make sure the secret on your VPS/<code>relay.php</code> matches the exact value entered in Admin.</td>
                                    </tr>
                                    <tr>
                                        <td><code>HTTP 403 allowlist</code></td>
                                        <td>Target domain is not in the relay SSRF allowlist</td>
                                        <td>Only supported downloader domains (TeraBox, YouTube, Facebook, Instagram, X/Twitter, xHamster, XNXX) are allowed for security. Confirm the URL is valid.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Invalid JSON (HTTP 502/500)</code></td>
                                        <td>PHP <code>cURL</code> missing, Node &lt; 18, or upstream timeout</td>
                                        <td>Run <code>node -v</code> (must be 18+) or enable PHP <code>curl</code> extension in cPanel. Check <code>pm2 logs hoa-relay-sg</code> on VPS.</td>
                                    </tr>
                                    <tr>
                                        <td>Node stays in <strong>Cooldown</strong></td>
                                        <td>That region&rsquo;s IP got <code>403</code>/<code>429</code>/<code>530</code> from the platform</td>
                                        <td>Normal auto-protection! Wait for cooldown expiry, add another region, or click <strong>Reset All Cooldowns &amp; Metrics</strong> after fixing.</td>
                                    </tr>
                                    <tr>
                                        <td>cPanel rejects <code>server.mjs</code></td>
                                        <td>Older Passenger UI only lists <code>.js</code> startup files</td>
                                        <td>Rename <code>server.mjs</code> &rarr; <code>app.js</code>, update <code>"main": "app.js"</code> in <code>package.json</code>, and restart the app.</td>
                                    </tr>
                                    <tr>
                                        <td><code>Test</code> fails with SSL error</td>
                                        <td>Expired or self-signed cert on relay subdomain</td>
                                        <td>Enable AutoSSL (cPanel) or verify Caddy DNS A record points to the VPS IP with ports <code>80</code> &amp; <code>443</code> open.</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div style="margin-top:10px;">
                                <strong>Security Checklist:</strong>
                                (1) Always use <code>https://</code> for relay endpoints.
                                (2) Always set a unique 24+ character <code>RELAY_SECRET</code> &mdash; never leave it empty on a public URL.
                                (3) Never commit secrets or proxy passwords to Git.
                                (4) On VPS, bind <code>HOST=127.0.0.1</code> behind Caddy/Nginx instead of exposing port <code>8787</code> directly.
                            </div>
                        </div>
                    </details>
                </div>
