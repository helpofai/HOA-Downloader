{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="users" data-title="User Accounts & Approvals">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>User Accounts &amp; Approvals ({{ $pendingUsersCount }} pending)</h2>
                            <div class="sub">Approve newly registered developers, suspend accounts, or toggle administrator roles.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Apps</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($users as $u)
                                <tr>
                                    <td>
                                        <strong>{{ $u->name }}</strong><br>
                                        <span class="sub">{{ $u->email }}</span>
                                    </td>
                                    <td><span class="pill {{ $u->role === 'admin' ? 'ok' : 'off' }}">{{ strtoupper($u->role) }}</span></td>
                                    <td>
                                        <span class="pill {{ $u->status === 'active' ? 'ok' : ($u->status === 'pending' ? 'warn' : 'off') }}">
                                            {{ ucfirst($u->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $u->api_apps_count }}</td>
                                    <td class="sub">{{ $u->last_login_at ? $u->last_login_at->diffForHumans().' ('.$u->last_login_ip.')' : 'Never' }}</td>
                                    <td>
                                        <div class="row-actions">
                                            @if ($u->status !== 'active')
                                                <form method="POST" action="{{ route('admin.users.approve', $u) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-ok btn-sm">Approve</button>
                                                </form>
                                            @endif
                                            @if ($u->status !== 'suspended' && auth()->id() !== $u->id)
                                                <form method="POST" action="{{ route('admin.users.suspend', $u) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-warn btn-sm">Suspend</button>
                                                </form>
                                            @endif
                                            @if (auth()->id() !== $u->id)
                                                <form method="POST" action="{{ route('admin.users.role', $u) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-sec btn-sm">{{ $u->role === 'admin' ? 'Make User' : 'Make Admin' }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.users.delete', $u) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-danger btn-sm">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="sub">No user accounts registered yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <details class="collapse-box">
                        <summary>User Approval Guide (Roles &amp; Status)</summary>
                        <div class="muted">
                            Newly registered accounts wait in <strong>Pending</strong> until approved (unless auto-approval is turned on under <strong>Proxy &amp; Runtime</strong>). Approved users can open <code>/portal</code> to create developer apps and scoped API keys. Suspend any abusive account to block portal &amp; API access instantly without deleting audit history.
                        </div>
                    </details>
                </div>
            </section>

            {{-- SECTION: DEVELOPER APPS --}}
            <section class="section-panel" data-section-panel="apps" data-title="Developer Apps & API Quotas">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Developer Apps &amp; API Access Approvals ({{ $pendingAppsCount }} pending)</h2>
                            <div class="sub">Approve user-created apps, set per-app rate limits and daily quotas, or suspend API access.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>App / Owner</th>
                                <th>Scopes &amp; Restrictions</th>
                                <th>Usage</th>
                                <th>Status</th>
                                <th>Approval &amp; Quotas</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($apps as $app)
                                <tr>
                                    <td>
                                        <strong>{{ $app->name }}</strong><br>
                                        <span class="sub">{{ $app->user->email ?? 'unknown' }}</span>
                                    </td>
                                    <td>
                                        <code>{{ implode(', ', $app->scopes ?? []) }}</code>
                                        @if ($app->allowed_ips)
                                            <div class="sub">IPs: {{ implode(', ', $app->allowed_ips) }}</div>
                                        @endif
                                        @if ($app->allowed_origins)
                                            <div class="sub">Origins: {{ implode(', ', $app->allowed_origins) }}</div>
                                        @endif
                                    </td>
                                    <td class="sub">
                                        Today: <strong>{{ $app->requests_today }}</strong> / {{ $app->daily_quota > 0 ? $app->daily_quota : '∞' }}<br>
                                        Total: {{ $app->total_requests }} ({{ $app->tokens->whereNull('revoked_at')->count() }} active keys)
                                    </td>
                                    <td>
                                        <span class="pill {{ $app->status === 'approved' ? 'ok' : ($app->status === 'pending' ? 'warn' : 'off') }}">
                                            {{ ucfirst($app->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <form method="POST" action="{{ route('admin.apps.approve', $app) }}" class="row-actions">
                                                @csrf
                                                <input type="number" name="rate_limit_per_minute" value="{{ $app->rate_limit_per_minute }}" min="1" max="10000" style="width:76px; padding:5px 7px; font-size:0.78rem;" title="Req/min">
                                                <input type="number" name="daily_quota" value="{{ $app->daily_quota }}" min="0" max="10000000" style="width:86px; padding:5px 7px; font-size:0.78rem;" title="Daily quota">
                                                <button type="submit" class="btn-ok btn-sm">{{ $app->status === 'approved' ? 'Update' : 'Approve' }}</button>
                                            </form>
                                            @if ($app->status === 'pending')
                                                <form method="POST" action="{{ route('admin.apps.reject', $app) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-danger btn-sm">Reject</button>
                                                </form>
                                            @elseif ($app->status === 'approved')
                                                <form method="POST" action="{{ route('admin.apps.suspend', $app) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-warn btn-sm">Suspend</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="sub">No developer apps created yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <details class="collapse-box">
                        <summary>Developer Apps &amp; Quota Guide (Example Settings)</summary>
                        <div class="muted">
                            Set <strong>Req/min</strong> (e.g. <code>60</code>) to stop bursts and <strong>Daily quota</strong> (e.g. <code>5000</code>, or <code>0</code> for unlimited) to cap daily resolves per app. Approved apps issue scoped <code>hoa_live_EXAMPLE_KEY</code> tokens restricted to their chosen scopes, optional IP allowlist, and CORS origins.
                        </div>
                    </details>
                </div>
            </section>

            {{-- SECTION: MASTER API KEYS --}}
            <section class="section-panel" data-section-panel="api-keys" data-title="Global Master API Keys">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Global Master API Keys</h2>
                            <div class="sub">Server-wide keys with full access (including admin endpoints). Per-user scoped keys are managed under Developer Apps.</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Generate or Add Master API Key</summary>
                        <form method="POST" action="{{ route('admin.keys.add') }}">
                            @csrf
                            <div class="form-grid">
                                <div>
                                    <label for="keyLabel">Key Label</label>
                                    <input type="text" id="keyLabel" name="label" placeholder="e.g. Internal Cron / Admin Script">
                                </div>
                                <div>
                                    <label for="keyVal">Custom Key (leave empty to auto-generate)</label>
                                    <input type="text" id="keyVal" name="key" placeholder="Optional custom API key">
                                </div>
                            </div>
                            <div class="row-actions" style="margin-top:10px;">
                                <button type="submit" name="generate" value="1" class="btn-ok">Generate Random Key</button>
                                <button type="submit" class="btn-sec">Save Custom Key</button>
                            </div>
                        </form>
                    </details>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Label</th>
                                <th>API Key</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($apiKeys as $k)
                                <tr>
                                    <td>{{ $k['label'] }}</td>
                                    <td><code>{{ $k['key'] }}</code></td>
                                    <td>
                                        <span class="pill {{ $k['enabled'] ? 'ok' : 'off' }}">
                                            {{ $k['enabled'] ? 'Active' : 'Disabled' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <form method="POST" action="{{ route('admin.keys.toggle', $k['id']) }}">
                                                @csrf
                                                <button type="submit" class="btn-sec btn-sm">{{ $k['enabled'] ? 'Disable' : 'Enable' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.keys.delete', $k['id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="sub">No master API keys configured yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <details class="collapse-box">
                        <summary>Master API Key Guide &amp; Safe cURL Example</summary>
                        <div class="muted" style="margin-bottom:8px;">
                            Use master keys (prefix <code>hoa_live_</code>) only for trusted backend servers, bots, or cron jobs. For public/customer apps, approve a scoped app under <strong>Developer Apps</strong> instead so rate limits &amp; quotas stay isolated.
                        </div>
                        <pre>curl -X POST "{{ url('/api/media/resolve') }}" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: hoa_live_EXAMPLE_KEY" \
  -d '{"url":"https://example.com/watch/12345","platform":"auto"}'</pre>
                        <div class="muted" style="margin-top:8px;">
                            <strong>Tip:</strong> Never expose <code>hoa_live_EXAMPLE_KEY</code> in frontend JavaScript or mobile app source. Rotate immediately by deleting the old key and generating a replacement if leaked.
                        </div>
                    </details>
                </div>
            </section>

            {{-- SECTION: AUDIT LOG --}}
            {{-- SECTION: SYSTEM UPDATER & SAFE ROLLBACK --}}
