<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#070b14">
    <meta name="color-scheme" content="dark">
    <title>My Account &amp; Developer Portal - {{ config('app.name', 'HOA Downloader') }}</title>
    <style>
        :root {
            --bg: #070b14;
            --surface: #11192e;
            --surface-2: #17223d;
            --surface-3: #1e2d50;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(96, 165, 250, 0.35);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #6366f1;
            --ok: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 256px;
            --sidebar-collapsed-w: 72px;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100dvh;
            line-height: 1.5;
            overflow-x: clip;
        }
        a, button, input, select { touch-action: manipulation; }
        .layout { display: flex; min-height: 100dvh; }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: rgba(10, 15, 29, 0.96);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100dvh;
            overflow-y: auto;
            transition: width .2s ease, transform .2s ease;
            z-index: 40;
        }
        .sidebar.collapsed { width: var(--sidebar-collapsed-w); }
        .sb-head {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 15px 14px; border-bottom: 1px solid var(--border);
        }
        .sb-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 0.94rem; white-space: nowrap; overflow: hidden; }
        .sb-logo {
            width: 34px; height: 34px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 0.78rem; color: #fff; flex-shrink: 0;
        }
        .sidebar.collapsed .sb-brand-text,
        .sidebar.collapsed .sb-group-label,
        .sidebar.collapsed .sb-label,
        .sidebar.collapsed .sb-badge { display: none; }
        .sb-toggle {
            background: var(--surface-2); border: 1px solid var(--border); color: var(--muted);
            border-radius: 8px; width: 30px; height: 30px; padding: 0; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .sb-nav { padding: 12px 10px; flex: 1; display: flex; flex-direction: column; gap: 4px; }
        .sb-group-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--muted); padding: 10px 10px 4px;
        }
        .sb-link {
            width: 100%; background: transparent; border: 1px solid transparent; color: var(--muted);
            padding: 9px 11px; border-radius: 10px; font-size: 0.86rem; font-weight: 500;
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            cursor: pointer; text-align: left; text-decoration: none;
        }
        .sb-link:hover { background: var(--surface-2); color: var(--text); }
        .sb-link.active {
            background: linear-gradient(90deg, rgba(59,130,246,.22), rgba(99,102,241,.12));
            border-color: var(--border-strong); color: #fff; font-weight: 600;
        }
        .sb-link-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .sb-icon {
            width: 24px; height: 24px; border-radius: 6px; background: var(--surface-2);
            border: 1px solid var(--border); font-size: 0.72rem; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; color: #93c5fd;
        }
        .sb-badge {
            font-size: 0.7rem; padding: 1px 7px; border-radius: 999px;
            background: var(--surface-2); color: var(--muted); font-weight: 700;
        }
        .sb-badge.ok { background: rgba(16,185,129,.16); color: #6ee7b7; }
        .sb-badge.warn { background: rgba(245,158,11,.16); color: #fcd34d; }
        .sidebar.collapsed .sb-link { justify-content: center; padding: 9px 6px; }
        .sb-footer { padding: 12px 10px; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: 6px; }

        /* Main Area */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            padding: 13px 24px; border-bottom: 1px solid var(--border);
            background: rgba(9, 14, 27, 0.92); position: sticky; top: 0; z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mobile-menu-btn {
            display: none; background: var(--surface-2); border: 1px solid var(--border);
            color: var(--text); border-radius: 9px; min-width: 40px; min-height: 40px; cursor: pointer;
        }
        .page-title { margin: 0; font-size: 1.15rem; font-weight: 700; }
        .sub { color: var(--muted); font-size: 0.85rem; }
        .content { padding: 22px 24px 60px; max-width: 1240px; width: 100%; margin: 0 auto; }

        .section-panel { display: none; }
        .section-panel.active { display: block; }

        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px 20px; margin-bottom: 18px; min-width: 0;
        }
        .card-head {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            gap: 10px; margin-bottom: 12px;
        }
        h2 { margin: 0 0 4px; font-size: 1.06rem; }
        h3 { margin: 0 0 6px; font-size: 0.96rem; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px; }
        .stat-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 13px; padding: 14px 16px;
        }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); }
        .stat-val { font-size: 1.35rem; font-weight: 800; margin-top: 4px; }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
        label { display: block; font-size: 0.78rem; color: var(--muted); margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="password"], input[type="number"], textarea, select {
            width: 100%; background: #090e1c; border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 9px 12px; font-size: 0.9rem; outline: none;
        }
        input:focus, textarea:focus, select:focus { border-color: var(--accent); }
        textarea { min-height: 68px; resize: vertical; }
        .scopes { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
        .scope-chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px;
            background: var(--surface-2); border: 1px solid var(--border); border-radius: 8px; font-size: 0.82rem;
        }
        .scope-chip input { width: auto; margin: 0; }

        button, .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: #fff; border: none; border-radius: 9px;
            padding: 9px 14px; font-size: 0.85rem; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .btn-sec { background: var(--surface-2); border: 1px solid var(--border); color: var(--text); }
        .btn-ok { background: #059669; }
        .btn-warn { background: #d97706; }
        .btn-danger { background: #dc2626; }
        .btn-sm { padding: 6px 10px; font-size: 0.77rem; border-radius: 7px; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

        .alert { padding: 12px 15px; border-radius: 10px; margin-bottom: 16px; font-size: 0.9rem; border: 1px solid transparent; }
        .alert.ok { background: rgba(16,185,129,.12); border-color: rgba(16,185,129,.4); color: #a7f3d0; }
        .alert.err { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.4); color: #fecaca; }
        .token-box {
            padding: 14px 16px; border-radius: 12px; margin-bottom: 16px;
            background: rgba(16,185,129,.14); border: 1px solid rgba(16,185,129,.55);
        }

        .pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 0.73rem; font-weight: 700; }
        .pill.approved, .pill.ok { background: rgba(16,185,129,.16); color: #6ee7b7; }
        .pill.pending, .pill.warn { background: rgba(245,158,11,.16); color: #fcd34d; }
        .pill.rejected, .pill.suspended, .pill.err { background: rgba(239,68,68,.16); color: #fca5a5; }
        .pill.info { background: rgba(59,130,246,.16); color: #93c5fd; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 0.84rem; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th { color: var(--muted); font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.04em; }

        code, pre { font-family: ui-monospace, Menlo, Consolas, monospace; background: #080d1a; border: 1px solid var(--border); border-radius: 8px; }
        code { padding: 2px 6px; font-size: 0.8rem; }
        pre { padding: 11px; overflow-x: auto; font-size: 0.78rem; color: #cbd5e1; margin: 8px 0 0; }

        .filter-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .filter-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
        .filter-tab.active { background: var(--accent); border-color: transparent; color: #fff; }
        .history-thumb {
            width: 44px; height: 32px; border-radius: 6px; object-fit: cover;
            background: #080d1a; border: 1px solid var(--border); flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .sidebar-backdrop { display: none; }

        @media (max-width: 900px) {
            .sidebar {
                position: fixed; left: 0; top: 0; visibility: hidden; transform: translateX(-100%);
                padding-bottom: env(safe-area-inset-bottom);
            }
            .sidebar.mobile-open { visibility: visible; transform: translateX(0); }
            .sidebar-backdrop.open { display: block; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 35; }
            .mobile-menu-btn { display: inline-flex; align-items: center; justify-content: center; }
            .sb-toggle { display: none; }
            .topbar { padding: 11px 14px; }
            .content { padding: 14px 14px calc(32px + env(safe-area-inset-bottom)); }
            .grid-2 { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            input[type="text"], input[type="email"], input[type="password"], input[type="number"], textarea, select {
                font-size: 16px; min-height: 44px;
            }
            button, .btn { min-height: 40px; }
            .btn-sm { min-height: 34px; }
        }
    </style>
</head>
<body>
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
    'X-API-Key': 'tbx_live_YOUR_TOKEN'
  },
  body: JSON.stringify({ url: 'https://dm.terabox.app/sharing/link?surl=...', platform: 'auto' })
});
const data = await res.json();
console.log(data.data.video_qualities);</pre>
                    </div>
                    <div class="card">
                        <h3>PHP / Python Examples</h3>
                        <pre>// PHP (Laravel Http Client)
$res = Http::withHeaders(['X-API-Key' => 'tbx_live_YOUR_TOKEN'])
    ->post('{{ url('/api/resolve') }}', ['url' => 'https://terabox.com/s/1xxxx']);

# Python (requests)
r = requests.post('{{ url('/api/resolve') }}',
    headers={'X-API-Key': 'tbx_live_YOUR_TOKEN'},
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
        </div>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('portalSidebar');
    const sbCollapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');
    const pageTitle = document.getElementById('portalPageTitle');
    const navLinks = document.querySelectorAll('.sb-link[data-section]');
    const panels = document.querySelectorAll('.section-panel[data-section-panel]');

    function showSection(name) {
        let matched = null;
        panels.forEach((p) => {
            const on = p.dataset.sectionPanel === name;
            p.classList.toggle('active', on);
            if (on) matched = p;
        });
        if (!matched && panels.length) {
            panels[0].classList.add('active');
            matched = panels[0];
            name = matched.dataset.sectionPanel;
        }
        navLinks.forEach((l) => l.classList.toggle('active', l.dataset.section === name));
        if (matched && pageTitle) {
            pageTitle.textContent = matched.dataset.title || 'Developer Portal';
        }
        history.replaceState(null, '', '#' + name);
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    }

    if (localStorage.getItem('hoa_portal_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        sbCollapseBtn.innerHTML = '&#187;';
    }
    sbCollapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const c = sidebar.classList.contains('collapsed');
        sbCollapseBtn.innerHTML = c ? '&#187;' : '&#171;';
        localStorage.setItem('hoa_portal_sb_collapsed', c ? '1' : '0');
    });

    mobileMenuBtn.addEventListener('click', () => {
        const open = sidebar.classList.toggle('mobile-open');
        sbBackdrop.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    });

    navLinks.forEach((btn) => btn.addEventListener('click', () => showSection(btn.dataset.section)));
    document.querySelectorAll('[data-jump]').forEach((btn) => {
        btn.addEventListener('click', () => showSection(btn.dataset.jump));
    });

    const initialHash = (window.location.hash || '#overview').replace('#', '');
    showSection(initialHash || 'overview');

    const copyBtn = document.getElementById('copyRawTokenBtn');
    const rawTokenVal = document.getElementById('rawTokenVal');
    if (copyBtn && rawTokenVal) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(rawTokenVal.textContent.trim());
                copyBtn.textContent = 'Copied ✓';
                setTimeout(() => { copyBtn.textContent = 'Copy Token'; }, 1600);
            } catch {
                // fallback silently
            }
        });
    }

    const filterBtns = document.querySelectorAll('[data-history-filter]');
    const historySearchInput = document.getElementById('historySearchInput');
    const historyRows = document.querySelectorAll('#historyTableBody tr[data-action]');
    let currentFilter = 'all';

    function applyHistoryFilters() {
        const q = (historySearchInput?.value || '').trim().toLowerCase();
        historyRows.forEach((row) => {
            const matchType = currentFilter === 'all' || row.dataset.action === currentFilter;
            const matchQuery = !q || (row.dataset.search || '').includes(q);
            row.style.display = (matchType && matchQuery) ? '' : 'none';
        });
    }

    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.historyFilter;
            filterBtns.forEach((b) => b.classList.toggle('active', b === btn));
            applyHistoryFilters();
        });
    });
    if (historySearchInput) {
        historySearchInput.addEventListener('input', applyHistoryFilters);
    }
})();
</script>
</body>
</html>
