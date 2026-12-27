{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            {{-- SECTION: SMART PROXY & MULTI-REGION RELAY POOL --}}
            <section class="section-panel" data-section-panel="proxies" data-title="Smart Proxy &amp; Multi-Region Relay Pool">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Pool Status</div>
                        <div class="stat-val">{{ !empty($proxySettings['enabled']) ? 'Active' : 'Off' }}</div>
                        <div class="stat-sub">Strategy: <code>{{ $proxySettings['strategy'] ?? 'fastest' }}</code></div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Healthy / Enabled</div>
                        <div class="stat-val">{{ $proxySummary['healthy'] ?? 0 }} / {{ $proxySummary['enabled'] ?? 0 }}</div>
                        <div class="stat-sub">{{ $proxySummary['total'] ?? 0 }} total configured nodes</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Cooling Down</div>
                        <div class="stat-val">{{ $proxySummary['cooling_down'] ?? 0 }}</div>
                        <div class="stat-sub">Auto-skipped on 403/429/530</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Relays / Proxies</div>
                        <div class="stat-val">{{ $proxySummary['relays'] ?? 0 }} / {{ $proxySummary['proxies'] ?? 0 }}</div>
                        <div class="stat-sub">Control-plane resolve routing</div>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:16px;">
                    <div class="card">
                        <h2>Pool Routing &amp; Failover Settings</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Routes only lightweight <strong>resolve/metadata</strong> requests (~50 KB/video) across your multi-region relays &amp; proxies, saving up to 99% proxy bandwidth while keeping legacy single-proxy settings as fallback.
                        </div>
                        <form method="POST" action="{{ route('admin.proxies.settings') }}">
                            @csrf
                            <div style="display:grid; gap:8px; margin-bottom:14px;">
                                <label class="check">
                                    <input type="checkbox" name="enabled" value="1" {{ !empty($proxySettings['enabled']) ? 'checked' : '' }}>
                                    <strong>Enable Smart Proxy &amp; Relay Pool</strong>
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="sticky_per_target" value="1" {{ !empty($proxySettings['sticky_per_target']) ? 'checked' : '' }}>
                                    Sticky per video / share URL (keeps same node across retries for 15 min)
                                </label>
                                <label class="check">
                                    <input type="checkbox" name="fallback_to_direct" value="1" {{ !empty($proxySettings['fallback_to_direct']) ? 'checked' : '' }}>
                                    Fall back to legacy Cloudflare relay / direct request if all pool nodes fail
                                </label>
                            </div>

                            <label for="proxyStrategy">Selection Strategy (within each Tier)</label>
                            <select id="proxyStrategy" name="strategy" style="margin-bottom:12px;">
                                @foreach ($proxyStrategies as $strat)
                                    <option value="{{ $strat }}" {{ ($proxySettings['strategy'] ?? 'fastest') === $strat ? 'selected' : '' }}>
                                        {{ strtoupper(str_replace('_', ' ', $strat)) }}
                                        @if ($strat === 'fastest') &mdash; Lowest latency first (Recommended) @endif
                                        @if ($strat === 'round_robin') &mdash; Rotate evenly across nodes @endif
                                        @if ($strat === 'least_used') &mdash; Balance hit count @endif
                                        @if ($strat === 'random') &mdash; Randomize node per request @endif
                                    </option>
                                @endforeach
                            </select>

                            <div class="grid-2">
                                <div>
                                    <label for="proxyCooldown">Cooldown After Block (seconds)</label>
                                    <input type="number" id="proxyCooldown" name="cooldown_seconds" min="15" max="86400" value="{{ (int) ($proxySettings['cooldown_seconds'] ?? 180) }}">
                                </div>
                                <div>
                                    <label for="proxyMaxFailover">Max Failover Attempts</label>
                                    <input type="number" id="proxyMaxFailover" name="max_failover_attempts" min="1" max="10" value="{{ (int) ($proxySettings['max_failover_attempts'] ?? 3) }}">
                                </div>
                            </div>

                            <div class="row-actions" style="margin-top:14px;">
                                <button type="submit" class="btn-ok">Save Pool Settings</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.proxies.reset') }}" style="margin-top:10px;">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Reset All Cooldowns &amp; Metrics</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>Add Proxy or Multi-Region Relay Node</h2>
                        <div class="muted" style="margin-bottom:12px;">
                            Credentials are always masked in the UI and redacted from logs. Use <strong>Tier 1</strong> for free relays and <strong>Tier 2</strong> for paid residential fallback.
                        </div>
                        <form method="POST" action="{{ route('admin.proxies.add') }}">
                            @csrf
                            <div class="grid-2" style="margin-bottom:10px;">
                                <div>
                                    <label for="pxLabel">Node Label</label>
                                    <input type="text" id="pxLabel" name="label" required placeholder="e.g. Oracle SG Relay / IPRoyal US">
                                </div>
                                <div>
                                    <label for="pxType">Type</label>
                                    <select id="pxType" name="type">
                                        @foreach ($proxyTypes as $type)
                                            <option value="{{ $type }}">{{ strtoupper($type) }}{{ $type === 'relay' ? ' (CF / VPS / PHP Relay)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <label for="pxEndpoint">Endpoint URL</label>
                            <input type="text" id="pxEndpoint" name="endpoint" required placeholder="https://relay-sg.yourdomain.com  or  http://user:pass@geo.provider.com:12321" style="margin-bottom:10px;">

                            <div class="grid-2" style="margin-bottom:10px;">
                                <div>
                                    <label for="pxSecret">Relay Secret (<code>X-Relay-Secret</code>, relays only)</label>
                                    <input type="password" id="pxSecret" name="secret" autocomplete="new-password" placeholder="Optional for proxy URLs">
                                </div>
                                <div class="grid-2">
                                    <div>
                                        <label for="pxRegion">Region</label>
                                        <input type="text" id="pxRegion" name="region" maxlength="12" placeholder="US / SG / DE / IN">
                                    </div>
                                    <div>
                                        <label for="pxPriority">Priority Tier</label>
                                        <select id="pxPriority" name="priority">
                                            <option value="1">Tier 1 (Default / Free)</option>
                                            <option value="2">Tier 2 (Fallback / Paid)</option>
                                            <option value="3">Tier 3 (Last Resort)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <label>Allowed Platforms</label>
                            <div style="display:flex; flex-wrap:wrap; gap:8px 14px; margin:6px 0 14px;">
                                @foreach ($proxyPlatforms as $pf)
                                    <label class="check" style="margin:0;">
                                        <input type="checkbox" name="platforms[]" value="{{ $pf }}" {{ $pf === 'all' ? 'checked' : '' }}>
                                        <span>{{ strtoupper($pf) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <button type="submit" class="btn-ok">Add Node to Pool</button>
                        </form>
                    </div>
                </div>

                <div class="card" style="margin-top:16px;">
                    <div class="card-head">
                        <div>
                            <h2>Configured Pool Nodes</h2>
                            <div class="sub">Ordered automatically by Tier (1 &rarr; 2 &rarr; 3), Strategy, and Sticky Cache. Failing nodes cool down automatically.</div>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Node</th>
                                <th>Type / Tier</th>
                                <th>Endpoint (Masked)</th>
                                <th>Platforms</th>
                                <th>Status</th>
                                <th>Stats</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($proxySummary['entries'] ?? [] as $node)
                                <tr>
                                    <td>
                                        <strong>{{ $node['label'] }}</strong>
                                        <div class="muted" style="font-size:0.75rem;">Region: <code>{{ $node['region'] }}</code></div>
                                    </td>
                                    <td>
                                        <span class="pill {{ $node['type'] === 'relay' ? 'ok' : '' }}">{{ strtoupper($node['type']) }}</span>
                                        <span class="pill">T{{ $node['priority'] }}</span>
                                    </td>
                                    <td>
                                        <code style="word-break:break-all;">{{ $node['masked_endpoint'] }}</code>
                                        @if (!empty($node['has_secret']))
                                            <span class="pill ok" style="margin-left:4px;">Secret</span>
                                        @endif
                                    </td>
                                    <td>
                                        @foreach ($node['platforms'] as $pf)
                                            <span class="pill" style="font-size:0.72rem;">{{ strtoupper($pf) }}</span>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if (!$node['enabled'])
                                            <span class="pill off">Disabled</span>
                                        @elseif ($node['in_cooldown'])
                                            <span class="pill warn" title="{{ $node['last_reason'] ?? '' }}">Cooldown ({{ $node['cooldown_seconds_left'] }}s)</span>
                                        @else
                                            <span class="pill ok">Healthy</span>
                                        @endif
                                        @if (!empty($node['last_reason']))
                                            <div class="muted" style="font-size:0.72rem; max-width:210px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $node['last_reason'] }}">{{ $node['last_reason'] }}</div>
                                        @endif
                                    </td>
                                    <td style="font-size:0.8rem; white-space:nowrap;">
                                        Hits: <strong>{{ $node['hits'] }}</strong><br>
                                        Fails: <strong>{{ $node['failures'] }}</strong><br>
                                        Latency: <code>{{ $node['last_latency_ms'] ? $node['last_latency_ms'].'ms' : '—' }}</code>
                                    </td>
                                    <td>
                                        <div class="row-actions" style="flex-wrap:nowrap;">
                                            <form method="POST" action="{{ route('admin.proxies.test', $node['id']) }}">
                                                @csrf
                                                <button type="submit" class="btn-sec btn-sm">Test</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.proxies.toggle', $node['id']) }}">
                                                @csrf
                                                <button type="submit" class="btn-warn btn-sm">{{ $node['enabled'] ? 'Disable' : 'Enable' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.proxies.delete', $node['id']) }}" onsubmit="return confirm('Delete this proxy/relay node?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="muted" style="text-align:center; padding:22px;">
                                        No proxy or multi-region relay nodes added yet. Legacy single-relay settings under <strong>Domains &amp; Cloudflare</strong> / <strong>Proxy &amp; Runtime</strong> remain active.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

{!! view()->file(resource_path('views/admin/dashboard.proxies-docs.blade.php'), $__data)->render() !!}
            </section>
