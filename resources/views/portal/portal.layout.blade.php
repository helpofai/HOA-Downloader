<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    <aside class="sidebar" id="portalSidebar">
        <div class="sb-head">
            <div class="sb-brand">
                <span class="sb-logo">HOA</span>
                <span class="sb-brand-text">Account &amp; API</span>
            </div>
            <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar">&#171;</button>
        </div>

        <nav class="sb-nav" aria-label="Portal Navigation">
            <div class="sb-group-label">Workspace</div>
            <button type="button" class="sb-link active" data-section="overview">
                <span class="sb-link-left"><span class="sb-icon">OV</span><span class="sb-label">Overview</span></span>
                <span class="sb-badge ok">{{ strtoupper($user->status) }}</span>
            </button>
            <button type="button" class="sb-link" data-section="history">
                <span class="sb-link-left"><span class="sb-icon">DL</span><span class="sb-label">Download History</span></span>
                <span class="sb-badge">{{ $activities->count() }}</span>
            </button>
            <button type="button" class="sb-link" data-section="apps">
                <span class="sb-link-left"><span class="sb-icon">KEY</span><span class="sb-label">My Apps &amp; Keys</span></span>
                <span class="sb-badge">{{ $stats['total_apps'] }}</span>
            </button>

            <div class="sb-group-label">Account</div>
            <button type="button" class="sb-link" data-section="profile">
                <span class="sb-link-left"><span class="sb-icon">ME</span><span class="sb-label">Profile &amp; Settings</span></span>
            </button>

            <div class="sb-group-label">Documentation</div>
            <button type="button" class="sb-link" data-section="api-docs">
                <span class="sb-link-left"><span class="sb-icon">API</span><span class="sb-label">API Documentation</span></span>
            </button>
            <button type="button" class="sb-link" data-section="errors">
                <span class="sb-link-left"><span class="sb-icon">ERR</span><span class="sb-label">Error Reference</span></span>
            </button>
        </nav>

        <div class="sb-footer">
            <a href="{{ route('home') }}" class="sb-link">
                <span class="sb-link-left"><span class="sb-icon">&larr;</span><span class="sb-label">Downloader Home</span></span>
            </a>
            @if ($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="sb-link">
                    <span class="sb-link-left"><span class="sb-icon">ADM</span><span class="sb-label">Admin Dashboard</span></span>
                </a>
            @endif
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" class="sb-link">
                    <span class="sb-link-left"><span class="sb-icon">OUT</span><span class="sb-label">Log Out</span></span>
                </button>
            </form>
        </div>
    </aside>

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
