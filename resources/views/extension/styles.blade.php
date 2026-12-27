{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
:root {
    --bg: #050811;
    --bg-elev: #0b1120;
    --surface: rgba(15, 23, 42, 0.72);
    --surface-strong: rgba(17, 25, 45, 0.94);
    --border: rgba(148, 163, 184, 0.14);
    --border-bright: rgba(148, 163, 184, 0.28);
    --text: #f1f5f9;
    --text-soft: #cbd5e1;
    --muted: #8b9bb4;
    --blue: #3b82f6;
    --cyan: #22d3ee;
    --emerald: #10b981;
    --amber: #f59e0b;
    --radius: 20px;
}

*, *::before, *::after {
    box-sizing: border-box;
    scrollbar-width: thin;
    scrollbar-color: rgba(148, 163, 184, 0.28) transparent;
}
*::-webkit-scrollbar { width: 7px; height: 7px; }
*::-webkit-scrollbar-track { background: transparent; }
*::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.26); border-radius: 999px; }
*::-webkit-scrollbar-thumb:hover { background: rgba(96, 165, 250, 0.55); }

html { scroll-behavior: smooth; }
body {
    margin: 0;
    font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.6;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
}

/* Ambient aurora + subtle dot grid backdrop */
.bg-fx {
    position: fixed; inset: 0; z-index: -1; pointer-events: none; overflow: hidden;
    background-image: radial-gradient(rgba(148, 163, 184, 0.12) 1px, transparent 1px);
    background-size: 28px 28px;
}
.bg-fx::before, .bg-fx::after {
    content: ""; position: absolute; border-radius: 50%; filter: blur(110px); opacity: 0.42;
}
.bg-fx::before {
    width: 680px; height: 680px; top: -220px; left: -120px;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.72), transparent 68%);
}
.bg-fx::after {
    width: 620px; height: 620px; top: -100px; right: -140px;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.55), transparent 68%);
}

a { color: inherit; text-decoration: none; }
code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.84em;
    color: #7dd3fc;
    background: rgba(15, 23, 42, 0.92);
    border: 1px solid rgba(56, 189, 248, 0.22);
    padding: 2px 7px;
    border-radius: 6px;
}

.wrap { max-width: 1180px; margin: 0 auto; padding: 0 22px; }

/* Sticky Glass Header */
.nav {
    position: sticky; top: 0; z-index: 50;
    background: rgba(5, 8, 17, 0.72);
    backdrop-filter: blur(18px) saturate(140%);
    border-bottom: 1px solid var(--border);
}
.nav-inner {
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    height: 68px;
}
.brand {
    display: inline-flex; align-items: center; gap: 11px;
    font-weight: 800; font-size: 1rem; letter-spacing: -0.02em; color: #fff;
}
.brand-mark {
    width: 36px; height: 36px; border-radius: 11px;
    background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 50%, #10b981 100%);
    display: inline-flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.3);
}
.nav-links { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
.nav-link {
    padding: 7px 13px; border-radius: 10px; font-size: 0.85rem; font-weight: 500;
    color: var(--text-soft); transition: color .15s, background .15s;
}
.nav-link:hover { color: #fff; background: rgba(255, 255, 255, 0.06); }
.nav-cta {
    margin-left: 6px;
    padding: 8px 16px; border-radius: 10px; font-size: 0.84rem; font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, #2563eb, #10b981);
    box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.25);
    transition: transform .15s, filter .15s;
}
.nav-cta:hover { transform: translateY(-1px); filter: brightness(1.08); }

/* Hero */
.hero {
    display: grid; grid-template-columns: 1.08fr 0.92fr; gap: 48px; align-items: center;
    padding: 68px 0 42px;
}
.badge {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 14px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;
    color: #a7f3d0;
    background: linear-gradient(90deg, rgba(16, 185, 129, 0.14), rgba(59, 130, 246, 0.14));
    border: 1px solid rgba(52, 211, 153, 0.32);
    box-shadow: 0 0 24px rgba(16, 185, 129, 0.12);
}
.pulse {
    width: 8px; height: 8px; border-radius: 50%; background: #34d399;
    box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.65); }
    70% { box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); }
    100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
}

