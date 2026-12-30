{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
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

        /* Modern Sleek Scrollbars (global + auto-reveal sidebar thumb) */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.28) transparent;
        }
        *::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        *::-webkit-scrollbar-track {
            background: transparent;
        }
        *::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.26);
            border-radius: 999px;
            border: 2px solid transparent;
            background-clip: padding-box;
        }
        *::-webkit-scrollbar-thumb:hover {
            background: rgba(96, 165, 250, 0.55);
            border: 1px solid transparent;
            background-clip: padding-box;
        }
        *::-webkit-scrollbar-corner {
            background: transparent;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: linear-gradient(180deg, #0b1224 0%, #090e1c 100%);
            border-right: 1px solid rgba(148, 163, 184, 0.14);
            display: flex;
            flex-direction: column;
            transition: width .2s ease, transform .2s ease, scrollbar-color .2s ease;
            position: sticky;
            top: 0;
            height: 100vh;
            height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
            scrollbar-color: transparent transparent;
            box-shadow: 4px 0 28px rgba(0, 0, 0, 0.25);
            z-index: 40;
        }
        .sidebar:hover,
        .sidebar:focus-within {
            scrollbar-color: rgba(96, 165, 250, 0.42) transparent;
        }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-thumb {
            background: transparent;
            border-radius: 999px;
            border: 1px solid transparent;
            background-clip: padding-box;
        }
        .sidebar:hover::-webkit-scrollbar-thumb,
        .sidebar:focus-within::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.34);
            background-clip: padding-box;
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(96, 165, 250, 0.72);
            background-clip: padding-box;
        }
        .sidebar.collapsed {
            width: var(--sidebar-collapsed-w);
        }
        .sb-head {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px 14px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
        }
        .sb-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
        }
        .sb-logo-full { width: 100%; height: auto !important; max-height: 58px; }
        .sb-logo-mini { display: none !important; }
        .sidebar.collapsed .sb-logo-full { display: none !important; }
        .sidebar.collapsed .sb-logo-mini { display: block !important; }
        .sb-brand-meta {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
            min-width: 0;
        }
        .sb-brand-text {
            font-weight: 800;
            font-size: 0.96rem;
            color: #f8fafc;
            letter-spacing: -0.01em;
        }
        .sb-brand-sub {
            font-size: 0.68rem;
            font-weight: 600;
            color: #64748b;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .sb-logo {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #fff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.38);
        }
        .sidebar.collapsed .sb-brand-meta,
        .sidebar.collapsed .sb-brand-text,
        .sidebar.collapsed .sb-search-wrap,
        .sidebar.collapsed .sb-group-title,
        .sidebar.collapsed .sb-label,
        .sidebar.collapsed .sb-badge,
        .sidebar.collapsed .sb-caret,
        .sidebar.collapsed .sb-empty-search {
            display: none;
        }
        .sb-toggle {
            position: fixed;
            top: 26px;
            left: calc(var(--sidebar-w) - 13px);
            z-index: 45;
            background: #0f172a;
            border: 1px solid rgba(148, 163, 184, 0.3);
            color: #cbd5e1;
            border-radius: 999px;
            width: 26px;
            height: 26px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.42);
            transition: left .2s ease, color .15s, background .15s, border-color .15s, box-shadow .15s;
        }
        .sb-toggle svg { transition: transform .2s ease; }
        .sidebar.collapsed ~ .sb-toggle { left: calc(var(--sidebar-collapsed-w) - 13px); }
        .sidebar.collapsed ~ .sb-toggle svg { transform: rotate(180deg); }
        .sb-toggle:hover {
            color: #fff;
            background: #1d4ed8;
            border-color: rgba(96, 165, 250, 0.75);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25), 0 6px 18px rgba(0, 0, 0, 0.5);
        }

        /* Quick Search */
        .sb-search-wrap {
            position: relative;
            margin: 11px 11px 4px;
            display: flex;
            align-items: center;
        }
        .sb-search-ico {
            position: absolute;
            left: 10px;
            color: #64748b;
            pointer-events: none;
        }
        .sb-search {
            width: 100%;
            padding: 7px 26px 7px 30px;
            border-radius: 9px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(15, 23, 42, 0.75);
            color: var(--text);
            font-size: 0.8rem;
            outline: none;
            transition: border-color .14s, box-shadow .14s;
        }
        .sb-search::placeholder { color: #64748b; }
        .sb-search:focus { border-color: rgba(56, 189, 248, 0.55); box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.14); }
        .sb-search-kbd {
            position: absolute;
            right: 8px;
            font-size: 0.66rem;
            font-weight: 700;
            color: #64748b;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 4px;
            padding: 0 5px;
            line-height: 1.45;
            pointer-events: none;
        }
        .sb-empty-search {
            text-align: center;
            font-size: 0.78rem;
            color: #64748b;
            padding: 16px 8px;
        }

        .sb-nav {
            padding: 8px 10px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        /* Collapsible Sidebar Group */
        .sb-group {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(148, 163, 184, 0.1);
        }
        .sb-group-btn {
            width: 100%;
            background: transparent;
            border: none;
            color: #64748b;
            padding: 5px 9px;
            font-size: 0.69rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            border-radius: 7px;
            transition: color .14s, background .14s;
        }
        .sb-group-btn:hover { background: rgba(255,255,255,.035); color: #cbd5e1; }
        .sb-caret { transition: transform .18s ease; font-size: 0.7rem; opacity: 0.85; }
        .sb-group.is-collapsed .sb-caret { transform: rotate(-90deg); }
        .sb-group.is-collapsed .sb-group-items { display: none; }
        .sidebar.collapsed .sb-group { margin-top: 6px; padding-top: 6px; }
        .sidebar.collapsed .sb-group-btn { display: none; }
        .sidebar.collapsed .sb-group.is-collapsed .sb-group-items { display: flex; }

        .sb-group-items {
            display: flex;
            flex-direction: column;
            gap: 2px;
            margin-top: 4px;
        }

        .sb-link {
            position: relative;
            width: 100%;
            background: transparent;
            border: 1px solid transparent;
            color: #94a3b8;
            padding: 8px 10px;
            border-radius: 9px;
            font-size: 0.84rem;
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
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            flex-shrink: 0;
            transition: color .12s;
        }
        .sb-label {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sb-link:hover {
            background: rgba(30, 41, 59, 0.58);
            color: #e2e8f0;
        }
        .sb-link:hover .sb-icon { color: #bae6fd; }
        .sb-link.active {
            background: linear-gradient(90deg, rgba(37, 99, 235, 0.22), rgba(14, 165, 233, 0.08));
            border-color: rgba(56, 189, 248, 0.34);
            color: #f8fafc;
            font-weight: 600;
        }
        .sb-link.active .sb-icon { color: #38bdf8; }
        .sb-link.active::before {
            content: "";
            position: absolute;
            left: -10px;
            top: 6px;
            bottom: 6px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: linear-gradient(180deg, #38bdf8, #10b981);
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.75);
        }
        .sb-link-logout:hover { background: rgba(239, 68, 68, 0.14); color: #fca5a5; border-color: rgba(239, 68, 68, 0.3); }
        .sb-link-logout:hover .sb-icon { color: #f87171; }
        .sidebar.collapsed .sb-link { justify-content: center; padding: 9px; }
        .sidebar.collapsed .sb-link.active::before { left: -10px; }

        .sb-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            background: rgba(30, 41, 59, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.18);
            color: #cbd5e1;
            flex-shrink: 0;
            line-height: 1.5;
        }
        .sb-badge.warn { background: rgba(245,158,11,.16); border-color: rgba(245,158,11,.38); color: #fcd34d; }
        .sb-badge.ok { background: rgba(16,185,129,.16); border-color: rgba(16,185,129,.35); color: #6ee7b7; }

        .sb-footer {
            padding: 10px;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
            background: rgba(7, 12, 24, 0.55);
            display: flex;
            flex-direction: column;
            gap: 2px;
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

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 14px; margin-bottom: 18px; }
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
        .sub, .muted { color: var(--muted); font-size: 0.84rem; line-height: 1.48; }

        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 16px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 12px; }
        label { display: block; font-size: 0.79rem; color: var(--muted); margin-bottom: 5px; }
        input[type="text"], input[type="password"], input[type="number"], input[type="url"], select, textarea {
            width: 100%; background: #0a1020; border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 9px 12px; font-size: 0.89rem; outline: none;
        }
        textarea { min-height: 76px; resize: vertical; font-family: ui-monospace, monospace; font-size: 0.82rem; }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); }

        .check-row, .check {
            display: flex; align-items: center; gap: 9px; padding: 10px 12px;
            background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px;
            cursor: pointer; font-size: 0.86rem; color: var(--text); margin: 0; line-height: 1.38;
            transition: border-color .14s, background .14s;
        }
        .check-row:hover, .check:hover { border-color: rgba(96, 165, 250, 0.45); background: var(--surface-3); }
        .check-row input, .check input[type="checkbox"], .check input[type="radio"] {
            width: auto; margin: 0; flex-shrink: 0; accent-color: var(--accent); cursor: pointer;
        }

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
        .pill.err { background: rgba(239,68,68,.16); color: #fca5a5; }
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
        @media (max-width: 640px) {
            .topbar { padding: 12px 14px; gap: 8px; }
            .topbar h1 { font-size: 1.05rem; }
            .topbar-sub { font-size: 0.76rem; }
            .content { padding: 12px 12px 56px; }
            .card { padding: 14px; border-radius: 12px; }
            .stat { padding: 13px; }
            .stat-val { font-size: 1.15rem; }
        }

        /* System Updater & Live Terminal */
        .upd-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        .upd-tab { background: var(--surface-2); border: 1px solid var(--border); color: var(--muted); border-radius: 9px; padding: 7px 14px; font-size: 0.83rem; font-weight: 600; cursor: pointer; }
        .upd-tab.active { background: rgba(59, 130, 246, 0.18); color: #bfdbfe; border-color: rgba(59, 130, 246, 0.55); }
        .upd-pane { display: none; }
        .upd-pane.active { display: block; }
        .upd-check-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 10px; margin-top: 10px; }
        .upd-check-card { background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 9px; }
        .upd-check-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; flex: 0 0 auto; background: var(--ok); }
        .upd-check-dot.warn { background: var(--warn); }
        .upd-check-dot.fail { background: var(--danger); }
        .upd-opts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 8px; margin: 12px 0; }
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
