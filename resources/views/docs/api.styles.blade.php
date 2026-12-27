{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
        :root {
            --bg: #070b14;
            --surface: #11192e;
            --surface-2: #17223d;
            --surface-3: #1e2d50;
            --border: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(96, 165, 250, 0.38);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #6366f1;
            --ok: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --sidebar-w: 268px;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; overflow-x: clip; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100dvh;
            line-height: 1.58;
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

        /* Sidebar Navigation */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: rgba(10, 15, 29, 0.97);
            border-right: 1px solid var(--border);
            position: sticky;
            top: 0;
            height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
            scrollbar-color: transparent transparent;
            display: flex;
            flex-direction: column;
            z-index: 40;
            transition: transform .2s ease, scrollbar-color .2s ease;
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
        .sb-head {
            display: flex; align-items: center; gap: 10px;
            padding: 15px 16px; border-bottom: 1px solid var(--border);
            text-decoration: none; color: var(--text); font-weight: 800; font-size: 0.96rem;
        }
        .sb-logo {
            width: 34px; height: 34px; border-radius: 10px;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.78rem; font-weight: 800; color: #fff; flex-shrink: 0;
        }
        .sb-nav { padding: 12px 10px 24px; display: flex; flex-direction: column; gap: 3px; flex: 1; }
        .sb-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--muted); padding: 10px 10px 4px;
        }
        .toc-link {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 8px 10px; border-radius: 9px; font-size: 0.84rem; font-weight: 500;
            color: var(--muted); text-decoration: none; border: 1px solid transparent;
        }
        .toc-link:hover { background: var(--surface-2); color: #fff; border-color: var(--border); }
        .level-tag {
            font-size: 0.65rem; font-weight: 700; padding: 1px 6px; border-radius: 999px;
            background: var(--surface-2); color: #93c5fd; border: 1px solid var(--border);
        }
        .level-tag.adv { color: #fcd34d; }

        /* Main Area */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            padding: 12px 24px; border-bottom: 1px solid var(--border);
            background: rgba(9, 14, 27, 0.94); position: sticky; top: 0; z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mobile-menu-btn {
            display: none; background: var(--surface-2); border: 1px solid var(--border);
            color: var(--text); border-radius: 9px; min-width: 40px; min-height: 40px; cursor: pointer;
        }
        .topbar-title { margin: 0; font-size: 1.08rem; font-weight: 800; }
        .sub { color: var(--muted); font-size: 0.85rem; }
        .nav-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 7px 13px; border-radius: 9px; font-size: 0.8rem; font-weight: 600;
            text-decoration: none; border: 1px solid var(--border); background: var(--surface-2);
            color: var(--text); cursor: pointer; min-height: 36px; line-height: 1.2;
        }
        .btn:hover { background: var(--surface-3); border-color: var(--border-strong); }
        .btn-primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); border-color: transparent; color: #fff; }
        .btn-ok { background: #059669; border-color: transparent; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 0.74rem; min-height: 30px; }

        .content { padding: 24px 26px 64px; max-width: 1120px; width: 100%; margin: 0 auto; }

        .hero-box {
            background: linear-gradient(155deg, #162241, #0e162b);
            border: 1px solid var(--border-strong);
            border-radius: 16px; padding: 22px 24px; margin-bottom: 22px;
        }
        .eyebrow {
            display: inline-block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.06em; color: #93c5fd; background: rgba(59, 130, 246, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.35); padding: 3px 10px; border-radius: 999px; margin-bottom: 10px;
        }
        h1 { margin: 0 0 8px; font-size: clamp(1.4rem, 3vw, 1.95rem); line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.18rem; }
        h3 { margin: 14px 0 6px; font-size: 0.96rem; color: #e2e8f0; }

        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 20px; margin-bottom: 18px; min-width: 0;
            scroll-margin-top: 76px;
        }
        .card-head {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            gap: 10px; margin-bottom: 10px;
        }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .tile {
            background: var(--surface-2); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px; min-width: 0;
        }
        .step-badge {
            display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center;
            border-radius: 7px; background: rgba(16, 185, 129, 0.16); color: #6ee7b7;
            font-weight: 800; font-size: 0.78rem; margin-bottom: 6px;
        }

        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .pill.get { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
        .pill.post { background: rgba(59, 130, 246, 0.18); color: #93c5fd; }
        .pill.warn { background: rgba(245, 158, 11, 0.16); color: #fcd34d; }
        .pill.err { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 0.84rem; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--muted); font-size: 0.73rem; text-transform: uppercase; letter-spacing: 0.04em; }

        code, pre {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: #080d1a; border: 1px solid var(--border); border-radius: 8px;
        }
        code { padding: 2px 6px; font-size: 0.8rem; color: #cbd5e1; }
        .code-wrap { position: relative; margin-top: 8px; }
        pre { padding: 13px 14px; overflow-x: auto; font-size: 0.78rem; color: #e2e8f0; margin: 0; line-height: 1.5; }
        .copy-btn {
            position: absolute; top: 8px; right: 8px;
            background: var(--surface-2); border: 1px solid var(--border); color: #cbd5e1;
            border-radius: 7px; padding: 4px 8px; font-size: 0.7rem; font-weight: 600; cursor: pointer;
        }
        .copy-btn:hover { background: var(--surface-3); color: #fff; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
        label { display: block; font-size: 0.76rem; color: var(--muted); margin-bottom: 4px; }
        input[type="text"], select {
            width: 100%; background: #080d1a; border: 1px solid var(--border); color: var(--text);
            border-radius: 9px; padding: 9px 12px; font-size: 0.88rem; outline: none;
        }
        input:focus, select:focus { border-color: var(--accent); }

        .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .tab-btn.active { background: var(--accent); border-color: transparent; color: #fff; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .sidebar-backdrop { display: none; }
        @media (max-width: 960px) {
            .sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); visibility: hidden; }
            .sidebar.open { transform: translateX(0); visibility: visible; }
            .sidebar-backdrop.open { display: block; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 35; }
            .mobile-menu-btn { display: inline-flex; align-items: center; justify-content: center; }
            .grid-3, .grid-4, .grid-2 { grid-template-columns: 1fr; }
            .content { padding: 16px 14px 48px; }
            .topbar { padding: 11px 14px; }
        }
        @media (max-width: 640px) {
            input[type="text"], select { font-size: 16px; min-height: 44px; }
        }
