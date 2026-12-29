{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
        :root {
            --bg: #070b14;
            --surface: rgba(16, 24, 43, 0.88);
            --surface-solid: #11192e;
            --surface-2: #17223d;
            --surface-3: #1e2d50;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(96, 165, 250, 0.35);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #6366f1;
            --accent-hover: #2563eb;
            --ok: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 268px;
            --sidebar-collapsed-w: 74px;
            --radius: 16px;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background:
                radial-gradient(900px 500px at 85% -10%, rgba(59, 130, 246, 0.16), transparent 60%),
                radial-gradient(700px 420px at 15% 0%, rgba(16, 185, 129, 0.10), transparent 55%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
            min-height: 100dvh;
            line-height: 1.5;
            overflow-x: clip;
            -webkit-font-smoothing: antialiased;
        }
        button, .btn, a, input, .q-chip, .plat-stat-card, .crumb {
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        .layout { display: flex; min-height: 100vh; }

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
            background: rgba(10, 15, 29, 0.96);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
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
        .sidebar.collapsed { width: var(--sidebar-collapsed-w); }
        .sb-head {
            display: flex; align-items: center; justify-content: center;
            padding: 14px 14px; border-bottom: 1px solid var(--border);
        }
        .sb-brand { display: flex; align-items: center; justify-content: center; gap: 10px; flex: 1; min-width: 0; font-weight: 700; font-size: 0.96rem; white-space: nowrap; overflow: hidden; }
        .sb-logo-full { width: 100%; height: auto !important; max-height: 58px; }
        .sb-logo-mini { display: none !important; }
        .sidebar.collapsed .sb-logo-full { display: none !important; }
        .sidebar.collapsed .sb-logo-mini { display: block !important; }
        .sb-logo {
            width: 34px; height: 34px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 0.85rem; color: #fff; flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(59, 130, 246, 0.35);
        }
        .sidebar.collapsed .sb-brand-text,
        .sidebar.collapsed .sb-group-label,
        .sidebar.collapsed .sb-label,
        .sidebar.collapsed .sb-pill { display: none; }
        .sb-toggle {
            position: fixed; top: 26px; left: calc(var(--sidebar-w) - 13px); z-index: 45;
            background: #0f172a; border: 1px solid rgba(148, 163, 184, 0.3); color: #cbd5e1;
            border-radius: 999px; width: 26px; height: 26px; padding: 0; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.42);
            transition: left .2s ease, color .15s, background .15s, border-color .15s, box-shadow .15s;
        }
        .sb-toggle svg { transition: transform .2s ease; }
        .sidebar.collapsed ~ .sb-toggle { left: calc(var(--sidebar-collapsed-w) - 13px); }
        .sidebar.collapsed ~ .sb-toggle svg { transform: rotate(180deg); }
        .sb-toggle:hover { color: #fff; background: #1d4ed8; border-color: rgba(96, 165, 250, 0.75); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25), 0 6px 18px rgba(0, 0, 0, 0.5); }
        @media (max-width: 900px) { .sb-toggle { display: none; } }
        .sb-nav { padding: 14px 10px; flex: 1; display: flex; flex-direction: column; gap: 4px; }
        .sb-group-label {
            font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--muted); padding: 8px 10px 4px;
        }
        .plat-btn {
            width: 100%; background: transparent; border: 1px solid transparent; color: var(--muted);
            padding: 9px 11px; border-radius: 10px; font-size: 0.86rem; font-weight: 500;
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            cursor: pointer; text-align: left; text-decoration: none;
            transition: all .15s ease;
        }
        .plat-btn:hover { background: var(--surface-2); color: var(--text); }
        .plat-btn.active {
            background: linear-gradient(90deg, rgba(59,130,246,.2), rgba(99,102,241,.12));
            border-color: var(--border-strong); color: #fff; font-weight: 600;
        }
        .plat-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .plat-badge {
            width: 30px; height: 24px; border-radius: 7px; background: var(--surface-2);
            border: 1px solid var(--border); font-size: 0.67rem; font-weight: 800;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; color: #93c5fd;
        }
        .plat-btn.active .plat-badge { background: rgba(59,130,246,.25); border-color: rgba(96,165,250,.5); color: #fff; }
        .sb-pill { font-size: 0.68rem; padding: 1px 7px; border-radius: 999px; background: var(--surface-2); color: var(--muted); }
        .sidebar.collapsed .plat-btn { justify-content: center; padding: 9px 6px; }
        .sb-footer { padding: 12px 10px; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: 4px; }

        /* Main Area */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            padding: 12px 24px; border-bottom: 1px solid var(--border);
            background: rgba(9, 14, 27, 0.84); backdrop-filter: blur(12px);
            position: sticky; top: 0; z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .brand-link { text-decoration: none; color: inherit; display: flex; align-items: center; gap: 10px; min-width: 0; }
        .mobile-menu-btn {
            display: none; background: var(--surface-2); border: 1px solid var(--border);
            color: var(--text); border-radius: 9px; padding: 7px 11px; cursor: pointer;
        }
        .brand-title { margin: 0; font-size: 1.08rem; font-weight: 800; letter-spacing: -0.01em; }
        .brand-sub { color: var(--muted); font-size: 0.76rem; }
        .topbar-right { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: flex-end; }
        .topbar-status-group { display: flex; flex-wrap: wrap; gap: 7px; align-items: center; }
        .status-chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px;
            font-size: 0.74rem; font-weight: 600; background: var(--surface-solid);
            border: 1px solid var(--border); color: var(--muted); text-decoration: none;
        }
        .header-auth-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .user-chip {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 4px 10px 4px 5px; border-radius: 999px;
            background: var(--surface-2); border: 1px solid var(--border-strong);
            font-size: 0.78rem; font-weight: 600; color: var(--text); text-decoration: none;
            cursor: pointer; transition: border-color .14s, background .14s;
        }
        .user-chip:hover { background: var(--surface-3); border-color: rgba(56, 189, 248, 0.65); }
        .user-chip-caret { font-size: 0.7rem; color: var(--muted); transition: transform .16s; }
        .hoa-user-menu { position: relative; display: inline-flex; }
        .hoa-user-menu.open .user-chip-caret { transform: rotate(180deg); }
        .hoa-user-dropdown {
            position: absolute; top: calc(100% + 8px); right: 0; min-width: 215px;
            background: linear-gradient(170deg, rgba(16, 26, 48, 0.98), rgba(8, 14, 28, 0.98));
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 13px;
            padding: 7px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            display: none; flex-direction: column; gap: 2px; z-index: 800;
        }
        .hoa-user-menu.open .hoa-user-dropdown { display: flex; }
        .hoa-ud-head { padding: 7px 10px 8px; display: flex; flex-direction: column; line-height: 1.25; }
        .hoa-ud-head strong { font-size: 0.84rem; color: #f8fafc; }
        .hoa-ud-head span { font-size: 0.71rem; color: #94a3b8; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .hoa-ud-sep { height: 1px; background: rgba(148, 163, 184, 0.14); margin: 4px 6px; }
        .hoa-ud-item {
            width: 100%; display: flex; align-items: center; gap: 8px;
            padding: 8px 10px; border-radius: 8px; border: none; background: transparent;
            color: #cbd5e1; font-size: 0.82rem; font-weight: 600; text-decoration: none;
            text-align: left; cursor: pointer; transition: background .12s, color .12s;
        }
        .hoa-ud-item:hover { background: rgba(56, 189, 248, 0.14); color: #f8fafc; }
        .hoa-ud-logout { color: #fca5a5; }
        .hoa-ud-logout:hover { background: rgba(239, 68, 68, 0.16); color: #fecaca; }
        .user-avatar {
            width: 24px; height: 24px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.72rem; font-weight: 800; color: #fff;
        }
        .header-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            padding: 6px 12px; border-radius: 9px; font-size: 0.8rem; font-weight: 600;
            text-decoration: none; border: 1px solid var(--border);
            background: var(--surface-2); color: var(--text); cursor: pointer;
            line-height: 1.2; min-height: 34px;
        }
        .header-btn:hover { background: var(--surface-3); border-color: var(--border-strong); filter: none; }
        .header-btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            border-color: transparent; color: #fff;
        }
        .header-btn-primary:hover { filter: brightness(1.08); background: linear-gradient(135deg, var(--accent), var(--accent-2)); }
        .dot { width: 7px; height: 7px; border-radius: 50%; background: var(--ok); box-shadow: 0 0 8px var(--ok); }
        .dot.warn { background: var(--warn); box-shadow: 0 0 8px var(--warn); }

        .content {
            padding: 24px 28px 64px;
            max-width: 1380px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            min-width: 0;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.26);
            backdrop-filter: blur(10px);
        }
        #recentPlatformsCard, .activity-2col, .bottom-row {
            content-visibility: auto;
            contain-intrinsic-size: auto 320px;
        }
        .card-head {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            margin-bottom: 12px; flex-wrap: wrap;
        }
        .card-title-sm { margin: 0; font-size: 1rem; font-weight: 700; }

        /* Hero Row */
        .hero-row {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
            gap: 20px;
            align-items: stretch;
        }
        .hero-card {
            background: linear-gradient(155deg, rgba(21, 32, 60, 0.95), rgba(14, 21, 39, 0.96));
            border: 1px solid var(--border-strong);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
            color: #93c5fd; background: rgba(59,130,246,.14); border: 1px solid rgba(96,165,250,.28);
            padding: 4px 10px; border-radius: 999px; width: fit-content; margin-bottom: 10px;
        }
        .hero-heading { margin: 0 0 6px; font-size: 1.52rem; letter-spacing: -0.02em; line-height: 1.25; }
        .hero-desc { margin: 0 0 14px; color: var(--muted); font-size: 0.89rem; }

        .quick-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 14px;
            padding: 5px;
            border-radius: 12px;
            background: rgba(7, 12, 24, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.14);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03);
        }
        .q-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            background: transparent;
            border: 1px solid transparent;
            color: var(--muted);
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease, transform .1s ease;
        }
        .q-chip-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
            opacity: 0.85;
            transition: opacity .15s ease, transform .15s ease, box-shadow .15s ease;
        }
        .q-chip:hover {
            color: #f8fafc;
            background: rgba(30, 45, 80, 0.65);
            border-color: rgba(148, 163, 184, 0.22);
            filter: none;
        }
        .q-chip:hover .q-chip-dot { opacity: 1; transform: scale(1.1); }
        .q-chip:active { transform: scale(0.97); }
        .q-chip.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.28), rgba(99, 102, 241, 0.2));
            border-color: rgba(96, 165, 250, 0.55);
            color: #fff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .q-chip.active .q-chip-dot {
            opacity: 1;
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.7);
        }

        .input-row { display: grid; grid-template-columns: minmax(0, 1fr) 150px auto; gap: 10px; }
        .url-input-wrap { position: relative; display: flex; align-items: center; min-width: 0; }
        .url-input-wrap input[type="text"] { padding-right: 70px; }
        .paste-btn {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            padding: 6px 10px;
            font-size: 0.74rem;
            border-radius: 8px;
            background: var(--surface-2);
            border: 1px solid var(--border-strong);
            color: #93c5fd;
        }
        .paste-btn:hover { background: var(--surface-3); color: #fff; filter: none; }
        .hero-row > *, .bottom-row > *, .dl-col, .bento-tile { min-width: 0; }
        input[type="text"] {
            background: #080e1c; border: 1px solid var(--border); color: var(--text);
            border-radius: 11px; padding: 12px 14px; font-size: 0.93rem; outline: none; width: 100%;
            transition: border-color .15s, box-shadow .15s;
        }
        input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16); }

        button, .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: #fff; border: none; border-radius: 10px;
            padding: 11px 17px; font-size: 0.88rem; font-weight: 600; cursor: pointer; text-decoration: none;
            transition: transform .1s ease, filter .15s ease;
        }
        button:hover, .btn:hover { filter: brightness(1.08); }
        button:disabled, .btn.disabled { opacity: 0.5; cursor: not-allowed; pointer-events: none; }
        .btn-secondary { background: var(--surface-2); border: 1px solid var(--border); color: var(--text); }
        .btn-secondary:hover { background: var(--surface-3); filter: none; }
        .btn-success { background: linear-gradient(135deg, #059669, #10b981); }
        .btn-sm { padding: 5px 10px; font-size: 0.76rem; border-radius: 7px; }

        .btn-spinner {
            display: none;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
        }
        button.is-loading .btn-spinner { display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Real-Time Progress Bar below .input-row */
        .fetch-progress-wrap {
            display: none;
            margin-top: 12px;
            background: #080e1c;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 10px 12px;
        }
        .fetch-progress-wrap.active { display: block; }
        .progress-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.78rem;
            color: var(--muted);
            margin-bottom: 6px;
        }
        .progress-track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: var(--surface-2);
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--accent), var(--ok), var(--accent-2));
            background-size: 200% 100%;
            transition: width .25s ease;
            animation: shimmer 1.6s linear infinite;
        }
        @keyframes shimmer {
            0% { background-position: 0% 50%; }
            100% { background-position: 200% 50%; }
        }

        /* Guest Human Verification Box */
        .human-gate {
            margin-top: 12px;
            padding: 10px 12px;
            border-radius: 11px;
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.35);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 0.83rem;
        }
        .human-gate.verified {
            background: rgba(16, 185, 129, 0.09);
            border-color: rgba(16, 185, 129, 0.35);
        }
        .human-controls { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .human-controls input { width: 92px; padding: 6px 10px; font-size: 0.85rem; }

        .options-toggle {
            margin-top: 12px; font-size: 0.82rem; color: var(--muted);
            cursor: pointer; display: inline-flex; align-items: center; gap: 6px; user-select: none;
        }
        .options-grid {
            display: none; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border);
        }
        .options-grid.open { display: grid; }
        .field label { display: block; font-size: 0.76rem; color: var(--muted); margin-bottom: 5px; }
        .field input { padding: 9px 11px; font-size: 0.86rem; }

        .bento-2x2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .bento-tile {
            background: var(--surface-solid); border: 1px solid var(--border);
            border-radius: 14px; padding: 15px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px;
        }
        .bento-icon {
            width: 32px; height: 32px; border-radius: 8px;
            background: rgba(59, 130, 246, 0.14); border: 1px solid rgba(96, 165, 250, 0.25);
            display: inline-flex; align-items: center; justify-content: center; font-size: 0.95rem;
        }
        .bento-title { font-weight: 700; font-size: 0.9rem; }
        .bento-text { font-size: 0.78rem; color: var(--muted); line-height: 1.45; }

        .alert { display: none; padding: 13px 16px; border-radius: 12px; font-size: 0.89rem; border: 1px solid transparent; }
        .alert.error { display: block; background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.4); color: #fecaca; }
        .alert.info { display: block; background: rgba(59,130,246,.12); border-color: rgba(59,130,246,.4); color: #bfdbfe; }

        /* Resolved Workspace: Top Player/Metadata + 3-Column List-Wise Download Section */
        .studio-section { display: none; flex-direction: column; gap: 18px; }
        .studio-section.active { display: flex; }

        .player-meta-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }
        .player-stage-card {
            background: rgba(8, 13, 26, 0.72);
            border: 1px solid rgba(96, 165, 250, 0.2);
            border-radius: 14px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }
        .player-wrap { display: none; flex-direction: column; gap: 10px; }
        .player-wrap.active { display: flex; }
        .player-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
        }
        .player-title-wrap { min-width: 0; flex: 1; display: flex; align-items: center; gap: 8px; }
        .player-title-text { font-weight: 700; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .player-idle-banner {
            position: relative;
            aspect-ratio: 16 / 9;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border);
            background: radial-gradient(600px 260px at 70% 20%, rgba(59, 130, 246, 0.22), transparent 60%), #050a16;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .player-idle-banner.hidden { display: none; }
        .player-idle-banner img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 0.55; transition: transform 0.35s ease, opacity 0.25s ease; }
        .player-idle-banner:hover img { transform: scale(1.03); opacity: 0.72; }
        .player-idle-overlay {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            text-align: center;
            padding: 16px;
        }
        .player-idle-play {
            width: 64px; height: 64px; border-radius: 999px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.95), rgba(16, 185, 129, 0.95));
            border: 2px solid rgba(255, 255, 255, 0.35);
            color: #fff; display: flex; align-items: center; justify-content: center;
            box-shadow: 0 12px 32px rgba(37, 99, 235, 0.45);
            transition: transform 0.18s ease;
        }
        .player-idle-banner:hover .player-idle-play { transform: scale(1.08); }
        .player-idle-caption { font-size: 0.8rem; font-weight: 700; color: #f1f5f9; text-shadow: 0 2px 6px rgba(0, 0, 0, 0.85); }
        .meta-inspector-col {
            display: flex;
            flex-direction: column;
            gap: 14px;
            min-width: 0;
        }
        .embed-share-box {
            display: none;
            background: rgba(15, 23, 42, 0.82);
            border: 1px solid rgba(99, 102, 241, 0.34);
            border-radius: 12px;
            padding: 11px 12px;
            flex-direction: column;
            gap: 8px;
        }
        .embed-share-box.active { display: flex; }
        .embed-share-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .embed-share-code {
            width: 100%;
            background: #050914;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 7px 9px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.72rem;
            color: #93c5fd;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .player-features-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        video { width: 100%; max-height: 360px; border-radius: 12px; background: #000; border: 1px solid var(--border); }

        .meta-head { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 12px; }
        .meta-thumb {
            width: 168px; aspect-ratio: 16/9; border-radius: 10px; object-fit: cover;
            background: #080e1c; border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center; font-size: 1.8rem; flex-shrink: 0;
        }
        .meta-title { margin: 4px 0 6px; font-size: 1.12rem; line-height: 1.3; word-break: break-word; }
        .meta-tags { display: flex; flex-wrap: wrap; gap: 6px; }
        .meta-kv { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .kv-box { background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 8px 10px; font-size: 0.78rem; }
        .kv-label { color: var(--muted); font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.04em; }
        .kv-val { font-weight: 600; word-break: break-word; margin-top: 2px; }

