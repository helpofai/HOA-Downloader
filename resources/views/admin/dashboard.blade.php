<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Center - {{ config('app.name') }}</title>
    <style>
        :root {
            --bg: #080d1a;
            --surface: #11182c;
            --surface-2: #17213a;
            --surface-3: #1e2a4a;
            --border: #253457;
            --text: #e6ecf8;
            --muted: #8fa1c7;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --ok: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 270px;
            --sidebar-collapsed-w: 74px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: #0c1222;
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            transition: width .2s ease, transform .2s ease;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 40;
        }
        .sidebar.collapsed {
            width: var(--sidebar-collapsed-w);
        }
        .sb-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 16px 14px;
            border-bottom: 1px solid var(--border);
        }
        .sb-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 0.98rem;
            white-space: nowrap;
            overflow: hidden;
        }
        .sb-logo {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: linear-gradient(135deg, #3b82f6, #10b981);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
            color: #fff;
        }
        .sidebar.collapsed .sb-brand-text,
        .sidebar.collapsed .sb-group-title,
        .sidebar.collapsed .sb-label,
        .sidebar.collapsed .sb-badge,
        .sidebar.collapsed .sb-caret {
            display: none;
        }
        .sb-toggle {
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--muted);
            border-radius: 8px;
            width: 30px;
            height: 30px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .sb-toggle:hover { color: var(--text); background: var(--surface-3); }

        .sb-nav {
            padding: 12px 10px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        /* Collapsible Sidebar Group */
        .sb-group {
            border-radius: 10px;
        }
        .sb-group-btn {
            width: 100%;
            background: transparent;
            border: none;
            color: var(--muted);
            padding: 8px 10px;
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            border-radius: 8px;
        }
        .sb-group-btn:hover { background: rgba(255,255,255,.04); color: var(--text); }
        .sb-caret { transition: transform .18s ease; font-size: 0.75rem; }
        .sb-group.is-collapsed .sb-caret { transform: rotate(-90deg); }
        .sb-group.is-collapsed .sb-group-items { display: none; }
        .sidebar.collapsed .sb-group-btn { justify-content: center; padding: 6px; }
        .sidebar.collapsed .sb-group.is-collapsed .sb-group-items { display: flex; }

        .sb-group-items {
            display: flex;
            flex-direction: column;
            gap: 3px;
            margin-top: 2px;
        }

        .sb-link {
            width: 100%;
            background: transparent;
            border: 1px solid transparent;
            color: var(--muted);
            padding: 9px 11px;
            border-radius: 9px;
            font-size: 0.87rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            text-align: left;
            text-decoration: none;
            transition: background .12s, color .12s, border-color .12s;
        }
        .sb-link-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .sb-icon {
            width: 20px;
            text-align: center;
            font-size: 0.98rem;
            flex-shrink: 0;
        }
        .sb-label {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sb-link:hover {
            background: var(--surface);
            color: var(--text);
        }
        .sb-link.active {
            background: rgba(59, 130, 246, 0.16);
            border-color: rgba(59, 130, 246, 0.4);
            color: #fff;
            font-weight: 600;
        }
        .sidebar.collapsed .sb-link { justify-content: center; padding: 10px; }

        .sb-badge {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            background: var(--surface-3);
            color: var(--text);
        }
        .sb-badge.warn { background: rgba(245,158,11,.2); color: #fcd34d; }
        .sb-badge.ok { background: rgba(16,185,129,.2); color: #6ee7b7; }

        .sb-footer {
            padding: 12px 10px;
            border-top: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        /* Main Area */
        .main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background: radial-gradient(circle at top right, #131d3a 0%, var(--bg) 50%);
        }
        .topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            background: rgba(12, 18, 34, 0.75);
            backdrop-filter: blur(8px);
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .mobile-menu-btn {
            display: none;
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 8px;
            padding: 7px 10px;
            cursor: pointer;
        }
        .topbar h1 { margin: 0; font-size: 1.25rem; }
        .topbar-sub { font-size: 0.82rem; color: var(--muted); }
        .content { padding: 22px 24px 64px; max-width: 1200px; width: 100%; }

        .section-panel { display: none; }
        .section-panel.active { display: block; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 18px; }
        .stat {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 13px; padding: 16px;
        }
        .stat-label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
        .stat-val { font-size: 1.35rem; font-weight: 700; margin-top: 4px; }
        .stat-sub { font-size: 0.8rem; color: var(--muted); margin-top: 3px; }

        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 20px; margin-bottom: 18px;
        }
        .card-head {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            gap: 10px; margin-bottom: 12px;
        }
        h2 { margin: 0; font-size: 1.08rem; }
        .sub { color: var(--muted); font-size: 0.85rem; }

        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        label { display: block; font-size: 0.79rem; color: var(--muted); margin-bottom: 5px; }
        input[type="text"], input[type="password"], input[type="number"], input[type="url"], select, textarea {
            width: 100%; background: #0a1020; border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 9px 12px; font-size: 0.89rem; outline: none;
        }
        textarea { min-height: 76px; resize: vertical; font-family: ui-monospace, monospace; font-size: 0.82rem; }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); }

        .check-row {
            display: flex; align-items: center; gap: 9px; padding: 10px 12px;
            background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px;
            cursor: pointer; font-size: 0.86rem; color: var(--text); margin: 0;
        }
        .check-row input { width: auto; margin: 0; }

        button, .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: var(--accent); color: #fff; border: none; border-radius: 9px;
            padding: 9px 15px; font-size: 0.85rem; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        button:hover, .btn:hover { background: var(--accent-hover); }
        .btn-sec { background: var(--surface-2); border: 1px solid var(--border); color: var(--text); }
        .btn-sec:hover { background: var(--surface-3); }
        .btn-ok { background: #059669; }
        .btn-ok:hover { background: #047857; }
        .btn-warn { background: #d97706; }
        .btn-warn:hover { background: #b45309; }
        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-sm { padding: 6px 10px; font-size: 0.78rem; border-radius: 7px; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

        .alert {
            padding: 12px 15px; border-radius: 10px; margin-bottom: 16px; font-size: 0.89rem;
            border: 1px solid transparent;
        }
        .alert.ok { background: rgba(16,185,129,.12); border-color: rgba(16,185,129,.4); color: #a7f3d0; }
        .alert.err { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.4); color: #fecaca; }

        /* Collapsible <details> blocks inside cards */
        details.collapse-box {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 12px 14px;
            margin-top: 12px;
        }
        details.collapse-box summary {
            cursor: pointer;
            font-weight: 600;
            font-size: 0.88rem;
            color: #bfdbfe;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        details.collapse-box summary::after {
            content: '▾';
            font-size: 0.85rem;
            color: var(--muted);
        }
        details.collapse-box[open] summary { margin-bottom: 12px; }
        details.collapse-box[open] summary::after { content: '▴'; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.85rem; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th { color: var(--muted); font-weight: 600; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.03em; }
        .table-wrap { overflow-x: auto; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.74rem; font-weight: 600; }
        .pill.ok { background: rgba(16,185,129,.15); color: #6ee7b7; }
        .pill.warn { background: rgba(245,158,11,.15); color: #fcd34d; }
        .pill.off { background: rgba(148,163,184,.15); color: #cbd5e1; }

        code, pre {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: #0a1020; border: 1px solid var(--border); border-radius: 8px;
        }
        code { padding: 2px 6px; font-size: 0.81rem; }
        pre { padding: 12px; overflow-x: auto; font-size: 0.8rem; color: #cbd5e1; margin: 8px 0 0; }

        .sidebar-backdrop { display: none; }

        @media (max-width: 900px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                transform: translateX(-100%);
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            .sidebar-backdrop.open {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,.55);
                z-index: 35;
            }
            .mobile-menu-btn { display: inline-flex; }
            .sb-toggle { display: none; }
            .content { padding: 16px; }
        }

        /* System Updater & Live Terminal */
        .upd-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        .upd-tab { background: var(--surface-2); border: 1px solid var(--border); color: var(--muted); border-radius: 9px; padding: 7px 14px; font-size: 0.83rem; font-weight: 600; cursor: pointer; }
        .upd-tab.active { background: rgba(59, 130, 246, 0.18); color: #bfdbfe; border-color: rgba(59, 130, 246, 0.55); }
        .upd-pane { display: none; }
        .upd-pane.active { display: block; }
        .upd-check-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-top: 10px; }
        .upd-check-card { background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 9px; }
        .upd-check-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; flex: 0 0 auto; background: var(--ok); }
        .upd-check-dot.warn { background: var(--warn); }
        .upd-check-dot.fail { background: var(--danger); }
        .upd-opts { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px; margin: 12px 0; }
        .upd-opt { display: flex; align-items: center; gap: 8px; background: var(--surface-2); border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; font-size: 0.82rem; cursor: pointer; }
        .upd-terminal-wrap { background: #050811; border: 1px solid #263659; border-radius: 12px; overflow: hidden; margin-top: 12px; }
        .upd-term-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 12px; background: #0d1527; border-bottom: 1px solid #202f4f; flex-wrap: wrap; }
        .upd-term-dots { display: flex; align-items: center; gap: 6px; }
        .upd-term-dots i { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .upd-term-dots i:nth-child(1) { background: #ef4444; }
        .upd-term-dots i:nth-child(2) { background: #f59e0b; }
        .upd-term-dots i:nth-child(3) { background: #10b981; }
        .upd-term-title { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.78rem; color: #94a3b8; margin-left: 8px; }
        .upd-term-progress { height: 6px; background: #0f172a; width: 100%; overflow: hidden; }
        .upd-term-progress > span { display: block; height: 100%; width: 0%; background: linear-gradient(90deg, #3b82f6, #22d3ee, #10b981); transition: width 0.2s ease; }
        .upd-term-body { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.79rem; line-height: 1.55; padding: 12px 14px; min-height: 190px; max-height: 360px; overflow-y: auto; color: #cbd5e1; white-space: pre-wrap; word-break: break-word; }
        .term-line { margin-bottom: 3px; }
        .term-ts { color: #64748b; }
        .term-step { color: #60a5fa; font-weight: 700; }
        .term-ok { color: #34d399; font-weight: 600; }
        .term-warn { color: #fbbf24; }
        .term-error { color: #f87171; font-weight: 700; }
        .term-info { color: #cbd5e1; }
        .upd-release-box { background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 10px; padding: 12px 14px; margin: 12px 0; font-size: 0.84rem; }
        .upd-release-box.idle { background: var(--surface-2); border-color: var(--border); color: var(--muted); }
    </style>
</head>
<body>
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    {{-- Collapsible Sidebar Navigation --}}
    <aside class="sidebar" id="adminSidebar">
        <div class="sb-head">
            <div class="sb-brand">
                <span class="sb-logo">HOA</span>
                <span class="sb-brand-text">HOA Admin</span>
            </div>
            <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar">&#171;</button>
        </div>

        <nav class="sb-nav">
            <button type="button" class="sb-link active" data-section="overview">
                <span class="sb-link-left">
                    <span class="sb-icon">&#9635;</span>
                    <span class="sb-label">Overview</span>
                </span>
                @if ($pendingUsersCount + $pendingAppsCount > 0)
                    <span class="sb-badge warn">{{ $pendingUsersCount + $pendingAppsCount }}</span>
                @endif
            </button>

            {{-- Collapsible Group 1: TeraBox Engine --}}
            <div class="sb-group" data-group="engine">
                <button type="button" class="sb-group-btn">
                    <span class="sb-group-title">TeraBox Engine</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="cookies">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127850;</span>
                            <span class="sb-label">Cookie Pool</span>
                        </span>
                        <span class="sb-badge {{ $cookieSummary['healthy'] > 0 ? 'ok' : 'warn' }}">
                            {{ $cookieSummary['healthy'] }}/{{ $cookieSummary['total'] }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="domains">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127760;</span>
                            <span class="sb-label">Domains &amp; Cloudflare</span>
                        </span>
                        <span class="sb-badge">{{ count($supportedDomains) }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="facebook">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127916;</span>
                            <span class="sb-label">Facebook API</span>
                        </span>
                        <span class="sb-badge {{ !empty($facebookSettings['enabled']) ? 'ok' : 'warn' }}">
                            {{ !empty($facebookSettings['enabled']) ? 'On' : 'Off' }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="xhamster">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127909;</span>
                            <span class="sb-label">xHamster API</span>
                        </span>
                        <span class="sb-badge {{ !empty($xhamsterSettings['enabled']) ? 'ok' : 'warn' }}">
                            {{ !empty($xhamsterSettings['enabled']) ? 'On' : 'Off' }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="runtime">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#9881;</span>
                            <span class="sb-label">Proxy &amp; Runtime</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="tester">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#9889;</span>
                            <span class="sb-label">Live Tester &amp; .env</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="diagnostics">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128269;</span>
                            <span class="sb-label">Diagnostics Logs</span>
                        </span>
                        <span class="sb-badge {{ count($diagnosticsLog['entries']) > 0 ? 'warn' : 'ok' }}">
                            {{ count($diagnosticsLog['entries']) }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="updater">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128640;</span>
                            <span class="sb-label">System Updater</span>
                        </span>
                        <span class="sb-badge {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? 'warn' : 'ok' }}">
                            {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? $updater['migrations']['pending_count'].' DB' : 'v'.($updater['version']['version'] ?? '2.1.0') }}
                        </span>
                    </button>
                </div>
            </div>

            {{-- Collapsible Group 2: Access & Security --}}
            <div class="sb-group" data-group="security">
                <button type="button" class="sb-group-btn">
                    <span class="sb-group-title">Access &amp; Security</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="users">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128101;</span>
                            <span class="sb-label">User Approvals</span>
                        </span>
                        @if ($pendingUsersCount > 0)
                            <span class="sb-badge warn">{{ $pendingUsersCount }}</span>
                        @else
                            <span class="sb-badge">{{ $users->count() }}</span>
                        @endif
                    </button>
                    <button type="button" class="sb-link" data-section="apps">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128273;</span>
                            <span class="sb-label">Developer Apps</span>
                        </span>
                        @if ($pendingAppsCount > 0)
                            <span class="sb-badge warn">{{ $pendingAppsCount }}</span>
                        @else
                            <span class="sb-badge">{{ $apps->count() }}</span>
                        @endif
                    </button>
                    <button type="button" class="sb-link" data-section="api-keys">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128274;</span>
                            <span class="sb-label">Master API Keys</span>
                        </span>
                        <span class="sb-badge">{{ count($apiKeys) }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="audit">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128220;</span>
                            <span class="sb-label">Audit Log</span>
                        </span>
                    </button>
                </div>
            </div>
        </nav>

        <div class="sb-footer">
            <a href="{{ route('home') }}" class="sb-link">
                <span class="sb-link-left">
                    <span class="sb-icon">&#127916;</span>
                    <span class="sb-label">Downloader UI</span>
                </span>
            </a>
            @if (auth()->check() && auth()->user()->isActive())
                <a href="{{ route('portal.index') }}" class="sb-link">
                    <span class="sb-link-left">
                        <span class="sb-icon">&#128187;</span>
                        <span class="sb-label">Developer Portal</span>
                    </span>
                </a>
            @endif
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="sb-link">
                    <span class="sb-link-left">
                        <span class="sb-icon">&#128682;</span>
                        <span class="sb-label">Log Out</span>
                    </span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content --}}
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn">&#9776;</button>
                <div>
                    <h1>Admin Control Center</h1>
                    <div class="topbar-sub" id="sectionTitle">System Overview &amp; Quick Controls</div>
                </div>
            </div>
            <div class="row-actions">
                <span class="pill {{ $general['require_api_key'] ? 'warn' : 'ok' }}">
                    API Auth: {{ $general['require_api_key'] ? 'Protected' : 'Open' }}
                </span>
                <span class="pill ok">DB: {{ strtoupper($dbDriver) }}</span>
            </div>
        </header>

        <div class="content">
            @if (session('status'))
                <div class="alert ok">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

            {{-- SECTION: OVERVIEW --}}
            <section class="section-panel active" data-section-panel="overview" data-title="System Overview & Quick Controls">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Cookie Pool</div>
                        <div class="stat-val">{{ $cookieSummary['healthy'] }} / {{ $cookieSummary['total'] }} healthy</div>
                        <div class="stat-sub">Strategy: {{ $general['rotation_strategy'] }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Pending Approvals</div>
                        <div class="stat-val">{{ $pendingUsersCount }} users &bull; {{ $pendingAppsCount }} apps</div>
                        <div class="stat-sub">{{ $users->count() }} total users &bull; {{ $apps->count() }} apps</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">API-Key Protection</div>
                        <div class="stat-val">{{ $general['require_api_key'] ? 'Required' : 'Open' }}</div>
                        <div class="stat-sub">{{ count(array_filter($apiKeys, fn($k) => $k['enabled'])) }} master keys active</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Randomization</div>
                        <div class="stat-val">UA: {{ $general['randomize_user_agent'] ? 'Random' : 'Fixed' }}</div>
                        <div class="stat-sub">Rate limit: {{ $general['rate_limit_per_minute'] }}/min</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Quick Actions</h2>
                            <div class="sub">Jump directly to any control section or run common maintenance tasks.</div>
                        </div>
                    </div>
                    <div class="row-actions">
                        <button type="button" class="btn-sm" data-jump="cookies">Manage Cookies</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="users">Review Users ({{ $pendingUsersCount }})</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="apps">Review Apps ({{ $pendingAppsCount }})</button>
                        <button type="button" class="btn-sm btn-sec" data-jump="runtime">Settings &amp; Policies</button>
                        <button type="button" class="btn-sm btn-warn" data-jump="diagnostics">Diagnostics Logs ({{ count($diagnosticsLog['entries']) }})</button>
                        <button type="button" class="btn-sm btn-ok" data-jump="updater">System Updater (v{{ $updater['version']['version'] ?? '2.1.0' }})</button>
                        <form method="POST" action="{{ route('admin.cookies.randomize') }}">
                            @csrf
                            <button type="submit" class="btn-warn btn-sm">Randomize Cookie Order</button>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Clear Cache</button>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.sync_env') }}">
                            @csrf
                            <button type="submit" class="btn-sec btn-sm">Sync to .env</button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- SECTION: COOKIE POOL --}}
            <section class="section-panel" data-section-panel="cookies" data-title="TeraBox Cookie Pool & Rotation">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>TeraBox <code>ndus</code> Cookie Pool</h2>
                            <div class="sub">Manage multiple TeraBox accounts. Unhealthy cookies automatically cool down and rotate.</div>
                        </div>
                        <div class="row-actions">
                            <form method="POST" action="{{ route('admin.cookies.randomize') }}">
                                @csrf
                                <button type="submit" class="btn-warn btn-sm">Randomize Order</button>
                            </form>
                            <form method="POST" action="{{ route('admin.cookies.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Cooldowns &amp; Hits</button>
                            </form>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Add Single or Bulk Cookies (<code>||</code> or newline-separated)</summary>
                        <form method="POST" action="{{ route('admin.cookies.add') }}">
                            @csrf
                            <div class="grid-2">
                                <div>
                                    <label for="cookieLabel">Label (optional)</label>
                                    <input type="text" id="cookieLabel" name="label" placeholder="e.g. Account 1">
                                </div>
                                <div>
                                    <label for="cookieValue">Cookie String or Raw <code>ndus</code> Token</label>
                                    <textarea id="cookieValue" name="cookie" required placeholder="ndus=YOUR_TOKEN; lang=en"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn-ok" style="margin-top:10px;">Add Cookie(s)</button>
                        </form>
                    </details>

                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Label</th>
                                <th>Cookie (Masked)</th>
                                <th>Status</th>
                                <th>Hits</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($cookies as $c)
                                <tr>
                                    <td>{{ $c['label'] }}</td>
                                    <td><code>{{ $c['masked'] }}</code></td>
                                    <td>
                                        @if (!$c['enabled'])
                                            <span class="pill off">Disabled</span>
                                        @elseif ($c['in_cooldown'])
                                            <span class="pill warn" title="{{ $c['reason'] ?? '' }}">Cooldown</span>
                                        @else
                                            <span class="pill ok">Healthy</span>
                                        @endif
                                    </td>
                                    <td>{{ $c['hits'] }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <form method="POST" action="{{ route('admin.cookies.toggle', $c['id']) }}">
                                                @csrf
                                                <button type="submit" class="btn-sec btn-sm">{{ $c['enabled'] ? 'Disable' : 'Enable' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cookies.delete', $c['id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="sub">No cookies added yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Live Cookie Configuration & Complete Documentation --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Cookie Configuration Data &amp; Documentation</h2>
                            <div class="sub">Live runtime values from <code>config('terabox.*')</code>, database settings, and complete setup reference for <code>#cookies</code>.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sec btn-sm" data-jump="runtime">Edit Cookie Policies</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="tester">Sync to .env</button>
                        </div>
                    </div>

                    @php
                        $activeCookieList = config('terabox.cookies', []);
                        $activeCookieCount = is_array($activeCookieList) ? count($activeCookieList) : 0;
                        $cooldownCount = max(0, (int) ($cookieSummary['total'] ?? 0) - (int) ($cookieSummary['healthy'] ?? 0));
                    @endphp

                    <div class="stats" style="margin-bottom:14px;">
                        <div class="stat-card">
                            <div class="stat-label">Active / Healthy Pool</div>
                            <div class="stat-val">{{ $cookieSummary['healthy'] }} / {{ $cookieSummary['total'] }}</div>
                            <div class="sub" style="margin-top:4px;">{{ $cooldownCount }} in cooldown &bull; {{ $activeCookieCount }} enabled in runtime config</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Rotation Strategy</div>
                            <div class="stat-val"><code>{{ $general['rotation_strategy'] }}</code></div>
                            <div class="sub" style="margin-top:4px;"><code>round_robin</code>, <code>random</code>, or <code>least_used</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Cooldown Window</div>
                            <div class="stat-val">{{ $general['cookie_cooldown_seconds'] }}s</div>
                            <div class="sub" style="margin-top:4px;">Auto-skip duration on rate-limit / verify failure</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Custom Override &amp; UA</div>
                            <div class="stat-val">{{ $general['allow_custom_cookie'] ? 'Custom On' : 'Pool Only' }}</div>
                            <div class="sub" style="margin-top:4px;">UA Randomize: {{ $general['randomize_user_agent'] ? 'Enabled' : 'Disabled' }}</div>
                        </div>
                    </div>

                    <div class="table-wrap" style="margin-bottom:14px;">
                        <table>
                            <thead>
                            <tr>
                                <th>Config Key (<code>config('terabox.*')</code>)</th>
                                <th><code>.env</code> Variable</th>
                                <th>Default</th>
                                <th>Live Runtime Value</th>
                                <th>Description &amp; Accepted Formats</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>terabox.cookies</code></td>
                                <td><code>TERABOX_COOKIES</code><br><span class="sub">Fallback: <code>TERABOX_COOKIE</code>, <code>TERABOX_NDUS</code></span></td>
                                <td><code>[]</code></td>
                                <td>
                                    <span class="pill {{ $activeCookieCount > 0 ? 'ok' : 'warn' }}">
                                        {{ $activeCookieCount }} active {{ $activeCookieCount === 1 ? 'cookie' : 'cookies' }}
                                    </span>
                                    @if (count($cookies) > 0)
                                        <div class="sub" style="margin-top:4px;">
                                            @foreach (array_slice($cookies, 0, 3) as $idx => $entry)
                                                <code>{{ $entry['masked'] }}</code>@if ($idx < min(2, count($cookies) - 1)), @endif
                                            @endforeach
                                            @if (count($cookies) > 3)
                                                +{{ count($cookies) - 3 }} more
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="sub">Accepts <code>||</code>-separated strings (<code>ndus=A; lang=en||ndus=B; lang=en</code>), a JSON array (<code>["ndus=A","ndus=B"]</code>), comma-separated tokens (when no <code>expires=</code>), or raw <code>ndus</code> tokens (auto-normalized to <code>lang=en; ndus=...</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.rotation_strategy</code></td>
                                <td><code>TERABOX_COOKIE_ROTATION_STRATEGY</code></td>
                                <td><code>round_robin</code></td>
                                <td><code>{{ (string) config('terabox.rotation_strategy', 'round_robin') }}</code></td>
                                <td class="sub"><strong>round_robin</strong> cycles evenly through healthy cookies via cache index; <strong>random</strong> shuffles healthy cookies per request; <strong>least_used</strong> sorts by lowest recorded hit counter first.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cookie_cooldown_seconds</code></td>
                                <td><code>TERABOX_COOKIE_COOLDOWN_SECONDS</code></td>
                                <td><code>300</code></td>
                                <td><code>{{ (int) config('terabox.cookie_cooldown_seconds', 300) }}</code>s</td>
                                <td class="sub">How long a cookie stays in cache cooldown after failing (CAPTCHA/verify <code>400210</code>/<code>400310</code>, invalid auth <code>-6</code>, or upstream rate-limit). Cooling cookies are only tried after all healthy cookies are exhausted.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.allow_custom_cookie</code></td>
                                <td><code>TERABOX_ALLOW_CUSTOM_COOKIE</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ config('terabox.allow_custom_cookie', true) ? 'true' : 'false' }}</code></td>
                                <td class="sub">When <code>true</code>, callers can supply a one-off cookie via query/JSON <code>cookie</code> / <code>ndus</code> or HTTP header <code>X-TeraBox-Cookie</code>. When <code>false</code>, only admin-managed pool cookies are used.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.randomize_user_agent</code></td>
                                <td><code>TERABOX_RANDOMIZE_USER_AGENT</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.randomize_user_agent', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Rotates browser <code>User-Agent</code> strings from <code>config('terabox.user_agents')</code> ({{ count((array) config('terabox.user_agents', [])) }} presets) per request to reduce fingerprint correlation on shared cookies.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.api_base_url</code> &amp; <code>mirror_origins</code></td>
                                <td><code>TERABOX_API_BASE_URL</code></td>
                                <td><code>https://www.terabox.com</code></td>
                                <td><code>{{ (string) config('terabox.api_base_url') }}</code> <span class="sub">({{ count((array) config('terabox.mirror_origins', [])) }} mirrors)</span></td>
                                <td class="sub">Cookies are sent cleanly across TeraBox mirrors (e.g. <code>1024terabox.com</code>, <code>dm.1024terabox.com</code>, <code>dm.terabox.app</code>) during Strategy 1–3 resolution &amp; transfer/download fallback.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Beginner Step-by-Step Guide: How to Get TeraBox Cookies (<code>ndus</code> &amp; <code>ndut_fmt</code>)</summary>
                        <div style="display:flex;flex-direction:column;gap:14px;padding-top:6px;">
                            <div style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);border-radius:10px;padding:10px 12px;font-size:0.83rem;line-height:1.55;">
                                <strong>Important Safety Tip:</strong> Always use a <strong>spare/secondary TeraBox account</strong> (not your personal files account). Never share your <code>ndus</code> token publicly, in screenshots, or on GitHub. <strong>Do NOT click "Log Out"</strong> in your browser after copying the cookie — logging out immediately cancels the token!
                            </div>

                            {{-- Method 1: Chrome / Edge / Brave --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#93c5fd;">Method 1: Chrome, Edge, or Brave (Recommended for Beginners)</h3>
                                <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                    <li>Open <a href="https://www.1024terabox.com" target="_blank" rel="noopener">1024terabox.com</a> or <a href="https://dm.terabox.app" target="_blank" rel="noopener">dm.terabox.app</a> and <strong>sign in</strong> to your TeraBox account. <em>(Note: it may auto-redirect to <code>dm.1024terabox.com</code> — that's normal!)</em></li>
                                    <li>Open Developer Tools: press <code>F12</code> (or <code>Ctrl + Shift + I</code> on Windows, <code>Cmd + Option + I</code> on Mac). You can also right-click anywhere on the page &rarr; <strong>Inspect</strong>.</li>
                                    <li>Click the <strong>Application</strong> tab at the top (if hidden, click <code>&gt;&gt;</code>).</li>
                                    <li>In the left sidebar, expand <strong>Storage &rarr; Cookies</strong> and click the TeraBox domain (for example <code>https://dm.1024terabox.com</code>).</li>
                                    <li>Find the row named <strong><code>ndus</code></strong> in the table. Click it, copy the full <strong>Value</strong> from the bottom box. <em>(Example shape: <code>YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE</code>)</em></li>
                                    <li><em>Optional (recommended):</em> Also find <strong><code>ndut_fmt</code></strong> and copy its Value.</li>
                                    <li>Scroll up on this page to <strong>Add Cookie</strong>, enter a label like <code>Account 1</code>, paste your cookie, and click <strong>Add Cookie(s)</strong>!</li>
                                </ol>
                            </div>

                            {{-- Method 2: Network Tab Full Cookie --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#6ee7b7;">Method 2: Copy Full Browser Cookie via Network Tab (Best Against Errors &amp; CAPTCHA)</h3>
                                <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                    <li>While signed in on TeraBox, press <code>F12</code> and click the <strong>Network</strong> tab.</li>
                                    <li>Press <code>F5</code> to reload the page so requests appear.</li>
                                    <li>Click <strong>Fetch/XHR</strong> filter, then click any TeraBox request (for example <code>list</code>, <code>user</code>, or <code>main</code>).</li>
                                    <li>On the right, open <strong>Headers &rarr; Request Headers</strong>, find the line starting with <strong><code>cookie:</code></strong> (or <code>Cookie:</code>), right-click its value &rarr; <strong>Copy value</strong>.</li>
                                    <li>Paste the copied string into the <strong>Cookie Formatter &amp; Checker</strong> below to remove any extra <code>Cookie: </code> prefix, then add it to the pool!</li>
                                </ol>
                            </div>

                            {{-- Method 3: Firefox & Mobile --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#c4b5fd;">Method 3: Firefox &amp; Mobile Phones</h3>
                                <ul style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.7;color:#dbe7f7;">
                                    <li><strong>Firefox (Desktop):</strong> Log in &rarr; press <code>F12</code> &rarr; click <strong>Storage</strong> tab (instead of Application) &rarr; <strong>Cookies</strong> &rarr; copy the <strong>Value</strong> of <code>ndus</code> and <code>ndut_fmt</code>.</li>
                                    <li><strong>Android / Mobile:</strong> Install <em>Kiwi Browser</em> (or <em>Firefox</em>) + the <em>Cookie-Editor</em> extension, log in to TeraBox, open Cookie-Editor, tap <strong><code>ndus</code></strong>, copy its Value, and paste it here.</li>
                                </ul>
                            </div>

                            {{-- Copy-Paste Examples --}}
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 8px;font-size:0.95rem;color:#f8fafc;">Valid Cookie Format Examples (Copy &amp; Replace With Your Values)</h3>
                                <pre style="margin:0;font-size:0.78rem;line-height:1.6;"># Example 1 — Bare ndus token ONLY (easiest — app auto-adds "lang=en; ndus=")
YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN

# Example 2 — Standard ndus + lang (recommended minimum)
lang=en; ndus=YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN

# Example 3 — ndus + ndut_fmt (stronger session match)
lang=en; ndus=YTFgQgxteHui09FQZ0wP7OJKif69WIO-EXAMPLE_TOKEN; ndut_fmt=9D9DB80F5DE5FEC3F0337C41B59613B9_EXAMPLE

# Example 4 — Full browser cookie header (best against errno 460030)
lang=en; ndus=EXAMPLE_NDUS; ndut_fmt=EXAMPLE_NDUT_FMT; browserid=EXAMPLE_ID; csrfToken=EXAMPLE_CSRF

# Example 5 — Bulk import MULTIPLE accounts at once (use || or one per line)
lang=en; ndus=ACCOUNT_1_TOKEN||lang=en; ndus=ACCOUNT_2_TOKEN||lang=en; ndus=ACCOUNT_3_TOKEN</pre>
                                <div class="sub" style="margin-top:8px;">
                                    <strong>Automatic normalization:</strong> <code>CookiePoolService::normalizeCookie()</code> ensures every entry includes <code>lang=en</code> and <code>ndus=...</code> before sending upstream, and masks tokens in UI/health outputs.
                                </div>
                            </div>

                            {{-- Interactive Local Cookie Formatter & Checker --}}
                            <div style="background:rgba(59,130,246,0.08);border:1px solid rgba(96,165,250,0.35);border-radius:12px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;color:#bfdbfe;">Interactive Cookie Formatter &amp; Checker (100% Private — Runs in Your Browser)</h3>
                                <div class="sub" style="margin-bottom:8px;">Paste anything from DevTools below to clean it and check if <code>ndus</code> / <code>ndut_fmt</code> are valid before saving. Nothing is uploaded or sent anywhere.</div>
                                <textarea id="cookieHelperInput" rows="3" placeholder="Paste raw ndus token, full Cookie: header, or ndus=...; ndut_fmt=..." style="width:100%;margin-bottom:8px;"></textarea>
                                <div class="row-actions">
                                    <button type="button" class="btn-sm" id="cookieHelperCheckBtn">Format &amp; Check</button>
                                    <button type="button" class="btn-sm btn-ok" id="cookieHelperCopyBtn" style="display:none;">Copy Clean Cookie</button>
                                    <button type="button" class="btn-sm btn-sec" id="cookieHelperSendBtn" style="display:none;">Use in Add Cookie Form</button>
                                </div>
                                <div id="cookieHelperResult" class="sub" style="margin-top:8px;line-height:1.6;"></div>
                            </div>

                            {{-- Troubleshooting Table --}}
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                    <tr>
                                        <th style="width:180px;">Error / Symptom</th>
                                        <th>What It Means</th>
                                        <th>How to Fix It</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td><code>errno: -6</code></td>
                                        <td class="sub">Cookie is expired, invalid, or you logged out in the browser.</td>
                                        <td class="sub">Sign in again, copy a fresh <code>ndus</code> (+ <code>ndut_fmt</code>), and do <strong>not</strong> log out.</td>
                                    </tr>
                                    <tr>
                                        <td><code>errno: 460030</code> / <code>400210</code></td>
                                        <td class="sub">TeraBox asked for CAPTCHA because the server IP is shared or flagged.</td>
                                        <td class="sub">Try a <strong>full cookie</strong> (Method 2), add 2&ndash;3 spare accounts for rotation, or configure a clean proxy in <strong>Proxy &amp; Runtime</strong>.</td>
                                    </tr>
                                    <tr>
                                        <td><code>errno: 2</code></td>
                                        <td class="sub">Signature/API parameters rejected on that mirror or IP.</td>
                                        <td class="sub">Check <strong>Diagnostics Logs</strong>, refresh the cookie, and test switching the share domain (e.g. <code>dm.1024terabox.com</code>).</td>
                                    </tr>
                                    <tr>
                                        <td><code>did not return a download link</code></td>
                                        <td class="sub">Metadata resolved anonymously, but no <code>dlink</code> was returned.</td>
                                        <td class="sub">Make sure at least 1 cookie is <strong>Enabled</strong> and <strong>Healthy</strong>, and open <strong>Diagnostics Logs</strong> to see which step failed.</td>
                                    </tr>
                                    <tr>
                                        <td>Corrupted tiny MP4 (e.g. 101 B)</td>
                                        <td class="sub">TeraBox CDN returned a JSON/HTML error instead of video bytes.</td>
                                        <td class="sub">Refresh the cookie and retry; recent updates now return the exact upstream HTTP error instead of a broken file.</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Rotation Lifecycle, Persistence (<code>terabox_settings</code> DB vs <code>.env</code>) &amp; Failover</summary>
                        <div class="sub" style="line-height:1.65;">
                            <strong>Database Priority:</strong> Any cookie added, toggled, randomized, or removed here is saved in the <code>terabox_settings</code> database table and applied at boot by <code>SettingsService::applyToConfig()</code>, overriding static <code>.env</code> entries immediately.<br>
                            <strong>Sync to <code>.env</code>:</strong> Use <strong>Live Tester &amp; .env Sync</strong> to export enabled cookies and cookie policy keys back into <code>.env</code>.<br>
                            <strong>Cache Keys:</strong> Rotation state and cooldowns live in Laravel cache under <code>terabox:cookie:rr_index</code>, <code>terabox:cookie:hits:&lt;sha1&gt;</code>, and <code>terabox:cookie:cooldown:&lt;sha1&gt;</code>. Clicking <strong>Reset Cooldowns &amp; Hits</strong> clears all active cooldown flags and counters immediately.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Sample <code>.env</code> Config, API Requests &amp; Artisan CLI Commands</summary>
                        <pre># .env multi-cookie configuration
TERABOX_COOKIES="lang=en; ndus=ACCOUNT_1_TOKEN||lang=en; ndus=ACCOUNT_2_TOKEN"
TERABOX_COOKIE_ROTATION_STRATEGY={{ $general['rotation_strategy'] }}
TERABOX_COOKIE_COOLDOWN_SECONDS={{ $general['cookie_cooldown_seconds'] }}
TERABOX_ALLOW_CUSTOM_COOKIE={{ $general['allow_custom_cookie'] ? 'true' : 'false' }}
TERABOX_RANDOMIZE_USER_AGENT={{ $general['randomize_user_agent'] ? 'true' : 'false' }}

# API cookie management & per-request custom cookie override
GET  {{ url('/api/cookies/status') }}
POST {{ url('/api/cookies/reset') }}
GET  {{ url('/api/resolve') }}?url=https://dm.terabox.app/sharing/link?surl=...   # Header: X-TeraBox-Cookie: ndus=...

# Artisan CLI commands
php artisan terabox:cookies
php artisan terabox:cookies --reset
php artisan terabox:download "https://dm.terabox.app/sharing/link?surl=..." --cookie="ndus=YOUR_TOKEN"</pre>
                    </details>
                </div>
            </section>

            {{-- SECTION: PROXY, POLICIES & RUNTIME --}}
            <section class="section-panel" data-section-panel="runtime" data-title="Rotation, Auth Policies & Runtime Controls">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Rotation, Randomization &amp; Approval Policies</h2>
                            <div class="sub">All changes persist in the database and apply immediately across API &amp; Web UI.</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.settings.save') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ $general['require_api_key'] ? 'checked' : '' }}>
                                <span>Require API Key (<code>TERABOX_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_user_approval" value="1" {{ $general['require_user_approval'] ? 'checked' : '' }}>
                                <span>Require Admin Approval for New Users</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_app_approval" value="1" {{ $general['require_app_approval'] ? 'checked' : '' }}>
                                <span>Require Admin Approval for User Apps</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_guest_human_verify" value="1" {{ $general['require_guest_human_verify'] ? 'checked' : '' }}>
                                <span>Bot Protection: Require Human Check for Guests</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="randomize_user_agent" value="1" {{ $general['randomize_user_agent'] ? 'checked' : '' }}>
                                <span>Randomize User-Agent per Request</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="allow_custom_cookie" value="1" {{ $general['allow_custom_cookie'] ? 'checked' : '' }}>
                                <span>Allow Per-Request Custom Cookie</span>
                            </label>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label for="rotation_strategy">Cookie Rotation Strategy</label>
                                <select id="rotation_strategy" name="rotation_strategy">
                                    <option value="round_robin" {{ $general['rotation_strategy'] === 'round_robin' ? 'selected' : '' }}>Round Robin</option>
                                    <option value="random" {{ $general['rotation_strategy'] === 'random' ? 'selected' : '' }}>Randomize (Random)</option>
                                    <option value="least_used" {{ $general['rotation_strategy'] === 'least_used' ? 'selected' : '' }}>Least Used</option>
                                </select>
                            </div>
                            <div>
                                <label for="cookie_cooldown_seconds">Cookie Cooldown (seconds)</label>
                                <input type="number" id="cookie_cooldown_seconds" name="cookie_cooldown_seconds" value="{{ $general['cookie_cooldown_seconds'] }}" min="10" max="86400">
                            </div>
                            <div>
                                <label for="default_app_rate_limit">Default App Rate Limit (req/min)</label>
                                <input type="number" id="default_app_rate_limit" name="default_app_rate_limit" value="{{ $general['default_app_rate_limit'] }}" min="1" max="10000">
                            </div>
                            <div>
                                <label for="default_app_daily_quota">Default App Daily Quota (0 = unlimited)</label>
                                <input type="number" id="default_app_daily_quota" name="default_app_daily_quota" value="{{ $general['default_app_daily_quota'] }}" min="0" max="10000000">
                            </div>
                            <div>
                                <label for="rate_limit_per_minute">Global API Rate Limit (req/min)</label>
                                <input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" value="{{ $general['rate_limit_per_minute'] }}" min="1" max="10000">
                            </div>
                            <div>
                                <label for="cache_ttl">Share Cache TTL (seconds, 0 = off)</label>
                                <input type="number" id="cache_ttl" name="cache_ttl" value="{{ $general['cache_ttl'] }}" min="0" max="86400">
                            </div>
                            <div>
                                <label for="timeout">Upstream Timeout (seconds)</label>
                                <input type="number" id="timeout" name="timeout" value="{{ $general['timeout'] }}" min="5" max="120">
                            </div>
                            <div>
                                <label for="api_base_url">TeraBox Base URL</label>
                                <input type="url" id="api_base_url" name="api_base_url" value="{{ $general['api_base_url'] }}">
                            </div>
                            <div>
                                <label for="http_proxy">HTTP Proxy (optional)</label>
                                <input type="text" id="http_proxy" name="http_proxy" value="{{ $general['http_proxy'] ?? '' }}" placeholder="http://user:pass@host:port">
                            </div>
                            <div>
                                <label for="download_dir">CLI Download Directory</label>
                                <input type="text" id="download_dir" name="download_dir" value="{{ $general['download_dir'] }}">
                            </div>
                            <div>
                                <label for="ffmpeg_mode">Global FFmpeg Engine Mode (TB, YT, FB, IG, TT, X, XH)</label>
                                <select id="ffmpeg_mode" name="ffmpeg_mode">
                                    <option value="auto" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'auto' ? 'selected' : '' }}>Auto Hybrid (Server FFmpeg + Browser WASM)</option>
                                    <option value="server" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'server' ? 'selected' : '' }}>Server Binary Only</option>
                                    <option value="browser_wasm" {{ ($general['ffmpeg_mode'] ?? 'auto') === 'browser_wasm' ? 'selected' : '' }}>Browser WASM Only (Shared Hosting)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" style="margin-top:14px;">Save All Settings</button>
                    </form>

                    <details class="collapse-box">
                        <summary>Session, Cache &amp; Admin Password Security</summary>
                        <div class="row-actions" style="margin-bottom:14px;">
                            <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Clear Share &amp; Config Cache</button>
                            </form>
                            <form method="POST" action="{{ route('admin.settings.clear_cache') }}">
                                @csrf
                                <input type="hidden" name="regenerate_session" value="1">
                                <button type="submit" class="btn-warn btn-sm">Randomize / Regenerate Session ID</button>
                            </form>
                        </div>

                        @if (!$isEnvAdminPassword)
                            <form method="POST" action="{{ route('admin.settings.password') }}">
                                @csrf
                                <label for="new_password">Change Admin Password</label>
                                <div class="form-grid" style="margin-bottom:8px;">
                                    <input type="password" id="new_password" name="password" placeholder="New password (min 8 chars)" required>
                                    <input type="password" name="password_confirmation" placeholder="Confirm new password" required>
                                </div>
                                <button type="submit" class="btn-sec btn-sm">Update Admin Password</button>
                            </form>
                        @else
                            <div class="sub">Admin password is managed by <code>TERABOX_ADMIN_PASSWORD</code> in <code>.env</code>.</div>
                        @endif
                    </details>
                </div>

                {{-- Hybrid FFmpeg Engine Status --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Global Hybrid FFmpeg Engine (TB, YT, FB, IG, TT, X, XH)</h2>
                            <div class="sub">Automatically works across TeraBox, YouTube, Facebook, Instagram, TikTok, X, and xHamster using server FFmpeg when available (<code>TERABOX_FFMPEG_PATH</code> or <code>bin/ffmpeg</code>) or self-hosted browser <code>ffmpeg.wasm</code>.</div>
                        </div>
                        <span class="pill {{ ($ffmpegStatus['mode'] ?? 'unavailable') !== 'unavailable' ? 'ok' : 'warn' }}">
                            Mode: {{ strtoupper(str_replace('_', ' ', (string) ($ffmpegStatus['mode'] ?? 'unavailable'))) }}
                        </span>
                    </div>
                    <div class="stats" style="margin-bottom:10px;">
                        <div class="stat-card">
                            <div class="stat-label">Server FFmpeg Binary</div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['server_ready']) ? 'Ready' : 'Not Ready' }}</div>
                            <div class="sub" style="margin-top:4px;"><code>{{ $ffmpegStatus['binary_path'] ?: 'Not found (place at bin/ffmpeg or set TERABOX_FFMPEG_PATH)' }}</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">PHP <code>proc_open()</code></div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['proc_open_available']) ? 'Enabled' : 'Disabled' }}</div>
                            <div class="sub" style="margin-top:4px;">Required for server-side <code>/api/media/transcode</code></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Browser <code>ffmpeg.wasm</code></div>
                            <div class="stat-val">{{ !empty($ffmpegStatus['browser_wasm_ready']) ? 'Ready' : 'Missing' }}</div>
                            <div class="sub" style="margin-top:4px;">Self-hosted in <code>public/vendor/ffmpeg/</code> (0 server CPU)</div>
                        </div>
                    </div>
                </div>
                {{-- Beginner Step-by-Step Guide: Runtime, Proxy & FFmpeg --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: Runtime, Proxy &amp; Hybrid FFmpeg</h2>
                            <div class="sub">Recommended settings for shared hosting, VPS servers, and fixing blocked live IPs (no coding needed).</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Quick Recommended Presets (Pick What Matches Your Site)</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th style="width:190px;">Site Type</th>
                                    <th>Recommended Toggles</th>
                                    <th>Why It Works Best</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><strong>Public Free Downloader</strong></td>
                                    <td class="sub"><code>API Key: OFF</code> &bull; <code>Guest Human Verify: ON</code> &bull; <code>Rotation: round_robin</code> &bull; <code>Cache TTL: 300s</code></td>
                                    <td class="sub">Visitors can download easily while bot spam is blocked by the human check.</td>
                                </tr>
                                <tr>
                                    <td><strong>Paid / Developer API</strong></td>
                                    <td class="sub"><code>API Key: ON</code> &bull; <code>User Approval: ON</code> &bull; <code>App Approval: ON</code> &bull; <code>Rate Limit: 60/min</code></td>
                                    <td class="sub">Protects your cookies and bandwidth — only approved users with valid keys can call APIs.</td>
                                </tr>
                                <tr>
                                    <td><strong>Shared Hosting (cPanel)</strong></td>
                                    <td class="sub"><code>FFmpeg Mode: auto</code> (falls back to Browser WASM) &bull; <code>Timeout: 25s</code> &bull; <code>Randomize UA: ON</code></td>
                                    <td class="sub">Zero server CPU spikes — MP3/MKV conversion runs directly inside the visitor's browser.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Step-by-Step: How to Set Up <code>TERABOX_HTTP_PROXY</code> (Fixes Live IP Blocks)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>If your live host's IP gets hit with <strong>TeraBox CAPTCHA (<code>errno: 460030</code>)</strong> or <strong>xHamster UK restrictions</strong>, get a small non-UK VPS (Germany, Netherlands, Singapore, US, or India) or an authenticated HTTP proxy.</li>
                            <li>Format the proxy URL like this:
                                <pre style="margin:6px 0;font-size:0.78rem;"># Authenticated HTTP proxy (recommended)
http://username:password@123.45.67.89:3128

# Unauthenticated proxy (only if IP-whitelisted to your hosting server)
http://123.45.67.89:3128

# SOCKS5 proxy (if supported by your server's cURL)
socks5h://username:password@123.45.67.89:1080</pre>
                            </li>
                            <li>Paste it into the <strong>HTTP Proxy</strong> field above (in <strong>Proxy &amp; Runtime</strong>) and click <strong>Save Runtime Settings</strong>.</li>
                            <li>Open <strong>Diagnostics Logs</strong> (<code>#diagnostics</code>), test a TeraBox or xHamster link once, and verify errors are gone.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>Step-by-Step: Understanding &amp; Fixing Hybrid FFmpeg (Server vs Browser)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li><strong>On shared hosting (no FFmpeg binary):</strong> Leave mode on <code>auto</code> (or <code>browser_wasm</code>). Ensure <code>public/vendor/ffmpeg/</code> contains <code>ffmpeg.js</code>, <code>814.ffmpeg.js</code>, <code>ffmpeg-core.js</code>, and <code>ffmpeg-core.wasm</code>.</li>
                            <li><strong>If browser shows <code>Failed to load /vendor/ffmpeg/ffmpeg.js</code>:</strong> Confirm your root <code>.htaccess</code> allows <code>vendor/(ffmpeg|hls)/</code> before blocking PHP's <code>vendor/</code> folder, and open <code>/vendor/ffmpeg/ffmpeg.js</code> directly in a browser tab (it must show JS code, not <code>403 Forbidden</code>).</li>
                            <li><strong>On a VPS / Dedicated server:</strong> Install FFmpeg (<code>apt install ffmpeg</code>) or upload a static binary to <code>bin/ffmpeg</code> (<code>chmod +x bin/ffmpeg</code>) and ensure <code>proc_open</code> is enabled in PHP. The status cards above will switch to <strong>HYBRID</strong> automatically.</li>
                        </ol>
                    </details>
                </div>
            </section>

            {{-- SECTION: DOMAINS & CLOUDFLARE --}}
            <section class="section-panel" data-section-panel="domains" data-title="Multi-Domain Support & Cloudflare Anti-Blocking">
                <div class="grid-2">
                    {{-- Supported Share Domains --}}
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Supported TeraBox Domains ({{ count($supportedDomains) }})</h2>
                                <div class="sub">Add new TeraBox domains (e.g. <code>dm.terabox.app</code>, subdomains are matched automatically).</div>
                            </div>
                            <form method="POST" action="{{ route('admin.domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.domains.add') }}" class="row-actions" style="margin-bottom:12px;">
                            @csrf
                            <input type="text" name="domain" placeholder="dm.terabox.app or https://newdomain.com" required style="flex:1;">
                            <button type="submit" class="btn-ok btn-sm">Add Domain</button>
                        </form>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            @foreach ($supportedDomains as $dom)
                                <form method="POST" action="{{ route('admin.domains.delete') }}" style="display:inline-flex; align-items:center; gap:5px; background:var(--surface-2); border:1px solid var(--border); padding:4px 8px; border-radius:8px;">
                                    @csrf
                                    <input type="hidden" name="domain" value="{{ $dom }}">
                                    <code style="border:none; padding:0; background:transparent;">{{ $dom }}</code>
                                    <button type="submit" style="background:transparent; color:#fca5a5; padding:0 4px; font-size:0.85rem;" title="Remove">&times;</button>
                                </form>
                            @endforeach
                        </div>
                    </div>

                    {{-- Upstream API Mirror Origins --}}
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Upstream API Mirror Origins ({{ count($mirrorOrigins) }})</h2>
                                <div class="sub">Origins swept during share resolution and signature hydration.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.mirrors.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.mirrors.add') }}" class="row-actions" style="margin-bottom:12px;">
                            @csrf
                            <input type="text" name="origin" placeholder="https://dm.terabox.app" required style="flex:1;">
                            <button type="submit" class="btn-ok btn-sm">Add Mirror</button>
                        </form>
                        <div class="table-wrap">
                            <table>
                                <tbody>
                                @foreach ($mirrorOrigins as $mirror)
                                    <tr>
                                        <td><code>{{ $mirror }}</code></td>
                                        <td style="text-align:right;">
                                            <form method="POST" action="{{ route('admin.mirrors.delete') }}">
                                                @csrf
                                                <input type="hidden" name="origin" value="{{ $mirror }}">
                                                <button type="submit" class="btn-danger btn-sm">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Multi-Platform Domain & Subdomain Allowlist (Auto-Synced to cloudflare-worker/relay.js) --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>All-Platform Domain &amp; Subdomain Manager ({{ $relaySuffixCount }} synced to <code>cloudflare-worker/relay.js</code>)</h2>
                            <div class="sub">Add or remove any domain or subdomain for <strong>TB, YT, FB, IG, TT, X, XH</strong>. Every change automatically updates <code>ALLOWED_TARGET_SUFFIXES</code> in <code>cloudflare-worker/relay.js</code>.</div>
                        </div>
                        <div class="row-actions">
                            <form method="POST" action="{{ route('admin.relay.sync') }}">
                                @csrf
                                <button type="submit" class="btn-ok btn-sm">Sync Now to relay.js</button>
                            </form>
                            <form method="POST" action="{{ route('admin.platform_domains.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset YT/IG/TT/X</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.platform_domains.add') }}" class="row-actions" style="margin-bottom:14px;">
                        @csrf
                        <select name="platform" aria-label="Platform" style="max-width:210px;">
                            <option value="terabox">TB &mdash; TeraBox</option>
                            <option value="youtube">YT &mdash; YouTube</option>
                            <option value="facebook">FB &mdash; Facebook</option>
                            <option value="instagram">IG &mdash; Instagram</option>
                            <option value="tiktok">TT &mdash; TikTok</option>
                            <option value="twitter">X &mdash; X / Twitter</option>
                            <option value="xhamster">XH &mdash; xHamster</option>
                        </select>
                        <input type="text" name="domain" placeholder="Add domain or subdomain (e.g. ss.tiktok.com, xhamster21.com, dm.terabox.app)" required style="flex:1;">
                        <button type="submit" class="btn-ok btn-sm">Add &amp; Sync to relay.js</button>
                    </form>

                    @php
                        $allPlatformDomMap = [
                            'terabox' => ['label' => 'TB (TeraBox)', 'hosts' => $supportedDomains],
                            'youtube' => ['label' => 'YT (YouTube)', 'hosts' => $platformDomains['youtube'] ?? []],
                            'facebook' => ['label' => 'FB (Facebook)', 'hosts' => $facebookSettings['allowed_hosts'] ?? []],
                            'instagram' => ['label' => 'IG (Instagram)', 'hosts' => $platformDomains['instagram'] ?? []],
                            'tiktok' => ['label' => 'TT (TikTok)', 'hosts' => $platformDomains['tiktok'] ?? []],
                            'twitter' => ['label' => 'X (Twitter)', 'hosts' => $platformDomains['twitter'] ?? []],
                            'xhamster' => ['label' => 'XH (xHamster)', 'hosts' => $xhamsterSettings['allowed_hosts'] ?? []],
                        ];
                    @endphp
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th style="width:155px;">Platform</th>
                                <th>Configured Domains &amp; Subdomains</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($allPlatformDomMap as $platKey => $platInfo)
                                <tr>
                                    <td><strong>{{ $platInfo['label'] }}</strong></td>
                                    <td>
                                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                            @foreach ($platInfo['hosts'] as $pHost)
                                                <form method="POST" action="{{ route('admin.platform_domains.delete') }}" style="display:inline-flex; align-items:center; gap:5px; background:var(--surface-2); border:1px solid var(--border); padding:3px 8px; border-radius:8px;">
                                                    @csrf
                                                    <input type="hidden" name="platform" value="{{ $platKey }}">
                                                    <input type="hidden" name="domain" value="{{ $pHost }}">
                                                    <code style="border:none; padding:0; background:transparent;">{{ $pHost }}</code>
                                                    <button type="submit" style="background:transparent; color:#fca5a5; padding:0 3px; font-size:0.85rem;" title="Remove">&times;</button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Cloudflare Anti-Blocking & Proxy Controls --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Cloudflare Anti-Blocking &amp; Edge Relay</h2>
                            <div class="sub">Route upstream TeraBox lookups through a free Cloudflare Worker (to avoid shared-hosting IP bans) and trust Cloudflare proxy headers.</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.settings.cloudflare') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="try_incoming_origin_first" value="1" {{ $general['try_incoming_origin_first'] ? 'checked' : '' }}>
                                <span>Try Incoming Link's Own Origin First (e.g. <code>dm.terabox.app</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="use_cloudflare_relay" value="1" {{ $general['use_cloudflare_relay'] ? 'checked' : '' }}>
                                <span>Route Upstream Requests via Cloudflare Worker Relay</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="trust_cloudflare_proxy" value="1" {{ $general['trust_cloudflare_proxy'] ? 'checked' : '' }}>
                                <span>Trust Cloudflare <code>CF-Connecting-IP</code> Header</span>
                            </label>
                        </div>
                        <div class="form-grid">
                            <div>
                                <label for="cloudflare_relay_url">Cloudflare Worker Relay URL (optional)</label>
                                <input type="url" id="cloudflare_relay_url" name="cloudflare_relay_url" value="{{ $general['cloudflare_relay_url'] ?? '' }}" placeholder="https://terabox-cf-relay.your-name.workers.dev">
                            </div>
                            <div>
                                <label for="cloudflare_relay_secret">Relay Secret (<code>X-Relay-Secret</code>)</label>
                                <input type="password" id="cloudflare_relay_secret" name="cloudflare_relay_secret" value="{{ $general['cloudflare_relay_secret'] ?? '' }}" placeholder="Matches wrangler RELAY_SECRET">
                            </div>
                        </div>
                        <button type="submit" style="margin-top:12px;">Save Domain &amp; Cloudflare Settings</button>
                    </form>

                    <details class="collapse-box">
                        <summary>How Cloudflare Helps Prevent Blocking (Worker Relay + Proxy WAF)</summary>
                        <div class="sub" style="line-height:1.6;">
                            <strong>1. Outbound (Cloudflare Worker Relay — <code>cloudflare-worker/relay.js</code>):</strong> Shared hosting uses one static IP shared by many sites, which TeraBox often CAPTCHA-walls (<code>errno 400210</code>). Deploying <code>cloudflare-worker/relay.js</code> on Cloudflare Workers (free 100k req/day) routes TeraBox API calls through Cloudflare's global edge IPs.<br>
                            <strong>2. Inbound (Cloudflare DNS Proxy + WAF):</strong> Placing your domain behind Cloudflare hides your shared-hosting origin IP, blocks bot/scraper floods at the edge before they burn your PHP workers or TeraBox cookies, and enabling <em>Trust CF-Connecting-IP</em> keeps Laravel rate-limiting, audit logs, and app IP allowlists accurate.
                        </div>
                    </details>
                </div>

                {{-- Domains, Mirrors & Cloudflare Configuration Data & Complete Documentation --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Domains, Mirrors &amp; Cloudflare Config Data &amp; Documentation</h2>
                            <div class="sub">Live runtime configuration from <code>config('terabox.*')</code>, mirror sweep order, and Cloudflare Worker setup guide for <code>#domains</code>.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sec btn-sm" data-jump="runtime">Edit Timeout &amp; Base URL</button>
                            <button type="button" class="btn-sec btn-sm" data-jump="tester">Test Share URL</button>
                        </div>
                    </div>

                    @php
                        $relayUrlVal = trim((string) config('terabox.cloudflare_relay_url', ''));
                        $relaySecretConfigured = trim((string) config('terabox.cloudflare_relay_secret', '')) !== '';
                        $relayActive = (bool) config('terabox.use_cloudflare_relay', false) && $relayUrlVal !== '';
                    @endphp

                    <div class="stats" style="margin-bottom:14px;">
                        <div class="stat-card">
                            <div class="stat-label">Supported Domains</div>
                            <div class="stat-val">{{ count($supportedDomains) }}</div>
                            <div class="sub" style="margin-top:4px;">Accepted share hosts + subdomains</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Mirror Sweep Pool</div>
                            <div class="stat-val">{{ count($mirrorOrigins) }}</div>
                            <div class="sub" style="margin-top:4px;">Ordered failover origins</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Cloudflare Worker Relay</div>
                            <div class="stat-val">{{ $relayActive ? 'Active' : 'Disabled' }}</div>
                            <div class="sub" style="margin-top:4px;">Secret: {{ $relaySecretConfigured ? 'Configured' : 'Not set' }}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Origin &amp; Proxy Policy</div>
                            <div class="stat-val">{{ $general['try_incoming_origin_first'] ? 'Incoming 1st' : 'Mirror Order' }}</div>
                            <div class="sub" style="margin-top:4px;">CF-Connecting-IP: {{ $general['trust_cloudflare_proxy'] ? 'Trusted' : 'Ignored' }}</div>
                        </div>
                    </div>

                    <div class="table-wrap" style="margin-bottom:14px;">
                        <table>
                            <thead>
                            <tr>
                                <th>Config Key (<code>config('terabox.*')</code>)</th>
                                <th><code>.env</code> Variable / Persistence</th>
                                <th>Default</th>
                                <th>Live Runtime Value</th>
                                <th>Description &amp; Behavior</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><code>terabox.supported_domains</code></td>
                                <td>DB: <code>terabox_settings</code><br><span class="sub">(seeded from <code>config/terabox.php</code>)</span></td>
                                <td>23 domains</td>
                                <td>
                                    <span class="pill ok">{{ count($supportedDomains) }} domains</span>
                                    <div class="sub" style="margin-top:4px;">
                                        @foreach (array_slice($supportedDomains, 0, 4) as $idx => $d)
                                            <code>{{ $d }}</code>@if ($idx < min(3, count($supportedDomains) - 1)), @endif
                                        @endforeach
                                        @if (count($supportedDomains) > 4)
                                            +{{ count($supportedDomains) - 4 }} more
                                        @endif
                                    </div>
                                </td>
                                <td class="sub">Share URL parser matches these root domains and any subdomain (e.g. <code>dm.terabox.app</code>, <code>www.1024terabox.com</code>). Rejects untrusted hosts to prevent SSRF.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.mirror_origins</code></td>
                                <td>DB: <code>terabox_settings</code><br><span class="sub">(seeded from <code>config/terabox.php</code>)</span></td>
                                <td>7 mirrors</td>
                                <td>
                                    <span class="pill ok">{{ count($mirrorOrigins) }} origins</span>
                                    @if (count($mirrorOrigins) > 0)
                                        <div class="sub" style="margin-top:4px;">1st: <code>{{ $mirrorOrigins[0] }}</code></div>
                                    @endif
                                </td>
                                <td class="sub">Ordered list of HTTPS origins swept during share list extraction, <code>tplconfig</code> signing, and download-link resolution whenever a mirror times out or challenges a cookie.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.api_base_url</code></td>
                                <td><code>TERABOX_API_BASE_URL</code></td>
                                <td><code>https://www.terabox.com</code></td>
                                <td><code>{{ (string) config('terabox.api_base_url') }}</code></td>
                                <td class="sub">Primary fallback base URL when incoming share URL origin is disabled or non-origin input (e.g. bare <code>surl</code>) is provided.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.try_incoming_origin_first</code></td>
                                <td><code>TERABOX_TRY_INCOMING_ORIGIN_FIRST</code></td>
                                <td><code>true</code></td>
                                <td><code>{{ config('terabox.try_incoming_origin_first', true) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Attempts the exact host from the submitted share link (such as <code>https://dm.1024terabox.com</code>) first before iterating <code>mirror_origins</code>.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.use_cloudflare_relay</code></td>
                                <td><code>TERABOX_USE_CLOUDFLARE_RELAY</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.use_cloudflare_relay', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">When enabled (with a valid relay URL), routes upstream TeraBox API lookups and proxied media streams (<code>StreamProxyService</code>) via your Cloudflare Worker instead of direct server IP.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cloudflare_relay_url</code></td>
                                <td><code>TERABOX_CLOUDFLARE_RELAY_URL</code></td>
                                <td><code>null</code></td>
                                <td><code>{{ $relayUrlVal !== '' ? $relayUrlVal : 'Not configured' }}</code></td>
                                <td class="sub">HTTPS URL of your deployed <code>cloudflare-worker/relay.js</code> Worker endpoint (e.g. <code>https://terabox-cf-relay.name.workers.dev</code>).</td>
                            </tr>
                            <tr>
                                <td><code>terabox.cloudflare_relay_secret</code></td>
                                <td><code>TERABOX_CLOUDFLARE_RELAY_SECRET</code></td>
                                <td><code>null</code></td>
                                <td>
                                    <span class="pill {{ $relaySecretConfigured ? 'ok' : 'off' }}">
                                        {{ $relaySecretConfigured ? 'Configured (masked)' : 'Not set' }}
                                    </span>
                                </td>
                                <td class="sub">Shared secret sent in the <code>X-Relay-Secret</code> request header; must match <code>RELAY_SECRET</code> in Cloudflare Worker Variables/Secrets.</td>
                            </tr>
                            <tr>
                                <td><code>terabox.trust_cloudflare_proxy</code></td>
                                <td><code>TERABOX_TRUST_CLOUDFLARE_PROXY</code></td>
                                <td><code>false</code></td>
                                <td><code>{{ config('terabox.trust_cloudflare_proxy', false) ? 'true' : 'false' }}</code></td>
                                <td class="sub">Controls <code>TrustCloudflareProxy</code> middleware so rate limiters, audit logs, and developer API IP allowlists read the real visitor IP from <code>CF-Connecting-IP</code>.</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Deploying <code>cloudflare-worker/relay.js</code> &amp; Required Worker Allowlist</summary>
                        <div class="sub" style="line-height:1.65;">
                            <strong>1. Create Worker:</strong> In Cloudflare Dashboard &rarr; <strong>Workers &amp; Pages</strong> &rarr; Create Worker &rarr; paste the full code from <code>cloudflare-worker/relay.js</code> and Deploy.<br>
                            <strong>2. Set Secret / Variable:</strong> Open Worker <strong>Settings &rarr; Variables &amp; Secrets</strong> &rarr; Add <code>RELAY_SECRET</code> (Type: Secret or Encrypted Variable, or run <code>wrangler secret put RELAY_SECRET</code>) and paste the same string into <em>Relay Secret</em> above.<br>
                            <strong>3. Dual-Mode Proxy:</strong> The Worker validates HTTPS targets against <code>ALLOWED_TARGET_SUFFIXES</code> (blocking open-proxy/SSRF abuse) and supports both JSON API metadata calls and <code>stream: true</code> binary Range pass-through for video downloads.
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Sample <code>.env</code> Domain/Cloudflare Config &amp; Worker Verification Check</summary>
                        <pre># Domain &amp; Cloudflare .env settings
TERABOX_API_BASE_URL={{ (string) config('terabox.api_base_url') }}
TERABOX_TRY_INCOMING_ORIGIN_FIRST={{ config('terabox.try_incoming_origin_first', true) ? 'true' : 'false' }}
TERABOX_TRUST_CLOUDFLARE_PROXY={{ config('terabox.trust_cloudflare_proxy', false) ? 'true' : 'false' }}
TERABOX_USE_CLOUDFLARE_RELAY={{ config('terabox.use_cloudflare_relay', false) ? 'true' : 'false' }}
TERABOX_CLOUDFLARE_RELAY_URL={{ $relayUrlVal !== '' ? $relayUrlVal : 'https://terabox-cf-relay.your-name.workers.dev' }}
TERABOX_CLOUDFLARE_RELAY_SECRET=your-32-char-random-secret

# Quick GET health check against your deployed Cloudflare Worker
curl -i {{ $relayUrlVal !== '' ? $relayUrlVal : 'https://terabox-cf-relay.your-name.workers.dev' }}
# Expected: {"ok":true,"service":"terabox-cf-relay"}</pre>
                    </details>
                </div>
            </section>

            {{-- SECTION: FACEBOOK VIDEO & REELS API CONTROL --}}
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
            </section>

            {{-- SECTION: XHAMSTER HYBRID VIDEO & HLS API CONTROL --}}
            <section class="section-panel" data-section-panel="xhamster" data-title="xHamster Hybrid Video &amp; HLS API Control">
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-label">xHamster API Status</div>
                        <div class="stat-val">{{ !empty($xhamsterSettings['enabled']) ? 'Enabled' : 'Disabled' }}</div>
                        <div class="sub" style="margin-top:4px;">HLS M3U8: {{ !empty($xhamsterSettings['enable_hls']) ? 'Enabled' : 'Disabled' }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">API Auth Policy</div>
                        <div class="stat-val">{{ !empty($xhamsterSettings['require_api_key']) ? 'Key Required' : 'Follows Global' }}</div>
                        <div class="sub" style="margin-top:4px;">Endpoints: <code>/api/xhamster/*</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">xHamster Rate Limit</div>
                        <div class="stat-val">{{ $xhamsterSettings['rate_limit_per_minute'] }} / min</div>
                        <div class="sub" style="margin-top:4px;">Throttle: <code>xhamster-api</code></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">xHamster Activity</div>
                        <div class="stat-val">{{ $xhamsterStats['downloaded'] ?? 0 }} saved</div>
                        <div class="sub" style="margin-top:4px;">{{ $xhamsterStats['resolved'] ?? 0 }} resolved &bull; {{ $xhamsterStats['played'] ?? 0 }} played</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>xHamster Hybrid Downloader Settings &amp; API Controls</h2>
                            <div class="sub">Control hybrid MP4 + HLS M3U8 extraction, embed/mirror failover (<code>xhamster.com</code>, <code>xhamster19.com</code>), optional Cookie/UA override, and API security for <code>/api/xhamster/*</code>.</div>
                        </div>
                        <div class="row-actions">
                            <a href="{{ route('xhamster.index') }}" target="_blank" rel="noopener" class="btn-sec btn-sm">Open /xhamster UI</a>
                            <form method="POST" action="{{ route('admin.xhamster.reset') }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Defaults</button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.xhamster.settings') }}">
                        @csrf
                        <div class="form-grid" style="margin-bottom:14px;">
                            <label class="check-row">
                                <input type="checkbox" name="enabled" value="1" {{ !empty($xhamsterSettings['enabled']) ? 'checked' : '' }}>
                                <span>Enable xHamster Hybrid API (<code>XH_DOWNLOADER_ENABLED</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_hls" value="1" {{ !empty($xhamsterSettings['enable_hls']) ? 'checked' : '' }}>
                                <span>Enable Adaptive HLS M3U8 Extraction (<code>XH_ENABLE_HLS</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="require_api_key" value="1" {{ !empty($xhamsterSettings['require_api_key']) ? 'checked' : '' }}>
                                <span>Require API Key on <code>/api/xhamster/*</code> (<code>XH_REQUIRE_API_KEY</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="prefer_hd" value="1" {{ !empty($xhamsterSettings['prefer_hd']) ? 'checked' : '' }}>
                                <span>Prefer 4K / 1080p HD Stream First (<code>XH_PREFER_HD</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_embed_fallback" value="1" {{ !empty($xhamsterSettings['enable_embed_fallback']) ? 'checked' : '' }}>
                                <span>Enable Embed Player Fallback (<code>/embed/&lt;id&gt;</code>)</span>
                            </label>
                            <label class="check-row">
                                <input type="checkbox" name="enable_mirror_fallback" value="1" {{ !empty($xhamsterSettings['enable_mirror_fallback']) ? 'checked' : '' }}>
                                <span>Enable Automatic Mirror Failover (<code>xhamster.com</code> / <code>xhamster19.com</code>)</span>
                            </label>
                        </div>

                        <div class="form-grid" style="margin-bottom:12px;">
                            <div>
                                <label for="xh_rate_limit">xHamster API Rate Limit (req/min)</label>
                                <input type="number" id="xh_rate_limit" name="rate_limit_per_minute" value="{{ $xhamsterSettings['rate_limit_per_minute'] }}" min="1" max="10000" required>
                            </div>
                            <div>
                                <label for="xh_user_agent">Custom xHamster User-Agent (optional)</label>
                                <input type="text" id="xh_user_agent" name="user_agent" value="{{ $xhamsterSettings['user_agent'] ?? '' }}" placeholder="Leave empty to use default desktop UA">
                            </div>
                            <div>
                                <label for="xh_cookie">Optional xHamster Cookie (optional)</label>
                                <input type="password" id="xh_cookie" name="cookie" value="" placeholder="{{ !empty($xhamsterSettings['cookie']) ? 'Configured (enter new cookie to replace)' : 'Optional session cookie' }}">
                                @if (!empty($xhamsterSettings['cookie']))
                                    <label style="display:inline-flex; align-items:center; gap:6px; margin-top:6px; font-size:0.78rem;">
                                        <input type="checkbox" name="clear_cookie" value="1" style="width:auto;"> Clear saved xHamster cookie
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label for="xh_allowed_hosts">Allowed xHamster Hosts (comma or newline separated)</label>
                                <textarea id="xh_allowed_hosts" name="allowed_hosts" placeholder="xhamster.com, xhamster19.com, m.xhamster.com">{{ implode(', ', $xhamsterSettings['allowed_hosts'] ?? []) }}</textarea>
                            </div>
                            <div>
                                <label for="xh_mirror_origins">Failover Mirror Origins (one HTTPS origin per line)</label>
                                <textarea id="xh_mirror_origins" name="mirror_origins" placeholder="https://xhamster.com&#10;https://xhamster19.com">{{ implode("\n", $xhamsterSettings['mirror_origins'] ?? []) }}</textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn-ok" style="margin-top:12px;">Save xHamster API Settings</button>
                    </form>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <h2>Live xHamster Video / Mirror Tester</h2>
                        <div class="sub">Test extraction directly across HTML JSON, embed fallback, and mirrors.</div>
                        <form method="POST" action="{{ route('admin.xhamster.test') }}" style="margin-top:12px;">
                            @csrf
                            <label for="xh_test_url">xHamster, <code>xhamster19.com</code>, Moment, or Embed URL</label>
                            <input type="text" id="xh_test_url" name="xh_test_url" placeholder="https://xhamster.com/videos/..." required>
                            <button type="submit" style="margin-top:10px;">Test xHamster Extraction</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>xHamster Hybrid Endpoints &amp; Live Config</h2>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr>
                                    <th>Endpoint / Config</th>
                                    <th>Scope / Live Value</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>POST|GET /api/xhamster/resolve</code></td>
                                    <td>Scope: <code>resolve</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xhamster/stream</code></td>
                                    <td>Scope: <code>stream</code> (Range proxy)</td>
                                </tr>
                                <tr>
                                    <td><code>GET|HEAD /api/xhamster/download</code></td>
                                    <td>Scope: <code>download</code></td>
                                </tr>
                                <tr>
                                    <td><code>GET /api/xhamster/hls</code> &amp; <code>/segment</code></td>
                                    <td>Scope: <code>stream</code> (Signed M3U8 + TS)</td>
                                </tr>
                                <tr>
                                    <td><code>XH_DOWNLOADER_ENABLED</code></td>
                                    <td><code>{{ !empty($xhamsterSettings['enabled']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XH_REQUIRE_API_KEY</code></td>
                                    <td><code>{{ !empty($xhamsterSettings['require_api_key']) ? 'true' : 'false' }}</code></td>
                                </tr>
                                <tr>
                                    <td><code>XH_COOKIE</code></td>
                                    <td><span class="pill {{ !empty($xhamsterSettings['cookie']) ? 'ok' : 'off' }}">{{ !empty($xhamsterSettings['cookie']) ? 'Configured (masked)' : 'Not set' }}</span></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Beginner Step-by-Step Guide: xHamster Hybrid Setup, Mirrors & Troubleshooting --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Beginner Step-by-Step Guide: xHamster Setup, <code>XH_COOKIE</code> &amp; Live Hosting Fix</h2>
                            <div class="sub">Complete guide covering numbered mirrors (like <code>xhamster46.desi</code>), optional cookies, UK IP restrictions, and troubleshooting via <strong>Diagnostics Logs</strong>.</div>
                        </div>
                    </div>

                    <details class="collapse-box" open>
                        <summary>Quick Setup in 4 Steps (Mirrors &amp; Embed Fallbacks)</summary>
                        <ol style="margin:8px 0 0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                            <li>Keep <strong>Enable xHamster API</strong>, <strong>Enable HLS (M3U8)</strong>, <strong>Embed Fallback</strong>, and <strong>Mirror Fallback</strong> turned <strong>ON</strong>.</li>
                            <li>Numbered official mirrors like <code>xhamster19.com</code>, <code>xhamster42.com</code>, and <code>xhamster46.desi</code> are <strong>automatically supported</strong> by both the parser and <code>cloudflare-worker/relay.js</code>.</li>
                            <li>Paste any video, moment, or embed URL into the <strong>Live xHamster Video / Mirror Tester</strong> above and click <strong>Test xHamster Extraction</strong>.</li>
                            <li>If it fails on live hosting, open <strong>Diagnostics Logs</strong> (<code>#diagnostics</code>) and read the newest <code>xHamster page fetch diagnostic</code> row — it shows <code>http_status</code>, <code>via_relay</code>, <code>sources_keys</code>, <code>has_m3u8</code>, and <code>soft_block</code>.</li>
                        </ol>
                    </details>

                    <details class="collapse-box">
                        <summary>How to Copy an Optional <code>XH_COOKIE</code> (Helps With Age-Gated Videos)</summary>
                        <div style="display:flex;flex-direction:column;gap:10px;padding-top:6px;">
                            <div style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);border-radius:10px;padding:10px 12px;font-size:0.82rem;line-height:1.55;">
                                <strong>Auto-default:</strong> Even with <code>XH_COOKIE</code> empty, the extractor automatically sends <code>age_verified=1; lang=en</code>. Only add a custom cookie from a spare verified account if your hosting IP requires session verification. Do <strong>not</strong> log out after copying.
                            </div>
                            <ol style="margin:0;padding-left:20px;font-size:0.84rem;line-height:1.75;color:#dbe7f7;">
                                <li>Open your working mirror (e.g. <code>xhamster19.com</code> or <code>xhamster46.desi</code>) and pass any 18+ prompt (or sign in to a spare account).</li>
                                <li>Press <code>F12</code> &rarr; <strong>Network</strong> &rarr; reload (<code>F5</code>) &rarr; click the video page request &rarr; <strong>Request Headers</strong> &rarr; copy the <strong><code>cookie:</code></strong> value.</li>
                                <li>Example format to paste into <strong>Optional Cookie</strong> above:
                                    <pre style="margin:6px 0 0;font-size:0.78rem;">age_verified=1; lang=en; prs=EXAMPLE_PRS_TOKEN; uid=EXAMPLE_UID</pre>
                                </li>
                            </ol>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Troubleshooting Live Server Errors (UK IPs, HTTP 410, 503 &amp; <code>sources_keys: null</code>)</summary>
                        <div class="table-wrap" style="margin-top:8px;">
                            <table>
                                <thead>
                                <tr>
                                    <th style="width:200px;">Diagnostic / Error</th>
                                    <th>What It Means</th>
                                    <th>Best Fix</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><code>sources_keys: null</code> &amp; <code>has_m3u8: false</code></td>
                                    <td class="sub">Real page returned (<code>HTTP 200</code>), but video URLs were stripped (common on <strong>UK hosting IPs</strong>).</td>
                                    <td class="sub">Add a <strong>non-UK HTTP proxy</strong> in <strong>Proxy &amp; Runtime</strong> (Germany, Netherlands, Singapore, US, India) or a verified <code>XH_COOKIE</code>.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 410</code> (direct)</td>
                                    <td class="sub">xHamster blocked the shared hosting server's datacenter IP.</td>
                                    <td class="sub">Configure a non-UK <code>TERABOX_HTTP_PROXY</code> or try another mirror domain.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 503</code> / <code>530</code> (via relay)</td>
                                    <td class="sub">xHamster actively rejected Cloudflare Workers edge traffic.</td>
                                    <td class="sub">Use a private non-UK VPS HTTP proxy instead of Cloudflare Workers for xHamster.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 403</code> (via relay)</td>
                                    <td class="sub">Older <code>relay.js</code> deployed on Cloudflare does not allow that mirror (e.g. <code>xhamster46.desi</code>).</td>
                                    <td class="sub">Re-deploy the latest <code>cloudflare-worker/relay.js</code> from this repo to Cloudflare.</td>
                                </tr>
                                <tr>
                                    <td><code>HTTP 401</code> (via relay)</td>
                                    <td class="sub"><code>RELAY_SECRET</code> in Cloudflare doesn't match <strong>Relay Secret</strong> in <code>#domains</code>.</td>
                                    <td class="sub">Copy the exact same secret into both Cloudflare Worker and <strong>Admin &rarr; Domains &amp; Cloudflare</strong>.</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <details class="collapse-box">
                        <summary>Copy-Paste API Examples (xHamster Hybrid MP4 &amp; HLS)</summary>
                        <pre style="margin:8px 0 0;font-size:0.78rem;line-height:1.6;"># Resolve any xHamster video, mirror, moment, or embed
curl -X POST "{{ url('/api/xhamster/resolve') }}" \
  -H "Content-Type: application/json" \
  -d '{"url":"https://xhamster19.com/videos/example-video-xhTG9Ta"}'

# Stream MP4, download full MP4, or play rewritten HLS M3U8
GET {{ url('/api/xhamster/stream') }}?token=SIGNED_TOKEN
GET {{ url('/api/xhamster/download') }}?token=SIGNED_TOKEN
GET {{ url('/api/xhamster/hls') }}?token=SIGNED_TOKEN</pre>
                    </details>
                </div>
            </section>

            {{-- SECTION: LIVE TESTER & .ENV --}}
            <section class="section-panel" data-section-panel="tester" data-title="Live Share Tester & .env Sync">
                <div class="grid-2">
                    <div class="card">
                        <h2>Live Share URL Tester</h2>
                        <div class="sub">Test cookie resolution directly against TeraBox (bypasses cache).</div>
                        <form method="POST" action="{{ route('admin.test_share') }}" style="margin-top:12px;">
                            @csrf
                            <label for="test_url">TeraBox Share URL</label>
                            <input type="text" id="test_url" name="test_url" placeholder="https://terabox.com/s/1..." required>
                            <button type="submit" style="margin-top:10px;">Test Resolve</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h2>Sync &amp; Preview <code>.env</code></h2>
                                <div class="sub">Write active database settings back into <code>.env</code>.</div>
                            </div>
                            <form method="POST" action="{{ route('admin.settings.sync_env') }}">
                                @csrf
                                <button type="submit" class="btn-ok btn-sm">Sync Settings to .env</button>
                            </form>
                        </div>
                        <details class="collapse-box" open>
                            <summary>View Equivalent <code>.env</code> Block</summary>
                            <pre>@foreach ($envValues as $k => $v){{ $k }}={{ str_contains($v, ' ') || str_contains($v, '|') ? '"'.$v.'"' : $v }}
@endforeach</pre>
                        </details>
                    </div>
                </div>
            </section>

            {{-- SECTION: USERS & APPROVALS --}}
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
                </div>
            </section>

            {{-- SECTION: AUDIT LOG --}}
            {{-- SECTION: SYSTEM UPDATER & SAFE ROLLBACK --}}
            <section class="section-panel" data-section-panel="updater" data-title="System Updater, Safe Downgrade & DB Migrations">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Installed Version</div>
                        <div class="stat-val" id="updCurrentVersion">v{{ $updater['version']['version'] ?? '2.1.0' }}</div>
                        <div class="stat-sub">Channel: {{ strtoupper($updater['settings']['channel'] ?? 'stable') }} &bull; {{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Hosting Compatibility</div>
                        <div class="stat-val">{{ !empty($updater['preflight']['ready']) ? 'Ready' : 'Needs Fix' }}</div>
                        <div class="stat-sub">Pure PHP updater (no SSH / git needed)</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Database Migrations</div>
                        <div class="stat-val" id="updMigStat">{{ $updater['migrations']['applied_count'] ?? 0 }} applied &bull; {{ $updater['migrations']['pending_count'] ?? 0 }} pending</div>
                        <div class="stat-sub">Driver: {{ strtoupper($dbDriver) }} &bull; Batch #{{ $updater['migrations']['last_batch'] ?? 0 }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Safety Backups</div>
                        <div class="stat-val" id="updBackupCount">{{ count($updater['backups'] ?? []) }} snapshots</div>
                        <div class="stat-sub">Protected: .env, DB, uploads, FFmpeg</div>
                    </div>
                </div>

                {{-- LIVE TERMINAL CARD --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Live Updater Terminal &amp; Progress</h2>
                            <div class="sub">Real-time streaming console for upgrades, downgrades, backups, and database migrations — built for shared hosting.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sm btn-ok" id="updManualBackupBtn">+ Backup Now</button>
                            <button type="button" class="btn-sm btn-sec" id="updCopyTermBtn">Copy Log</button>
                            <button type="button" class="btn-sm btn-sec" id="updDownloadTermBtn">Download .log</button>
                            <button type="button" class="btn-sm btn-sec" id="updClearTermBtn">Clear</button>
                        </div>
                    </div>
                    <div class="upd-terminal-wrap">
                        <div class="upd-term-head">
                            <div class="upd-term-dots">
                                <i></i><i></i><i></i>
                                <span class="upd-term-title" id="updTermStatus">hoa-updater@shared-host ~ idle</span>
                            </div>
                            <div style="font-size:0.76rem;color:#93c5fd;font-family:ui-monospace,monospace;">
                                <span id="updTermPct">0%</span> &bull; <span id="updTermElapsed">0.0s</span>
                            </div>
                        </div>
                        <div class="upd-term-progress"><span id="updTermBar"></span></div>
                        <div class="upd-term-body" id="updTermBody"><div class="term-line"><span class="term-ts">[ready]</span> <span class="term-ok">Shared-hosting-safe updater initialized.</span> Pick an action below — live output will stream here.</div></div>
                    </div>
                </div>

                {{-- BEGINNER TABS CARD --}}
                <div class="card">
                    <div class="upd-tabs" role="tablist">
                        <button type="button" class="upd-tab active" data-upd-tab="github">1-Click GitHub Update</button>
                        <button type="button" class="upd-tab" data-upd-tab="manual">Upload ZIP / URL</button>
                        <button type="button" class="upd-tab" data-upd-tab="migrations">Database Migrations ({{ $updater['migrations']['pending_count'] ?? 0 }} pending)</button>
                        <button type="button" class="upd-tab" data-upd-tab="settings">Settings &amp; Safety Guide</button>
                    </div>

                    {{-- TAB 1: GITHUB --}}
                    <div class="upd-pane active" data-upd-pane="github">
                        <div class="row-actions" style="justify-content:space-between;">
                            <div>
                                <strong>Check &amp; Upgrade from GitHub</strong>
                                <div class="sub">Repo: <code>{{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}</code> &bull; Branch: <code>{{ $updater['settings']['branch'] ?? 'main' }}</code></div>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-sec" id="updCheckBtn">Check for Updates</button>
                                <button type="button" class="btn-sm btn-ok" id="updApplyGithubBtn">Safe Upgrade Now</button>
                            </div>
                        </div>
                        <div class="upd-release-box idle" id="updCheckResultBox">
                            @if (!empty($updater['settings']['last_check_result']))
                                @php $lc = $updater['settings']['last_check_result']; @endphp
                                Last check: <strong>{{ $lc['checked_at'] ?? '' }}</strong> —
                                @if (!empty($lc['remote_version']))
                                    Latest release: <code>v{{ $lc['remote_version'] }}</code>
                                @elseif (!empty($lc['latest_commit']['sha']))
                                    Latest commit: <code>{{ $lc['latest_commit']['sha'] }}</code> ({{ $lc['latest_commit']['message'] ?? '' }})
                                @endif
                            @else
                                Click <strong>Check for Updates</strong> to inspect the latest GitHub release/commit before upgrading.
                            @endif
                        </div>
                        <div class="upd-opts">
                            <label class="upd-opt"><input type="checkbox" id="ghBackupFiles" checked> Auto-backup replaced files</label>
                            <label class="upd-opt"><input type="checkbox" id="ghBackupDb" checked> Auto-backup database first</label>
                            <label class="upd-opt"><input type="checkbox" id="ghMigrate" checked> Run pending DB migrations</label>
                            <label class="upd-opt"><input type="checkbox" id="ghClearCache" checked> Clear Laravel caches</label>
                            <label class="upd-opt"><input type="checkbox" id="ghPreserveFfmpeg" checked> Keep public/vendor/ffmpeg/</label>
                        </div>
                    </div>

                    {{-- TAB 2: UPLOAD ZIP / URL --}}
                    <div class="upd-pane" data-upd-pane="manual">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;">Upload Update Package (.zip)</h3>
                                <div class="sub" style="margin-bottom:10px;">Upload a release ZIP downloaded from GitHub or your PC. Automatically blocks Zip Slip &amp; protects <code>.env</code> / DB / uploads.</div>
                                <input type="file" id="updZipFile" accept=".zip" style="margin-bottom:10px;width:100%;">
                                <button type="button" class="btn-sm btn-ok" id="updApplyUploadBtn">Validate &amp; Install ZIP Safely</button>
                            </div>
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;">Install from Direct HTTPS URL</h3>
                                <div class="sub" style="margin-bottom:10px;">Paste any direct HTTPS <code>.zip</code> archive URL (supports private repo token from Settings).</div>
                                <input type="url" id="updPackageUrl" placeholder="https://github.com/helpofai/HOA-Downloader/archive/refs/heads/main.zip" style="margin-bottom:10px;width:100%;">
                                <button type="button" class="btn-sm btn-ok" id="updApplyUrlBtn">Download &amp; Install from URL</button>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 3: DATABASE MIGRATIONS & MAINTENANCE --}}
                    <div class="upd-pane" data-upd-pane="migrations">
                        <div class="row-actions" style="justify-content:space-between;margin-bottom:12px;">
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-ok" id="updRunMigBtn">Backup DB &amp; Run Pending Migrations</button>
                                <button type="button" class="btn-sm btn-warn" id="updRollbackMigBtn">Rollback Last Batch</button>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="preflight">Run Preflight</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="clear_cache">Clear Cache</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="optimize">Optimize</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="storage_link">Storage Link</button>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr><th>Migration File</th><th style="width:120px;">Status</th><th style="width:90px;">Batch</th></tr>
                                </thead>
                                <tbody id="updMigTableBody">
                                @forelse ($updater['migrations']['items'] ?? [] as $m)
                                    <tr>
                                        <td><code>{{ $m['name'] }}</code></td>
                                        <td><span class="pill {{ $m['status'] === 'applied' ? 'ok' : 'warn' }}">{{ strtoupper($m['status']) }}</span></td>
                                        <td class="sub">{{ $m['batch'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sub">No migration files found.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 4: SETTINGS & BEGINNER GUIDE --}}
                    <div class="upd-pane" data-upd-pane="settings">
                        <form method="POST" action="{{ route('admin.updater.settings') }}">
                            @csrf
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
                                <div>
                                    <label class="sub">GitHub Repository (owner/repo)</label>
                                    <input type="text" name="repo" value="{{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}" required style="width:100%;">
                                </div>
                                <div>
                                    <label class="sub">Branch</label>
                                    <input type="text" name="branch" value="{{ $updater['settings']['branch'] ?? 'main' }}" required style="width:100%;">
                                </div>
                                <div>
                                    <label class="sub">Release Channel</label>
                                    <select name="channel" style="width:100%;">
                                        <option value="stable" {{ ($updater['settings']['channel'] ?? 'stable') === 'stable' ? 'selected' : '' }}>Stable</option>
                                        <option value="beta" {{ ($updater['settings']['channel'] ?? '') === 'beta' ? 'selected' : '' }}>Beta</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="sub">Backups to Keep</label>
                                    <input type="number" name="keep_backups" min="2" max="30" value="{{ $updater['settings']['keep_backups'] ?? 10 }}" required style="width:100%;">
                                </div>
                            </div>
                            <div style="margin-top:10px;">
                                <label class="sub">Optional GitHub Token (only for private repos — stored masked)</label>
                                <input type="password" name="github_token" placeholder="{{ !empty($updater['settings']['has_github_token']) ? 'Token saved (leave blank to keep)' : 'ghp_...' }}" style="width:100%;max-width:460px;">
                                @if (!empty($updater['settings']['has_github_token']))
                                    <label class="sub" style="margin-left:8px;"><input type="checkbox" name="clear_github_token" value="1"> Clear saved token</label>
                                @endif
                            </div>
                            <div class="upd-opts">
                                <label class="upd-opt"><input type="checkbox" name="auto_backup_files" value="1" {{ !empty($updater['settings']['auto_backup_files']) ? 'checked' : '' }}> Default: backup files</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_backup_db" value="1" {{ !empty($updater['settings']['auto_backup_db']) ? 'checked' : '' }}> Default: backup database</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_migrate" value="1" {{ !empty($updater['settings']['auto_migrate']) ? 'checked' : '' }}> Default: run migrations</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_clear_cache" value="1" {{ !empty($updater['settings']['auto_clear_cache']) ? 'checked' : '' }}> Default: clear caches</label>
                                <label class="upd-opt"><input type="checkbox" name="preserve_ffmpeg_wasm" value="1" {{ !empty($updater['settings']['preserve_ffmpeg_wasm']) ? 'checked' : '' }}> Default: preserve FFmpeg WASM</label>
                            </div>
                            <button type="submit" class="btn-sm btn-ok">Save Updater Settings</button>
                        </form>
                        <div class="upd-release-box idle" style="margin-top:14px;">
                            <strong>Beginner Safety Guarantee:</strong> Every upgrade and downgrade runs 100% in pure PHP (works on cPanel/LiteSpeed shared hosting without SSH, <code>git</code>, or <code>proc_open</code>). The updater <strong>never</strong> overwrites <code>.env</code>, <code>storage/</code>, <code>database/*.sqlite*</code>, <code>public/uploads/</code>, or <code>public/vendor/ffmpeg/</code>, automatically creates a rollback snapshot before touching files, and saves a second safety snapshot before downgrading.
                        </div>
                    </div>
                </div>

                {{-- HOSTING PREFLIGHT CHECKS --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Shared Hosting Compatibility Preflight</h2>
                            <div class="sub">Memory: <code>{{ $updater['preflight']['environment']['memory_limit'] ?? '?' }}</code> &bull; Max exec: <code>{{ $updater['preflight']['environment']['max_execution_time'] ?? '?' }}s</code> &bull; Upload max: <code>{{ $updater['preflight']['environment']['upload_max_filesize'] ?? '?' }}</code></div>
                        </div>
                        <button type="button" class="btn-sm btn-sec" data-upd-maint="preflight">Re-check Environment</button>
                    </div>
                    <div class="upd-check-grid">
                        @foreach ($updater['preflight']['checks'] ?? [] as $check)
                            <div class="upd-check-card">
                                <span class="upd-check-dot {{ $check['status'] }}"></span>
                                <div>
                                    <div style="font-size:0.84rem;font-weight:700;">{{ $check['label'] }}</div>
                                    <div class="sub">{{ $check['detail'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- SAFE DOWNGRADE / BACKUP VAULT --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Safe Downgrade &amp; Backup Vault</h2>
                            <div class="sub">One-click rollback to any previous snapshot. Restoring automatically saves a safety copy of your current state first.</div>
                        </div>
                        <button type="button" class="btn-sm btn-sec" id="updRefreshVaultBtn">Refresh List</button>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr><th>Backup ID</th><th>Version</th><th>Reason</th><th>Contents</th><th>Size</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="updBackupsBody">
                            @forelse ($updater['backups'] ?? [] as $bk)
                                <tr>
                                    <td><code>{{ $bk['id'] }}</code><div class="sub">{{ $bk['created_at'] ?? '' }}</div></td>
                                    <td><span class="pill ok">v{{ $bk['version'] ?? '?' }}</span></td>
                                    <td class="sub">{{ $bk['reason'] ?? 'manual' }}</td>
                                    <td class="sub">{{ $bk['file_count'] ?? 0 }} files{{ !empty($bk['has_db_backup']) ? ' + DB' : '' }}</td>
                                    <td class="sub">{{ number_format(($bk['total_bytes'] ?? 0) / 1024, 1) }} KB</td>
                                    <td>
                                        <div class="row-actions">
                                            <button type="button" class="btn-sm btn-warn" data-upd-rollback="{{ $bk['id'] }}" data-has-db="{{ !empty($bk['has_db_backup']) ? '1' : '0' }}">Rollback</button>
                                            <a href="{{ route('admin.updater.backups.download', $bk['id']) }}" class="btn-sm btn-sec" style="text-decoration:none;">ZIP</a>
                                            <button type="button" class="btn-sm btn-danger" data-upd-delete="{{ $bk['id'] }}">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="sub">No backups yet. Click <strong>+ Backup Now</strong> to create your first snapshot.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- HISTORY --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Updater History (Latest 50 Events)</h2>
                            <div class="sub">Persistent log stored in <code>storage/app/updater/history.json</code>.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr><th style="width:170px;">Timestamp</th><th style="width:130px;">Action</th><th style="width:80px;">Status</th><th>Details</th></tr>
                            </thead>
                            <tbody id="updHistoryBody">
                            @forelse ($updater['history'] ?? [] as $h)
                                <tr>
                                    <td class="sub">{{ $h['timestamp'] ?? '' }}</td>
                                    <td><code>{{ $h['action'] ?? '' }}</code></td>
                                    <td><span class="pill {{ ($h['status'] ?? '') === 'ok' ? 'ok' : 'err' }}">{{ strtoupper($h['status'] ?? 'INFO') }}</span></td>
                                    <td class="sub">{{ $h['message'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="sub">No updater events recorded yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- SECTION: DIAGNOSTICS LOGS --}}
            <section class="section-panel" data-section-panel="diagnostics" data-title="Diagnostics & Upstream Error Logs">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Upstream &amp; TeraBox Diagnostics Log</h2>
                            <div class="sub">
                                Shows the latest {{ count($diagnosticsLog['entries']) }} warning/error entries from
                                <code>storage/logs/laravel.log</code> (secrets &amp; cookies are automatically redacted).
                                @if ($diagnosticsLog['exists'])
                                    Size: {{ number_format($diagnosticsLog['size_bytes'] / 1024, 1) }} KB
                                    @if ($diagnosticsLog['updated_at'])
                                        &bull; Updated: {{ $diagnosticsLog['updated_at'] }}
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sm btn-sec" onclick="window.location.hash='diagnostics'; window.location.reload();">Refresh</button>
                            <form method="POST" action="{{ route('admin.diagnostics.clear') }}" onsubmit="return confirm('Clear storage/logs/laravel.log?');">
                                @csrf
                                <button type="submit" class="btn-sm btn-danger">Clear Log</button>
                            </form>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th style="width:170px;">Timestamp</th>
                                <th style="width:100px;">Level</th>
                                <th>Diagnostic Message &amp; Context</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($diagnosticsLog['entries'] as $entry)
                                <tr>
                                    <td class="sub" style="white-space:nowrap;">{{ $entry['timestamp'] }}</td>
                                    <td>
                                        <span class="pill {{ in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true) ? 'err' : 'warn' }}">
                                            {{ $entry['level'] }}
                                        </span>
                                    </td>
                                    <td><code style="white-space:pre-wrap; word-break:break-word; font-size:0.78rem;">{{ $entry['message'] }}</code></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="sub">No TeraBox/upstream warnings or errors recorded yet. Run a resolve test and refresh this page.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- SECTION: AUDIT LOG --}}
            <section class="section-panel" data-section-panel="audit" data-title="Security Audit Log">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Security Audit Log (Latest 30 Events)</h2>
                            <div class="sub">Tracks authentication attempts, user/app approvals, suspensions, and token rotations.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Time</th>
                                <th>Event</th>
                                <th>Target User</th>
                                <th>Actor</th>
                                <th>IP</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($auditLogs as $log)
                                <tr>
                                    <td class="sub">{{ $log->created_at?->diffForHumans() }}</td>
                                    <td><code>{{ $log->event }}</code></td>
                                    <td class="sub">{{ $log->user->email ?? '-' }}</td>
                                    <td class="sub">{{ $log->actor->email ?? '-' }}</td>
                                    <td class="sub">{{ $log->ip_address ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="sub">No audit events recorded yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('adminSidebar');
    const collapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const backdrop = document.getElementById('sbBackdrop');
    const sectionTitle = document.getElementById('sectionTitle');
    const navButtons = document.querySelectorAll('.sb-link[data-section]');
    const panels = document.querySelectorAll('.section-panel[data-section-panel]');
    const jumpButtons = document.querySelectorAll('[data-jump]');
    const groups = document.querySelectorAll('.sb-group');

    // Restore sidebar collapsed state
    if (localStorage.getItem('terabox_admin_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        collapseBtn.innerHTML = '&#187;';
    }

    collapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const isCollapsed = sidebar.classList.contains('collapsed');
        collapseBtn.innerHTML = isCollapsed ? '&#187;' : '&#171;';
        localStorage.setItem('terabox_admin_sb_collapsed', isCollapsed ? '1' : '0');
    });

    // Mobile drawer
    function closeMobile() {
        sidebar.classList.remove('mobile-open');
        backdrop.classList.remove('open');
    }
    mobileMenuBtn.addEventListener('click', () => {
        sidebar.classList.add('mobile-open');
        backdrop.classList.add('open');
    });
    backdrop.addEventListener('click', closeMobile);

    // Collapsible sidebar groups
    groups.forEach((group) => {
        const key = 'terabox_admin_group_' + group.dataset.group;
        if (localStorage.getItem(key) === '1') {
            group.classList.add('is-collapsed');
        }
        const btn = group.querySelector('.sb-group-btn');
        if (btn) {
            btn.addEventListener('click', () => {
                group.classList.toggle('is-collapsed');
                localStorage.setItem(key, group.classList.contains('is-collapsed') ? '1' : '0');
            });
        }
    });

    // Section switching
    function activateSection(name) {
        let matched = false;
        panels.forEach((panel) => {
            const isTarget = panel.dataset.sectionPanel === name;
            panel.classList.toggle('active', isTarget);
            if (isTarget) {
                matched = true;
                sectionTitle.textContent = panel.dataset.title || 'Admin Control Center';
            }
        });
        if (!matched) {
            return;
        }
        navButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.section === name);
        });
        localStorage.setItem('terabox_admin_active_section', name);
        if (window.location.hash !== '#' + name) {
            history.replaceState(null, '', '#' + name);
        }
        closeMobile();
    }

    navButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateSection(btn.dataset.section));
    });
    jumpButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateSection(btn.dataset.jump));
    });

    const initial = window.location.hash.replace('#', '')
        || localStorage.getItem('terabox_admin_active_section')
        || 'overview';
    if (document.querySelector(`.section-panel[data-section-panel="${initial}"]`)) {
        activateSection(initial);
    }

    // =========================================================================
    // System Updater: Live NDJSON Terminal, Check, Upgrade, Migrate & Rollback
    // =========================================================================
    const csrfToken = @json(csrf_token());
    const updRoutes = {
        status: @json(route('admin.updater.status')),
        check: @json(route('admin.updater.check')),
        backup: @json(route('admin.updater.backup')),
        applyGithub: @json(route('admin.updater.apply.github')),
        applyUrl: @json(route('admin.updater.apply.url')),
        applyUpload: @json(route('admin.updater.apply.upload')),
        migRun: @json(route('admin.updater.migrations.run')),
        migRollback: @json(route('admin.updater.migrations.rollback')),
        rollbackBase: @json(url('/admin/updater/rollback')),
        deleteBase: @json(url('/admin/updater/backups')),
        downloadBase: @json(url('/admin/updater/backups')),
        maintBase: @json(url('/admin/updater/maintenance')),
    };

    const termBody = document.getElementById('updTermBody');
    const termStatus = document.getElementById('updTermStatus');
    const termPct = document.getElementById('updTermPct');
    const termBar = document.getElementById('updTermBar');
    const termElapsed = document.getElementById('updTermElapsed');
    let termRunning = false;
    let termTimer = null;
    let termLines = [];

    function termEscape(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function appendTermLine(level, msg, ts) {
        if (!termBody) return;
        const stamp = ts || new Date().toTimeString().slice(0, 8);
        const cls = ['step', 'ok', 'warn', 'error', 'info'].includes(level) ? 'term-' + level : 'term-info';
        const tag = level === 'done' ? 'DONE' : String(level || 'info').toUpperCase();
        const div = document.createElement('div');
        div.className = 'term-line';
        div.innerHTML = `<span class="term-ts">[${termEscape(stamp)}]</span> <span class="${cls}">[${termEscape(tag)}] ${termEscape(msg)}</span>`;
        termBody.appendChild(div);
        termBody.scrollTop = termBody.scrollHeight;
        termLines.push(`[${stamp}] [${tag}] ${msg}`);
    }
    function setTermProgress(pct, statusText) {
        const clamped = Math.max(0, Math.min(100, Number(pct) || 0));
        if (termPct) termPct.textContent = `${Math.round(clamped)}%`;
        if (termBar) termBar.style.width = `${clamped}%`;
        if (statusText && termStatus) termStatus.textContent = statusText;
    }

    async function runUpdaterStream(label, url, options = {}) {
        if (termRunning) {
            appendTermLine('warn', 'Another updater task is currently running. Please wait.');
            return null;
        }
        termRunning = true;
        const start = performance.now();
        setTermProgress(2, `hoa-updater@shared-host ~ ${label}`);
        appendTermLine('step', `$ ${label}`);
        clearInterval(termTimer);
        termTimer = setInterval(() => {
            if (termElapsed) termElapsed.textContent = `${((performance.now() - start) / 1000).toFixed(1)}s`;
        }, 200);

        let finalPayload = null;
        try {
            const headers = { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/x-ndjson, application/json', ...(options.headers || {}) };
            const res = await fetch(url, { method: 'POST', headers, body: options.body });
            if (!res.ok) {
                let errText = `HTTP ${res.status}`;
                try {
                    const j = await res.json();
                    errText = j.error || j.message || errText;
                } catch {}
                throw new Error(errText);
            }
            if (res.body && typeof res.body.getReader === 'function') {
                const reader = res.body.getReader();
                const decoder = new TextDecoder();
                let buf = '';
                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    buf += decoder.decode(value, { stream: true });
                    const parts = buf.split('\n');
                    buf = parts.pop() || '';
                    for (const raw of parts) {
                        const trimmed = raw.trim();
                        if (!trimmed) continue;
                        try {
                            const ev = JSON.parse(trimmed);
                            appendTermLine(ev.level || 'info', ev.msg || '', ev.ts);
                            if (typeof ev.pct === 'number') setTermProgress(ev.pct);
                            if (ev.done) finalPayload = ev;
                        } catch {
                            appendTermLine('info', trimmed);
                        }
                    }
                }
                if (buf.trim()) {
                    try {
                        const ev = JSON.parse(buf.trim());
                        appendTermLine(ev.level || 'info', ev.msg || '', ev.ts);
                        if (ev.done) finalPayload = ev;
                    } catch {}
                }
            }
            setTermProgress(100, finalPayload && finalPayload.ok === false ? 'hoa-updater@shared-host ~ failed' : 'hoa-updater@shared-host ~ done');
            await refreshUpdaterStatus();
            return finalPayload;
        } catch (err) {
            appendTermLine('error', err?.message || 'Request failed');
            setTermProgress(100, 'hoa-updater@shared-host ~ error');
            return { ok: false, msg: err?.message };
        } finally {
            clearInterval(termTimer);
            if (termElapsed) termElapsed.textContent = `${((performance.now() - start) / 1000).toFixed(1)}s`;
            termRunning = false;
        }
    }

    async function refreshUpdaterStatus() {
        try {
            const res = await fetch(updRoutes.status, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const d = await res.json();
            if (!d.ok) return;
            const vEl = document.getElementById('updCurrentVersion');
            if (vEl && d.version?.version) vEl.textContent = `v${d.version.version}`;
            const mEl = document.getElementById('updMigStat');
            if (mEl && d.migrations) mEl.textContent = `${d.migrations.applied_count} applied • ${d.migrations.pending_count} pending`;
            const bEl = document.getElementById('updBackupCount');
            if (bEl && Array.isArray(d.backups)) bEl.textContent = `${d.backups.length} snapshots`;

            const migBody = document.getElementById('updMigTableBody');
            if (migBody && Array.isArray(d.migrations?.items)) {
                migBody.innerHTML = d.migrations.items.length ? d.migrations.items.map((m) =>
                    `<tr><td><code>${termEscape(m.name)}</code></td><td><span class="pill ${m.status === 'applied' ? 'ok' : 'warn'}">${m.status.toUpperCase()}</span></td><td class="sub">${m.batch ?? '-'}</td></tr>`
                ).join('') : '<tr><td colspan="3" class="sub">No migration files found.</td></tr>';
            }

            const bkBody = document.getElementById('updBackupsBody');
            if (bkBody && Array.isArray(d.backups)) {
                bkBody.innerHTML = d.backups.length ? d.backups.map((bk) =>
                    `<tr><td><code>${termEscape(bk.id)}</code><div class="sub">${termEscape(bk.created_at || '')}</div></td>` +
                    `<td><span class="pill ok">v${termEscape(bk.version || '?')}</span></td>` +
                    `<td class="sub">${termEscape(bk.reason || 'manual')}</td>` +
                    `<td class="sub">${bk.file_count || 0} files${bk.has_db_backup ? ' + DB' : ''}</td>` +
                    `<td class="sub">${((bk.total_bytes || 0) / 1024).toFixed(1)} KB</td>` +
                    `<td><div class="row-actions">` +
                    `<button type="button" class="btn-sm btn-warn" data-upd-rollback="${termEscape(bk.id)}" data-has-db="${bk.has_db_backup ? '1' : '0'}">Rollback</button>` +
                    `<a href="${updRoutes.downloadBase}/${encodeURIComponent(bk.id)}/download" class="btn-sm btn-sec" style="text-decoration:none;">ZIP</a>` +
                    `<button type="button" class="btn-sm btn-danger" data-upd-delete="${termEscape(bk.id)}">Delete</button>` +
                    `</div></td></tr>`
                ).join('') : '<tr><td colspan="6" class="sub">No backups yet.</td></tr>';
                bindVaultActions();
            }

            const histBody = document.getElementById('updHistoryBody');
            if (histBody && Array.isArray(d.history)) {
                histBody.innerHTML = d.history.length ? d.history.map((h) =>
                    `<tr><td class="sub">${termEscape(h.timestamp || '')}</td><td><code>${termEscape(h.action || '')}</code></td>` +
                    `<td><span class="pill ${h.status === 'ok' ? 'ok' : 'err'}">${termEscape(String(h.status || '').toUpperCase())}</span></td>` +
                    `<td class="sub">${termEscape(h.message || '')}</td></tr>`
                ).join('') : '<tr><td colspan="4" class="sub">No updater events recorded yet.</td></tr>';
            }
        } catch {}
    }

    function readGithubOptsForm() {
        const fd = new FormData();
        if (document.getElementById('ghBackupFiles')?.checked) fd.append('backup_files', '1');
        if (document.getElementById('ghBackupDb')?.checked) fd.append('backup_db', '1');
        if (document.getElementById('ghMigrate')?.checked) fd.append('run_migrations', '1');
        if (document.getElementById('ghClearCache')?.checked) fd.append('clear_cache', '1');
        if (document.getElementById('ghPreserveFfmpeg')?.checked) fd.append('preserve_ffmpeg', '1');
        return fd;
    }

    function bindVaultActions() {
        document.querySelectorAll('[data-upd-rollback]').forEach((btn) => {
            btn.onclick = () => {
                const id = btn.dataset.updRollback;
                const hasDb = btn.dataset.hasDb === '1';
                if (!confirm(`Safely downgrade/rollback to ${id}? A safety copy of your current state will be saved first.`)) return;
                const restoreDb = hasDb && confirm('Also restore the DATABASE from this snapshot? (Cancel = restore code files only)');
                const fd = new FormData();
                if (restoreDb) fd.append('restore_db', '1');
                runUpdaterStream(`rollback ${id}${restoreDb ? ' --with-db' : ''}`, `${updRoutes.rollbackBase}/${encodeURIComponent(id)}`, { body: fd });
            };
        });
        document.querySelectorAll('[data-upd-delete]').forEach((btn) => {
            btn.onclick = async () => {
                const id = btn.dataset.updDelete;
                if (!confirm(`Permanently delete backup ${id}?`)) return;
                const res = await fetch(`${updRoutes.deleteBase}/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                });
                const j = await res.json().catch(() => ({}));
                appendTermLine(res.ok ? 'ok' : 'error', j.message || `Delete HTTP ${res.status}`);
                await refreshUpdaterStatus();
            };
        });
    }
    bindVaultActions();

    // Tabs
    document.querySelectorAll('.upd-tab[data-upd-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.updTab;
            document.querySelectorAll('.upd-tab').forEach((t) => t.classList.toggle('active', t === tab));
            document.querySelectorAll('.upd-pane').forEach((p) => p.classList.toggle('active', p.dataset.updPane === target));
        });
    });

    // Terminal controls
    document.getElementById('updClearTermBtn')?.addEventListener('click', () => {
        if (termBody) termBody.innerHTML = '';
        termLines = [];
        setTermProgress(0, 'hoa-updater@shared-host ~ idle');
    });
    document.getElementById('updCopyTermBtn')?.addEventListener('click', () => {
        navigator.clipboard?.writeText(termLines.join('\n')).then(() => appendTermLine('ok', 'Log copied to clipboard.'));
    });
    document.getElementById('updDownloadTermBtn')?.addEventListener('click', () => {
        const blob = new Blob([termLines.join('\n') + '\n'], { type: 'text/plain' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `hoa-updater-${Date.now()}.log`;
        a.click();
    });

    document.getElementById('updManualBackupBtn')?.addEventListener('click', () => {
        const fd = new FormData();
        fd.append('include_db', '1');
        runUpdaterStream('backup --with-db', updRoutes.backup, { body: fd });
    });
    document.getElementById('updRefreshVaultBtn')?.addEventListener('click', () => refreshUpdaterStatus());

    document.getElementById('updCheckBtn')?.addEventListener('click', async () => {
        const box = document.getElementById('updCheckResultBox');
        appendTermLine('step', '$ check-updates --github');
        setTermProgress(30, 'hoa-updater@shared-host ~ checking github');
        try {
            const res = await fetch(updRoutes.check, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            });
            const d = await res.json();
            if (!res.ok || !d.ok) throw new Error(d.error || `HTTP ${res.status}`);
            if (box) {
                box.className = 'upd-release-box';
                const head = d.remote_version
                    ? `Latest Release: <strong>v${termEscape(d.remote_version)}</strong> (installed: v${termEscape(d.current_version)})`
                    : `Latest Commit: <strong>${termEscape(d.latest_commit?.sha || '')}</strong> — ${termEscape(d.latest_commit?.message || '')}`;
                box.innerHTML = `${head}<div class="sub" style="margin-top:4px;">${termEscape(d.notes || '')}</div>`;
            }
            appendTermLine('ok', d.remote_version ? `GitHub check OK: latest v${d.remote_version}` : `GitHub check OK: commit ${d.latest_commit?.sha || ''}`);
            setTermProgress(100, 'hoa-updater@shared-host ~ check done');
        } catch (err) {
            appendTermLine('error', err?.message || 'GitHub check failed');
            if (box) {
                box.className = 'upd-release-box idle';
                box.textContent = err?.message || 'GitHub check failed';
            }
            setTermProgress(100, 'hoa-updater@shared-host ~ check failed');
        }
    });

    document.getElementById('updApplyGithubBtn')?.addEventListener('click', () => {
        if (!confirm('Start Safe Upgrade from GitHub? A safety backup will be created automatically first.')) return;
        runUpdaterStream('upgrade --source=github --safe', updRoutes.applyGithub, { body: readGithubOptsForm() });
    });

    document.getElementById('updApplyUploadBtn')?.addEventListener('click', () => {
        const input = document.getElementById('updZipFile');
        const file = input?.files?.[0];
        if (!file) {
            appendTermLine('warn', 'Please select a .zip update package first.');
            return;
        }
        const fd = readGithubOptsForm();
        fd.append('package', file);
        runUpdaterStream(`upgrade --source=upload ${file.name}`, updRoutes.applyUpload, { body: fd });
    });

    document.getElementById('updApplyUrlBtn')?.addEventListener('click', () => {
        const url = document.getElementById('updPackageUrl')?.value?.trim();
        if (!url) {
            appendTermLine('warn', 'Please enter an HTTPS .zip update URL.');
            return;
        }
        const fd = readGithubOptsForm();
        fd.append('package_url', url);
        runUpdaterStream(`upgrade --source=url`, updRoutes.applyUrl, { body: fd });
    });

    document.getElementById('updRunMigBtn')?.addEventListener('click', () => {
        if (!confirm('Backup database and run all pending migrations?')) return;
        const fd = new FormData();
        fd.append('backup_db', '1');
        runUpdaterStream('migrate --backup --force', updRoutes.migRun, { body: fd });
    });

    document.getElementById('updRollbackMigBtn')?.addEventListener('click', () => {
        if (!confirm('Backup database and roll back the LAST migration batch?')) return;
        runUpdaterStream('migrate:rollback --step=1 --backup', updRoutes.migRollback);
    });

    document.querySelectorAll('[data-upd-maint]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.updMaint;
            runUpdaterStream(`maintenance:${action}`, `${updRoutes.maintBase}/${encodeURIComponent(action)}`);
        });
    });

    // Local-only TeraBox Cookie Formatter & Checker (never sends data off-device)
    const chInput = document.getElementById('cookieHelperInput');
    const chCheckBtn = document.getElementById('cookieHelperCheckBtn');
    const chCopyBtn = document.getElementById('cookieHelperCopyBtn');
    const chSendBtn = document.getElementById('cookieHelperSendBtn');
    const chResult = document.getElementById('cookieHelperResult');
    let chCleaned = '';

    chCheckBtn?.addEventListener('click', () => {
        let raw = (chInput?.value || '').trim();
        if (!raw) {
            if (chResult) chResult.innerHTML = '<span style="color:#fbbf24;">Paste a cookie or ndus token first.</span>';
            return;
        }
        raw = raw.replace(/^cookie\s*:\s*/i, '').replace(/^["']|["']$/g, '').trim();
        if (!raw.includes('=') && /^[A-Za-z0-9._-]{10,}$/.test(raw)) {
            raw = `lang=en; ndus=${raw}`;
        } else {
            const parts = raw.split(';').map((p) => p.trim()).filter(Boolean);
            const hasLang = parts.some((p) => /^lang=/i.test(p));
            if (!hasLang) parts.unshift('lang=en');
            raw = parts.join('; ');
        }
        const hasNdus = /(?:^|;\s*)ndus=([^;\s]+)/i.test(raw);
        const hasFmt = /(?:^|;\s*)ndut_fmt=([^;\s]+)/i.test(raw);
        const hasBrowserId = /(?:^|;\s*)browserid=([^;\s]+)/i.test(raw);

        chCleaned = raw;
        if (chCopyBtn) chCopyBtn.style.display = hasNdus ? 'inline-flex' : 'none';
        if (chSendBtn) chSendBtn.style.display = hasNdus ? 'inline-flex' : 'none';

        if (!chResult) return;
        if (!hasNdus) {
            chResult.innerHTML = '<span style="color:#f87171;">Missing <code>ndus=</code> token.</span> Make sure you copied the <code>ndus</code> row value from Application &rarr; Cookies.';
            return;
        }
        const badges = [
            `<span class="pill ok">ndus ✓</span>`,
            `<span class="pill ${hasFmt ? 'ok' : 'warn'}">ndut_fmt ${hasFmt ? '✓' : 'optional'}</span>`,
            `<span class="pill ${hasBrowserId ? 'ok' : ''}">browserid ${hasBrowserId ? '✓' : 'optional'}</span>`,
        ].join(' ');
        chResult.innerHTML = `${badges}<div style="margin-top:6px;">Ready to paste into your Cookie Pool (cleaned locally, not uploaded):</div>` +
            `<pre style="margin:6px 0 0;font-size:0.75rem;white-space:pre-wrap;word-break:break-all;">${termEscape(raw)}</pre>`;
    });

    chCopyBtn?.addEventListener('click', () => {
        if (!chCleaned) return;
        navigator.clipboard?.writeText(chCleaned).then(() => {
            if (chCopyBtn) {
                chCopyBtn.textContent = 'Copied ✓';
                setTimeout(() => { chCopyBtn.textContent = 'Copy Clean Cookie'; }, 1600);
            }
        });
    });

    chSendBtn?.addEventListener('click', () => {
        if (!chCleaned) return;
        const formTextarea = document.querySelector('form[action*="/admin/cookies"] textarea[name="cookie"], form[action*="/admin/cookies"] input[name="cookie"]');
        if (formTextarea) {
            formTextarea.value = chCleaned;
            formTextarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
            formTextarea.focus();
        }
    });
})();
</script>
</body>
</html>
