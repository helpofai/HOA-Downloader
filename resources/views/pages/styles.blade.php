{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
:root {
    --bg: #050a16;
    --panel: rgba(13, 21, 39, 0.86);
    --panel-soft: rgba(15, 23, 42, 0.62);
    --border: rgba(148, 163, 184, 0.19);
    --border-strong: rgba(56, 189, 248, 0.42);
    --text: #e2e8f0;
    --heading: #f8fafc;
    --muted: #94a3b8;
    --accent: #38bdf8;
    --accent-2: #6366f1;
    --ok: #10b981;
    --warn: #f59e0b;
    --err: #ef4444;
}
* { box-sizing: border-box; font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
html { scroll-behavior: smooth; }
body {
    margin: 0;
    min-height: 100vh;
    background:
        radial-gradient(ellipse 900px 420px at 10% -6%, rgba(37, 99, 235, 0.24), transparent 60%),
        radial-gradient(ellipse 760px 400px at 92% 6%, rgba(16, 185, 129, 0.15), transparent 60%),
        radial-gradient(ellipse 520px 300px at 50% 100%, rgba(99, 102, 241, 0.12), transparent 60%),
        var(--bg);
    color: var(--text);
    padding: 0 16px 48px;
}

/* Reading progress bar */
.read-progress {
    position: fixed; top: 0; left: 0; height: 3px; width: 0%; z-index: 90;
    background: linear-gradient(90deg, #2563eb, #38bdf8, #10b981);
    box-shadow: 0 0 12px rgba(56, 189, 248, 0.65);
    transition: width 0.08s linear;
}

.wrap { max-width: 1140px; margin: 0 auto; padding-top: 18px; display: flex; flex-direction: column; gap: 22px; }

/* Glassmorphic Header */
.nav {
    position: sticky; top: 12px; z-index: 50;
    display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
    padding: 12px 18px; border-radius: 16px;
    background: rgba(11, 18, 34, 0.84); border: 1px solid var(--border);
    backdrop-filter: blur(16px);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.35);
}
.brand { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; color: var(--heading); font-weight: 800; font-size: 0.98rem; letter-spacing: -0.01em; }
.logo {
    width: 35px; height: 35px; border-radius: 10px;
    background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981);
    display: inline-flex; align-items: center; justify-content: center;
    color: #fff; font-size: 0.78rem; font-weight: 900; letter-spacing: 0.03em;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.38);
}
.nav-links { display: flex; flex-wrap: wrap; gap: 7px; align-items: center; }
.nav-btn {
    padding: 6px 12px; border-radius: 9px; font-size: 0.82rem; font-weight: 600;
    text-decoration: none; color: #cbd5e1;
    border: 1px solid rgba(148, 163, 184, 0.18); background: rgba(30, 41, 59, 0.5);
    transition: border-color .15s, color .15s, background .15s, transform .15s;
}
.nav-btn:hover, .nav-btn.active { border-color: var(--border-strong); color: #fff; background: rgba(37, 99, 235, 0.24); transform: translateY(-1px); }
.nav-btn.primary { background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981); border-color: transparent; color: #fff; box-shadow: 0 6px 18px rgba(14, 165, 233, 0.3); }

/* Hero Banner */
.page-hero {
    position: relative; overflow: hidden;
    border-radius: 22px; padding: 32px 34px;
    background: linear-gradient(135deg, rgba(15, 25, 48, 0.94), rgba(11, 22, 40, 0.9));
    border: 1px solid var(--border);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.42);
}
.page-hero::after {
    content: ""; position: absolute; right: -80px; top: -80px; width: 280px; height: 280px; border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.22), transparent 68%);
    pointer-events: none;
}
@media (max-width: 640px) { .page-hero { padding: 22px 20px; } }
.hero-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1; }
.eyebrow {
    display: inline-flex; align-items: center; gap: 7px; font-size: 0.72rem; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.08em; color: #7dd3fc;
    padding: 4px 11px; border-radius: 999px;
    background: rgba(56, 189, 248, 0.12); border: 1px solid rgba(56, 189, 248, 0.32);
}
.eyebrow .dot { width: 6px; height: 6px; border-radius: 50%; background: #38bdf8; box-shadow: 0 0 8px #38bdf8; }
.hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.util-btn {
    border: 1px solid rgba(148, 163, 184, 0.24); background: rgba(15, 23, 42, 0.7);
    color: #cbd5e1; border-radius: 9px; padding: 6px 11px; font-size: 0.76rem; font-weight: 700;
    cursor: pointer; transition: border-color .15s, color .15s, background .15s;
}
.util-btn:hover { border-color: var(--accent); color: #fff; background: rgba(37, 99, 235, 0.2); }
.page-hero h1 {
    position: relative; z-index: 1; margin: 14px 0 8px;
    font-size: clamp(1.85rem, 3.6vw, 2.55rem); letter-spacing: -0.03em; line-height: 1.12;
    background: linear-gradient(135deg, #f8fafc 30%, #bae6fd 80%, #6ee7b7);
    -webkit-background-clip: text; background-clip: text; color: transparent;
}
.hero-desc { position: relative; z-index: 1; margin: 0 0 16px; max-width: 720px; font-size: 0.98rem; color: #cbd5e1; line-height: 1.6; }
.meta-pills { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 8px; }
.meta-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 11px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;
    background: rgba(15, 23, 42, 0.78); border: 1px solid var(--border); color: #cbd5e1;
}
.meta-pill a { color: #7dd3fc; text-decoration: none; }

/* Main Grid Layouts */
.doc-grid { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 20px; align-items: start; }
.split-grid { display: grid; grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.15fr); gap: 20px; align-items: start; }
@media (max-width: 900px) { .doc-grid, .split-grid { grid-template-columns: 1fr; } }

/* Sticky Sidebar TOC */
.toc-card {
    position: sticky; top: 88px;
    background: var(--panel); border: 1px solid var(--border); border-radius: 16px; padding: 18px 16px;
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.3);
}
@media (max-width: 900px) { .toc-card { position: static; } }
.toc-title { font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); margin: 0 0 10px; }
.toc-list { display: flex; flex-direction: column; gap: 4px; }
.toc-link {
    display: block; padding: 6px 10px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;
    color: #94a3b8; text-decoration: none; border-left: 2px solid transparent;
    transition: all .14s;
}
.toc-link:hover, .toc-link.active { color: #f8fafc; background: rgba(56, 189, 248, 0.12); border-left-color: var(--accent); }
.toc-meta { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: 7px; font-size: 0.78rem; color: var(--muted); }
.toc-meta a { color: #7dd3fc; text-decoration: none; font-weight: 600; }

/* Content Card & Prose */
.card {
    background: var(--panel); border: 1px solid var(--border); border-radius: 18px;
    padding: 28px 32px; box-shadow: 0 22px 50px rgba(0, 0, 0, 0.38);
}
@media (max-width: 640px) { .card { padding: 20px 18px; } }
.prose { font-size: 0.96rem; line-height: 1.76; color: #cbd5e1; }
.prose h2 {
    margin: 28px 0 10px; padding-top: 18px; border-top: 1px solid rgba(148, 163, 184, 0.12);
    font-size: 1.24rem; font-weight: 800; color: var(--heading); letter-spacing: -0.01em; scroll-margin-top: 96px;
}
.prose h2:first-child { margin-top: 4px; padding-top: 0; border-top: none; }
.prose h3 { margin: 18px 0 6px; font-size: 1.04rem; color: #f1f5f9; }
.prose p { margin: 0 0 13px; }
.prose ul, .prose ol { margin: 0 0 16px; padding-left: 22px; }
.prose li { margin-bottom: 7px; }
.prose strong { color: #f1f5f9; }
.prose a { color: var(--accent); text-decoration: none; font-weight: 600; }
.prose a:hover { text-decoration: underline; }
.prose code { background: rgba(7, 13, 28, 0.95); border: 1px solid var(--border); padding: 1px 6px; border-radius: 6px; font-size: 0.85em; color: #7dd3fc; }
.prose blockquote {
    margin: 16px 0 20px; padding: 14px 18px;
    border-left: 3px solid var(--ok);
    background: linear-gradient(90deg, rgba(16, 185, 129, 0.12), rgba(15, 23, 42, 0.55));
    border-radius: 0 12px 12px 0; color: #e2e8f0;
}
.prose table {
    width: 100%; border-collapse: collapse; margin: 16px 0 20px;
    font-size: 0.87rem; border-radius: 12px; overflow: hidden;
    border: 1px solid var(--border); background: rgba(7, 13, 28, 0.72);
    display: block; overflow-x: auto;
}
.prose thead { background: rgba(30, 41, 59, 0.72); }
.prose th, .prose td {
    padding: 11px 13px; text-align: left; border-bottom: 1px solid rgba(148, 163, 184, 0.14);
    vertical-align: top; min-width: 130px;
}
.prose th { font-weight: 800; color: var(--heading); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; }
.prose tr:last-child td { border-bottom: none; }

/* Info Cards Stack (Contact / Report left column) */
.info-stack { display: flex; flex-direction: column; gap: 12px; margin-top: 18px; }
.info-tile {
    display: flex; gap: 12px; align-items: flex-start;
    padding: 13px 15px; border-radius: 13px;
    background: var(--panel-soft); border: 1px solid rgba(148, 163, 184, 0.16);
    transition: border-color .15s, transform .15s;
}
.info-tile:hover { border-color: var(--border-strong); transform: translateY(-1px); }
.tile-ico {
    width: 36px; height: 36px; flex-shrink: 0; border-radius: 10px;
    background: linear-gradient(135deg, rgba(37, 99, 235, 0.25), rgba(16, 185, 129, 0.2));
    border: 1px solid rgba(56, 189, 248, 0.3);
    display: flex; align-items: center; justify-content: center; font-size: 1rem;
}
.tile-title { font-size: 0.88rem; font-weight: 800; color: var(--heading); margin: 0 0 2px; }
.tile-sub { font-size: 0.81rem; color: var(--muted); line-height: 1.48; margin: 0; }
.tile-sub a { color: #7dd3fc; text-decoration: none; font-weight: 600; }

/* Alerts & Forms */
.alert { padding: 12px 15px; border-radius: 12px; font-size: 0.89rem; margin-bottom: 18px; display: flex; align-items: center; gap: 9px; font-weight: 600; }
.alert.ok { background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(16, 185, 129, 0.48); color: #6ee7b7; }
.alert.err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.48); color: #fca5a5; }
.form-title { margin: 0 0 4px; font-size: 1.32rem; font-weight: 800; color: var(--heading); }
.form-sub { margin: 0 0 20px; font-size: 0.86rem; color: var(--muted); line-height: 1.5; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
@media (max-width: 640px) { .form-grid { grid-template-columns: 1fr; } }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px; }
.field label { font-size: 0.82rem; font-weight: 700; color: #cbd5e1; display: flex; justify-content: space-between; align-items: center; }
.char-cnt { font-size: 0.73rem; font-weight: 600; color: var(--muted); }
.field input, .field select, .field textarea {
    width: 100%; padding: 11px 13px; border-radius: 11px;
    border: 1px solid rgba(148, 163, 184, 0.26);
    background: #070e1d; color: var(--heading); font-size: 0.91rem; outline: none;
    transition: border-color .15s, box-shadow .15s;
}
.field input:focus, .field select:focus, .field textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.16); }
.field textarea { min-height: 145px; resize: vertical; line-height: 1.55; }
.submit-btn {
    width: 100%; border: none; border-radius: 11px; padding: 12px 22px;
    font-size: 0.93rem; font-weight: 800; cursor: pointer;
    background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981); color: #fff;
    box-shadow: 0 10px 26px rgba(37, 99, 235, 0.36);
    transition: filter .15s, transform .15s;
}
.submit-btn:hover { filter: brightness(1.07); transform: translateY(-1px); }
.submit-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
.form-foot { margin-top: 12px; font-size: 0.77rem; color: var(--muted); text-align: center; line-height: 1.45; }
.hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }

/* Bottom Quick Cards */
.quick-cta {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;
}
.cta-tile {
    padding: 16px 18px; border-radius: 14px; text-decoration: none;
    background: var(--panel-soft); border: 1px solid var(--border);
    transition: border-color .15s, transform .15s, background .15s;
}
.cta-tile:hover { border-color: var(--border-strong); background: rgba(30, 41, 59, 0.72); transform: translateY(-2px); }
.cta-tile strong { display: block; color: var(--heading); font-size: 0.92rem; margin-bottom: 3px; }
.cta-tile span { color: var(--muted); font-size: 0.8rem; }

@media print {
    .read-progress, .nav, .toc-card, .hero-actions, .quick-cta, .hoa-site-footer { display: none !important; }
    body { background: #fff; color: #111; }
    .card, .page-hero { background: #fff; color: #111; border: 1px solid #ddd; box-shadow: none; }
    .prose, .prose p, .prose li, .prose h2, .page-hero h1 { color: #111 !important; -webkit-text-fill-color: #111; }
}
