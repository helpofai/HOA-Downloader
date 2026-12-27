/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader Extension — Shadow DOM Styles (drawer-styles.js)
 * ============================================================================
 * Split out of content.js to keep every source file cleanly under 1,000 lines.
 * Exposes `globalThis.__HOA_DRAWER_CSS__` for the isolated Shadow DOM drawer.
 * ============================================================================
 */
(() => {
    globalThis.__HOA_DRAWER_CSS__ = `
        * { box-sizing: border-box; font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif; scrollbar-width: thin; scrollbar-color: rgba(148,163,184,0.32) transparent; }
        *::-webkit-scrollbar { width: 6px; height: 6px; }
        *::-webkit-scrollbar-track { background: transparent; }
        *::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.28); border-radius: 999px; }
        *::-webkit-scrollbar-thumb:hover { background: rgba(96,165,250,0.62); }

        .fab {
            display: inline-flex; align-items: center; gap: 8px; cursor: grab;
            padding: 10px 15px; border-radius: 999px;
            border: 1px solid rgba(96,165,250,0.48);
            background: linear-gradient(135deg, rgba(10,16,32,0.96), rgba(20,30,52,0.96));
            color: #f8fafc; font-size: 13px; font-weight: 700;
            box-shadow: 0 14px 34px rgba(0,0,0,0.52), 0 0 0 1px rgba(16,185,129,0.2);
            backdrop-filter: blur(14px); user-select: none; touch-action: none;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .fab:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(0,0,0,0.6), 0 0 0 2px rgba(56,189,248,0.45); }
        .fab:active { cursor: grabbing; }
        .fab-ico {
            width: 24px; height: 24px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 52%, #10b981); color: #fff; font-size: 13px; font-weight: 900;
            box-shadow: 0 4px 12px rgba(37,99,235,0.4);
        }
        .fab-count {
            min-width: 22px; height: 20px; padding: 0 6px; border-radius: 999px;
            background: #10b981; color: #022c22; font-size: 11px; font-weight: 800;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .fab-count.zero { background: rgba(148,163,184,0.28); color: #cbd5e1; }

        .drawer {
            position: fixed; right: 18px; bottom: 78px;
            width: min(470px, calc(100vw - 24px));
            max-height: min(685px, calc(100vh - 96px));
            display: none; flex-direction: column; overflow: hidden;
            border-radius: 18px;
            border: 1px solid rgba(148,163,184,0.26);
            background: linear-gradient(180deg, rgba(11,18,34,0.98), rgba(7,12,24,0.98));
            color: #e2e8f0;
            box-shadow: 0 28px 72px rgba(0,0,0,0.72), 0 0 0 1px rgba(59,130,246,0.16), inset 0 1px 0 rgba(255,255,255,0.08);
            backdrop-filter: blur(18px);
        }
        .drawer.open { display: flex; }

        .head {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 11px 14px; cursor: grab; user-select: none; touch-action: none;
            background: linear-gradient(90deg, rgba(15,23,42,0.96), rgba(14,28,48,0.96));
            border-bottom: 1px solid rgba(148,163,184,0.18);
        }
        .head.dragging { cursor: grabbing; }
        .head-left { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .grip { color: #64748b; font-size: 13px; letter-spacing: -1px; font-weight: 800; }
        .brand-txt { font-size: 13.5px; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
        .plat-pill {
            font-size: 9.5px; font-weight: 800; padding: 2px 7px; border-radius: 999px;
            background: rgba(56,189,248,0.16); color: #7dd3fc; border: 1px solid rgba(56,189,248,0.38);
            text-transform: uppercase; letter-spacing: 0.05em;
        }
        .icon-btn {
            border: 1px solid rgba(148,163,184,0.22); background: rgba(30,41,59,0.72);
            color: #cbd5e1; border-radius: 8px; padding: 4px 8px; font-size: 11.5px; font-weight: 600;
            cursor: pointer; transition: background .12s, color .12s, border-color .12s;
        }
        .icon-btn:hover { background: rgba(51,65,85,0.92); color: #fff; border-color: rgba(96,165,250,0.45); }

        .meta {
            display: flex; gap: 11px; padding: 10px 14px; align-items: center;
            border-bottom: 1px solid rgba(148,163,184,0.13);
            background: rgba(15,23,42,0.45);
        }
        .thumb-wrap { position: relative; width: 82px; height: 48px; flex-shrink: 0; border-radius: 9px; overflow: hidden; background: #1e293b; border: 1px solid rgba(148,163,184,0.2); }
        .thumb { width: 100%; height: 100%; object-fit: cover; display: block; }
        .dur-badge { position: absolute; right: 4px; bottom: 3px; font-size: 9.5px; font-weight: 700; padding: 1px 4px; border-radius: 4px; background: rgba(0,0,0,0.82); color: #fff; }
        .meta-info { min-width: 0; flex: 1; }
        .vid-title { font-size: 12.5px; font-weight: 700; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vid-sub { font-size: 10.8px; color: #94a3b8; margin-top: 2px; }

        .tabs {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px;
            padding: 8px 12px; border-bottom: 1px solid rgba(148,163,184,0.13);
            background: rgba(10,15,28,0.65);
        }
        .tab {
            border: 1px solid rgba(148,163,184,0.18); background: rgba(30,41,59,0.4); color: #94a3b8;
            border-radius: 9px; padding: 6px 4px; font-size: 10.8px; font-weight: 700; cursor: pointer;
            text-align: center; white-space: nowrap; transition: all .14s;
        }
        .tab:hover { color: #e2e8f0; border-color: rgba(148,163,184,0.35); }
        .tab.active {
            background: linear-gradient(135deg, rgba(37,99,235,0.32), rgba(16,185,129,0.22));
            color: #fff; border-color: rgba(96,165,250,0.6);
        }

        .qbar { display: flex; gap: 5px; padding: 7px 12px 2px; overflow-x: auto; flex-shrink: 0; }
        .fbar { display: flex; gap: 5px; padding: 4px 12px 6px; overflow-x: auto; flex-shrink: 0; border-bottom: 1px solid rgba(148,163,184,0.1); }
        .qchip, .fchip {
            border: 1px solid rgba(148,163,184,0.2); background: rgba(15,23,42,0.85); color: #94a3b8;
            border-radius: 999px; padding: 3px 9px; font-size: 10.2px; font-weight: 700; cursor: pointer; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .qchip i { width: 5px; height: 5px; border-radius: 50%; background: #334155; display: block; }
        .qchip.has i { background: #10b981; box-shadow: 0 0 6px rgba(16,185,129,0.8); }
        .qchip.active { background: rgba(59,130,246,0.26); border-color: rgba(96,165,250,0.65); color: #fff; }
        .fchip.active { background: rgba(16,185,129,0.22); border-color: rgba(16,185,129,0.65); color: #6ee7b7; }
        .fchip .cnt { font-size: 9.2px; opacity: 0.78; }

        .notice { margin: 8px 12px 0; padding: 7px 10px; border-radius: 9px; font-size: 11.2px; line-height: 1.4; flex-shrink: 0; }
        .notice.ok { background: rgba(16,185,129,0.14); border: 1px solid rgba(16,185,129,0.42); color: #6ee7b7; }
        .notice.err { background: rgba(239,68,68,0.14); border: 1px solid rgba(239,68,68,0.42); color: #fca5a5; }
        .upd-bar { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 12px; font-size: 11px; color: #dbeafe; background: linear-gradient(90deg, rgba(37,99,235,0.28), rgba(16,185,129,0.22)); border-bottom: 1px solid rgba(96,165,250,0.42); }
        .upd-msg { min-width: 0; flex: 1; }
        .upd-sub { font-size: 9.8px; color: #bfdbfe; opacity: 0.9; margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .upd-bar-actions { display: flex; gap: 5px; flex-shrink: 0; align-items: center; }
        .upd-btn { border: none; border-radius: 7px; padding: 4px 9px; font-size: 10.5px; font-weight: 800; background: #10b981; color: #022c22; cursor: pointer; }
        .upd-btn.sec { background: rgba(15,23,42,0.72); color: #bae6fd; border: 1px solid rgba(125,211,252,0.45); }
        .upd-btn:hover { filter: brightness(1.08); }

        .list { flex: 1; min-height: 0; overflow-y: auto; padding: 9px 12px; display: flex; flex-direction: column; gap: 7px; }
        .sec-lbl {
            flex-shrink: 0; font-size: 10px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
            color: #7dd3fc; padding: 7px 2px 2px; display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid rgba(148,163,184,0.12);
        }
        .sec-lbl.cat { color: #94a3b8; font-size: 9.8px; border-bottom: none; padding-top: 5px; }

        .item {
            flex-shrink: 0; display: flex; flex-direction: column; gap: 6px;
            padding: 9px 10px; border-radius: 11px;
            background: rgba(22,32,54,0.72); border: 1px solid rgba(148,163,184,0.16);
            transition: border-color .12s, background .12s;
        }
        .item:hover { border-color: rgba(96,165,250,0.45); background: rgba(30,41,69,0.8); }
        .item-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .item-left { min-width: 0; flex: 1; }
        .item-label { font-size: 12.2px; font-weight: 700; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .item-sub { font-size: 10.2px; color: #94a3b8; margin-top: 3px; display: flex; gap: 5px; flex-wrap: wrap; align-items: center; }
        .tag { padding: 1px 6px; border-radius: 5px; font-weight: 700; font-size: 9.6px; background: rgba(10,15,28,0.82); color: #cbd5e1; border: 1px solid rgba(148,163,184,0.18); }
        .tag.ok { color: #6ee7b7; border-color: rgba(16,185,129,0.38); }
        .tag.hls { color: #fde68a; border-color: rgba(245,158,11,0.4); }
        .tag.srv { color: #93c5fd; border-color: rgba(59,130,246,0.4); }
        .tag.hd { color: #f0abfc; border-color: rgba(217,70,239,0.35); }
        .tag.webm { color: #67e8f9; border-color: rgba(6,182,212,0.38); }
        .item-actions { display: flex; gap: 5px; flex-shrink: 0; }

        /* Inline per-button download / merge progress bar */
        .row-prog { display: none; flex-direction: column; gap: 4px; padding-top: 4px; border-top: 1px solid rgba(148,163,184,0.1); }
        .row-prog.active { display: flex; }
        .row-prog-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 10.2px; color: #cbd5e1; }
        .row-prog-meta.err { color: #fca5a5; }
        .row-prog-meta.done { color: #6ee7b7; }
        .row-prog-track { height: 6px; width: 100%; border-radius: 999px; background: rgba(15,23,42,0.95); overflow: hidden; border: 1px solid rgba(148,163,184,0.16); }
        .row-prog-fill { height: 100%; width: 0%; border-radius: 999px; background: linear-gradient(90deg, #2563eb, #0ea5e9, #10b981); transition: width .22s ease; }
        .row-prog-fill.indeterminate { width: 42% !important; animation: hoa-slide 1.1s ease-in-out infinite; }
        .row-prog-fill.done { background: linear-gradient(90deg, #059669, #10b981); }
        .row-prog-fill.err { background: linear-gradient(90deg, #dc2626, #ef4444); }
        @keyframes hoa-slide { 0% { transform: translateX(-110%); } 100% { transform: translateX(260%); } }

        .dl-btn {
            position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 5px;
            border: none; border-radius: 9px; padding: 7px 12px; font-size: 11px; font-weight: 800;
            background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 52%, #10b981 100%);
            color: #fff; cursor: pointer; white-space: nowrap;
            box-shadow: 0 6px 16px rgba(37,99,235,0.34), inset 0 1px 0 rgba(255,255,255,0.26);
            transition: transform .14s ease, box-shadow .18s ease, filter .14s ease;
        }
        .dl-btn::after { content: ""; position: absolute; top: 0; left: -120%; width: 65%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.28), transparent); transform: skewX(-22deg); transition: left .45s ease; pointer-events: none; }
        .dl-btn:hover::after { left: 145%; }
        .dl-btn:hover { transform: translateY(-1px); box-shadow: 0 10px 22px rgba(16,185,129,0.32); filter: brightness(1.06); }
        .dl-btn:active { transform: translateY(0) scale(0.97); }
        .dl-btn.alt { background: rgba(59,130,246,0.2); color: #93c5fd; border: 1px solid rgba(96,165,250,0.45); box-shadow: none; }
        .dl-btn.is-busy { opacity: 0.92; pointer-events: none; }
        .dl-btn.is-done { background: linear-gradient(135deg, #059669, #10b981); box-shadow: 0 6px 16px rgba(16,185,129,0.35); }
        .dl-spin { width: 11px; height: 11px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.35); border-top-color: #fff; animation: hoa-spin .65s linear infinite; display: inline-block; }
        @keyframes hoa-spin { to { transform: rotate(360deg); } }
        .dl-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .drawer.is-dragging { transition: none !important; will-change: transform; }
        .empty { text-align: center; padding: 18px 12px; color: #94a3b8; font-size: 11.8px; line-height: 1.5; }

        .foot { padding: 9px 12px 11px; border-top: 1px solid rgba(148,163,184,0.16); background: rgba(11,18,34,0.96); display: flex; flex-direction: column; gap: 7px; }
        .foot-row { display: flex; gap: 6px; flex-wrap: wrap; }
        .foot-btn { flex: 1; min-width: 115px; border: 1px solid rgba(148,163,184,0.24); background: rgba(30,41,59,0.82); color: #e2e8f0; border-radius: 8px; padding: 6px 8px; font-size: 10.8px; font-weight: 700; cursor: pointer; transition: border-color .14s, color .14s; }
        .foot-btn:hover { border-color: rgba(96,165,250,0.55); color: #fff; }
        .foot-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .chk { display: flex; align-items: center; gap: 6px; font-size: 10.8px; color: #94a3b8; cursor: pointer; }
        .chk input { margin: 0; }
    `;
})();
