{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    /* Smart Inline Resolve Notification (below progress bar) + Floating Toast Stack */
    .hoa-resolve-notice {
        position: relative;
        margin-top: 10px;
        border-radius: 12px;
        padding: 11px 14px 13px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        border: 1px solid var(--border);
        background: rgba(15, 23, 42, 0.88);
        color: var(--text);
        overflow: hidden;
        animation: hoaNoticeIn 0.22s ease;
    }
    .hoa-resolve-notice[hidden] { display: none !important; }
    .hoa-resolve-notice.ok { border-color: rgba(16, 185, 129, 0.48); background: linear-gradient(135deg, rgba(6, 78, 59, 0.42), rgba(15, 23, 42, 0.92)); }
    .hoa-resolve-notice.warn { border-color: rgba(245, 158, 11, 0.5); background: linear-gradient(135deg, rgba(120, 53, 15, 0.4), rgba(15, 23, 42, 0.92)); }
    .hoa-resolve-notice.err { border-color: rgba(239, 68, 68, 0.52); background: linear-gradient(135deg, rgba(127, 29, 29, 0.44), rgba(15, 23, 42, 0.92)); }
    .hoa-resolve-notice.info { border-color: rgba(56, 189, 248, 0.45); background: linear-gradient(135deg, rgba(12, 74, 110, 0.4), rgba(15, 23, 42, 0.92)); }
    .hoa-rn-icon {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 800;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .hoa-resolve-notice.ok .hoa-rn-icon, .hoa-toast.ok .hoa-rn-icon { background: rgba(16, 185, 129, 0.22); color: #6ee7b7; }
    .hoa-resolve-notice.warn .hoa-rn-icon, .hoa-toast.warn .hoa-rn-icon { background: rgba(245, 158, 11, 0.22); color: #fcd34d; }
    .hoa-resolve-notice.err .hoa-rn-icon, .hoa-toast.err .hoa-rn-icon { background: rgba(239, 68, 68, 0.24); color: #fca5a5; }
    .hoa-resolve-notice.info .hoa-rn-icon, .hoa-toast.info .hoa-rn-icon { background: rgba(56, 189, 248, 0.22); color: #7dd3fc; }
    .hoa-rn-body { min-width: 0; flex: 1; }
    .hoa-rn-title { font-size: 0.86rem; font-weight: 700; color: #f8fafc; line-height: 1.3; }
    .hoa-rn-msg { font-size: 0.79rem; color: #cbd5e1; line-height: 1.45; margin-top: 2px; word-break: break-word; }
    .hoa-rn-chips { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
    .hoa-rn-chip {
        font-size: 0.68rem; font-weight: 700; padding: 2px 7px; border-radius: 999px;
        background: rgba(148, 163, 184, 0.14); color: #e2e8f0; border: 1px solid rgba(148, 163, 184, 0.22);
    }
    .hoa-rn-close {
        background: transparent; border: none; color: #94a3b8; cursor: pointer;
        font-size: 1rem; line-height: 1; padding: 2px 5px; border-radius: 6px; flex-shrink: 0;
    }
    .hoa-rn-close:hover { color: #fff; background: rgba(255, 255, 255, 0.08); }
    .hoa-rn-timer {
        position: absolute; left: 0; bottom: 0; height: 2.5px; width: 100%;
        transform-origin: left center;
        animation-name: hoaNoticeTimer;
        animation-timing-function: linear;
        animation-fill-mode: forwards;
    }
    .hoa-resolve-notice.ok .hoa-rn-timer, .hoa-toast.ok .hoa-rn-timer { background: #10b981; }
    .hoa-resolve-notice.warn .hoa-rn-timer, .hoa-toast.warn .hoa-rn-timer { background: #f59e0b; }
    .hoa-resolve-notice.err .hoa-rn-timer, .hoa-toast.err .hoa-rn-timer { background: #ef4444; }
    .hoa-resolve-notice.info .hoa-rn-timer, .hoa-toast.info .hoa-rn-timer { background: #38bdf8; }
    .hoa-resolve-notice:hover .hoa-rn-timer,
    .hoa-toast:hover .hoa-rn-timer { animation-play-state: paused; }

    .hoa-toast-stack {
        position: fixed;
        top: 72px;
        right: 18px;
        z-index: 1200;
        width: min(390px, calc(100vw - 24px));
        display: flex;
        flex-direction: column;
        gap: 9px;
        pointer-events: none;
    }
    .hoa-toast {
        position: relative;
        pointer-events: auto;
        border-radius: 13px;
        padding: 11px 13px 13px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: rgba(11, 18, 34, 0.94);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(148, 163, 184, 0.24);
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.48);
        overflow: hidden;
        animation: hoaToastIn 0.26s cubic-bezier(0.2, 0.9, 0.3, 1);
    }
    .hoa-toast.ok { border-color: rgba(16, 185, 129, 0.5); }
    .hoa-toast.warn { border-color: rgba(245, 158, 11, 0.52); }
    .hoa-toast.err { border-color: rgba(239, 68, 68, 0.55); }
    .hoa-toast.info { border-color: rgba(56, 189, 248, 0.48); }
    .hoa-toast.leaving { animation: hoaToastOut 0.22s ease forwards; }

    @keyframes hoaNoticeIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes hoaToastIn { from { opacity: 0; transform: translateX(24px) scale(0.97); } to { opacity: 1; transform: translateX(0) scale(1); } }
    @keyframes hoaToastOut { from { opacity: 1; transform: translateX(0) scale(1); } to { opacity: 0; transform: translateX(24px) scale(0.97); } }
    @keyframes hoaNoticeTimer { from { transform: scaleX(1); } to { transform: scaleX(0); } }

    @media (max-width: 640px) {
        .hoa-toast-stack { top: auto; bottom: 14px; right: 12px; left: 12px; width: auto; }
    }
