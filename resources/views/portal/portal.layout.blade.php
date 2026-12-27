{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    <aside class="sidebar" id="portalSidebar" aria-label="Developer portal navigation">
        {{-- Brand Header --}}
        <div class="sb-head">
            <div class="sb-brand">
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 56, 'maxWidth' => '236px', 'class' => 'sb-logo-full'])->render() !!}
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 40, 'class' => 'sb-logo-mini'])->render() !!}
            </div>
        </div>

        {{-- Quick Menu Search --}}
        <div class="sb-search-wrap">
            <svg class="sb-search-ico" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="portalSbSearch" class="sb-search" placeholder="Search menu..." autocomplete="off" aria-label="Filter portal menu">
            <span class="sb-search-kbd">/</span>
        </div>

        <nav class="sb-nav" aria-label="Portal Navigation">
            {{-- Pinned Overview --}}
            <button type="button" class="sb-link active" data-section="overview" title="Overview">
                <span class="sb-link-left">
                    <span class="sb-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                    </span>
                    <span class="sb-label">Overview</span>
                </span>
                <span class="sb-badge ok">{{ strtoupper($user->status) }}</span>
            </button>

            {{-- Category 1: Workspace --}}
            <div class="sb-group" data-group="workspace">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Workspace</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="history" title="Download History">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                            </span>
                            <span class="sb-label">Download History</span>
                        </span>
                        <span class="sb-badge">{{ $activities->count() }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="apps" title="My Apps & Keys">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                            </span>
                            <span class="sb-label">My Apps &amp; Keys</span>
                        </span>
                        <span class="sb-badge {{ $stats['total_apps'] > 0 ? 'ok' : '' }}">{{ $stats['total_apps'] }}</span>
                    </button>
                </div>
            </div>

            {{-- Category 2: Account --}}
            <div class="sb-group" data-group="account">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Account</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="profile" title="Profile & Settings">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <span class="sb-label">Profile &amp; Settings</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Category 3: Documentation --}}
            <div class="sb-group" data-group="docs">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Documentation</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="api-docs" title="API Documentation">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                            </span>
                            <span class="sb-label">API Documentation</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="errors" title="Error Reference">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            </span>
                            <span class="sb-label">Error Reference</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="sb-empty-search" id="portalSbEmpty" hidden>No matching menu items</div>
        </nav>

        {{-- Footer Quick Actions --}}
        <div class="sb-footer">
            <a href="{{ route('home') }}" class="sb-link" title="Downloader Home">
                <span class="sb-link-left">
                    <span class="sb-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </span>
                    <span class="sb-label">Downloader Home</span>
                </span>
            </a>
            @if ($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="sb-link" title="Admin Dashboard">
                    <span class="sb-link-left">
                        <span class="sb-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </span>
                        <span class="sb-label">Admin Dashboard</span>
                    </span>
                </a>
            @endif
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" class="sb-link sb-link-logout" title="Log Out">
                    <span class="sb-link-left">
                        <span class="sb-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        </span>
                        <span class="sb-label">Log Out</span>
                    </span>
                </button>
            </form>
        </div>
    </aside>
    <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar" aria-label="Toggle sidebar" aria-expanded="true">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">&#9776;</button>
                <div>
                    <h1 class="page-title" id="portalPageTitle">Account Overview</h1>
                    <div class="sub">Signed in as <strong>{{ $user->name }}</strong> ({{ $user->email }}) &bull; {{ strtoupper($user->role) }}</div>
                </div>
            </div>
            <div class="row-actions">
                {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
                <a href="{{ route('home') }}" class="btn btn-sec btn-sm">Open Downloader</a>
                <a href="{{ route('docs') }}" class="btn btn-sec btn-sm">Full API Docs</a>
                <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn btn-sec btn-sm">OpenAPI Spec</a>
            </div>
        </header>

        <div class="content">
            @if (session('new_raw_token'))
                <div class="token-box">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                        <strong>New API Token (shown once &mdash; copy and store securely):</strong>
                        <button type="button" class="btn btn-ok btn-sm" id="copyRawTokenBtn">Copy Token</button>
                    </div>
                    <div style="margin-top:8px;">
                        <code id="rawTokenVal" style="font-size:0.9rem; padding:6px 10px;">{{ session('new_raw_token') }}</code>
                    </div>
                    <pre>curl -X POST {{ url('/api/resolve') }} -H "X-API-Key: {{ session('new_raw_token') }}" -H "Content-Type: application/json" -d '{"url":"https://terabox.com/s/1xxxx"}'</pre>
                </div>
            @endif

            @if (session('status'))
                <div class="alert ok">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

            {{-- SECTION 1: OVERVIEW --}}
            <section class="section-panel active" data-section-panel="overview" data-title="Account Overview">
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-label">Downloads Saved</div>
                        <div class="stat-val">{{ $stats['downloaded_count'] }}</div>
                        <div class="sub">{{ $stats['played_count'] }} played &bull; {{ $stats['resolved_count'] }} resolved</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Developer Apps</div>
                        <div class="stat-val">{{ $stats['approved_apps'] }} / {{ $stats['total_apps'] }}</div>
                        <div class="sub">Approved / Total apps</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active API Keys</div>
                        <div class="stat-val">{{ $stats['active_tokens'] }}</div>
                        <div class="sub">Auth Mode: {{ $apiKeyRequired ? 'Key Required' : 'Optional' }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">API Usage</div>
                        <div class="stat-val">{{ $stats['requests_today'] }} today</div>
                        <div class="sub">{{ number_format($stats['total_requests']) }} lifetime requests</div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Recent Downloads &amp; Plays</h2>
                                <div class="sub">Latest activity saved to your account.</div>
                            </div>
                            <button type="button" class="btn-sec btn-sm" data-jump="history">View All History</button>
                        </div>
                        @if ($activities->isEmpty())
                            <div class="sub">No videos resolved or downloaded yet. <a href="{{ route('home') }}" style="color:#93c5fd;">Try the Downloader UI</a>.</div>
                        @else
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Action</th>
                                        <th>Format</th>
                                        <th>Open</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($activities->take(5) as $act)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Str::limit($act->title, 34) }}</td>
                                            <td><span class="pill {{ $act->action_type === 'downloaded' ? 'ok' : 'info' }}">{{ ucfirst($act->action_type) }}</span></td>
                                            <td>{{ strtoupper($act->format ?? 'mp4') }} {{ $act->quality ? '('.$act->quality.')' : '' }}</td>
                                            <td><a href="{{ route('home', ['url' => $act->source_url]) }}" class="btn btn-sec btn-sm">Open</a></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Account &amp; Quick Shortcuts</h2>
                                <div class="sub">Manage profile settings, keys, and developer docs.</div>
                            </div>
                        </div>
                        <div class="sub" style="line-height:1.8;">
                            <strong>Account Status:</strong> <span class="pill approved">{{ ucfirst($user->status) }}</span><br>
                            <strong>Member Since:</strong> {{ $user->created_at?->format('Y-m-d') ?? '-' }}<br>
                            <strong>Last Login:</strong> {{ $user->last_login_at ? $user->last_login_at->diffForHumans().' ('.$user->last_login_ip.')' : 'Current session' }}
                        </div>
                        <div class="row-actions" style="margin-top:14px;">
                            <button type="button" class="btn-ok btn-sm" data-jump="apps">Create / Manage Apps</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="profile">Edit Profile &amp; Password</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="api-docs">API Docs</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="errors">Error Codes</button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SECTION 2: DOWNLOAD & PLAY HISTORY --}}
