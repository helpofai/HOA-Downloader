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

        /* Modern Sleek Scrollbars (global + auto-reveal sidebar thumb) */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.28) transparent;
        }
        *::-webkit-scrollbar { width: 7px; height: 7px; }
        *::-webkit-scrollbar-track { background: transparent; }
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
            overflow-x: hidden;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
            scrollbar-color: transparent transparent;
            transition: width .2s ease, transform .2s ease, scrollbar-color .2s ease;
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
        }
        .sidebar:hover::-webkit-scrollbar-thumb,
        .sidebar:focus-within::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.34);
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(96, 165, 250, 0.72);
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
