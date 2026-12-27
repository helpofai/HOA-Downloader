{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="history" data-title="Download &amp; Play History">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>My Download &amp; Activity History</h2>
                            <div class="sub">Personal log of downloaded, played, and resolved links across all platforms.</div>
                        </div>
                        @if ($activities->isNotEmpty())
                            <form method="POST" action="{{ route('portal.history.clear') }}">
                                @csrf
                                <button type="submit" class="btn-danger btn-sm">Clear All History</button>
                            </form>
                        @endif
                    </div>

                    <div class="filter-row">
                        <div class="filter-tabs">
                            <button type="button" class="btn-sec btn-sm filter-tab active" data-history-filter="all">All ({{ $activities->count() }})</button>
                            <button type="button" class="btn-sec btn-sm filter-tab" data-history-filter="downloaded">Downloaded ({{ $stats['downloaded_count'] }})</button>
                            <button type="button" class="btn-sec btn-sm filter-tab" data-history-filter="played">Played ({{ $stats['played_count'] }})</button>
                            <button type="button" class="btn-sec btn-sm filter-tab" data-history-filter="resolved">Resolved ({{ $stats['resolved_count'] }})</button>
                        </div>
                        <input type="text" id="historySearchInput" placeholder="Search title or platform..." style="max-width:260px;">
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Media</th>
                                <th>Platform</th>
                                <th>Action</th>
                                <th>Quality / Size</th>
                                <th>When</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody id="historyTableBody">
                            @forelse ($activities as $item)
                                <tr data-action="{{ $item->action_type }}" data-search="{{ strtolower($item->title.' '.$item->platform_label.' '.$item->format) }}">
                                    <td>
                                        <div style="display:flex; align-items:center; gap:9px; min-width:180px;">
                                            @if ($item->thumbnail)
                                                <img src="{{ $item->thumbnail }}" alt="" class="history-thumb" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                            @else
                                                <span class="history-thumb">&#127916;</span>
                                            @endif
                                            <div style="min-width:0;">
                                                <div style="font-weight:600; word-break:break-word;">{{ $item->title }}</div>
                                                <div class="sub" style="font-size:0.74rem; word-break:break-all;">{{ \Illuminate\Support\Str::limit($item->source_url, 55) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="pill info">{{ $item->platform_label }}</span></td>
                                    <td>
                                        <span class="pill {{ $item->action_type === 'downloaded' ? 'ok' : ($item->action_type === 'played' ? 'info' : 'pending') }}">
                                            {{ ucfirst($item->action_type) }}
                                        </span>
                                    </td>
                                    <td class="sub">
                                        {{ strtoupper($item->format ?? 'mp4') }}
                                        @if ($item->quality) &bull; {{ $item->quality }} @endif
                                        @if ($item->size_formatted) &bull; {{ $item->size_formatted }} @endif
                                    </td>
                                    <td class="sub">{{ $item->updated_at?->diffForHumans() ?? '-' }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="{{ route('home', ['url' => $item->source_url]) }}" class="btn btn-sec btn-sm">Open</a>
                                            <form method="POST" action="{{ route('portal.history.delete', $item) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-sm">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="sub">No history recorded yet. Resolve or download a video on the Downloader page to populate your history.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- SECTION 3: MY APPS & API KEYS --}}
            <section class="section-panel" data-section-panel="apps" data-title="My Apps &amp; API Keys">
                <div class="card">
                    <h2>Create New Application</h2>
                    <div class="sub">
                        Register an app to get scoped API tokens.
                        @if ($requireAppApproval)
                            New apps require administrator approval before generating keys.
                        @endif
                    </div>

                    <form method="POST" action="{{ route('portal.apps.create') }}" style="margin-top:12px;">
                        @csrf
                        <div class="form-grid">
                            <div>
                                <label for="appName">App Name</label>
                                <input type="text" id="appName" name="name" required placeholder="e.g. My Telegram Bot">
                            </div>
                            <div>
                                <label for="appDesc">Description (optional)</label>
                                <input type="text" id="appDesc" name="description" placeholder="Short description of usage">
                            </div>
                            <div>
                                <label for="allowedIps">Allowed IPs / CIDRs (optional, comma-separated)</label>
                                <input type="text" id="allowedIps" name="allowed_ips" placeholder="e.g. 203.0.113.10, 10.0.0.0/24">
                            </div>
                            <div>
                                <label for="allowedOrigins">Allowed Origins (optional, comma-separated)</label>
                                <input type="text" id="allowedOrigins" name="allowed_origins" placeholder="e.g. https://myapp.com">
                            </div>
                        </div>

                        <div style="margin-top:12px;">
                            <label>Requested API Scopes</label>
                            <div class="scopes">
                                @foreach ($availableScopes as $scope)
                                    <label class="scope-chip">
                                        <input type="checkbox" name="scopes[]" value="{{ $scope }}" checked>
                                        <span>{{ $scope }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="btn-ok" style="margin-top:14px;">Create App</button>
                    </form>
                </div>

                @forelse ($apps as $app)
                    <div class="card">
                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:10px;">
                            <div>
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <h2 style="margin:0;">{{ $app->name }}</h2>
                                    <span class="pill {{ $app->status }}">{{ ucfirst($app->status) }}</span>
                                </div>
                                <div class="sub" style="margin-top:4px;">
                                    Scopes: <code>{{ implode(', ', $app->scopes ?? []) }}</code> &bull;
                                    Rate Limit: <strong>{{ $app->rate_limit_per_minute }}/min</strong> &bull;
                                    Daily Quota: <strong>{{ $app->requests_today }} / {{ $app->daily_quota > 0 ? $app->daily_quota : 'Unlimited' }}</strong> &bull;
                                    Total Requests: <strong>{{ $app->total_requests }}</strong>
                                </div>
                                @if ($app->review_note)
                                    <div class="sub" style="margin-top:4px;">Admin Note: {{ $app->review_note }}</div>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('portal.apps.delete', $app) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">Delete App</button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('portal.apps.update', $app) }}" style="margin-top:12px;">
                            @csrf
                            @method('PATCH')
                            <div class="form-grid">
                                <div>
                                    <label>Allowed IPs / CIDRs</label>
                                    <input type="text" name="allowed_ips" value="{{ implode(', ', $app->allowed_ips ?? []) }}" placeholder="Leave empty for any IP">
                                </div>
                                <div>
                                    <label>Allowed Origins</label>
                                    <input type="text" name="allowed_origins" value="{{ implode(', ', $app->allowed_origins ?? []) }}" placeholder="Leave empty for any origin">
                                </div>
                                <div>
                                    <label>Description</label>
                                    <input type="text" name="description" value="{{ $app->description }}">
                                </div>
                            </div>
                            <button type="submit" class="btn-sec btn-sm" style="margin-top:8px;">Update Restrictions</button>
                        </form>

                        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">

                        @if ($app->isApproved())
                            <form method="POST" action="{{ route('portal.tokens.create', $app) }}" class="row-actions">
                                @csrf
                                <input type="text" name="name" placeholder="Token label (e.g. Production)" required style="max-width:220px;">
                                <input type="number" name="expires_in_days" placeholder="Expires (days, optional)" min="1" max="365" style="max-width:200px;">
                                <button type="submit" class="btn-sm">Generate API Key</button>
                            </form>
                        @else
                            <div class="sub">This app is currently <strong>{{ $app->status }}</strong>. Once approved by an administrator, you can generate API tokens here.</div>
                        @endif

                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th>Token Name</th>
                                    <th>Prefix</th>
                                    <th>Status</th>
                                    <th>Requests</th>
                                    <th>Last Used</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse ($app->tokens as $token)
                                    <tr>
                                        <td>{{ $token->name }}</td>
                                        <td><code>{{ $token->key_prefix }}...</code></td>
                                        <td>
                                            @if ($token->isRevoked())
                                                <span class="pill rejected">Revoked</span>
                                            @elseif ($token->isExpired())
                                                <span class="pill pending">Expired</span>
                                            @else
                                                <span class="pill approved">Active</span>
                                            @endif
                                        </td>
                                        <td>{{ $token->request_count }}</td>
                                        <td>{{ $token->last_used_at ? $token->last_used_at->diffForHumans().' ('.$token->last_used_ip.')' : 'Never' }}</td>
                                        <td>
                                            @if ($token->isActive())
                                                <div class="row-actions">
                                                    <form method="POST" action="{{ route('portal.tokens.rotate', [$app, $token]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn-warn btn-sm">Rotate</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('portal.tokens.revoke', [$app, $token]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn-danger btn-sm">Revoke</button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="sub">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="sub">No API tokens generated for this app yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="card"><div class="sub">You haven't created any apps yet. Create one above to get started.</div></div>
                @endforelse
            </section>

            {{-- SECTION 4: EDIT PROFILE & ACCOUNT SETTINGS --}}