h1 {
    margin: 20px 0 16px;
    font-size: clamp(2.25rem, 4.4vw, 3.65rem);
    font-weight: 800; line-height: 1.08; letter-spacing: -0.038em;
    color: #fff;
}
.grad-text {
    background: linear-gradient(120deg, #60a5fa 0%, #38bdf8 45%, #34d399 100%);
    -webkit-background-clip: text; background-clip: text; color: transparent;
}
.hero-sub {
    margin: 0 0 28px; max-width: 540px;
    font-size: 1.04rem; line-height: 1.65; color: var(--muted);
}
.hero-sub strong { color: #e2e8f0; font-weight: 600; }

.cta-group { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 9px;
    padding: 13px 22px; border-radius: 13px;
    font-size: 0.92rem; font-weight: 700; letter-spacing: -0.01em;
    border: none; cursor: pointer;
    transition: transform .18s ease, box-shadow .18s ease, background .18s ease, border-color .18s ease;
}
.btn:hover { transform: translateY(-2px); }
.btn-primary {
    color: #fff;
    background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 52%, #10b981 100%);
    box-shadow: 0 14px 36px rgba(37, 99, 235, 0.36), inset 0 1px 0 rgba(255, 255, 255, 0.3);
}
.btn-primary:hover { box-shadow: 0 18px 42px rgba(16, 185, 129, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.35); }
.btn-glass {
    color: #f1f5f9;
    background: rgba(30, 41, 59, 0.65);
    border: 1px solid var(--border-bright);
    backdrop-filter: blur(10px);
}
.btn-glass:hover { background: rgba(51, 65, 85, 0.78); border-color: rgba(148, 163, 184, 0.45); }

.stats-row {
    display: flex; gap: 26px; flex-wrap: wrap; margin-top: 30px;
    padding-top: 22px; border-top: 1px solid var(--border);
}
.stat b { display: block; font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
.stat span { font-size: 0.78rem; color: var(--muted); }

/* Layered Browser Preview Stage */
.stage { position: relative; padding: 14px 0 18px; }
.stage-glow {
    position: absolute; inset: 12% 4%; z-index: 0; border-radius: 50%;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.34), rgba(16, 185, 129, 0.16) 55%, transparent 75%);
    filter: blur(48px);
}
.browser {
    position: relative; z-index: 1;
    border-radius: 20px; overflow: hidden;
    background: #0a1020;
    border: 1px solid rgba(148, 163, 184, 0.24);
    box-shadow: 0 32px 80px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.08);
}
.browser-top {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 14px; background: rgba(15, 23, 42, 0.92);
    border-bottom: 1px solid var(--border);
}
.lights { display: flex; gap: 6px; }
.lights i { width: 10px; height: 10px; border-radius: 50%; display: block; }
.addr {
    flex: 1; display: flex; align-items: center; gap: 7px;
    padding: 5px 11px; border-radius: 8px;
    background: rgba(5, 8, 17, 0.75); border: 1px solid var(--border);
    font-size: 0.74rem; color: var(--muted);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.ext-ico {
    width: 24px; height: 24px; border-radius: 7px; flex-shrink: 0;
    background: linear-gradient(135deg, #2563eb, #10b981);
    color: #fff; font-size: 0.75rem; font-weight: 800;
    display: inline-flex; align-items: center; justify-content: center;
    position: relative;
}
.ext-ico::after {
    content: "4"; position: absolute; right: -4px; bottom: -4px;
    background: #10b981; color: #022c22; font-size: 0.56rem; font-weight: 900;
    width: 13px; height: 13px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    border: 1.5px solid #0f172a;
}
.viewport {
    position: relative; padding: 16px; min-height: 365px;
    background:
        radial-gradient(420px 200px at 30% 25%, rgba(59, 130, 246, 0.14), transparent 70%),
        linear-gradient(180deg, #070d1c 0%, #050811 100%);
}
.fake-player {
    height: 158px; border-radius: 14px; position: relative; overflow: hidden;
    background: linear-gradient(135deg, #101b36 0%, #0d2238 55%, #0c2c2b 100%);
    border: 1px solid rgba(148, 163, 184, 0.16);
    display: flex; align-items: center; justify-content: center;
}
.play-btn {
    width: 50px; height: 50px; border-radius: 50%;
    background: rgba(255, 255, 255, 0.14); backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.28);
    display: flex; align-items: center; justify-content: center; color: #fff;
}
.fake-progress {
    position: absolute; left: 12px; right: 12px; bottom: 10px;
    height: 4px; border-radius: 999px; background: rgba(255, 255, 255, 0.16); overflow: hidden;
}
.fake-progress i { display: block; width: 42%; height: 100%; background: linear-gradient(90deg, #3b82f6, #10b981); }
.fake-lines { margin-top: 12px; display: flex; flex-direction: column; gap: 7px; opacity: 0.42; }
.fake-lines i { display: block; height: 10px; border-radius: 6px; background: #334155; }
.fake-lines i.w70 { width: 70%; }
.fake-lines i.w45 { width: 45%; height: 8px; }

/* Elevated Floating Extension Drawer inside Mockup */
.popup-card {
    position: absolute; right: 14px; bottom: 14px; width: 295px; max-width: calc(100% - 28px);
    border-radius: 15px; overflow: hidden;
    background: rgba(11, 18, 34, 0.96);
    border: 1px solid rgba(96, 165, 250, 0.36);
    box-shadow: 0 22px 48px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(16, 185, 129, 0.12);
    backdrop-filter: blur(14px);
}
.pc-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 9px 12px; background: rgba(15, 23, 42, 0.92);
    border-bottom: 1px solid var(--border);
    font-size: 0.76rem; font-weight: 700; color: #fff;
}
.pc-tabs { display: flex; gap: 5px; padding: 7px 10px 4px; }
.pc-tab {
    font-size: 0.65rem; font-weight: 600; padding: 2px 8px; border-radius: 999px;
    color: var(--muted); border: 1px solid var(--border);
}
.pc-tab.on { background: rgba(59, 130, 246, 0.24); color: #93c5fd; border-color: rgba(96, 165, 250, 0.5); }
.pc-list { padding: 7px 10px 10px; display: flex; flex-direction: column; gap: 6px; }
.pc-row {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    padding: 7px 9px; border-radius: 9px;
    background: rgba(30, 41, 59, 0.68); border: 1px solid rgba(148, 163, 184, 0.12);
    font-size: 0.72rem;
}
.pc-row b { color: #f8fafc; display: block; font-size: 0.73rem; }
.pc-row small { color: var(--muted); font-size: 0.63rem; }
.pc-dl {
    padding: 4px 9px; border-radius: 7px; font-size: 0.65rem; font-weight: 800; color: #fff;
    background: linear-gradient(135deg, #2563eb, #10b981); white-space: nowrap;
}

.tag-mini {
    display: inline-block; font-size: 0.62rem; font-weight: 700;
    padding: 1px 6px; border-radius: 999px; letter-spacing: 0.03em;
    background: rgba(59, 130, 246, 0.2); color: #93c5fd; border: 1px solid rgba(96, 165, 250, 0.35);
}
.tag-mini.ok { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.35); }
.tag-mini.warn { background: rgba(245, 158, 11, 0.18); color: #fde68a; border-color: rgba(245, 158, 11, 0.35); }

/* Supported Platforms Strip */
.plat-strip {
    margin: 12px 0 36px; padding: 16px 20px; border-radius: 16px;
    background: var(--surface); border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
}
.plat-label { font-size: 0.78rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 0.08em; }
.plat-list { display: flex; gap: 8px; flex-wrap: wrap; }
.plat-chip {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 6px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600;
    background: rgba(15, 23, 42, 0.85); border: 1px solid var(--border); color: #e2e8f0;
}
.plat-chip i { width: 8px; height: 8px; border-radius: 50%; display: block; }

/* Sections */
.section { padding: 52px 0; }
.sec-head { text-align: center; max-width: 680px; margin: 0 auto 34px; }
.sec-kicker {
    display: inline-block; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.1em;
    text-transform: uppercase; color: #38bdf8; margin-bottom: 10px;
}
.sec-head h2 {
    margin: 0 0 10px; font-size: clamp(1.6rem, 2.9vw, 2.35rem);
    font-weight: 800; letter-spacing: -0.03em; color: #fff; line-height: 1.15;
}
.sec-head p { margin: 0; font-size: 0.98rem; color: var(--muted); }

/* Bento Grid */
.bento { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 16px; }
.b-card {
    grid-column: span 2;
    padding: 24px; border-radius: var(--radius);
    background: linear-gradient(180deg, rgba(17, 25, 45, 0.86), rgba(11, 17, 32, 0.9));
    border: 1px solid var(--border);
    position: relative; overflow: hidden;
    transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
}
.b-card.wide { grid-column: span 3; }
.b-card:hover {
    transform: translateY(-3px);
    border-color: rgba(96, 165, 250, 0.42);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
}
.ico-box {
    width: 44px; height: 44px; border-radius: 12px; margin-bottom: 14px;
    display: inline-flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, rgba(37, 99, 235, 0.24), rgba(16, 185, 129, 0.16));
    border: 1px solid rgba(96, 165, 250, 0.32);
    color: #7dd3fc;
}
.ico-box.green { background: rgba(16, 185, 129, 0.16); border-color: rgba(52, 211, 153, 0.35); color: #6ee7b7; }
.ico-box.amber { background: rgba(245, 158, 11, 0.16); border-color: rgba(251, 191, 36, 0.35); color: #fde68a; }
.b-card h3 { margin: 0 0 7px; font-size: 1.05rem; font-weight: 700; color: #fff; }
.b-card p { margin: 0; font-size: 0.9rem; color: var(--muted); }

/* Comparison Table */
.compare-wrap {
    overflow-x: auto; border-radius: var(--radius);
    border: 1px solid var(--border-bright);
    background: var(--surface-strong);
    box-shadow: 0 22px 54px rgba(0, 0, 0, 0.4);
}
table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
th, td { padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); }
th { background: rgba(15, 23, 42, 0.95); font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
th.hi, td.hi { background: linear-gradient(180deg, rgba(16, 185, 129, 0.09), rgba(37, 99, 235, 0.06)); }
th.hi { color: #6ee7b7; }
tr:last-child td { border-bottom: none; }
.ok-txt { color: #6ee7b7; font-weight: 700; }
.warn-txt { color: #fde68a; font-weight: 600; }

/* Install Tabs & Steps */
.seg {
    display: inline-flex; gap: 6px; padding: 5px; border-radius: 999px;
    background: rgba(15, 23, 42, 0.92); border: 1px solid var(--border-bright);
    margin-bottom: 24px;
}
.seg-wrap { text-align: center; }
.tab-btn {
    padding: 9px 18px; border-radius: 999px; font-size: 0.85rem; font-weight: 700;
    cursor: pointer; border: none; background: transparent; color: var(--muted);
    transition: all .15s ease;
}
.tab-btn.active {
    color: #fff;
    background: linear-gradient(135deg, #2563eb, #10b981);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
}
.tab-panel { display: none; }
.tab-panel.active { display: block; }
.steps-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.step-card {
    padding: 22px; border-radius: var(--radius);
    background: var(--surface-strong); border: 1px solid var(--border);
    display: flex; flex-direction: column; gap: 8px;
}
.step-card h3 { margin: 4px 0 2px; font-size: 0.98rem; color: #fff; }
.step-card p { margin: 0; font-size: 0.86rem; color: var(--muted); }
.step-num {
    width: 32px; height: 32px; border-radius: 10px;
    background: linear-gradient(135deg, #2563eb, #10b981);
    color: #fff; font-weight: 800; font-size: 0.86rem;
    display: inline-flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
}
.chip-act {
    display: inline-flex; align-items: center; gap: 6px; margin-top: 6px;
    padding: 6px 10px; border-radius: 8px; font-size: 0.78rem; font-weight: 600;
    cursor: pointer; color: #7dd3fc; width: fit-content;
    background: rgba(15, 23, 42, 0.92); border: 1px solid rgba(56, 189, 248, 0.32);
    transition: border-color .15s, background .15s;
}
.chip-act:hover { background: rgba(30, 41, 59, 0.95); border-color: rgba(125, 211, 252, 0.65); }

/* FAQ */
.faq { max-width: 840px; margin: 0 auto; display: flex; flex-direction: column; gap: 10px; }
details {
    border-radius: 14px; background: var(--surface-strong);
    border: 1px solid var(--border); padding: 16px 20px;
    transition: border-color .15s;
}
details[open] { border-color: rgba(96, 165, 250, 0.38); }
summary {
    cursor: pointer; font-weight: 700; font-size: 0.96rem; color: #f8fafc;
    list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
summary::-webkit-details-marker { display: none; }
summary::after {
    content: "+"; font-size: 1.25rem; font-weight: 400; color: #60a5fa;
    transition: transform .2s ease;
}
details[open] summary::after { transform: rotate(45deg); }
details p { margin: 11px 0 0; font-size: 0.9rem; color: var(--muted); line-height: 1.65; }

/* Final CTA */
.cta-banner {
    text-align: center; padding: 54px 28px; border-radius: 26px;
    background:
        radial-gradient(600px 260px at 50% 0%, rgba(56, 189, 248, 0.22), transparent 72%),
        linear-gradient(135deg, rgba(17, 25, 45, 0.96), rgba(10, 26, 36, 0.96));
    border: 1px solid rgba(96, 165, 250, 0.32);
    box-shadow: 0 28px 70px rgba(0, 0, 0, 0.45);
}
.cta-banner h2 { margin: 0 0 10px; font-size: clamp(1.7rem, 3vw, 2.4rem); font-weight: 800; letter-spacing: -0.03em; color: #fff; }
.cta-banner p { margin: 0 auto 26px; max-width: 560px; color: var(--text-soft); font-size: 0.98rem; }

footer {
    border-top: 1px solid var(--border); padding: 28px 0 42px; margin-top: 48px;
    text-align: center; font-size: 0.85rem; color: var(--muted);
}
footer a { color: #7dd3fc; }
footer a:hover { text-decoration: underline; }

@media (max-width: 980px) {
    .hero { grid-template-columns: 1fr; padding-top: 42px; gap: 36px; }
    .b-card, .b-card.wide { grid-column: span 3; }
    .steps-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .b-card, .b-card.wide { grid-column: span 6; }
    .steps-4 { grid-template-columns: 1fr; }
    .nav-link.hide-sm { display: none; }
    .popup-card { position: relative; right: auto; bottom: auto; width: 100%; margin-top: 14px; }
    .viewport { min-height: auto; }
}
