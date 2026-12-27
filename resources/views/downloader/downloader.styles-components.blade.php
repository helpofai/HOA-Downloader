{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
        /* 3-Column List-Wise Download Section */
        .download-3col {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            align-items: start;
        }
        .dl-col {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .dl-col-head {
            display: flex; justify-content: space-between; align-items: center; gap: 8px;
            padding-bottom: 10px; border-bottom: 1px solid var(--border);
        }
        .dl-col-title { margin: 0; font-size: 0.98rem; font-weight: 700; }
        .dl-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .dl-list-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            transition: border-color .16s ease, background .16s ease;
        }
        .dl-list-row.unavailable { opacity: 0.52; }
        .dl-list-row.is-folder { cursor: pointer; }
        .dl-list-row.is-folder:hover,
        .dl-list-row.is-folder:focus-visible {
            border-color: rgba(96,165,250,.55);
            background: rgba(59,130,246,.08);
            outline: none;
        }
        .dl-list-row.is-selected {
            border-color: rgba(16,185,129,.55);
            background: rgba(16,185,129,.08);
        }
        .dl-row-info { min-width: 0; flex: 1; }
        .dl-row-title { font-weight: 600; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dl-row-sub { font-size: 0.74rem; color: var(--muted); }
        .dl-meta-chips {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
        }
        .dl-chip {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 600;
            line-height: 1.3;
            background: rgba(148,163,184,.12);
            color: #cbd5e1;
            border: 1px solid rgba(148,163,184,.18);
            white-space: nowrap;
        }
        .dl-chip.size { background: rgba(56,189,248,.12); color: #7dd3fc; border-color: rgba(56,189,248,.24); }
        .dl-chip.time { background: rgba(167,139,250,.12); color: #c4b5fd; border-color: rgba(167,139,250,.24); }
        .dl-chip.fmt { background: rgba(16,185,129,.12); color: #6ee7b7; border-color: rgba(16,185,129,.24); }
        .dl-chip.folder { background: rgba(251,191,36,.13); color: #fde68a; border-color: rgba(251,191,36,.26); }
        .dl-row-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; flex-wrap: wrap; justify-content: flex-end; }
        .dl-subhead { font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); margin-top: 6px; }
        .dl-hls-collapse {
            margin-top: 6px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: rgba(15,23,42,.52);
            padding: 8px 10px;
        }
        .dl-hls-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            list-style: none;
        }
        .dl-hls-summary::-webkit-details-marker { display: none; }
        .dl-hls-summary::after { content: '▸'; font-size: 0.8rem; opacity: 0.75; transition: transform .15s ease; }
        .dl-hls-collapse[open] .dl-hls-summary::after { transform: rotate(90deg); }
        .dl-col-meta { font-size: 0.72rem; color: var(--muted); margin-top: -6px; }
        .folder-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 9px;
            background: rgba(15,23,42,.55);
            border: 1px solid var(--border);
        }
        .folder-summary { font-size: 0.72rem; color: var(--muted); font-weight: 600; }
        .dl-inline-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 18px 14px;
            text-align: center;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px dashed var(--border);
            color: var(--muted);
            font-size: 0.8rem;
        }
        .dl-spinner {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid rgba(148,163,184,.25);
            border-top-color: #60a5fa;
            animation: dlSpin .75s linear infinite;
        }
        @keyframes dlSpin { to { transform: rotate(360deg); } }

        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; }
        .pill.ok { background: rgba(16,185,129,.16); color: #6ee7b7; }
        .pill.warn { background: rgba(245,158,11,.16); color: #fcd34d; }
        .pill.off { background: rgba(148,163,184,.16); color: #cbd5e1; }

        .breadcrumbs { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 0.82rem; color: var(--muted); }
        .crumb { color: #93c5fd; cursor: pointer; text-decoration: underline; }
        .thumb-sm {
            width: 44px; height: 32px; border-radius: 6px; object-fit: cover;
            background: #080e1c; border: 1px solid var(--border); flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem;
        }

        /* Recently Used Platforms Section */
        .platform-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
            gap: 10px;
        }
        .plat-stat-card {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 13px 14px;
            cursor: pointer;
            text-align: left;
            color: var(--text);
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color .15s, transform .1s;
        }
        .plat-stat-card:hover { border-color: var(--border-strong); transform: translateY(-1px); filter: none; }
        .plat-stat-card.active { border-color: var(--accent); background: rgba(59,130,246,.16); }
        .plat-stat-top { display: flex; justify-content: space-between; align-items: center; width: 100%; }
        .plat-stat-name { font-weight: 700; font-size: 0.94rem; }
        .plat-stat-count { font-size: 0.78rem; color: #93c5fd; font-weight: 600; }

        .plat-drawer {
            display: none;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
        }
        .plat-drawer.active { display: block; }
        .plat-video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        /* Recently Played & Recently Downloaded 2-Column Row */
        .activity-2col {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .activity-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 11px;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px solid var(--border);
        }
        .activity-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }

        /* Bottom 3-Column Row */
        .bottom-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .muted { color: var(--muted); font-size: 0.82rem; }
        .plat-support-list { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; }
        .plat-support-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 7px 10px; background: var(--surface-2); border: 1px solid var(--border);
            border-radius: 9px; font-size: 0.8rem;
        }
        code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; background: #080e1c; border: 1px solid var(--border); border-radius: 8px; }
        code { padding: 2px 6px; font-size: 0.78rem; }
        pre { padding: 11px; overflow-x: auto; font-size: 0.76rem; color: #cbd5e1; margin: 10px 0 0; }

        .sidebar-backdrop { display: none; }

        /* Upgraded Download Buttons & Moveable Download Manager Popup */
        .btn-dl { gap: 6px; position: relative; }
        .btn-dl svg { width: 14px; height: 14px; flex: 0 0 auto; }
        .btn-dl.is-downloading {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-color: rgba(96, 165, 250, 0.45);
            color: #eff6ff;
        }
        .btn-dl.is-done {
            background: rgba(16, 185, 129, 0.18);
            border-color: rgba(52, 211, 153, 0.55);
            color: #a7f3d0;
        }

        .dl-manager-modal {
            position: fixed;
            right: 22px;
            bottom: 22px;
            width: 430px;
            max-width: calc(100vw - 20px);
            background: rgba(17, 26, 46, 0.96);
            backdrop-filter: blur(14px);
            border: 1px solid var(--border-strong);
            border-radius: 16px;
            box-shadow: 0 22px 55px rgba(2, 6, 23, 0.65), 0 0 0 1px rgba(59, 130, 246, 0.18);
            z-index: 90;
            display: none;
            flex-direction: column;
            overflow: hidden;
        }
        .dl-manager-modal.active { display: flex; }
        .dl-manager-modal.minimized .dlm-body,
        .dl-manager-modal.minimized .dlm-footer { display: none; }
        .dlm-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 14px;
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.16), rgba(37, 99, 235, 0.06));
            border-bottom: 1px solid var(--border);
            cursor: grab;
            user-select: none;
            touch-action: none;
        }
        .dlm-header.dragging { cursor: grabbing; }
        .dlm-title-wrap { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .dlm-grip {
            display: inline-flex; align-items: center; justify-content: center;
            width: 24px; height: 24px; border-radius: 7px;
            background: rgba(148, 163, 184, 0.12); color: #93c5fd; flex: 0 0 auto;
        }
        .dlm-title { font-size: 0.9rem; font-weight: 700; white-space: nowrap; }
        .dlm-count-pill {
            font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px;
            background: rgba(59, 130, 246, 0.18); color: #bfdbfe; border: 1px solid rgba(96, 165, 250, 0.35);
            white-space: nowrap;
        }
        .dlm-head-actions { display: flex; align-items: center; gap: 6px; flex: 0 0 auto; }
        .dlm-icon-btn {
            border: 1px solid var(--border-strong); background: var(--surface-2); color: var(--text);
            border-radius: 8px; padding: 4px 8px; font-size: 0.75rem; font-weight: 600;
            cursor: pointer; line-height: 1.2; transition: background 0.15s, border-color 0.15s;
        }
        .dlm-icon-btn:hover { background: #1e2d4a; border-color: rgba(96, 165, 250, 0.5); }
        .dlm-body {
            display: flex; flex-direction: column; gap: 10px;
            padding: 12px 14px;
            max-height: 360px; overflow-y: auto;
        }
        .dlm-item {
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 11px 12px;
            display: flex; flex-direction: column; gap: 8px;
        }
        .dlm-item.is-done { border-color: rgba(52, 211, 153, 0.38); }
        .dlm-item.is-error { border-color: rgba(248, 113, 113, 0.45); }
        .dlm-item-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .dlm-file-meta { min-width: 0; flex: 1; }
        .dlm-file-name {
            font-size: 0.84rem; font-weight: 700; color: var(--text);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .dlm-file-tags { display: flex; align-items: center; gap: 6px; margin-top: 3px; flex-wrap: wrap; }
        .dlm-tag {
            font-size: 0.7rem; font-weight: 600; padding: 1px 7px; border-radius: 999px;
            background: rgba(148, 163, 184, 0.12); color: #cbd5e1; border: 1px solid var(--border);
        }
        .dlm-status-pill {
            font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap;
        }
        .dlm-status-pill.downloading { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.35); }
        .dlm-status-pill.done { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.35); }
        .dlm-status-pill.paused { background: rgba(245, 158, 11, 0.18); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.4); }
        .dlm-status-pill.error { background: rgba(239, 68, 68, 0.16); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.35); }
        .dlm-status-pill.cancelled { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.35); }
        .dlm-progress-track {
            width: 100%; height: 9px; border-radius: 999px;
            background: rgba(15, 23, 42, 0.9); border: 1px solid rgba(148, 163, 184, 0.22);
            overflow: hidden; position: relative;
        }
        .dlm-progress-fill {
            height: 100%; width: 0%; border-radius: 999px;
            background: linear-gradient(90deg, #3b82f6, #22d3ee, #34d399);
            transition: width 0.16s ease-out;
        }
        .dlm-progress-fill.indeterminate {
            width: 38%;
            animation: dlmIndet 1.25s ease-in-out infinite;
        }
        .dlm-item.is-done .dlm-progress-fill { background: linear-gradient(90deg, #10b981, #34d399); }
        .dlm-item.is-error .dlm-progress-fill { background: linear-gradient(90deg, #ef4444, #f87171); }
        .dlm-ffmpeg-wrap {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 6px 8px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(168, 85, 247, 0.28);
        }
        .dlm-ffmpeg-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.72rem;
            color: #d8b4fe;
        }
        .dlm-ffmpeg-track {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(168, 85, 247, 0.28);
            overflow: hidden;
        }
        .dlm-ffmpeg-fill {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, #f59e0b, #a855f7, #ec4899);
            transition: width 0.16s ease-out;
        }
        .dlm-ffmpeg-fill.indeterminate {
            width: 38%;
            animation: dlmIndet 1.25s ease-in-out infinite;
        }
        .dlm-item.is-done .dlm-ffmpeg-fill {
            background: linear-gradient(90deg, #10b981, #34d399);
        }
        .dlm-item.is-error .dlm-ffmpeg-fill {
            background: linear-gradient(90deg, #ef4444, #f87171);
        }
        @keyframes dlmIndet {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(300%); }
        }
        .dlm-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
            font-size: 0.74rem;
            color: var(--muted);
        }
        .dlm-stat-box {
            background: rgba(9, 14, 28, 0.7);
            border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 8px;
            padding: 5px 7px;
            min-width: 0;
        }
        .dlm-stat-label { display: block; font-size: 0.66rem; text-transform: uppercase; letter-spacing: 0.04em; color: #7f91ad; }
        .dlm-stat-val { display: block; font-weight: 700; color: #e2e8f0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px; }
        .dlm-stat-val.speed { color: #67e8f9; }
        .dlm-item-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .dlm-eta { font-size: 0.74rem; color: var(--muted); }
        .dlm-item-actions { display: flex; align-items: center; gap: 6px; }
        .dlm-ffmpeg-box {
            margin-top: 2px;
            padding: 7px 9px;
            border-radius: 9px;
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(167, 139, 250, 0.28);
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .dlm-ffmpeg-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.71rem;
            font-weight: 600;
            color: #c4b5fd;
        }
        .dlm-ffmpeg-track {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(167, 139, 250, 0.25);
            overflow: hidden;
        }
        .dlm-ffmpeg-fill {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, #8b5cf6, #ec4899, #22d3ee);
            transition: width 0.16s ease-out;
        }
        .dlm-ffmpeg-fill.indeterminate {
            width: 36%;
            animation: dlmIndet 1.25s ease-in-out infinite;
        }
        .dlm-item.is-done .dlm-ffmpeg-fill { background: linear-gradient(90deg, #10b981, #34d399); }
        .dlm-item.is-error .dlm-ffmpeg-fill { background: linear-gradient(90deg, #ef4444, #f87171); }
        .dl-bg-pill {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 89;
            display: none;
            align-items: center;
            gap: 10px;
            padding: 9px 14px;
            border-radius: 999px;
            background: rgba(17, 26, 46, 0.96);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(96, 165, 250, 0.45);
            box-shadow: 0 14px 36px rgba(2, 6, 23, 0.65);
            color: var(--text);
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .dl-bg-pill:hover { transform: translateY(-2px); border-color: rgba(125, 211, 252, 0.8); }
        .dl-bg-pill.active { display: inline-flex; }
        .dl-bg-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #22d3ee;
            box-shadow: 0 0 0 4px rgba(34, 211, 238, 0.22);
            flex: 0 0 auto;
        }
        .dl-bg-dot.working { animation: dlmPulse 1.3s ease-in-out infinite; }
        .dl-bg-dot.done { background: #34d399; box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.2); }
        .dl-bg-dot.error { background: #f87171; box-shadow: 0 0 0 4px rgba(248, 113, 113, 0.2); }
        @keyframes dlmPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.25); opacity: 0.65; }
        }
        .dl-bg-bar {
            width: 58px;
            height: 6px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.9);
            overflow: hidden;
            flex: 0 0 auto;
        }
        .dl-bg-bar > span {
            display: block;
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #3b82f6, #22d3ee, #34d399);
            transition: width 0.18s ease-out;
        }
        .dlm-bg-note {
            font-size: 0.69rem;
            color: #93c5fd;
            background: rgba(59, 130, 246, 0.1);
            border-bottom: 1px solid rgba(59, 130, 246, 0.2);
            padding: 5px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .dl-manager-modal.minimized .dlm-bg-note { display: none; }
        .dlm-footer {
            padding: 9px 14px;
            border-top: 1px solid var(--border);
            background: rgba(9, 14, 28, 0.55);
            display: flex; align-items: center; justify-content: space-between;
            font-size: 0.75rem; color: var(--muted);
        }

        @media (max-width: 1180px) {
            .hero-row, .player-meta-grid, .download-3col, .activity-2col, .bottom-row {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 900px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100vh;
                height: 100dvh;
                visibility: hidden;
                transform: translateX(-100%);
                padding-bottom: env(safe-area-inset-bottom);
            }
            .sidebar.mobile-open { visibility: visible; transform: translateX(0); }
            .sidebar-backdrop.open { display: block; position: fixed; inset: 0; background: rgba(0, 0, 0, .6); z-index: 35; }
            .mobile-menu-btn { display: inline-flex; min-width: 40px; min-height: 40px; align-items: center; justify-content: center; }
            .sb-toggle { display: none; }
            .topbar { padding: 12px 16px; gap: 8px; backdrop-filter: none; background: rgba(9, 14, 27, 0.96); }
            .card { backdrop-filter: none; background: var(--surface-solid); }
            .content { padding: 14px 14px calc(28px + env(safe-area-inset-bottom)); gap: 14px; }
            .input-row, .options-grid { grid-template-columns: 1fr; }
            .meta-kv { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            body { background: var(--bg); }
            .topbar { padding: 10px 12px; }
            .brand-title { font-size: 0.98rem; line-height: 1.25; }
            .brand-sub { display: none; }
            .topbar-right {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .topbar-status-group {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                scrollbar-width: none;
                gap: 6px;
                padding-bottom: 2px;
            }
            .topbar-status-group::-webkit-scrollbar { display: none; }
            .status-chip { flex: 0 0 auto; font-size: 0.72rem; padding: 4px 9px; }
            .header-auth-bar {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
                gap: 6px;
            }
            .header-btn { min-height: 36px; padding: 6px 11px; font-size: 0.78rem; }
            .card, .dl-col { padding: 14px; border-radius: 13px; }
            .hero-heading { font-size: 1.24rem; }
            .hero-desc { font-size: 0.84rem; margin-bottom: 10px; }
            .quick-chips {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                margin-bottom: 12px;
                padding-bottom: 4px;
            }
            .quick-chips::-webkit-scrollbar { display: none; }
            .q-chip { flex: 0 0 auto; padding: 7px 12px; font-size: 0.78rem; }
            input[type="text"] { font-size: 16px; min-height: 44px; }
            button, .btn { min-height: 42px; }
            .btn-sm, .paste-btn { min-height: 34px; }
            .bento-2x2 { gap: 10px; }
            .bento-tile { padding: 12px; }
            .meta-head { flex-direction: column; gap: 10px; }
            .meta-thumb { width: 100%; max-width: 280px; }
            .dl-list-row, .activity-row { flex-wrap: wrap; align-items: flex-start; gap: 8px; }
            .dl-row-actions { width: 100%; justify-content: flex-end; flex-wrap: wrap; }
            .plat-video-grid, .platform-cards-grid { grid-template-columns: 1fr; }
            .dl-manager-modal {
                right: 10px;
                left: 10px;
                bottom: calc(10px + env(safe-area-inset-bottom));
                width: auto;
                max-height: 62dvh;
                backdrop-filter: none;
                background: #10192e;
            }
            .dlm-body { max-height: 40dvh; }
            .dlm-stats { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 420px) {
            .bento-2x2, .meta-kv { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
