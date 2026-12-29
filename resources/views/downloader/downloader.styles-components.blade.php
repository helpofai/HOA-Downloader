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
            min-width: 240px;
            max-width: calc(100vw - 16px);
            max-height: calc(100dvh - 16px);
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
        .dl-manager-modal.is-resizing { user-select: none; border-color: rgba(103, 232, 249, 0.65); }
        .dl-manager-modal.is-resized .dlm-body { flex: 1 1 auto; min-height: 0; max-height: none; }
        .dl-manager-modal.is-resized .dlm-header,
        .dl-manager-modal.is-resized .dlm-bg-note,
        .dl-manager-modal.is-resized .dlm-footer { flex-shrink: 0; }

        /* Corner resize handle */
        .dlm-resize {
            position: absolute;
            right: 3px;
            bottom: 3px;
            width: 18px;
            height: 18px;
            cursor: nwse-resize;
            touch-action: none;
            border-radius: 0 0 12px 0;
            z-index: 4;
            background: linear-gradient(
                135deg,
                transparent 0 42%,
                rgba(148, 163, 184, 0.55) 42% 49%,
                transparent 49% 61%,
                rgba(148, 163, 184, 0.55) 61% 68%,
                transparent 68% 80%,
                rgba(56, 189, 248, 0.78) 80% 87%,
                transparent 87%
            );
        }
        .dlm-resize:hover { filter: brightness(1.3); }

        /* Upgraded sleek minimized floating pill */
        .dl-manager-modal.minimized {
            width: auto !important;
            height: auto !important;
            min-width: 240px;
            max-width: min(340px, calc(100vw - 20px));
            border-radius: 14px;
            box-shadow: 0 16px 38px rgba(2, 6, 23, 0.65), 0 0 0 1px rgba(56, 189, 248, 0.3);
        }
        .dl-manager-modal.minimized .dlm-header {
            padding: 8px 11px;
            border-bottom: none;
            gap: 8px;
        }
        .dl-manager-modal.minimized .dlm-grip { width: 18px; height: 20px; font-size: 0.72rem; }
        .dl-manager-modal.minimized .dlm-title { font-size: 0.82rem; }
        .dl-manager-modal.minimized .dlm-count-pill { font-size: 0.68rem; padding: 2px 7px; }
        .dl-manager-modal.minimized #dlmNotifyBtn,
        .dl-manager-modal.minimized #dlmClearBtn,
        .dl-manager-modal.minimized .dlm-body,
        .dl-manager-modal.minimized .dlm-footer,
        .dl-manager-modal.minimized .dlm-resize { display: none; }

        /* Compact tier (< 365px wide or < 245px tall) */
        .dl-manager-modal.is-compact .dlm-header { padding: 9px 10px; gap: 6px; }
        .dl-manager-modal.is-compact .dlm-grip { width: 20px; height: 20px; font-size: 0.76rem; }
        .dl-manager-modal.is-compact .dlm-title { font-size: 0.82rem; }
        .dl-manager-modal.is-compact .dlm-count-pill { font-size: 0.66rem; padding: 2px 6px; }
        .dl-manager-modal.is-compact .dlm-icon-btn { padding: 3px 6px; font-size: 0.68rem; }
        .dl-manager-modal.is-compact .dlm-bg-note { display: none; }
        .dl-manager-modal.is-compact .dlm-body { padding: 9px 10px; gap: 7px; }
        .dl-manager-modal.is-compact .dlm-item { padding: 8px 9px; gap: 6px; border-radius: 10px; }
        .dl-manager-modal.is-compact .dlm-footer { padding: 6px 10px; font-size: 0.68rem; }

        /* Mini tier (< 295px wide or < 185px tall) */
        .dl-manager-modal.is-mini .dlm-header { padding: 7px 9px; gap: 5px; }
        .dl-manager-modal.is-mini .dlm-grip,
        .dl-manager-modal.is-mini #dlmNotifyBtn,
        .dl-manager-modal.is-mini #dlmClearBtn,
        .dl-manager-modal.is-mini .dlm-bg-note,
        .dl-manager-modal.is-mini .dlm-footer { display: none; }
        .dl-manager-modal.is-mini .dlm-title { font-size: 0.76rem; }
        .dl-manager-modal.is-mini .dlm-count-pill { font-size: 0.62rem; padding: 1px 6px; }
        .dl-manager-modal.is-mini .dlm-icon-btn { padding: 2px 6px; font-size: 0.66rem; border-radius: 6px; }
        .dl-manager-modal.is-mini .dlm-body { padding: 7px 8px 14px; gap: 6px; }
        .dl-manager-modal.is-mini .dlm-item { padding: 6px 8px; gap: 4px; border-radius: 8px; }
        .dl-manager-modal.is-mini .dlm-file-name { font-size: 0.72rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dl-manager-modal.is-mini .dlm-stats,
        .dl-manager-modal.is-mini .dlm-item-sub { font-size: 0.64rem; }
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

        /* Mobile Header Pages Dropdown (About, Contact, Privacy, Terms, Report) */
        .hoa-pages-links { display: contents; }
        .hoa-pages-menu { position: relative; display: none; }
        .hoa-pages-caret { font-size: 0.7rem; color: var(--muted); transition: transform .16s ease; }
        .hoa-pages-menu.open .hoa-pages-caret { transform: rotate(180deg); }
        .hoa-pages-dropdown {
            position: absolute; top: calc(100% + 8px); left: 0; min-width: 190px;
            max-width: calc(100vw - 24px);
            background: linear-gradient(170deg, rgba(16, 26, 48, 0.98), rgba(8, 14, 28, 0.98));
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 13px;
            padding: 7px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            display: none; flex-direction: column; gap: 2px; z-index: 790;
        }
        .hoa-pages-menu.open .hoa-pages-dropdown { display: flex; }

        /* Collapsible API Key & Custom Cookie Options Card */
        .api-options-card {
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .api-options-toggle {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 2px 0;
            margin: 0;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: var(--text);
            text-align: left;
            cursor: pointer;
            transition: opacity .15s ease;
        }
        .api-options-toggle:hover { filter: none; opacity: 0.92; }
        .api-options-toggle:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
        .api-options-toggle-left {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
            flex: 1;
        }
        .api-options-ico {
            width: 30px; height: 30px; border-radius: 9px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(59, 130, 246, 0.14); border: 1px solid rgba(96, 165, 250, 0.28);
            font-size: 0.95rem;
        }
        .api-options-heading { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
        .api-options-sub { font-weight: 400; }
        .api-options-badge {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            padding: 2px 7px; border-radius: 999px;
            background: rgba(148, 163, 184, 0.14); border: 1px solid rgba(148, 163, 184, 0.25); color: #cbd5e1;
        }
        .api-options-badge.req {
            background: rgba(245, 158, 11, 0.16); border-color: rgba(245, 158, 11, 0.4); color: #fcd34d;
        }
        .api-options-chevron {
            flex-shrink: 0;
            color: var(--muted);
            transition: transform .22s ease, color .15s ease;
        }
        .api-options-card.is-collapsed .api-options-chevron { transform: rotate(-90deg); }
        .api-options-card.is-collapsed .api-options-sub { display: none; }
        .api-options-body {
            display: grid;
            grid-template-rows: 1fr;
            opacity: 1;
            transition: grid-template-rows .24s ease, opacity .2s ease;
        }
        .api-options-body-inner {
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding-top: 14px;
        }
        .api-options-card.is-collapsed .api-options-body {
            grid-template-rows: 0fr;
            opacity: 0;
            pointer-events: none;
        }
        .api-options-card.is-collapsed .api-options-body-inner {
            padding-top: 0;
        }

        /* Modern Numbered Home FAQ Cards */
        .home-faq-list { display: grid; gap: 9px; }
        .home-faq-item {
            background: rgba(15, 24, 44, 0.88);
            border: 1px solid var(--border);
            border-left: 3px solid transparent;
            border-radius: 12px;
            overflow: hidden;
            transition: border-color .16s ease, background .16s ease, box-shadow .16s ease;
        }
        .home-faq-item:hover { border-color: rgba(56, 189, 248, 0.3); }
        .home-faq-item[open] {
            border-color: rgba(56, 189, 248, 0.36);
            border-left-color: #38bdf8;
            background: rgba(18, 30, 56, 0.94);
            box-shadow: 0 8px 22px rgba(2, 6, 23, 0.28);
        }
        .home-faq-item summary {
            list-style: none;
            cursor: pointer;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: #f8fafc;
            font-size: 0.86rem;
            font-weight: 700;
        }
        .home-faq-item summary::-webkit-details-marker { display: none; }
        .home-faq-left { display: flex; align-items: center; gap: 9px; min-width: 0; flex: 1; }
        .home-faq-num {
            font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 0.68rem; font-weight: 800; padding: 2px 6px; border-radius: 6px;
            background: rgba(56, 189, 248, 0.14); color: #7dd3fc;
            border: 1px solid rgba(56, 189, 248, 0.24); flex-shrink: 0;
        }
        .home-faq-chev {
            width: 24px; height: 24px; border-radius: 7px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(30, 41, 59, 0.8); color: #38bdf8;
            transition: transform .2s ease, background .16s ease;
        }
        .home-faq-item[open] .home-faq-chev { transform: rotate(180deg); background: rgba(14, 165, 233, 0.18); }
        .home-faq-ans {
            margin: 0; padding: 10px 14px 13px 44px;
            border-top: 1px solid rgba(148, 163, 184, 0.08);
            font-size: 0.82rem; color: #cbd5e1; line-height: 1.58;
        }
        @media (max-width: 640px) {
            .home-faq-ans { padding: 10px 12px 12px 12px; }
        }

        @media (max-width: 1180px) {
            .hero-row, .player-meta-grid, .download-3col, .activity-2col, .bottom-row {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .hoa-pages-links { display: none; }
            .hoa-pages-menu { display: inline-flex; }
            .hoa-pages-dropdown { left: auto; right: 0; }
            .user-chip {
                padding: 3px;
                gap: 0;
                width: 34px;
                height: 34px;
                min-width: 34px;
                min-height: 34px;
                border-radius: 50%;
                justify-content: center;
            }
            .user-chip-name,
            .user-chip-caret { display: none; }
            .user-avatar { width: 26px; height: 26px; }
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
            .topbar {
                padding: 8px 10px;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: space-between;
                gap: 6px;
            }
            .topbar-left {
                flex: 1 1 auto;
                min-width: 0;
                flex-wrap: nowrap;
                gap: 6px;
                overflow: visible;
            }
            .mobile-menu-btn {
                width: 34px;
                height: 34px;
                min-width: 34px;
                min-height: 34px;
                padding: 0;
                flex-shrink: 0;
            }
            .brand-title { font-size: 0.98rem; line-height: 1.25; }
            .brand-sub { display: none; }
            .topbar-right {
                width: auto;
                flex-direction: row;
                align-items: center;
                justify-content: flex-end;
                flex-shrink: 0;
                gap: 5px;
            }
            .topbar-status-group {
                display: flex;
                flex-wrap: nowrap;
                overflow: visible;
                gap: 5px;
                padding-bottom: 0;
                min-width: 0;
            }
            .status-chip {
                flex: 0 0 auto;
                font-size: 0.63rem;
                padding: 0 7px;
                gap: 4px;
                min-height: 26px;
                height: 26px;
            }
            .status-chip .dot { width: 5.5px; height: 5.5px; }
            .header-auth-bar {
                width: auto;
                justify-content: flex-end;
                flex-wrap: nowrap;
                gap: 5px;
            }
            .header-btn { min-height: 32px; height: 32px; padding: 0 9px; font-size: 0.72rem; white-space: nowrap; }
            .hoa-pages-btn { min-height: 32px; height: 32px; padding: 0 9px; font-size: 0.72rem; }
            .hoa-nm-pop { left: 0; right: auto; }
            .card, .dl-col { padding: 14px; border-radius: 13px; }
            .hero-heading { font-size: 1.24rem; }
            .hero-desc { font-size: 0.84rem; margin-bottom: 10px; }
            .quick-chips {
                flex-wrap: nowrap;
                overflow-x: auto;
                scroll-snap-type: x proximity;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                margin-bottom: 12px;
                padding: 4px 16px 4px 4px;
                gap: 4px;
                border-radius: 11px;
                -webkit-mask-image: linear-gradient(to right, #000 0%, #000 90%, transparent 100%);
                mask-image: linear-gradient(to right, #000 0%, #000 90%, transparent 100%);
            }
            .quick-chips::-webkit-scrollbar { display: none; }
            .q-chip {
                flex: 0 0 auto;
                scroll-snap-align: start;
                padding: 6px 10px;
                min-height: 32px;
                height: 32px;
                font-size: 0.73rem;
                gap: 5px;
                border-radius: 8px;
            }
            .q-chip-dot { width: 6px; height: 6px; }
            input[type="text"] { font-size: 16px; min-height: 44px; }
            button, .btn { min-height: 42px; }
            .btn-sm, .paste-btn { min-height: 34px; }
            .hoa-nm-pill { height: 28px; min-height: 28px; padding: 0 7px; font-size: 0.65rem; }
            .user-chip { width: 32px; height: 32px; min-width: 32px; min-height: 32px; padding: 3px; }
            .user-avatar { width: 24px; height: 24px; font-size: 0.68rem; }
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
            .status-chip-label { display: none; }
            .bento-2x2, .meta-kv { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
