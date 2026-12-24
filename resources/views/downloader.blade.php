<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#070b14">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="index, follow">
    <meta name="description" content="{{ config('app.description') }}">
    <meta name="keywords" content="HOA Downloader, TeraBox video downloader, online video downloader, save video MP4, download MP3 audio, HelpOfAi">
    <meta name="author" content="{{ config('app.author') }}">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'HOA Downloader') }}">
    <meta property="og:title" content="{{ config('app.name', 'HOA Downloader') }} &mdash; Fast Online Video &amp; File Downloader">
    <meta property="og:description" content="{{ config('app.description') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <title>{{ config('app.name', 'HOA Downloader') }} &mdash; Multi-Platform Video Downloader &amp; API</title>
    @php
        $ldJson = [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => config('app.name', 'HOA Downloader'),
            'url' => route('home'),
            'applicationCategory' => 'MultimediaApplication',
            'operatingSystem' => 'All',
            'description' => config('app.description'),
            'author' => [
                '@type' => 'Organization',
                'name' => config('app.author', 'Rajib Adhikary and the HelpOfAi team'),
                'url' => config('app.author_uri', 'https://helpofai.com'),
            ],
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($ldJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <style>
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
            --sidebar-w: 252px;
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
            overflow-y: auto;
            transition: width .2s ease, transform .2s ease;
            z-index: 40;
        }
        .sidebar.collapsed { width: var(--sidebar-collapsed-w); }
        .sb-head {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 16px 14px; border-bottom: 1px solid var(--border);
        }
        .sb-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 0.96rem; white-space: nowrap; overflow: hidden; }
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
            background: var(--surface-2); border: 1px solid var(--border); color: var(--muted);
            border-radius: 8px; width: 30px; height: 30px; padding: 0; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .sb-toggle:hover { color: var(--text); background: var(--surface-3); }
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
        }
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

        .quick-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
        .q-chip {
            padding: 5px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 600;
            background: var(--surface-2); border: 1px solid var(--border); color: var(--muted); cursor: pointer;
        }
        .q-chip:hover { color: #fff; border-color: var(--border-strong); }
        .q-chip.active { background: rgba(59,130,246,.22); border-color: var(--accent); color: #fff; }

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
            padding: 9px 11px;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px solid var(--border);
        }
        .dl-list-row.unavailable { opacity: 0.5; }
        .dl-row-info { min-width: 0; flex: 1; }
        .dl-row-title { font-weight: 600; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dl-row-sub { font-size: 0.74rem; color: var(--muted); }
        .dl-row-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
        .dl-subhead { font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); margin-top: 6px; }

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
    </style>
</head>
<body>
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    {{-- Collapsible Multi-Platform Sidebar --}}
    <aside class="sidebar" id="landingSidebar">
        <div class="sb-head">
            <div class="sb-brand">
                <span class="sb-logo">HOA</span>
                <span class="sb-brand-text">HOA Downloader</span>
            </div>
            <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar">&#171;</button>
        </div>

        <nav class="sb-nav">
            <div class="sb-group-label">Select Platform</div>
            @foreach ($platforms as $key => $plat)
                <button
                    type="button"
                    class="plat-btn {{ $key === 'auto' ? 'active' : '' }}"
                    data-platform="{{ $key }}"
                    data-placeholder="{{ $plat['placeholder'] }}"
                >
                    <span class="plat-left">
                        <span class="plat-badge">{{ $plat['badge'] }}</span>
                        <span class="sb-label">{{ $plat['label'] }}</span>
                    </span>
                    <span class="sb-pill">{{ $key === 'terabox' ? 'Full' : ($key === 'auto' ? 'Smart' : 'Direct') }}</span>
                </button>
            @endforeach
        </nav>

        <div class="sb-footer">
            <div class="sb-group-label">Workspace</div>
            @auth
                @if (auth()->user()->isActive())
                    <a href="{{ route('portal.index') }}" class="plat-btn">
                        <span class="plat-left"><span class="plat-badge">API</span><span class="sb-label">Developer Portal</span></span>
                    </a>
                @else
                    <a href="{{ route('auth.pending') }}" class="plat-btn">
                        <span class="plat-left"><span class="plat-badge">...</span><span class="sb-label">Account Pending</span></span>
                    </a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="plat-btn">
                        <span class="plat-left"><span class="plat-badge">ADM</span><span class="sb-label">Admin Dashboard</span></span>
                    </a>
                @endif
                <form method="POST" action="{{ route('auth.logout') }}">
                    @csrf
                    <button type="submit" class="plat-btn">
                        <span class="plat-left"><span class="plat-badge">OUT</span><span class="sb-label">Log Out</span></span>
                    </button>
                </form>
            @else
                <a href="{{ route('auth.login') }}" class="plat-btn">
                    <span class="plat-left"><span class="plat-badge">IN</span><span class="sb-label">Sign In</span></span>
                </a>
                <a href="{{ route('auth.register') }}" class="plat-btn">
                    <span class="plat-left"><span class="plat-badge">+</span><span class="sb-label">Developer Sign Up</span></span>
                </a>
                <a href="{{ route('admin.dashboard') }}" class="plat-btn">
                    <span class="plat-left"><span class="plat-badge">ADM</span><span class="sb-label">Admin Dashboard</span></span>
                </a>
            @endauth
        </div>
    </aside>

    {{-- Main Area --}}
    <div class="main">
        <header class="topbar">
            <div class="topbar-left" style="flex-wrap:wrap; flex:1; min-width:0;">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-expanded="false">&#9776;</button>
                <div class="topbar-status-group">
                    <span class="status-chip" id="activePlatformBadge">Platform: Auto Detect</span>
                    <span class="status-chip" id="cookieBadge">
                        <span class="dot {{ ($cookieStatus['healthy'] ?? 0) > 0 ? '' : 'warn' }}"></span>
                        Cookies: {{ $cookieStatus['healthy'] ?? 0 }}/{{ $cookieStatus['total'] ?? 0 }}
                    </span>
                    <span class="status-chip">
                        <span class="dot {{ $apiKeyRequired ? 'warn' : '' }}"></span>
                        API Auth: {{ $apiKeyRequired ? 'Required' : 'Open' }}
                    </span>
                    <button type="button" class="status-chip" id="openDownloadManagerBtn" style="cursor:pointer; display:none;" title="Open Download Manager">
                        <span class="dot"></span>
                        Downloads: <strong id="topbarDlCount">0</strong>
                    </button>
                </div>
            </div>
            <div class="topbar-right">
                <nav class="header-auth-bar" aria-label="Account and Header Actions">
                    <a href="{{ route('facebook.index') }}" class="header-btn">FB Reels</a>
                    <a href="{{ route('xhamster.index') }}" class="header-btn">xHamster</a>
                    <a href="{{ route('welcome') }}" class="header-btn">Guide</a>
                    <a href="{{ route('docs') }}" class="header-btn">API Docs</a>
                    @auth
                        <span class="user-chip" title="{{ auth()->user()->email }}">
                            <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                            <span>{{ auth()->user()->name }}</span>
                        </span>
                        @if (auth()->user()->isActive())
                            <a href="{{ route('portal.index') }}" class="header-btn header-btn-primary">My Account</a>
                            <a href="{{ route('portal.index') }}#history" class="header-btn">History</a>
                        @else
                            <a href="{{ route('auth.pending') }}" class="header-btn">Account Pending</a>
                        @endif
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="header-btn">Admin</a>
                        @endif
                        <form method="POST" action="{{ route('auth.logout') }}" style="display:inline-flex; margin:0;">
                            @csrf
                            <button type="submit" class="header-btn">Log Out</button>
                        </form>
                    @else
                        <a href="{{ route('auth.login') }}" class="header-btn">Sign In</a>
                        <a href="{{ route('auth.register') }}" class="header-btn header-btn-primary">Register Free</a>
                    @endauth
                </nav>
            </div>
        </header>

        <div class="content">
            {{-- ROW 1: Multi-Column Hero Resolver + Capability Bento --}}
            <div class="hero-row">
                <div class="card hero-card">
                    <div>
                        <span class="eyebrow">Multi-Platform Media Engine</span>
                        <h1 class="hero-heading">Resolve, Stream &amp; Download Videos Without Third-Party APIs</h1>
                        <p class="hero-desc">Paste any share link from TeraBox, YouTube, Facebook, Instagram, TikTok, or X to inspect metadata, browse qualities, and download in list-wise columns.</p>

                        <div class="quick-chips">
                            @foreach ($platforms as $key => $plat)
                                <button
                                    type="button"
                                    class="q-chip {{ $key === 'auto' ? 'active' : '' }}"
                                    data-chip-platform="{{ $key }}"
                                >{{ $plat['label'] }}</button>
                            @endforeach
                        </div>
                    </div>

                    <form id="resolveForm">
                        <div class="input-row">
                            <div class="url-input-wrap">
                                <input
                                    type="text"
                                    id="urlInput"
                                    inputmode="url"
                                    autocomplete="url"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    placeholder="{{ $platforms['auto']['placeholder'] }}"
                                    required
                                >
                                <button type="button" class="paste-btn" id="pasteUrlBtn" title="Paste link from clipboard">Paste</button>
                            </div>
                            <input
                                type="text"
                                id="pwdInput"
                                autocomplete="off"
                                placeholder="Passcode (optional)"
                            >
                            <button type="submit" id="resolveBtn">
                                <span class="btn-spinner" aria-hidden="true"></span>
                                <span id="resolveBtnLabel">Resolve Link</span>
                            </button>
                        </div>

                        {{-- Real-Time Fetch & Processing Progress Bar --}}
                        <div class="fetch-progress-wrap" id="fetchProgressWrap" aria-live="polite">
                            <div class="progress-meta">
                                <span id="progressStage">Preparing request...</span>
                                <strong id="progressPercent">0%</strong>
                            </div>
                            <div class="progress-track">
                                <div class="progress-bar" id="progressBar"></div>
                            </div>
                        </div>

                        {{-- Bot Protection: Guests verify human; logged-in users bypass automatically --}}
                        @auth
                            <div class="human-gate verified">
                                <span>&#10003; Signed in as <strong>{{ auth()->user()->name }}</strong> &mdash; Human verification bypassed &amp; history saved to your account.</span>
                            </div>
                        @elseif ($requireHumanVerify && is_array($humanChallenge))
                            <div class="human-gate" id="humanGate">
                                <div>
                                    <strong>Human Verification:</strong>
                                    <span id="humanQuestion">{{ $humanChallenge['question'] }}</span>
                                    <span class="muted">(or <a href="{{ route('auth.login') }}" style="color:#93c5fd;">Sign In</a> to skip)</span>
                                </div>
                                <div class="human-controls" id="humanControls">
                                    <input type="text" id="humanAnswerInput" inputmode="numeric" autocomplete="off" placeholder="Answer">
                                    <button type="button" id="humanVerifyBtn" class="btn-success btn-sm">Verify</button>
                                    <button type="button" id="humanRefreshBtn" class="btn-secondary btn-sm">New</button>
                                </div>
                            </div>
                        @endauth

                        <div class="options-toggle" id="optionsToggle">
                            <span>&#9881; API Key &amp; Custom Cookie Options</span>
                        </div>
                        <div class="options-grid {{ $apiKeyRequired ? 'open' : '' }}" id="optionsGrid">
                            <div class="field">
                                <label for="apiKeyInput">API Key {{ $apiKeyRequired ? '(Required by server)' : '(Optional)' }}</label>
                                <div style="display:flex; gap:6px;">
                                    <input type="text" id="apiKeyInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc;" placeholder="Enter X-API-Key">
                                    <button type="button" id="clearApiKeyBtn" class="btn btn-secondary btn-sm">Clear</button>
                                </div>
                            </div>
                            @if ($allowCustomCookie)
                                <div class="field">
                                    <label for="cookieInput">Custom TeraBox Cookie / ndus (Optional)</label>
                                    <input type="text" id="cookieInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc;" placeholder="ndus=... or raw token">
                                </div>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="bento-2x2">
                    <div class="bento-tile">
                        <span class="bento-icon">&#127909;</span>
                        <div>
                            <div class="bento-title">Multi-Quality Ladder</div>
                            <div class="bento-text">Original, 8K, 4K, 2K, 1080p, 720p, 480p, 360p &amp; 240p streams plus adaptive HLS M3U8.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#127925;</span>
                        <div>
                            <div class="bento-title">Audio &amp; Video Formats</div>
                            <div class="bento-text">MP4, MKV, AVI, WEBM containers and M4A, OPUS &amp; MP3 (128–360 kbps) audio lists.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#128737;</span>
                        <div>
                            <div class="bento-title">3-Strategy Anti-Block</div>
                            <div class="bento-text">Signed → Anonymous → WAP fallback, multi-cookie rotation, and Cloudflare relay support.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#128273;</span>
                        <div>
                            <div class="bento-title">Developer API Ready</div>
                            <div class="bento-text">Scoped API keys, per-app quotas, batch resolving, and Range-seekable streaming proxy.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="alertBox" class="alert"></div>

            {{-- ROW 2: Resolved Player, Metadata & List-Wise 3-Column Download Section --}}
            <div class="studio-section" id="studioSection">
                {{-- Top 2-Column: Pro Video Player + Metadata & Embed Inspector --}}
                <div class="card">
                    <div class="player-meta-grid">
                        <div class="player-stage-card">
                            <div class="player-wrap" id="playerWrap">
                                <div class="player-header">
                                    <div class="player-title-wrap">
                                        <span class="pill ok">HOA Pro Player</span>
                                        <div class="player-title-text" id="playerTitle">Video Player</div>
                                    </div>
                                    <div class="dl-row-actions">
                                        <a href="#" id="playerDownloadBtn" class="btn btn-success btn-sm btn-dl" rel="noopener">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                            <span class="dl-btn-label">Download</span>
                                        </a>
                                        <button type="button" id="closePlayerBtn" class="btn btn-secondary btn-sm">Close</button>
                                    </div>
                                </div>
                                <div id="hoaPlayerContainer"></div>
                            </div>

                            <div class="player-idle-banner" id="playerIdleBanner" role="button" tabindex="0" aria-label="Play video preview">
                                <img id="playerIdleImg" alt="" style="display:none;" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                <div class="player-idle-overlay">
                                    <div class="player-idle-play" aria-hidden="true">
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                    </div>
                                    <div class="player-idle-caption">Click to Play in Pro HLS / MP4 Player</div>
                                </div>
                            </div>

                            <div class="player-features-strip">
                                <span class="pill ok">HLS.js Adaptive</span>
                                <span class="pill">Quality Switcher</span>
                                <span class="pill">0.5x – 2x Speed</span>
                                <span class="pill">PiP &amp; Fullscreen</span>
                                <span class="pill">Keyboard Shortcuts</span>
                            </div>
                        </div>

                        <div class="meta-inspector-col">
                            <div id="playerPlaceholder" class="meta-head" style="margin-bottom:0;">
                                <div id="metaThumbWrap"></div>
                                <div style="min-width:0; flex:1;">
                                    <div class="meta-tags" id="metaTags"></div>
                                    <h2 class="meta-title" id="metaTitle">-</h2>
                                    <div class="muted" id="metaDesc"></div>
                                </div>
                            </div>

                            <div class="meta-kv" id="metaKv"></div>

                            <div class="embed-share-box" id="embedShareBox">
                                <div class="embed-share-head">
                                    <strong style="font-size:0.8rem; color:#c7d2fe;">Developer Embed Player (<code>&lt;iframe&gt;</code>)</strong>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button type="button" class="btn btn-secondary btn-sm" id="copyEmbedBtn">Copy Iframe</button>
                                        <a href="#" id="openEmbedLink" target="_blank" rel="noopener" class="btn btn-sm">Open Player</a>
                                    </div>
                                </div>
                                <div class="embed-share-code" id="embedIframePreview"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3-Column List-Wise Download Matrix --}}
                <div class="download-3col" id="resultsCard">
                    {{-- Column 1: Video Downloads (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Video Qualities (Original – 8K)</h3>
                            <span class="pill ok">Col 1</span>
                        </div>
                        <div class="dl-list" id="qualityList"></div>

                        <div class="dl-subhead">Video Formats (MP4, MKV, AVI, WEBM, MOV)</div>
                        <div class="dl-list" id="containerList"></div>
                    </div>

                    {{-- Column 2: Audio Only Downloads (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Audio &amp; MP3 (128 – 360 kbps)</h3>
                            <span class="pill ok">Col 2</span>
                        </div>
                        @php
                            $ffMode = (string) ($ffmpegStatus['mode'] ?? ($ffmpegAvailable ? 'server' : 'unavailable'));
                            $ffNote = match ($ffMode) {
                                'hybrid' => 'Hybrid FFmpeg ready (Server + Browser WASM)',
                                'server' => 'Server FFmpeg ready',
                                'browser_wasm' => 'Browser FFmpeg WASM ready (runs in your browser)',
                                default => 'FFmpeg not installed on this host',
                            };
                        @endphp
                        <div class="muted">Native audio tracks download directly. MP3 &amp; format conversion: <strong>{{ $ffNote }}</strong>.</div>
                        <div class="dl-list" id="audioList"></div>
                    </div>

                    {{-- Column 3: Files & Folders (List-Wise) --}}
                    <div class="dl-col">
                        <div class="dl-col-head">
                            <h3 class="dl-col-title">Files &amp; Folders</h3>
                            <span class="pill ok">Col 3</span>
                        </div>
                        <div class="breadcrumbs" id="breadcrumbs"></div>
                        <div class="dl-list" id="fileList"></div>
                    </div>
                </div>
            </div>

            {{-- ROW 3: Recently Used Platforms (Clickable Video Counts) --}}
            <div class="card" id="recentPlatformsCard">
                <div class="card-head">
                    <div>
                        <h3 class="card-title-sm">Recently Used Platforms</h3>
                        <div class="muted">Click any platform below to browse and re-open its resolved videos.</div>
                    </div>
                </div>
                <div class="platform-cards-grid" id="platformCardsGrid"></div>
                <div class="plat-drawer" id="platformDrawer">
                    <div class="card-head" style="margin-bottom:6px;">
                        <strong id="platformDrawerTitle">Platform Videos</strong>
                        <button type="button" class="btn btn-secondary btn-sm" id="closeDrawerBtn">Close</button>
                    </div>
                    <div class="plat-video-grid" id="platformDrawerList"></div>
                </div>
            </div>

            {{-- ROW 4: Recently Played & Recently Downloaded Videos (2-Column) --}}
            <div class="activity-2col">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3 class="card-title-sm">Recently Played Videos</h3>
                            <div class="muted">Videos played in the inline player.</div>
                        </div>
                    </div>
                    <div class="dl-list" id="recentPlayedList"></div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3 class="card-title-sm">Recently Downloaded Videos</h3>
                            <div class="muted">Files and streams downloaded from this workspace.</div>
                        </div>
                    </div>
                    <div class="dl-list" id="recentDownloadedList"></div>
                </div>
            </div>

            {{-- ROW 5: 3-Column Platform Support & REST API Reference --}}
            <div class="bottom-row">
                <div class="card">
                    <h3 class="card-title-sm">Supported Platforms</h3>
                    <div class="muted">Self-hosted direct extraction without external API dependencies.</div>
                    <div class="plat-support-list">
                        <div class="plat-support-row"><span><strong>TeraBox</strong> (all mirrors + dm.terabox.app)</span><span class="pill ok">3-Strategy + HLS</span></div>
                        <div class="plat-support-row"><span><strong>YouTube</strong> (watch, shorts, live)</span><span class="pill ok">240p–8K + M4A</span></div>
                        <div class="plat-support-row"><span><strong>Facebook</strong> (watch, reels)</span><span class="pill ok">HD / SD MP4</span></div>
                        <div class="plat-support-row"><span><strong>xHamster</strong> (mirrors + embed)</span><span class="pill ok">MP4 + HLS</span></div>
                        <div class="plat-support-row"><span><strong>Instagram / TikTok / X</strong></span><span class="pill ok">Public MP4</span></div>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">REST API Endpoints</h3>
                    <div class="muted">Use your server from bots, mobile apps, or scripts.</div>
                    <pre>POST {{ url('/api/media/resolve') }}
{{ $apiKeyRequired ? "Header: X-API-Key: YOUR_API_KEY\n" : '' }}Body: {"url": "https://terabox.com/s/1xxxx", "platform": "auto"}

POST {{ url('/api/batch') }}
Body: {"links": ["https://terabox.com/s/1A", "..."]}</pre>
                </div>

                <div class="card">
                    <h3 class="card-title-sm">Streaming, HLS &amp; OpenAPI</h3>
                    <div class="muted">Range-seekable proxy with automatic 403/410 self-healing.</div>
                    <pre># Stream inline or force download (&amp;download=1)
GET {{ url('/api/stream') }}?url=...&amp;fs_id=...

# HLS playlist &amp; live OpenAPI 3.1 spec
GET {{ url('/api/hls') }}?url=...&amp;quality=720
GET {{ url('/api/openapi.json') }}</pre>
                </div>
            </div>

            <footer class="card" style="padding:14px 18px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:0.8rem; color:var(--muted);">
                <div>
                    <strong style="color:var(--text);">{{ config('app.name', 'HOA Downloader') }}</strong>
                    &mdash; {{ config('app.description') }}
                </div>
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                    <span>Author: <a href="{{ config('app.author_uri', 'https://helpofai.com') }}" target="_blank" rel="noopener" style="color:#93c5fd; text-decoration:none; font-weight:600;">{{ config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}</a></span>
                    <span class="pill off">Text Domain: {{ config('app.text_domain', 'helpofai') }}</span>
                </div>
            </footer>
        </div>
    </div>
</div>

<div class="dl-manager-modal" id="downloadManagerModal" role="dialog" aria-label="Download Manager" aria-live="polite">
    <div class="dlm-header" id="downloadManagerHeader" title="Drag to move download popup">
        <div class="dlm-title-wrap">
            <span class="dlm-grip" aria-hidden="true">⋮⋮</span>
            <span class="dlm-title">Downloads</span>
            <span class="dlm-count-pill" id="dlmSummaryPill">0 active</span>
        </div>
        <div class="dlm-head-actions">
            <button type="button" class="dlm-icon-btn" id="dlmPauseAllBtn" title="Pause or resume all active downloads" style="display:none;">Pause All</button>
            <button type="button" class="dlm-icon-btn" id="dlmNotifyBtn" title="Enable background completion alerts">Bell</button>
            <button type="button" class="dlm-icon-btn" id="dlmClearBtn" title="Clear completed downloads">Clear</button>
            <button type="button" class="dlm-icon-btn" id="dlmMinimizeBtn" title="Minimize to header (keeps running in background)">_</button>
            <button type="button" class="dlm-icon-btn" id="dlmCloseBtn" title="Hide to background pill (downloads keep running)">✕</button>
        </div>
    </div>
    <div class="dlm-bg-note">
        <span>Runs in background even if minimized or hidden</span>
        <span id="dlmBgHint">Safe</span>
    </div>
    <div class="dlm-body" id="downloadManagerList"></div>
    <div class="dlm-footer">
        <span id="dlmFooterText">Drag header to move window</span>
        <span id="dlmTotalSpeed">0 B/s</span>
    </div>
</div>

<script src="/js/hoa-player.js"></script>
<button type="button" class="dl-bg-pill" id="dlBgPill" title="Open background downloads">
    <span class="dl-bg-dot" id="dlBgDot"></span>
    <span id="dlBgPillText">Downloads</span>
    <span class="dl-bg-bar"><span id="dlBgPillBar"></span></span>
    <span id="dlBgPillMeta" style="color:#67e8f9;font-size:0.74rem;">0 B/s</span>
</button>

<script>
(() => {
    const sidebar = document.getElementById('landingSidebar');
    const sbCollapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');
    const platButtons = document.querySelectorAll('.plat-btn[data-platform]');
    const quickChips = document.querySelectorAll('.q-chip[data-chip-platform]');
    const activePlatformBadge = document.getElementById('activePlatformBadge');

    const form = document.getElementById('resolveForm');
    const urlInput = document.getElementById('urlInput');
    const pasteUrlBtn = document.getElementById('pasteUrlBtn');
    const pwdInput = document.getElementById('pwdInput');
    const apiKeyInput = document.getElementById('apiKeyInput');
    const clearApiKeyBtn = document.getElementById('clearApiKeyBtn');
    const cookieInput = document.getElementById('cookieInput');
    const resolveBtn = document.getElementById('resolveBtn');
    const resolveBtnLabel = document.getElementById('resolveBtnLabel');
    const fetchProgressWrap = document.getElementById('fetchProgressWrap');
    const progressStage = document.getElementById('progressStage');
    const progressPercent = document.getElementById('progressPercent');
    const progressBar = document.getElementById('progressBar');

    const humanGate = document.getElementById('humanGate');
    const humanQuestion = document.getElementById('humanQuestion');
    const humanControls = document.getElementById('humanControls');
    const humanAnswerInput = document.getElementById('humanAnswerInput');
    const humanVerifyBtn = document.getElementById('humanVerifyBtn');
    const humanRefreshBtn = document.getElementById('humanRefreshBtn');

    const optionsToggle = document.getElementById('optionsToggle');
    const optionsGrid = document.getElementById('optionsGrid');
    const alertBox = document.getElementById('alertBox');

    const studioSection = document.getElementById('studioSection');
    const metaThumbWrap = document.getElementById('metaThumbWrap');
    const metaTags = document.getElementById('metaTags');
    const metaTitle = document.getElementById('metaTitle');
    const metaDesc = document.getElementById('metaDesc');
    const metaKv = document.getElementById('metaKv');

    const qualityList = document.getElementById('qualityList');
    const containerList = document.getElementById('containerList');
    const audioList = document.getElementById('audioList');
    const breadcrumbs = document.getElementById('breadcrumbs');
    const fileList = document.getElementById('fileList');

    const playerWrap = document.getElementById('playerWrap');
    const hoaPlayerContainer = document.getElementById('hoaPlayerContainer');
    const playerIdleBanner = document.getElementById('playerIdleBanner');
    const playerIdleImg = document.getElementById('playerIdleImg');
    const playerTitle = document.getElementById('playerTitle');
    const playerDownloadBtn = document.getElementById('playerDownloadBtn');
    const closePlayerBtn = document.getElementById('closePlayerBtn');
    const embedShareBox = document.getElementById('embedShareBox');
    const embedIframePreview = document.getElementById('embedIframePreview');
    const copyEmbedBtn = document.getElementById('copyEmbedBtn');
    const openEmbedLink = document.getElementById('openEmbedLink');
    let proPlayer = null;
    let activeEmbedHtml = '';

    function getProPlayer() {
        if (!proPlayer && hoaPlayerContainer && typeof window.HoaProPlayer === 'function') {
            proPlayer = new window.HoaProPlayer(hoaPlayerContainer, {
                onDownload: (activeItem) => {
                    if (!activeItem) return;
                    const dlTarget = appendCustomParams(activeItem.download_url || activeItem.stream_url || '');
                    const baseName = currentData?.metadata?.title || playerTitle.textContent || 'video';
                    const qLabel = activeItem.quality || 'original';
                    const isXhHls = activeItem.source_type === 'xhamster_hls';
                    const isWasmRemux = isXhHls && !currentData?.ffmpeg_status?.server_ready && Boolean(currentData?.ffmpeg_status?.browser_wasm_ready);
                    if (isWasmRemux) {
                        startManagedTranscodeDownload({
                            sourceUrl: dlTarget,
                            title: baseName,
                            filename: sanitizeDownloadFilename(`${baseName}_${qLabel}`, 'mp4'),
                            quality: qLabel,
                            format: 'mp4',
                            sizeBytes: activeItem.size_bytes || 0,
                            sizeFormatted: activeItem.size_formatted || '',
                            button: playerDownloadBtn,
                        });
                    } else if (dlTarget) {
                        startManagedDownload({
                            url: dlTarget,
                            title: baseName,
                            filename: sanitizeDownloadFilename(`${baseName}_${qLabel}`, activeItem.format || 'mp4'),
                            quality: qLabel,
                            format: activeItem.format || 'mp4',
                            sizeBytes: activeItem.size_bytes || 0,
                            sizeFormatted: activeItem.size_formatted || '',
                            button: playerDownloadBtn,
                        });
                    }
                },
            });
        }
        return proPlayer;
    }

    const platformCardsGrid = document.getElementById('platformCardsGrid');
    const platformDrawer = document.getElementById('platformDrawer');
    const platformDrawerTitle = document.getElementById('platformDrawerTitle');
    const platformDrawerList = document.getElementById('platformDrawerList');
    const closeDrawerBtn = document.getElementById('closeDrawerBtn');
    const recentPlayedList = document.getElementById('recentPlayedList');
    const recentDownloadedList = document.getElementById('recentDownloadedList');

    const downloadManagerModal = document.getElementById('downloadManagerModal');
    const downloadManagerHeader = document.getElementById('downloadManagerHeader');
    const downloadManagerList = document.getElementById('downloadManagerList');
    const dlmSummaryPill = document.getElementById('dlmSummaryPill');
    const dlmFooterText = document.getElementById('dlmFooterText');
    const dlmTotalSpeed = document.getElementById('dlmTotalSpeed');
    const dlmClearBtn = document.getElementById('dlmClearBtn');
    const dlmPauseAllBtn = document.getElementById('dlmPauseAllBtn');
    const dlmMinimizeBtn = document.getElementById('dlmMinimizeBtn');
    const dlmCloseBtn = document.getElementById('dlmCloseBtn');
    const dlmNotifyBtn = document.getElementById('dlmNotifyBtn');
    const dlmBgHint = document.getElementById('dlmBgHint');
    const dlBgPill = document.getElementById('dlBgPill');
    const dlBgDot = document.getElementById('dlBgDot');
    const dlBgPillText = document.getElementById('dlBgPillText');
    const dlBgPillBar = document.getElementById('dlBgPillBar');
    const dlBgPillMeta = document.getElementById('dlBgPillMeta');
    const openDownloadManagerBtn = document.getElementById('openDownloadManagerBtn');
    const topbarDlCount = document.getElementById('topbarDlCount');

    const DOWNLOAD_ICON_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
    const downloadJobs = new Map();
    let downloadJobSeq = 0;
    let playerDownloadMeta = null;

    const apiKeyRequired = {{ $apiKeyRequired ? 'true' : 'false' }};
    const requireHumanVerify = {{ $requireHumanVerify ? 'true' : 'false' }};
    const ffmpegStatus = @json($ffmpegStatus ?? ['mode' => 'unavailable', 'browser_wasm_ready' => false, 'server_ready' => false]);
    const ffmpegBaseCandidates = Array.from(new Set([
        @json(rtrim(asset('vendor/ffmpeg'), '/')),
        '/vendor/ffmpeg',
        '/public/vendor/ffmpeg',
    ]));
    let browserFfmpegPromise = null;
    let resolvedFfmpegBase = null;
    let dlmNotifyEnabled = localStorage.getItem('hoa_dl_notify') === '1';
    let humanToken = @json($humanChallenge['token'] ?? null);
    let humanPass = sessionStorage.getItem('terabox_human_pass') || null;
    let historyState = @json($activitySummary);
    let activeDrawerPlatform = null;

    let selectedPlatform = 'auto';
    let currentShareUrl = '';
    let currentDir = '/';
    let currentData = null;

    if (localStorage.getItem('terabox_landing_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        sbCollapseBtn.innerHTML = '&#187;';
    }
    sbCollapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const c = sidebar.classList.contains('collapsed');
        sbCollapseBtn.innerHTML = c ? '&#187;' : '&#171;';
        localStorage.setItem('terabox_landing_sb_collapsed', c ? '1' : '0');
    });

    function closeMobile() {
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }
    mobileMenuBtn.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('mobile-open');
        sbBackdrop.classList.toggle('open', isOpen);
        mobileMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        document.body.style.overflow = isOpen ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', closeMobile);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            closeMobile();
        }
    });

    if (pasteUrlBtn) {
        pasteUrlBtn.addEventListener('click', async () => {
            try {
                const clip = (await navigator.clipboard.readText()).trim();
                if (clip) {
                    urlInput.value = clip;
                    urlInput.focus();
                    pasteUrlBtn.textContent = 'Pasted ✓';
                    setTimeout(() => { pasteUrlBtn.textContent = 'Paste'; }, 1400);
                    return;
                }
            } catch {
                // Clipboard permission denied on insecure context; focus input for manual paste
            }
            urlInput.focus();
        });
    }

    function setPlatform(key) {
        selectedPlatform = key;
        const targetBtn = document.querySelector(`.plat-btn[data-platform="${key}"]`);
        platButtons.forEach((b) => b.classList.toggle('active', b.dataset.platform === key));
        quickChips.forEach((c) => c.classList.toggle('active', c.dataset.chipPlatform === key));
        if (targetBtn) {
            urlInput.placeholder = targetBtn.dataset.placeholder || '';
            activePlatformBadge.textContent = 'Platform: ' + targetBtn.querySelector('.sb-label').textContent;
        }
        pwdInput.style.display = (key === 'auto' || key === 'terabox') ? '' : 'none';
        closeMobile();
    }

    platButtons.forEach((btn) => btn.addEventListener('click', () => setPlatform(btn.dataset.platform)));
    quickChips.forEach((chip) => chip.addEventListener('click', () => setPlatform(chip.dataset.chipPlatform)));

    const savedKey = localStorage.getItem('terabox_api_key');
    if (savedKey && apiKeyInput && apiKeyRequired) {
        apiKeyInput.value = savedKey;
    } else if (!apiKeyRequired) {
        localStorage.removeItem('terabox_api_key');
    }
    if (apiKeyInput) {
        apiKeyInput.addEventListener('change', () => {
            const v = apiKeyInput.value.trim();
            if (v) localStorage.setItem('terabox_api_key', v);
            else localStorage.removeItem('terabox_api_key');
        });
    }
    if (clearApiKeyBtn && apiKeyInput) {
        clearApiKeyBtn.addEventListener('click', () => {
            apiKeyInput.value = '';
            localStorage.removeItem('terabox_api_key');
        });
    }

    optionsToggle.addEventListener('click', () => optionsGrid.classList.toggle('open'));

    closePlayerBtn.addEventListener('click', () => {
        if (proPlayer) proPlayer.stop();
        playerWrap.classList.remove('active');
        if (playerIdleBanner) playerIdleBanner.classList.remove('hidden');
    });

    if (playerIdleBanner) {
        const launchFirstPlayable = () => {
            if (!currentData) return;
            const list = (currentData.video_qualities || []).filter((q) => q && (q.stream_url || q.hls_url));
            if (list.length > 0) {
                const first = list[0];
                playStream(
                    currentData.metadata?.title || 'Video',
                    appendCustomParams(first.hls_url || first.stream_url),
                    appendCustomParams(first.download_url || first.stream_url),
                    currentData.metadata?.thumbnail,
                    first.quality || 'original',
                    first.format || 'mp4',
                    first.size_bytes || 0,
                    first.size_formatted || ''
                );
            }
        };
        playerIdleBanner.addEventListener('click', launchFirstPlayable);
        playerIdleBanner.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                launchFirstPlayable();
            }
        });
    }

    if (copyEmbedBtn) {
        copyEmbedBtn.addEventListener('click', async () => {
            if (!activeEmbedHtml) return;
            try {
                await navigator.clipboard.writeText(activeEmbedHtml);
                copyEmbedBtn.textContent = 'Copied!';
                setTimeout(() => { copyEmbedBtn.textContent = 'Copy Iframe'; }, 1400);
            } catch {}
        });
    }

    closeDrawerBtn.addEventListener('click', () => {
        activeDrawerPlatform = null;
        platformDrawer.classList.remove('active');
        renderHistorySections(historyState);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        currentShareUrl = urlInput.value.trim();
        currentDir = '/';
        await resolveMedia(currentShareUrl, '/');
    });

    function showAlert(message, type = 'error') {
        alertBox.className = `alert ${type}`;
        alertBox.textContent = message;
    }
    function clearAlert() {
        alertBox.className = 'alert';
        alertBox.textContent = '';
    }

    function appendCustomParams(rawUrl) {
        if (!rawUrl) return '#';
        const url = new URL(rawUrl, window.location.origin);
        const cookieVal = cookieInput ? cookieInput.value.trim() : '';
        if (cookieVal && selectedPlatform === 'terabox') {
            url.searchParams.set('cookie', cookieVal);
        }
        return url.toString();
    }

    async function trackActivity(actionType, overrides = {}) {
        if (!currentData && !overrides.source_url) return;
        const payload = {
            platform: overrides.platform || currentData?.platform || 'terabox',
            platform_label: overrides.platform_label || currentData?.platform_label || 'TeraBox',
            action_type: actionType,
            title: overrides.title || currentData?.metadata?.title || 'Untitled Video',
            source_url: overrides.source_url || currentShareUrl,
            thumbnail: overrides.thumbnail ?? currentData?.metadata?.thumbnail ?? null,
            quality: overrides.quality ?? 'original',
            format: overrides.format ?? 'mp4',
            size_formatted: overrides.size_formatted ?? currentData?.metadata?.size_formatted ?? null,
            duration_formatted: overrides.duration_formatted ?? currentData?.metadata?.duration_formatted ?? null,
        };
        try {
            const res = await fetch('/api/media/activity', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success && json.history) {
                historyState = json.history;
                renderHistorySections(historyState);
            }
        } catch {
            // Non-blocking activity log
        }
    }

    function formatBytes(bytes) {
        const value = Number(bytes);
        if (!Number.isFinite(value) || value <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        let i = 0;
        let num = value;
        while (num >= 1024 && i < units.length - 1) {
            num /= 1024;
            i += 1;
        }
        return (num >= 100 || i === 0 ? num.toFixed(0) : num.toFixed(2)) + ' ' + units[i];
    }

    function formatSpeed(bytesPerSec) {
        const value = Number(bytesPerSec);
        if (!Number.isFinite(value) || value <= 0) return '0 B/s';
        return formatBytes(value) + '/s';
    }

    function formatEta(seconds) {
        const sec = Math.ceil(Number(seconds));
        if (!Number.isFinite(sec) || sec <= 0) return 'finishing...';
        if (sec < 60) return `~${sec}s left`;
        const mins = Math.floor(sec / 60);
        const rem = sec % 60;
        if (mins < 60) return `~${mins}m ${rem}s left`;
        const hrs = Math.floor(mins / 60);
        return `~${hrs}h ${mins % 60}m left`;
    }

    function sanitizeDownloadFilename(rawName, fallbackExt = 'mp4') {
        const base = String(rawName || 'media_file').replace(/[\\/:*?"<>|\r\n]+/g, '_').trim() || 'media_file';
        if (/\.[a-z0-9]{2,5}$/i.test(base)) {
            return base;
        }
        const cleanExt = String(fallbackExt || 'mp4').replace(/[^a-z0-9]/gi, '').toLowerCase() || 'mp4';
        return `${base}.${cleanExt}`;
    }

    function extractFilenameFromDisposition(disposition) {
        if (!disposition) return null;
        const utfMatch = disposition.match(/filename\*=UTF-8''([^;\r\n]+)/i);
        if (utfMatch && utfMatch[1]) {
            try {
                return decodeURIComponent(utfMatch[1].replace(/['"]/g, '').trim());
            } catch {
                // fallback below
            }
        }
        const plainMatch = disposition.match(/filename="?([^";\r\n]+)"?/i);
        return plainMatch && plainMatch[1] ? plainMatch[1].trim() : null;
    }

    function triggerBrowserBlobDownload(blobUrl, filename) {
        const tempLink = document.createElement('a');
        tempLink.href = blobUrl;
        tempLink.download = filename;
        tempLink.style.display = 'none';
        document.body.appendChild(tempLink);
        tempLink.click();
        tempLink.remove();
    }

    function setDownloadButtonState(btn, state, percent = 0) {
        if (!btn) return;
        const labelEl = btn.querySelector('.dl-btn-label');
        const defaultText = btn.dataset.defaultLabel || 'Download';
        btn.classList.remove('is-downloading', 'is-done');
        if (state === 'downloading') {
            btn.classList.add('is-downloading');
            if (labelEl) {
                labelEl.textContent = percent > 0 ? `${Math.round(percent)}%` : 'Starting...';
            }
        } else if (state === 'done') {
            btn.classList.add('is-done');
            if (labelEl) labelEl.textContent = 'Saved ✓';
            setTimeout(() => {
                if (!btn.classList.contains('is-downloading')) {
                    btn.classList.remove('is-done');
                    if (labelEl) labelEl.textContent = defaultText;
                }
            }, 2200);
        } else {
            if (labelEl) labelEl.textContent = defaultText;
        }
    }

    function createDownloadButton(opts) {
        const btn = document.createElement('a');
        btn.className = 'btn btn-success btn-sm btn-dl';
        btn.href = opts.url || '#';
        btn.rel = 'noopener';
        const label = opts.label || 'Download';
        btn.dataset.defaultLabel = label;
        btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label"></span>`;
        btn.querySelector('.dl-btn-label').textContent = label;
        btn.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            e.preventDefault();
            startManagedDownload({ ...opts, button: btn });
        });
        return btn;
    }

    function clampDownloadModalPosition() {
        if (!downloadManagerModal.classList.contains('active')) return;
        if (!downloadManagerModal.style.left || !downloadManagerModal.style.top) return;
        const rect = downloadManagerModal.getBoundingClientRect();
        const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
        const maxTop = Math.max(8, window.innerHeight - rect.height - 8);
        const left = Math.min(Math.max(8, parseFloat(downloadManagerModal.style.left) || 8), maxLeft);
        const top = Math.min(Math.max(8, parseFloat(downloadManagerModal.style.top) || 8), maxTop);
        downloadManagerModal.style.left = `${left}px`;
        downloadManagerModal.style.top = `${top}px`;
    }

    (function enableDownloadModalDrag() {
        let dragging = false;
        let offsetX = 0;
        let offsetY = 0;

        function startDrag(clientX, clientY, target) {
            if (target.closest('button, a, input, select')) return;
            const rect = downloadManagerModal.getBoundingClientRect();
            downloadManagerModal.style.right = 'auto';
            downloadManagerModal.style.bottom = 'auto';
            downloadManagerModal.style.left = `${rect.left}px`;
            downloadManagerModal.style.top = `${rect.top}px`;
            offsetX = clientX - rect.left;
            offsetY = clientY - rect.top;
            dragging = true;
            downloadManagerHeader.classList.add('dragging');
        }

        function moveDrag(clientX, clientY) {
            if (!dragging) return;
            const rect = downloadManagerModal.getBoundingClientRect();
            const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
            const maxTop = Math.max(8, window.innerHeight - rect.height - 8);
            const nextLeft = Math.min(Math.max(8, clientX - offsetX), maxLeft);
            const nextTop = Math.min(Math.max(8, clientY - offsetY), maxTop);
            downloadManagerModal.style.left = `${nextLeft}px`;
            downloadManagerModal.style.top = `${nextTop}px`;
        }

        function endDrag() {
            if (!dragging) return;
            dragging = false;
            downloadManagerHeader.classList.remove('dragging');
            try {
                if (downloadManagerModal.style.left && downloadManagerModal.style.top) {
                    localStorage.setItem('hoa_dlm_pos', JSON.stringify({
                        left: downloadManagerModal.style.left,
                        top: downloadManagerModal.style.top,
                    }));
                }
            } catch {}
        }

        try {
            const savedPos = JSON.parse(localStorage.getItem('hoa_dlm_pos') || 'null');
            if (savedPos && savedPos.left && savedPos.top) {
                downloadManagerModal.style.right = 'auto';
                downloadManagerModal.style.bottom = 'auto';
                downloadManagerModal.style.left = savedPos.left;
                downloadManagerModal.style.top = savedPos.top;
            }
        } catch {}

        downloadManagerHeader.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return;
            startDrag(e.clientX, e.clientY, e.target);
        });
        document.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
        document.addEventListener('mouseup', endDrag);

        downloadManagerHeader.addEventListener('touchstart', (e) => {
            const touch = e.touches[0];
            if (!touch) return;
            startDrag(touch.clientX, touch.clientY, e.target);
        }, { passive: true });
        document.addEventListener('touchmove', (e) => {
            if (!dragging) return;
            const touch = e.touches[0];
            if (touch) moveDrag(touch.clientX, touch.clientY);
        }, { passive: true });
        document.addEventListener('touchend', endDrag);
        window.addEventListener('resize', clampDownloadModalPosition);
    })();

    function updateNotifyBtnUi() {
        if (!dlmNotifyBtn) return;
        const supported = typeof Notification !== 'undefined';
        if (!supported) {
            dlmNotifyBtn.style.display = 'none';
            return;
        }
        const active = dlmNotifyEnabled && Notification.permission === 'granted';
        dlmNotifyBtn.textContent = active ? 'Alerts On' : 'Bell';
        dlmNotifyBtn.style.borderColor = active ? 'rgba(52, 211, 153, 0.5)' : '';
        dlmNotifyBtn.style.color = active ? '#6ee7b7' : '';
    }

    function maybeNotifyBackgroundComplete(title, body) {
        if (!dlmNotifyEnabled || !document.hidden) return;
        if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return;
        try {
            new Notification(title, { body });
        } catch {}
    }

    window.addEventListener('beforeunload', (e) => {
        let hasActiveOrPaused = false;
        for (const job of downloadJobs.values()) {
            if (job.status === 'downloading' || (job.status === 'paused' && (job.receivedBytes || 0) > 0)) {
                hasActiveOrPaused = true;
                break;
            }
        }
        if (hasActiveOrPaused) {
            e.preventDefault();
            e.returnValue = 'Downloads or FFmpeg conversions are still active or paused in the background.';
            return e.returnValue;
        }
    });

    function refreshDownloadManagerSummary() {
        let activeCount = 0;
        let pausedCount = 0;
        let convertingCount = 0;
        let doneCount = 0;
        let errorCount = 0;
        let totalSpeed = 0;
        let pctSum = 0;
        for (const job of downloadJobs.values()) {
            if (job.status === 'downloading') {
                activeCount += 1;
                totalSpeed += job.speedBps || 0;
                pctSum += Math.max(0, Math.min(100, Number(job.progressPct) || 0));
                if (job.stage === 'converting' || job.stage === 'loading_ffmpeg') {
                    convertingCount += 1;
                }
            } else if (job.status === 'paused') {
                pausedCount += 1;
            } else if (job.status === 'done') {
                doneCount += 1;
            } else if (job.status === 'error') {
                errorCount += 1;
            }
        }
        const totalJobs = downloadJobs.size;
        const avgPct = activeCount > 0 ? Math.round(pctSum / activeCount) : (doneCount > 0 ? 100 : 0);

        if (dlmPauseAllBtn) {
            const hasPausable = Array.from(downloadJobs.values()).some((j) => j.status === 'downloading' && typeof j.pause === 'function');
            const hasResumable = Array.from(downloadJobs.values()).some((j) => j.status === 'paused' && typeof j.resume === 'function');
            if (hasPausable) {
                dlmPauseAllBtn.style.display = 'inline-flex';
                dlmPauseAllBtn.textContent = 'Pause All';
            } else if (hasResumable) {
                dlmPauseAllBtn.style.display = 'inline-flex';
                dlmPauseAllBtn.textContent = 'Resume All';
            } else {
                dlmPauseAllBtn.style.display = 'none';
            }
        }

        const pillParts = [];
        if (activeCount > 0) pillParts.push(convertingCount > 0 ? `${activeCount} active (${convertingCount} FFmpeg)` : `${activeCount} active`);
        if (pausedCount > 0) pillParts.push(`${pausedCount} paused`);
        dlmSummaryPill.textContent = pillParts.length > 0 ? pillParts.join(' • ') : `${doneCount} done`;
        dlmTotalSpeed.textContent = activeCount > 0
            ? (totalSpeed > 0 ? formatSpeed(totalSpeed) : (convertingCount > 0 ? 'WASM CPU' : 'Connecting...'))
            : (pausedCount > 0 ? 'Paused' : 'Idle');
        dlmFooterText.textContent = totalJobs > 0
            ? `${totalJobs} ${totalJobs === 1 ? 'task' : 'tasks'} • Multi-download ready`
            : 'Drag header to move window';
        if (dlmBgHint) {
            dlmBgHint.textContent = activeCount > 0 ? `${avgPct}% overall` : (pausedCount > 0 ? `${pausedCount} paused` : 'Idle');
        }

        if (totalJobs > 0) {
            openDownloadManagerBtn.style.display = 'inline-flex';
            topbarDlCount.textContent = activeCount > 0
                ? `${activeCount} active • ${avgPct}%`
                : (pausedCount > 0 ? `${pausedCount} paused` : String(totalJobs));
            const modalHidden = !downloadManagerModal.classList.contains('active');
            dlBgPill.classList.toggle('active', modalHidden);
            dlBgDot.className = 'dl-bg-dot ' + (activeCount > 0 ? 'working' : (pausedCount > 0 ? 'working' : (errorCount > 0 && doneCount === 0 ? 'error' : 'done')));
            dlBgPillText.textContent = activeCount > 0
                ? (convertingCount > 0 ? `Converting ${avgPct}%` : `${activeCount} running • ${avgPct}%`)
                : (pausedCount > 0 ? `${pausedCount} paused` : `${doneCount} done`);
            dlBgPillBar.style.width = `${avgPct}%`;
            dlBgPillMeta.textContent = activeCount > 0
                ? (totalSpeed > 0 ? formatSpeed(totalSpeed) : 'FFmpeg')
                : (pausedCount > 0 ? 'Resume' : 'Open');
        } else {
            openDownloadManagerBtn.style.display = 'none';
            dlBgPill.classList.remove('active');
            downloadManagerModal.classList.remove('active');
        }
    }

    function openDownloadManager(expand = true) {
        downloadManagerModal.classList.add('active');
        dlBgPill.classList.remove('active');
        if (expand) {
            downloadManagerModal.classList.remove('minimized');
            dlmMinimizeBtn.textContent = '_';
        }
        clampDownloadModalPosition();
    }

    updateNotifyBtnUi();
    if (dlmNotifyBtn) {
        dlmNotifyBtn.addEventListener('click', async () => {
            if (typeof Notification === 'undefined') return;
            if (Notification.permission === 'granted') {
                dlmNotifyEnabled = !dlmNotifyEnabled;
                localStorage.setItem('hoa_dl_notify', dlmNotifyEnabled ? '1' : '0');
                updateNotifyBtnUi();
                return;
            }
            const perm = await Notification.requestPermission();
            dlmNotifyEnabled = perm === 'granted';
            localStorage.setItem('hoa_dl_notify', dlmNotifyEnabled ? '1' : '0');
            updateNotifyBtnUi();
        });
    }
    dlBgPill.addEventListener('click', () => openDownloadManager(true));
    openDownloadManagerBtn.addEventListener('click', () => openDownloadManager(true));
    dlmMinimizeBtn.addEventListener('click', () => {
        const min = downloadManagerModal.classList.toggle('minimized');
        dlmMinimizeBtn.textContent = min ? '□' : '_';
        clampDownloadModalPosition();
    });
    dlmCloseBtn.addEventListener('click', () => {
        // Hide popup ONLY — active downloads & FFmpeg conversions continue in the background.
        downloadManagerModal.classList.remove('active');
        refreshDownloadManagerSummary();
    });
    if (dlmPauseAllBtn) {
        dlmPauseAllBtn.addEventListener('click', () => {
            const pausable = Array.from(downloadJobs.values()).filter((j) => j.status === 'downloading' && typeof j.pause === 'function');
            if (pausable.length > 0) {
                pausable.forEach((j) => j.pause());
            } else {
                Array.from(downloadJobs.values())
                    .filter((j) => j.status === 'paused' && typeof j.resume === 'function')
                    .forEach((j) => j.resume());
            }
            refreshDownloadManagerSummary();
        });
    }
    dlmClearBtn.addEventListener('click', () => {
        for (const [id, job] of downloadJobs.entries()) {
            if (job.status !== 'downloading' && job.status !== 'paused') {
                if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                job.el.remove();
                downloadJobs.delete(id);
            }
        }
        refreshDownloadManagerSummary();
    });

    async function startManagedDownload(opts) {
        const url = opts?.url;
        if (!url || url === '#') {
            showAlert('Download URL is not available for this item.', 'error');
            return;
        }

        const jobId = ++downloadJobSeq;
        const filename = sanitizeDownloadFilename(opts.filename || opts.title || 'media', opts.format || 'mp4');
        const qualityLabel = opts.quality ? String(opts.quality).toUpperCase() : 'ORIGINAL';
        const formatLabel = opts.format ? String(opts.format).toUpperCase() : 'MP4';
        const knownTotalBytes = Number(opts.sizeBytes) > 0 ? Number(opts.sizeBytes) : 0;

        const itemEl = document.createElement('div');
        itemEl.className = 'dlm-item';
        itemEl.innerHTML = `
            <div class="dlm-item-top">
                <div class="dlm-file-meta">
                    <div class="dlm-file-name"></div>
                    <div class="dlm-file-tags">
                        <span class="dlm-tag"></span>
                    </div>
                </div>
                <span class="dlm-status-pill downloading">Connecting...</span>
            </div>
            <div class="dlm-progress-track">
                <div class="dlm-progress-fill indeterminate"></div>
            </div>
            <div class="dlm-stats">
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Speed</span>
                    <span class="dlm-stat-val speed" data-field="speed">0 B/s</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Downloaded</span>
                    <span class="dlm-stat-val" data-field="size">0 B / ${knownTotalBytes ? formatBytes(knownTotalBytes) : (opts.sizeFormatted || 'Checking...')}</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Progress</span>
                    <span class="dlm-stat-val" data-field="pct">0%</span>
                </div>
            </div>
            <div class="dlm-item-foot">
                <span class="dlm-eta" data-field="eta">Connecting to stream...</span>
                <div class="dlm-item-actions"></div>
            </div>
        `;

        const nameEl = itemEl.querySelector('.dlm-file-name');
        const tagEl = itemEl.querySelector('.dlm-tag');
        const statusEl = itemEl.querySelector('.dlm-status-pill');
        const fillEl = itemEl.querySelector('.dlm-progress-fill');
        const speedEl = itemEl.querySelector('[data-field="speed"]');
        const sizeEl = itemEl.querySelector('[data-field="size"]');
        const pctEl = itemEl.querySelector('[data-field="pct"]');
        const etaEl = itemEl.querySelector('[data-field="eta"]');
        const ffmpegLabelEl = itemEl.querySelector('[data-field="ffmpeg-label"]');
        const ffmpegPctEl = itemEl.querySelector('[data-field="ffmpeg-pct"]');
        const ffmpegFillEl = itemEl.querySelector('[data-field="ffmpeg-fill"]');
        const actionsEl = itemEl.querySelector('.dlm-item-actions');

        nameEl.textContent = filename;
        nameEl.title = filename;
        tagEl.textContent = `${qualityLabel} • ${formatLabel}`;

        const job = {
            id: jobId,
            el: itemEl,
            status: 'downloading',
            stage: 'downloading',
            progressPct: 0,
            speedBps: 0,
            receivedBytes: 0,
            blobUrl: null,
            abortController: null,
            pause: null,
            resume: null,
        };
        downloadJobs.set(jobId, job);
        downloadManagerList.prepend(itemEl);
        openDownloadManager(true);
        refreshDownloadManagerSummary();
        setDownloadButtonState(opts.button, 'downloading', 0);

        const startedAt = performance.now();
        let lastUiTick = startedAt;
        let lastSampleBytes = 0;
        let smoothedSpeed = 0;
        let receivedBytes = 0;
        let totalBytes = knownTotalBytes;
        let chunks = [];
        let contentType = 'application/octet-stream';
        let finalFilename = filename;
        let userPaused = false;
        let userCancelled = false;

        function renderProgress(force = false) {
            const now = performance.now();
            const dtMs = now - lastUiTick;
            if (!force && dtMs < 160) return;

            const dtSec = Math.max(dtMs / 1000, 0.05);
            const deltaBytes = Math.max(0, receivedBytes - lastSampleBytes);
            const instantBps = deltaBytes / dtSec;
            smoothedSpeed = smoothedSpeed > 0
                ? (smoothedSpeed * 0.65 + instantBps * 0.35)
                : instantBps;

            lastUiTick = now;
            lastSampleBytes = receivedBytes;
            job.speedBps = smoothedSpeed;
            job.receivedBytes = receivedBytes;

            speedEl.textContent = formatSpeed(smoothedSpeed);
            const effectiveTotal = totalBytes > 0
                ? (receivedBytes > totalBytes ? receivedBytes : totalBytes)
                : 0;
            const totalText = effectiveTotal > 0
                ? ((receivedBytes > totalBytes ? '~' : '') + formatBytes(effectiveTotal))
                : (opts.sizeFormatted || 'Unknown');
            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${totalText}`;

            if (totalBytes > 0) {
                const cappedPct = receivedBytes > totalBytes ? 99.0 : Math.min(99.5, (receivedBytes / totalBytes) * 100);
                job.progressPct = cappedPct;
                fillEl.classList.remove('indeterminate');
                fillEl.style.width = `${cappedPct.toFixed(1)}%`;
                pctEl.textContent = `${cappedPct.toFixed(1)}%`;
                const remainingBytes = Math.max(0, totalBytes - receivedBytes);
                etaEl.textContent = receivedBytes > totalBytes
                    ? 'Finalizing stream...'
                    : (smoothedSpeed > 0 ? formatEta(remainingBytes / smoothedSpeed) : 'Calculating ETA...');
                setDownloadButtonState(opts.button, 'downloading', cappedPct);
            } else {
                fillEl.classList.add('indeterminate');
                pctEl.textContent = formatBytes(receivedBytes);
                etaEl.textContent = smoothedSpeed > 0 ? `Streaming at ${formatSpeed(smoothedSpeed)}` : 'Receiving stream...';
            }
            refreshDownloadManagerSummary();
        }

        function renderActiveActions() {
            actionsEl.innerHTML = '';
            const pauseBtn = document.createElement('button');
            pauseBtn.type = 'button';
            pauseBtn.className = 'dlm-icon-btn';
            pauseBtn.textContent = 'Pause';
            pauseBtn.onclick = () => job.pause();

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'dlm-icon-btn';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.onclick = () => {
                userPaused = false;
                userCancelled = true;
                job.abortController?.abort();
            };
            actionsEl.appendChild(pauseBtn);
            actionsEl.appendChild(cancelBtn);
        }

        function renderPausedActions() {
            actionsEl.innerHTML = '';
            const resumeBtn = document.createElement('button');
            resumeBtn.type = 'button';
            resumeBtn.className = 'dlm-icon-btn';
            resumeBtn.style.borderColor = 'rgba(52, 211, 153, 0.5)';
            resumeBtn.style.color = '#6ee7b7';
            resumeBtn.textContent = 'Resume';
            resumeBtn.onclick = () => job.resume();

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'dlm-icon-btn';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.onclick = () => {
                userCancelled = true;
                chunks = [];
                receivedBytes = 0;
                job.receivedBytes = 0;
                job.status = 'cancelled';
                job.stage = 'cancelled';
                itemEl.classList.add('is-error');
                statusEl.className = 'dlm-status-pill cancelled';
                statusEl.textContent = 'Cancelled';
                etaEl.textContent = 'Stopped by user';
                actionsEl.innerHTML = '';
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(removeBtn);
                setDownloadButtonState(opts.button, 'idle', 0);
                refreshDownloadManagerSummary();
            };
            actionsEl.appendChild(resumeBtn);
            actionsEl.appendChild(cancelBtn);
        }

        async function runDownloadLoop() {
            userPaused = false;
            userCancelled = false;
            const controller = new AbortController();
            job.abortController = controller;
            job.status = 'downloading';
            job.stage = 'downloading';
            itemEl.classList.remove('is-error');
            statusEl.className = 'dlm-status-pill downloading';
            statusEl.textContent = receivedBytes > 0 ? 'Resuming...' : 'Connecting...';
            renderActiveActions();
            refreshDownloadManagerSummary();

            const resumeOffset = receivedBytes;
            const reqHeaders = {};
            if (resumeOffset > 0) {
                reqHeaders['Range'] = `bytes=${resumeOffset}-`;
            }

            try {
                const res = await fetch(url, { headers: reqHeaders, signal: controller.signal });
                const ct = (res.headers.get('content-type') || '').toLowerCase();

                if (!res.ok || ct.includes('application/json')) {
                    let errMsg = `HTTP ${res.status}`;
                    try {
                        const errJson = await res.json();
                        errMsg = errJson.error || errJson.message || errMsg;
                    } catch {}
                    throw new Error(errMsg);
                }

                // If server ignored Range (sent 200 instead of 206), restart cleanly so file isn't corrupted
                if (resumeOffset > 0 && res.status === 200) {
                    chunks = [];
                    receivedBytes = 0;
                    job.receivedBytes = 0;
                    etaEl.textContent = 'Server restarted stream from 0% (no Range support)';
                }

                if (ct) contentType = ct;

                const contentRange = res.headers.get('content-range') || '';
                const rangeMatch = contentRange.match(/\/(\d+)$/);
                if (rangeMatch && Number(rangeMatch[1]) > 0) {
                    totalBytes = Number(rangeMatch[1]);
                } else if (res.status === 200) {
                    const headerTotal = Number(res.headers.get('x-total-bytes') || res.headers.get('content-length') || 0);
                    if (Number.isFinite(headerTotal) && headerTotal > 0) {
                        totalBytes = headerTotal;
                    }
                }

                const serverFilename = extractFilenameFromDisposition(res.headers.get('content-disposition'));
                if (serverFilename) {
                    finalFilename = sanitizeDownloadFilename(serverFilename, opts.format || 'mp4');
                    nameEl.textContent = finalFilename;
                    nameEl.title = finalFilename;
                }

                statusEl.textContent = 'Downloading';
                lastUiTick = performance.now();
                lastSampleBytes = receivedBytes;
                smoothedSpeed = 0;

                if (totalBytes > 0) {
                    fillEl.classList.remove('indeterminate');
                    renderProgress(true);
                }

                if (res.body && typeof res.body.getReader === 'function') {
                    const reader = res.body.getReader();
                    while (true) {
                        const { done, value } = await reader.read();
                        if (done) break;
                        if (value && value.byteLength > 0) {
                            chunks.push(value);
                            receivedBytes += value.byteLength;
                            renderProgress(false);
                        }
                    }
                } else {
                    const buf = await res.arrayBuffer();
                    chunks.push(new Uint8Array(buf));
                    receivedBytes += buf.byteLength;
                    renderProgress(true);
                }

                if (receivedBytes <= 0) {
                    throw new Error('Upstream returned 0 bytes.');
                }

                if (totalBytes <= 0) {
                    totalBytes = receivedBytes;
                }

                const elapsedSec = Math.max((performance.now() - startedAt) / 1000, 0.1);
                const avgSpeed = receivedBytes / elapsedSec;
                const blob = new Blob(chunks, { type: contentType || 'application/octet-stream' });
                const blobUrl = URL.createObjectURL(blob);

                job.status = 'done';
                job.stage = 'done';
                job.progressPct = 100;
                job.speedBps = 0;
                job.blobUrl = blobUrl;
                chunks = [];

                itemEl.classList.add('is-done');
                statusEl.className = 'dlm-status-pill done';
                statusEl.textContent = 'Completed';
                fillEl.classList.remove('indeterminate');
                fillEl.style.width = '100%';
                speedEl.textContent = `${formatSpeed(avgSpeed)} avg`;
                sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(totalBytes)}`;
                pctEl.textContent = '100%';
                etaEl.textContent = `Saved in ${elapsedSec.toFixed(1)}s`;

                actionsEl.innerHTML = '';
                const saveAgainBtn = document.createElement('button');
                saveAgainBtn.type = 'button';
                saveAgainBtn.className = 'dlm-icon-btn';
                saveAgainBtn.textContent = 'Save File';
                saveAgainBtn.onclick = () => triggerBrowserBlobDownload(blobUrl, finalFilename);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.title = 'Remove';
                removeBtn.onclick = () => {
                    if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };

                actionsEl.appendChild(saveAgainBtn);
                actionsEl.appendChild(removeBtn);

                triggerBrowserBlobDownload(blobUrl, finalFilename);
                maybeNotifyBackgroundComplete('Download completed', finalFilename);
                setDownloadButtonState(opts.button, 'done', 100);
                refreshDownloadManagerSummary();

                trackActivity('downloaded', {
                    title: opts.title || finalFilename,
                    quality: opts.quality || 'original',
                    format: opts.format || 'mp4',
                    size_formatted: opts.sizeFormatted || formatBytes(receivedBytes),
                });
            } catch (err) {
                if (userPaused) {
                    job.status = 'paused';
                    job.stage = 'paused';
                    job.speedBps = 0;
                    job.receivedBytes = receivedBytes;
                    statusEl.className = 'dlm-status-pill paused';
                    statusEl.textContent = 'Paused';
                    fillEl.classList.remove('indeterminate');
                    speedEl.textContent = '0 B/s';
                    etaEl.textContent = `Paused at ${formatBytes(receivedBytes)} — click Resume to continue`;
                    renderPausedActions();
                    refreshDownloadManagerSummary();
                    return;
                }

                const isAborted = userCancelled || err?.name === 'AbortError';
                job.status = isAborted ? 'cancelled' : 'error';
                job.stage = job.status;
                job.speedBps = 0;

                itemEl.classList.add('is-error');
                statusEl.className = `dlm-status-pill ${isAborted ? 'cancelled' : 'error'}`;
                statusEl.textContent = isAborted ? 'Cancelled' : 'Failed';
                fillEl.classList.remove('indeterminate');
                speedEl.textContent = '0 B/s';
                etaEl.textContent = isAborted ? 'Stopped by user' : (err?.message || 'Download failed');

                actionsEl.innerHTML = '';
                if (!isAborted && receivedBytes > 0) {
                    const resumeBtn = document.createElement('button');
                    resumeBtn.type = 'button';
                    resumeBtn.className = 'dlm-icon-btn';
                    resumeBtn.style.borderColor = 'rgba(52, 211, 153, 0.5)';
                    resumeBtn.style.color = '#6ee7b7';
                    resumeBtn.textContent = 'Resume';
                    resumeBtn.onclick = () => job.resume();
                    actionsEl.appendChild(resumeBtn);
                }

                const retryBtn = document.createElement('button');
                retryBtn.type = 'button';
                retryBtn.className = 'dlm-icon-btn';
                retryBtn.textContent = receivedBytes > 0 && !isAborted ? 'Restart' : 'Retry';
                retryBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                    startManagedDownload(opts);
                };
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(retryBtn);
                actionsEl.appendChild(removeBtn);

                setDownloadButtonState(opts.button, 'idle', 0);
                refreshDownloadManagerSummary();
                if (!isAborted) {
                    showAlert(`Download error (${filename}): ${err?.message || 'Request failed'}`, 'error');
                }
            }
        }

        job.pause = () => {
            if (job.status !== 'downloading') return;
            userPaused = true;
            job.abortController?.abort();
        };
        job.resume = () => {
            if (job.status !== 'paused' && job.status !== 'error') return;
            runDownloadLoop();
        };

        await runDownloadLoop();
    }

    function loadScriptOnce(src) {
        return new Promise((resolve, reject) => {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing && window.FFmpegWASM && typeof window.FFmpegWASM.FFmpeg === 'function') {
                resolve();
                return;
            }
            if (existing) {
                existing.remove();
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => {
                if (window.FFmpegWASM && typeof window.FFmpegWASM.FFmpeg === 'function') {
                    resolve();
                } else {
                    s.remove();
                    reject(new Error(`Loaded ${src} but FFmpegWASM global is missing.`));
                }
            };
            s.onerror = async () => {
                s.remove();
                let detail = '';
                try {
                    const probe = await fetch(src, { method: 'HEAD' });
                    if (!probe.ok) {
                        detail = ` (HTTP ${probe.status})`;
                    }
                } catch {}
                reject(new Error(`Failed to load browser FFmpeg script: ${src}${detail}`));
            };
            document.head.appendChild(s);
        });
    }

    async function loadBrowserFfmpeg() {
        if (!browserFfmpegPromise) {
            browserFfmpegPromise = (async () => {
                let lastErr = null;
                let workingBase = resolvedFfmpegBase;

                if (!workingBase) {
                    for (const base of ffmpegBaseCandidates) {
                        try {
                            await loadScriptOnce(`${base}/ffmpeg.js`);
                            workingBase = base;
                            resolvedFfmpegBase = base;
                            break;
                        } catch (err) {
                            lastErr = err;
                        }
                    }
                } else if (!window.FFmpegWASM || typeof window.FFmpegWASM.FFmpeg !== 'function') {
                    await loadScriptOnce(`${workingBase}/ffmpeg.js`);
                }

                if (!workingBase || !window.FFmpegWASM || typeof window.FFmpegWASM.FFmpeg !== 'function') {
                    throw lastErr || new Error('FFmpegWASM runtime unavailable in this browser. Verify public/vendor/ffmpeg/ is reachable.');
                }

                const instance = new window.FFmpegWASM.FFmpeg();
                await instance.load({
                    coreURL: `${workingBase}/ffmpeg-core.js`,
                    wasmURL: `${workingBase}/ffmpeg-core.wasm`,
                });
                return instance;
            })().catch((err) => {
                browserFfmpegPromise = null;
                throw err;
            });
        }
        return browserFfmpegPromise;
    }

    function buildWasmFfmpegArgs(inputName, outputName, format, bitrate) {
        const fmt = String(format || 'mp3').toLowerCase();
        const kbps = String(bitrate || '192').replace(/\D+/g, '') || '192';
        switch (fmt) {
            case 'mp3':
                return ['-y', '-i', inputName, '-vn', '-c:a', 'libmp3lame', '-b:a', `${kbps}k`, outputName];
            case 'm4a':
                return ['-y', '-i', inputName, '-vn', '-c:a', 'aac', '-b:a', '192k', outputName];
            case 'opus':
                return ['-y', '-i', inputName, '-vn', '-c:a', 'libopus', '-b:a', '160k', outputName];
            case 'wav':
                return ['-y', '-i', inputName, '-vn', '-c:a', 'pcm_s16le', outputName];
            case 'mp4':
                return ['-y', '-i', inputName, '-c', 'copy', '-bsf:a', 'aac_adtstoasc', '-movflags', '+faststart', outputName];
            case 'mkv':
            case 'mov':
                return ['-y', '-i', inputName, '-c', 'copy', outputName];
            case 'webm':
                return ['-y', '-i', inputName, '-c:v', 'libvpx', '-crf', '26', '-b:v', '1M', '-c:a', 'libvorbis', outputName];
            case 'avi':
                return ['-y', '-i', inputName, '-c:v', 'mpeg4', '-q:v', '5', '-c:a', 'libmp3lame', outputName];
            default:
                return ['-y', '-i', inputName, outputName];
        }
    }

    function mimeForConvertedFormat(format) {
        const map = {
            mp3: 'audio/mpeg',
            m4a: 'audio/mp4',
            opus: 'audio/opus',
            wav: 'audio/wav',
            mkv: 'video/x-matroska',
            webm: 'video/webm',
            avi: 'video/x-msvideo',
            mov: 'video/quicktime',
            mp4: 'video/mp4',
        };
        return map[String(format || '').toLowerCase()] || 'application/octet-stream';
    }

    async function startManagedTranscodeDownload(opts) {
        const sourceUrl = opts?.sourceUrl;
        if (!sourceUrl || sourceUrl === '#') {
            showAlert('Source stream URL is not available for conversion.', 'error');
            return;
        }

        const jobId = ++downloadJobSeq;
        const targetFormat = String(opts.format || 'mp3').toLowerCase();
        const filename = sanitizeDownloadFilename(opts.filename || opts.title || 'converted', targetFormat);
        const qualityLabel = opts.quality ? String(opts.quality).toUpperCase() : 'CONVERT';
        const knownTotalBytes = Number(opts.sizeBytes) > 0 ? Number(opts.sizeBytes) : 0;

        const itemEl = document.createElement('div');
        itemEl.className = 'dlm-item';
        itemEl.innerHTML = `
            <div class="dlm-item-top">
                <div class="dlm-file-meta">
                    <div class="dlm-file-name"></div>
                    <div class="dlm-file-tags"><span class="dlm-tag"></span></div>
                </div>
                <span class="dlm-status-pill downloading">Fetching source...</span>
            </div>
            <div class="dlm-progress-track"><div class="dlm-progress-fill indeterminate"></div></div>
            <div class="dlm-ffmpeg-wrap" data-field="ffmpeg-box">
                <div class="dlm-ffmpeg-head">
                    <span data-field="ffmpeg-label">FFmpeg: Waiting for download...</span>
                    <strong data-field="ffmpeg-pct">0%</strong>
                </div>
                <div class="dlm-ffmpeg-track"><div class="dlm-ffmpeg-fill" data-field="ffmpeg-fill"></div></div>
            </div>
            <div class="dlm-stats">
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Speed</span>
                    <span class="dlm-stat-val speed" data-field="speed">0 B/s</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Downloaded</span>
                    <span class="dlm-stat-val" data-field="size">0 B / ${knownTotalBytes ? formatBytes(knownTotalBytes) : 'Checking...'}</span>
                </div>
                <div class="dlm-stat-box">
                    <span class="dlm-stat-label">Stage / %</span>
                    <span class="dlm-stat-val" data-field="pct">0%</span>
                </div>
            </div>
            <div class="dlm-item-foot">
                <span class="dlm-eta" data-field="eta">Step 1/2: Downloading source media...</span>
                <div class="dlm-item-actions"></div>
            </div>
        `;

        const nameEl = itemEl.querySelector('.dlm-file-name');
        const tagEl = itemEl.querySelector('.dlm-tag');
        const statusEl = itemEl.querySelector('.dlm-status-pill');
        const fillEl = itemEl.querySelector('.dlm-progress-fill');
        const speedEl = itemEl.querySelector('[data-field="speed"]');
        const sizeEl = itemEl.querySelector('[data-field="size"]');
        const pctEl = itemEl.querySelector('[data-field="pct"]');
        const etaEl = itemEl.querySelector('[data-field="eta"]');
        const ffmpegLabelEl = itemEl.querySelector('[data-field="ffmpeg-label"]');
        const ffmpegPctEl = itemEl.querySelector('[data-field="ffmpeg-pct"]');
        const ffmpegFillEl = itemEl.querySelector('[data-field="ffmpeg-fill"]');
        const actionsEl = itemEl.querySelector('.dlm-item-actions');

        nameEl.textContent = filename;
        nameEl.title = filename;
        tagEl.textContent = `${qualityLabel} • ${targetFormat.toUpperCase()} (WASM FFmpeg)`;

        const abortController = new AbortController();
        const job = {
            id: jobId,
            el: itemEl,
            status: 'downloading',
            stage: 'downloading',
            progressPct: 0,
            speedBps: 0,
            blobUrl: null,
            abortController,
        };
        downloadJobs.set(jobId, job);
        downloadManagerList.prepend(itemEl);
        openDownloadManager(true);
        refreshDownloadManagerSummary();
        setDownloadButtonState(opts.button, 'downloading', 0);

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'dlm-icon-btn';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.onclick = () => abortController.abort();
        actionsEl.appendChild(cancelBtn);

        const startedAt = performance.now();
        let lastUiTick = startedAt;
        let lastSampleBytes = 0;
        let smoothedSpeed = 0;
        let receivedBytes = 0;
        let totalBytes = knownTotalBytes;

        try {
            const res = await fetch(sourceUrl, { signal: abortController.signal });
            const contentType = (res.headers.get('content-type') || '').toLowerCase();
            if (!res.ok || contentType.includes('application/json')) {
                let errMsg = `HTTP ${res.status}`;
                try {
                    const errJson = await res.json();
                    errMsg = errJson.error || errJson.message || errMsg;
                } catch {}
                throw new Error(errMsg);
            }

            const headerTotal = Number(res.headers.get('x-total-bytes') || res.headers.get('content-length') || 0);
            if (Number.isFinite(headerTotal) && headerTotal > 0) totalBytes = headerTotal;

            const chunks = [];
            if (res.body && typeof res.body.getReader === 'function') {
                const reader = res.body.getReader();
                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    if (value && value.byteLength > 0) {
                        chunks.push(value);
                        receivedBytes += value.byteLength;
                        const now = performance.now();
                        if (now - lastUiTick >= 160) {
                            const dtSec = Math.max((now - lastUiTick) / 1000, 0.05);
                            const instantBps = Math.max(0, receivedBytes - lastSampleBytes) / dtSec;
                            smoothedSpeed = smoothedSpeed > 0 ? (smoothedSpeed * 0.65 + instantBps * 0.35) : instantBps;
                            lastUiTick = now;
                            lastSampleBytes = receivedBytes;
                            job.speedBps = smoothedSpeed;
                            speedEl.textContent = formatSpeed(smoothedSpeed);
                            const displayTotal = totalBytes > 0
                                ? (receivedBytes > totalBytes ? `~${formatBytes(receivedBytes)}+` : formatBytes(totalBytes))
                                : 'Checking...';
                            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${displayTotal}`;
                            if (totalBytes > 0) {
                                const rawRatio = Math.min(0.99, receivedBytes / Math.max(totalBytes, receivedBytes));
                                const dlPct = Math.min(99, rawRatio * 100);
                                fillEl.classList.remove('indeterminate');
                                fillEl.style.width = `${dlPct.toFixed(1)}%`;
                                pctEl.textContent = `${Math.round(dlPct)}%`;
                                setDownloadButtonState(opts.button, 'downloading', dlPct * 0.55);
                            }
                            refreshDownloadManagerSummary();
                        }
                    }
                }
            } else {
                const buf = await res.arrayBuffer();
                chunks.push(new Uint8Array(buf));
                receivedBytes = buf.byteLength;
            }

            if (receivedBytes <= 0) throw new Error('Source stream returned 0 bytes.');

            // Merge source chunks into Uint8Array
            const merged = new Uint8Array(receivedBytes);
            let offset = 0;
            for (const c of chunks) {
                merged.set(c, offset);
                offset += c.byteLength;
            }

            if (abortController.signal.aborted) throw new DOMException('Aborted', 'AbortError');

            if (targetFormat === 'mp4' && contentType.includes('video/mp4')) {
                const directBlob = new Blob([merged.buffer], { type: 'video/mp4' });
                const directBlobUrl = URL.createObjectURL(directBlob);
                const elapsedDirect = Math.max((performance.now() - startedAt) / 1000, 0.1);

                job.status = 'done';
                job.blobUrl = directBlobUrl;
                job.receivedBytes = receivedBytes;
                job.totalBytes = receivedBytes;
                job.speedBps = 0;

                statusEl.textContent = 'Completed';
                statusEl.className = 'dlm-status-pill done';
                speedEl.textContent = formatSpeed(receivedBytes / elapsedDirect);
                sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(receivedBytes)}`;
                pctEl.textContent = '100%';
                fillEl.style.width = '100%';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = '100%';
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = '100%';
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = 'FFmpeg: Server Muxed MP4 ✓';
                etaEl.textContent = 'Saved real MP4 video';
                actionsEl.innerHTML = '';
                const saveDirectBtn = document.createElement('button');
                saveDirectBtn.type = 'button';
                saveDirectBtn.className = 'dlm-icon-btn';
                saveDirectBtn.textContent = 'Save Again';
                saveDirectBtn.onclick = () => triggerBrowserSave(directBlobUrl, filename);
                actionsEl.appendChild(saveDirectBtn);
                setDownloadButtonState(opts.button, 'done', 100);
                triggerBrowserSave(directBlobUrl, filename);
                refreshDownloadManagerSummary();
                trackActivity('downloaded', { title: opts.title || filename, quality: opts.quality || '720p', format: targetFormat, size_formatted: formatBytes(receivedBytes) });
                return;
            }

            // Download complete -> lock Download bar at 100% and activate FFmpeg bar below it
            fillEl.classList.remove('indeterminate');
            fillEl.style.width = '100%';
            sizeEl.textContent = `${formatBytes(receivedBytes)} / ${formatBytes(receivedBytes)}`;
            pctEl.textContent = '100%';

            job.speedBps = 0;
            job.stage = 'loading_ffmpeg';
            job.progressPct = 58;
            speedEl.textContent = 'WASM CPU';
            statusEl.textContent = 'Loading FFmpeg...';
            etaEl.textContent = 'Step 2/2: Loading self-hosted FFmpeg WASM...';
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = 'FFmpeg: Loading WASM core...';
            if (ffmpegPctEl) ffmpegPctEl.textContent = '...';
            if (ffmpegFillEl) ffmpegFillEl.classList.add('indeterminate');
            refreshDownloadManagerSummary();

            const ffmpeg = await loadBrowserFfmpeg();
            if (abortController.signal.aborted) throw new DOMException('Aborted', 'AbortError');

            const inExt = contentType.includes('mp2t') ? 'ts' : 'mp4';
            const inName = `in_${jobId}.${inExt}`;
            const outName = `out_${jobId}.${targetFormat}`;

            const onProgress = ({ progress, time }) => {
                const p = Math.max(0, Math.min(1, Number(progress) || 0));
                const ffPct = p * 100;
                const secProcessed = Number(time) > 0 ? Math.floor(Number(time) / 1000000) : 0;
                const timeHint = secProcessed > 0 ? ` (${Math.floor(secProcessed / 60)}:${String(secProcessed % 60).padStart(2, '0')})` : '';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = `${ffPct.toFixed(1)}%`;
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = `${Math.round(ffPct)}%`;
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Processing${timeHint}`;
                pctEl.textContent = `FFmpeg ${Math.round(ffPct)}%`;
                setDownloadButtonState(opts.button, 'downloading', 55 + p * 43);
            };
            const onLog = ({ message }) => {
                if (typeof message === 'string' && message.includes('time=') && ffmpegLabelEl) {
                    const tm = message.match(/time=(\d+:\d+:\d+(?:\.\d+)?)/);
                    if (tm) {
                        ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: ${tm[1]}`;
                    }
                }
            };

            ffmpeg.on('progress', onProgress);
            ffmpeg.on('log', onLog);
            statusEl.textContent = 'Converting...';
            etaEl.textContent = `Converting to ${targetFormat.toUpperCase()} in browser...`;
            if (ffmpegFillEl) {
                ffmpegFillEl.classList.remove('indeterminate');
                ffmpegFillEl.style.width = '5%';
            }
            if (ffmpegPctEl) ffmpegPctEl.textContent = '5%';
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Starting...`;

            try {
                await ffmpeg.writeFile(inName, merged);
                const args = buildWasmFfmpegArgs(inName, outName, targetFormat, opts.quality);
                const exitCode = await ffmpeg.exec(args, -1, { signal: abortController.signal });
                if (exitCode !== 0) {
                    throw new Error(`Browser FFmpeg conversion exited with code ${exitCode}.`);
                }
                const outBytes = await ffmpeg.readFile(outName);
                const outBlob = new Blob([outBytes.buffer], { type: mimeForConvertedFormat(targetFormat) });
                const blobUrl = URL.createObjectURL(outBlob);
                const elapsedSec = Math.max((performance.now() - startedAt) / 1000, 0.1);

                job.status = 'done';
                job.stage = 'done';
                job.progressPct = 100;
                job.blobUrl = blobUrl;
                itemEl.classList.add('is-done');
                statusEl.className = 'dlm-status-pill done';
                statusEl.textContent = 'Converted';
                fillEl.style.width = '100%';
                if (ffmpegFillEl) {
                    ffmpegFillEl.classList.remove('indeterminate');
                    ffmpegFillEl.style.width = '100%';
                }
                if (ffmpegPctEl) ffmpegPctEl.textContent = '100%';
                if (ffmpegLabelEl) ffmpegLabelEl.textContent = `FFmpeg ${targetFormat.toUpperCase()}: Done (${formatBytes(outBlob.size)})`;
                speedEl.textContent = 'Browser WASM';
                sizeEl.textContent = `${formatBytes(outBlob.size)} output`;
                pctEl.textContent = '100%';
                etaEl.textContent = `Converted in ${elapsedSec.toFixed(1)}s`;

                actionsEl.innerHTML = '';
                const saveAgainBtn = document.createElement('button');
                saveAgainBtn.type = 'button';
                saveAgainBtn.className = 'dlm-icon-btn';
                saveAgainBtn.textContent = 'Save File';
                saveAgainBtn.onclick = () => triggerBrowserBlobDownload(blobUrl, filename);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'dlm-icon-btn';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                    itemEl.remove();
                    downloadJobs.delete(jobId);
                    refreshDownloadManagerSummary();
                };
                actionsEl.appendChild(saveAgainBtn);
                actionsEl.appendChild(removeBtn);

                triggerBrowserBlobDownload(blobUrl, filename);
                maybeNotifyBackgroundComplete('FFmpeg conversion completed', filename);
                setDownloadButtonState(opts.button, 'done', 100);
                refreshDownloadManagerSummary();

                trackActivity('downloaded', {
                    title: opts.title || filename,
                    quality: opts.quality || 'original',
                    format: targetFormat,
                    size_formatted: formatBytes(outBlob.size),
                });
            } finally {
                ffmpeg.off('progress', onProgress);
                ffmpeg.off('log', onLog);
                ffmpeg.deleteFile(inName).catch(() => {});
                ffmpeg.deleteFile(outName).catch(() => {});
            }
        } catch (err) {
            const isAborted = err?.name === 'AbortError';
            job.status = isAborted ? 'cancelled' : 'error';
            job.stage = job.status;
            job.speedBps = 0;

            itemEl.classList.add('is-error');
            statusEl.className = `dlm-status-pill ${isAborted ? 'cancelled' : 'error'}`;
            statusEl.textContent = isAborted ? 'Cancelled' : 'Failed';
            fillEl.classList.remove('indeterminate');
            if (ffmpegFillEl) ffmpegFillEl.classList.remove('indeterminate');
            if (ffmpegLabelEl) ffmpegLabelEl.textContent = isAborted ? 'FFmpeg: Cancelled' : 'FFmpeg: Stopped';
            speedEl.textContent = '0 B/s';
            etaEl.textContent = isAborted ? 'Stopped by user' : (err?.message || 'Conversion failed');

            actionsEl.innerHTML = '';
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'dlm-icon-btn';
            retryBtn.textContent = 'Retry';
            retryBtn.onclick = () => {
                itemEl.remove();
                downloadJobs.delete(jobId);
                refreshDownloadManagerSummary();
                startManagedTranscodeDownload(opts);
            };
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'dlm-icon-btn';
            removeBtn.textContent = '×';
            removeBtn.onclick = () => {
                itemEl.remove();
                downloadJobs.delete(jobId);
                refreshDownloadManagerSummary();
            };
            actionsEl.appendChild(retryBtn);
            actionsEl.appendChild(removeBtn);

            setDownloadButtonState(opts.button, 'idle', 0);
            refreshDownloadManagerSummary();
            if (!isAborted) {
                showAlert(`Conversion error (${filename}): ${err?.message || 'Request failed'}`, 'error');
            }
        }
    }

    function playStream(title, streamUrl, downloadUrl, poster, quality = 'original', format = 'mp4', sizeBytes = 0, sizeFormatted = '') {
        playerTitle.textContent = title;
        const resolvedUrl = downloadUrl || streamUrl;
        playerDownloadBtn.href = resolvedUrl;
        playerDownloadMeta = {
            url: resolvedUrl,
            title,
            filename: sanitizeDownloadFilename(title, format),
            quality,
            format,
            sizeBytes,
            sizeFormatted,
            button: playerDownloadBtn,
        };

        const instance = getProPlayer();
        const availableQualities = (currentData?.video_qualities || [])
            .filter((q) => q && (q.stream_url || q.hls_url))
            .map((q) => ({
                ...q,
                stream_url: q.stream_url ? appendCustomParams(q.stream_url) : null,
                hls_url: q.hls_url ? appendCustomParams(q.hls_url) : null,
                download_url: q.download_url ? appendCustomParams(q.download_url) : null,
            }));

        if (availableQualities.length === 0) {
            availableQualities.push({
                quality,
                label: String(quality || format || 'Stream').toUpperCase(),
                format,
                stream_url: streamUrl,
                hls_url: /\.m3u8|\/hls\b/i.test(streamUrl) ? streamUrl : null,
                download_url: resolvedUrl,
                size_bytes: sizeBytes,
                size_formatted: sizeFormatted,
            });
        }

        let matchIdx = availableQualities.findIndex(
            (q) => q.hls_url === streamUrl || q.stream_url === streamUrl || String(q.quality).toLowerCase() === String(quality).toLowerCase()
        );
        if (matchIdx < 0) matchIdx = 0;

        if (playerIdleBanner) playerIdleBanner.classList.add('hidden');
        playerWrap.classList.add('active');
        if (instance) {
            instance.load({
                title,
                platform: currentData?.platform_label || currentData?.platform || 'Video',
                poster,
                qualities: availableQualities,
                preferredIndex: matchIdx,
                autoplay: true,
                showDownload: true,
            });
        }
        playerWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        trackActivity('played', { title, quality, format, size_formatted: sizeFormatted });
    }

    playerDownloadBtn.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        if (playerDownloadMeta) {
            startManagedDownload(playerDownloadMeta);
        }
    });

    function markHumanVerified(passToken) {
        humanPass = passToken;
        sessionStorage.setItem('terabox_human_pass', passToken);
        if (humanGate) {
            humanGate.classList.add('verified');
            humanGate.innerHTML = '<span>&#10003; Human verified for this session. You can now resolve and download videos.</span>';
        }
    }

    if (humanPass && humanGate) {
        markHumanVerified(humanPass);
    }

    async function refreshHumanChallenge() {
        try {
            const res = await fetch('/api/human/challenge', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (json.success && json.challenge) {
                humanToken = json.challenge.token;
                if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                if (humanAnswerInput) humanAnswerInput.value = '';
            }
        } catch {
            // Keep existing challenge
        }
    }

    if (humanRefreshBtn) {
        humanRefreshBtn.addEventListener('click', refreshHumanChallenge);
    }

    if (humanVerifyBtn) {
        humanVerifyBtn.addEventListener('click', async () => {
            const answer = humanAnswerInput ? humanAnswerInput.value.trim() : '';
            if (!answer) {
                showAlert('Please enter the human verification answer.', 'error');
                return;
            }
            clearAlert();
            humanVerifyBtn.disabled = true;
            try {
                const res = await fetch('/api/human/verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ token: humanToken, answer }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    if (json.challenge) {
                        humanToken = json.challenge.token;
                        if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                        if (humanAnswerInput) humanAnswerInput.value = '';
                    }
                    throw new Error(json.error || 'Verification failed.');
                }
                markHumanVerified(json.human_pass);
            } catch (err) {
                showAlert(err.message || 'Verification failed.', 'error');
            } finally {
                humanVerifyBtn.disabled = false;
            }
        });
    }

    let progressTimer = null;
    function startProgress() {
        if (!fetchProgressWrap) return;
        let pct = 12;
        const startedAt = Date.now();
        fetchProgressWrap.classList.add('active');
        progressBar.style.width = pct + '%';
        progressPercent.textContent = pct + '%';
        progressStage.textContent = 'Connecting to media extractor...';

        clearInterval(progressTimer);
        progressTimer = setInterval(() => {
            const sec = ((Date.now() - startedAt) / 1000).toFixed(1);
            if (pct < 42) {
                pct += 6;
                progressStage.textContent = `Fetching page & tokens (${sec}s)...`;
            } else if (pct < 76) {
                pct += 4;
                progressStage.textContent = `Extracting video qualities, audio & metadata (${sec}s)...`;
            } else if (pct < 92) {
                pct += 2;
                progressStage.textContent = `Preparing signed download & stream links (${sec}s)...`;
            }
            progressBar.style.width = pct + '%';
            progressPercent.textContent = pct + '%';
        }, 280);
    }

    function finishProgress(ok) {
        clearInterval(progressTimer);
        if (!fetchProgressWrap) return;
        if (ok) {
            progressBar.style.width = '100%';
            progressPercent.textContent = '100%';
            progressStage.textContent = 'Complete! Ready to play or download.';
            setTimeout(() => fetchProgressWrap.classList.remove('active'), 1400);
        } else {
            fetchProgressWrap.classList.remove('active');
        }
    }

    async function resolveMedia(targetUrl, dir = '/') {
        clearAlert();
        resolveBtn.disabled = true;
        resolveBtn.classList.add('is-loading');
        if (resolveBtnLabel) resolveBtnLabel.textContent = 'Processing...';
        startProgress();
        let succeeded = false;

        try {
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
            const apiKey = apiKeyInput ? apiKeyInput.value.trim() : '';
            if (apiKey) {
                headers['X-API-Key'] = apiKey;
                localStorage.setItem('terabox_api_key', apiKey);
            }

            const payload = {
                url: targetUrl,
                platform: selectedPlatform,
                dir: dir,
                pwd: pwdInput.value.trim() || null,
            };
            if (cookieInput && cookieInput.value.trim()) {
                payload.cookie = cookieInput.value.trim();
            }
            if (requireHumanVerify) {
                if (humanPass) {
                    payload.human_pass = humanPass;
                } else if (humanToken && humanAnswerInput && humanAnswerInput.value.trim()) {
                    payload.human_token = humanToken;
                    payload.human_answer = humanAnswerInput.value.trim();
                }
            }

            const isFacebookTarget = selectedPlatform === 'facebook'
                || (selectedPlatform === 'auto' && /(?:facebook\.com|fb\.watch|fb\.com)/i.test(targetUrl));
            const isXhamsterTarget = selectedPlatform === 'xhamster'
                || (selectedPlatform === 'auto' && /(?:xhamster\d*\.(?:com|desi|name|tv|pro)|xh\.video)/i.test(targetUrl));
            const endpoint = isFacebookTarget
                ? '/api/facebook/resolve'
                : (isXhamsterTarget ? '/api/xhamster/resolve' : '/api/media/resolve');

            const res = await fetch(endpoint, {
                method: 'POST',
                headers,
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (res.status === 401 && apiKeyRequired) {
                optionsGrid.classList.add('open');
            }
            if (res.status === 403 && json.error_code === 'human_verification_required') {
                sessionStorage.removeItem('terabox_human_pass');
                humanPass = null;
                if (json.challenge) {
                    humanToken = json.challenge.token;
                    if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                    if (humanAnswerInput) {
                        humanAnswerInput.value = '';
                        humanAnswerInput.focus();
                    }
                }
            }
            if (!res.ok || !json.success) {
                throw new Error(json.error || `Request failed (${res.status})`);
            }

            if (requireHumanVerify && payload.human_answer && !humanPass) {
                // Consume inline check succeeded; refresh fresh challenge for any future pass
                await refreshHumanChallenge();
            }

            const data = json.data;
            currentData = data;
            currentDir = data.dir || '/';
            activePlatformBadge.textContent = 'Platform: ' + (data.platform_label || data.platform);

            if (data.note) {
                showAlert(data.note, 'info');
            }

            renderMetadata(data);
            if (proPlayer) proPlayer.stop();
            playerWrap.classList.remove('active');
            if (playerIdleBanner) {
                playerIdleBanner.classList.remove('hidden');
                if (playerIdleImg) {
                    if (data.metadata?.thumbnail) {
                        playerIdleImg.src = data.metadata.thumbnail;
                        playerIdleImg.style.display = '';
                    } else {
                        playerIdleImg.removeAttribute('src');
                        playerIdleImg.style.display = 'none';
                    }
                }
            }
            if (embedShareBox) {
                if (data.player?.iframe_html && data.player?.embed_url) {
                    activeEmbedHtml = data.player.iframe_html;
                    if (embedIframePreview) embedIframePreview.textContent = data.player.iframe_html;
                    if (openEmbedLink) openEmbedLink.href = data.player.embed_url;
                    embedShareBox.classList.add('active');
                } else {
                    activeEmbedHtml = '';
                    embedShareBox.classList.remove('active');
                }
            }
            renderQualityList(data);
            renderContainerList(data);
            renderAudioList(data);
            renderBreadcrumbs(currentDir);
            renderFiles(data.files || [], data.platform === 'terabox');

            if (json.history) {
                historyState = json.history;
                renderHistorySections(historyState);
            }

            succeeded = true;
            studioSection.classList.add('active');
            studioSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showAlert(err.message || 'Unable to resolve URL.', 'error');
        } finally {
            finishProgress(succeeded);
            resolveBtn.disabled = false;
            resolveBtn.classList.remove('is-loading');
            if (resolveBtnLabel) resolveBtnLabel.textContent = 'Resolve Link';
        }
    }

    function renderMetadata(data) {
        const m = data.metadata || {};
        metaThumbWrap.innerHTML = '';
        if (m.thumbnail) {
            const img = document.createElement('img');
            img.className = 'meta-thumb';
            img.loading = 'lazy';
            img.decoding = 'async';
            img.referrerPolicy = 'no-referrer';
            img.src = m.thumbnail;
            img.alt = m.title || 'Thumbnail';
            metaThumbWrap.appendChild(img);
        } else {
            const box = document.createElement('div');
            box.className = 'meta-thumb';
            box.textContent = '🎬';
            metaThumbWrap.appendChild(box);
        }

        metaTags.innerHTML = '';
        const tags = [
            data.platform_label || data.platform,
            data.strategy ? `Strategy: ${data.strategy}` : null,
            data.cached ? 'Cached' : 'Live',
        ].filter(Boolean);
        for (const t of tags) {
            const span = document.createElement('span');
            span.className = 'pill ok';
            span.textContent = t;
            metaTags.appendChild(span);
        }

        metaTitle.textContent = m.title || 'Untitled Media';
        metaDesc.textContent = m.description || '';

        const pairs = [
            ['Author', m.author],
            ['Duration', m.duration_formatted],
            ['Views', m.views],
            ['Published', m.published_at],
            ['Size', m.size_formatted],
            ['MIME', m.mime_type],
            ['ID', m.share_id],
            ['MD5', m.md5],
            ['Items', m.file_count],
        ].filter(([, val]) => val !== null && val !== undefined && val !== '');

        metaKv.innerHTML = '';
        for (const [k, v] of pairs) {
            const box = document.createElement('div');
            box.className = 'kv-box';
            box.innerHTML = `<div class="kv-label">${k}</div><div class="kv-val"></div>`;
            box.querySelector('.kv-val').textContent = String(v);
            metaKv.appendChild(box);
        }
    }

    function renderQualityList(data) {
        qualityList.innerHTML = '';
        const ladder = ['original', '8k', '4k', '2k', '1080p', '720p', '480p', '360p', '240p'];
        const extracted = data.video_qualities || [];
        const byTag = new Map();
        for (const item of extracted) {
            const tag = String(item.quality || '').toLowerCase();
            if (!byTag.has(tag)) byTag.set(tag, item);
        }

        for (const tag of ladder) {
            const match = byTag.get(tag);
            const row = document.createElement('div');
            row.className = 'dl-list-row' + (match ? '' : ' unavailable');
            const title = tag === 'original' ? 'Original' : tag.toUpperCase();
            const sub = match
                ? `${match.format ? match.format.toUpperCase() : 'MP4'} • ${match.size_formatted || 'Stream'}`
                : 'Not exposed by source';

            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${title}</div>
                    <div class="dl-row-sub">${sub}</div>
                </div>
                <div class="dl-row-actions"></div>
            `;

            const actions = row.querySelector('.dl-row-actions');
            if (match) {
                const dlUrl = appendCustomParams(match.download_url);
                const stUrl = appendCustomParams(match.stream_url);
                const hlsCopyUrl = match.hls_url ? appendCustomParams(match.hls_url) : stUrl;
                const baseTitle = data.metadata?.title || title;
                const isTbHls = match.source_type === 'terabox_hls';
                const isXhHls = match.source_type === 'xhamster_hls';
                const isWasmRemux = isXhHls && !data.ffmpeg_status?.server_ready && Boolean(data.ffmpeg_status?.browser_wasm_ready);
                const itemFormat = isTbHls ? 'm3u8' : (isXhHls ? 'mp4' : (match.format || 'mp4'));

                const playTarget = (isTbHls || isXhHls)
                    ? (isXhHls && data.ffmpeg_status?.server_ready ? dlUrl.replace('/api/xhamster/download', '/api/xhamster/stream') : hlsCopyUrl)
                    : stUrl;
                if (playTarget && playTarget !== '#') {
                    const playBtn = document.createElement('button');
                    playBtn.type = 'button';
                    playBtn.className = 'btn btn-sm';
                    playBtn.textContent = 'Play';
                    playBtn.onclick = () => playStream(baseTitle, playTarget, dlUrl, data.metadata?.thumbnail, title, itemFormat, match.size_bytes || 0, match.size_formatted || '');
                    actions.appendChild(playBtn);
                }

                if (isWasmRemux) {
                    const dlBtn = document.createElement('button');
                    dlBtn.type = 'button';
                    dlBtn.className = 'btn btn-success btn-sm btn-dl';
                    dlBtn.dataset.defaultLabel = 'Download MP4';
                    dlBtn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Download MP4</span>`;
                    dlBtn.onclick = () => startManagedTranscodeDownload({
                        sourceUrl: dlUrl,
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(`${baseTitle}_${title}`, 'mp4'),
                        quality: title,
                        format: 'mp4',
                        sizeBytes: match.size_bytes || 0,
                        sizeFormatted: match.size_formatted || '',
                        button: dlBtn,
                    });
                    actions.appendChild(dlBtn);
                } else {
                    const dlBtn = createDownloadButton({
                        url: dlUrl,
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(`${baseTitle}_${title}`, itemFormat),
                        quality: title,
                        format: itemFormat,
                        sizeBytes: match.size_bytes || 0,
                        sizeFormatted: match.size_formatted || '',
                        label: isTbHls ? 'HLS' : 'Download',
                    });
                    actions.appendChild(dlBtn);
                }
            } else {
                const badge = document.createElement('span');
                badge.className = 'pill off';
                badge.textContent = 'N/A';
                actions.appendChild(badge);
            }
            qualityList.appendChild(row);
        }
    }

    function renderContainerList(data) {
        containerList.innerHTML = '';
        const list = data.video_containers || [];
        const firstDownload = data.video_qualities?.[0]?.download_url;
        const firstQ = data.video_qualities?.[0] || {};
        const baseTitle = data.metadata?.title || 'video';
        for (const c of list) {
            const row = document.createElement('div');
            const isServer = !c.native && c.available && c.transcode_mode === 'server' && c.download_url;
            const isWasm = !c.native && c.available && c.transcode_mode === 'browser_wasm' && (c.source_download_url || firstDownload);
            const canUse = Boolean((c.native && firstDownload) || isServer || isWasm);
            row.className = 'dl-list-row' + (canUse ? '' : ' unavailable');
            const badge = c.native
                ? '<span class="pill ok">Native</span>'
                : (isServer ? '<span class="pill warn">Server FFmpeg</span>' : (isWasm ? '<span class="pill warn">Browser WASM</span>' : '<span class="pill off">Needs FFmpeg</span>'));
            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${c.format.toUpperCase()}</div>
                    <div class="dl-row-sub">${c.label}</div>
                </div>
                <div class="dl-row-actions">${badge}</div>
            `;
            const actions = row.querySelector('.dl-row-actions');
            if (c.native && firstDownload) {
                if (firstQ.source_type === 'xhamster_hls' && !data.ffmpeg_status?.server_ready && data.ffmpeg_status?.browser_wasm_ready) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-success btn-sm btn-dl';
                    btn.dataset.defaultLabel = 'Download MP4';
                    btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Download MP4</span>`;
                    btn.onclick = () => startManagedTranscodeDownload({
                        sourceUrl: appendCustomParams(firstDownload),
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(baseTitle, c.format || 'mp4'),
                        quality: firstQ.quality || '720p',
                        format: c.format || 'mp4',
                        sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                        sizeFormatted: firstQ.size_formatted || data.metadata?.size_formatted || '',
                        button: btn,
                    });
                    actions.appendChild(btn);
                } else {
                    const a = createDownloadButton({
                        url: appendCustomParams(firstDownload),
                        title: baseTitle,
                        filename: sanitizeDownloadFilename(baseTitle, c.format || 'mp4'),
                        quality: firstQ.quality || 'original',
                        format: c.format || 'mp4',
                        sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                        sizeFormatted: firstQ.size_formatted || data.metadata?.size_formatted || '',
                        label: 'Download',
                    });
                    actions.appendChild(a);
                }
            } else if (isServer) {
                const a = createDownloadButton({
                    url: appendCustomParams(c.download_url),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(baseTitle, c.format || 'mkv'),
                    quality: 'original',
                    format: c.format || 'mkv',
                    sizeBytes: 0,
                    sizeFormatted: 'Server FFmpeg',
                    label: 'Convert',
                });
                actions.appendChild(a);
            } else if (isWasm) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-success btn-sm btn-dl';
                btn.dataset.defaultLabel = 'Convert';
                btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Convert</span>`;
                btn.onclick = () => startManagedTranscodeDownload({
                    sourceUrl: appendCustomParams(c.source_download_url || firstDownload),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(baseTitle, c.format || 'mkv'),
                    quality: 'original',
                    format: c.format || 'mkv',
                    sizeBytes: firstQ.size_bytes || data.metadata?.size_bytes || 0,
                    sizeFormatted: firstQ.size_formatted || '',
                    button: btn,
                });
                actions.appendChild(btn);
            }
            containerList.appendChild(row);
        }
    }

    function renderAudioList(data) {
        audioList.innerHTML = '';
        const list = data.audio_formats || [];
        const firstDownload = data.video_qualities?.[0]?.download_url;
        const firstQ = data.video_qualities?.[0] || {};
        const baseTitle = data.metadata?.title || 'audio';
        for (const a of list) {
            const isDirect = Boolean(a.download_url && (!a.requires_ffmpeg || a.transcode_mode === 'server'));
            const isWasm = Boolean(a.requires_ffmpeg && a.available && a.transcode_mode === 'browser_wasm' && (a.source_download_url || firstDownload));
            const avail = isDirect || isWasm;
            const row = document.createElement('div');
            row.className = 'dl-list-row' + (avail ? '' : ' unavailable');
            const badge = a.native
                ? '<span class="pill ok">Native</span>'
                : (a.transcode_mode === 'server' && avail ? '<span class="pill warn">Server FFmpeg</span>' : (isWasm ? '<span class="pill warn">Browser WASM</span>' : '<span class="pill off">Needs FFmpeg</span>'));
            row.innerHTML = `
                <div class="dl-row-info">
                    <div class="dl-row-title">${a.label}</div>
                    <div class="dl-row-sub">${a.size_formatted || ''}</div>
                </div>
                <div class="dl-row-actions">${badge}</div>
            `;
            const actions = row.querySelector('.dl-row-actions');
            if (isDirect) {
                const link = createDownloadButton({
                    url: appendCustomParams(a.download_url),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(`${baseTitle}_${a.bitrate || 'audio'}`, a.format || 'm4a'),
                    quality: a.bitrate || 'audio',
                    format: a.format || 'm4a',
                    sizeBytes: a.size_bytes || 0,
                    sizeFormatted: a.size_formatted || '',
                    label: a.requires_ffmpeg ? 'Convert' : 'Download',
                });
                actions.appendChild(link);
            } else if (isWasm) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-success btn-sm btn-dl';
                btn.dataset.defaultLabel = 'Convert';
                btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label">Convert</span>`;
                btn.onclick = () => startManagedTranscodeDownload({
                    sourceUrl: appendCustomParams(a.source_download_url || firstDownload),
                    title: baseTitle,
                    filename: sanitizeDownloadFilename(`${baseTitle}_${a.bitrate || 'audio'}`, a.format || 'mp3'),
                    quality: a.bitrate || '192kbps',
                    format: a.format || 'mp3',
                    sizeBytes: firstQ.size_bytes || 0,
                    sizeFormatted: firstQ.size_formatted || '',
                    button: btn,
                });
                actions.appendChild(btn);
            }
            audioList.appendChild(row);
        }
    }

    function renderBreadcrumbs(dir) {
        breadcrumbs.innerHTML = '';
        const rootLink = document.createElement('span');
        rootLink.className = 'crumb';
        rootLink.textContent = 'Root';
        rootLink.onclick = () => resolveMedia(currentShareUrl, '/');
        breadcrumbs.appendChild(rootLink);

        const parts = dir.split('/').filter(Boolean);
        let acc = '';
        for (const part of parts) {
            acc += '/' + part;
            const sep = document.createElement('span');
            sep.textContent = '/';
            breadcrumbs.appendChild(sep);
            const targetPath = acc;
            const link = document.createElement('span');
            link.className = 'crumb';
            link.textContent = part;
            link.onclick = () => resolveMedia(currentShareUrl, targetPath);
            breadcrumbs.appendChild(link);
        }
    }

    function renderFiles(files, isTerabox) {
        fileList.innerHTML = '';
        if (!files.length) {
            fileList.innerHTML = '<div class="muted">No files found.</div>';
            return;
        }
        const frag = document.createDocumentFragment();
        for (const file of files) {
            const row = document.createElement('div');
            row.className = 'dl-list-row';
            row.innerHTML = `
                <div class="activity-left">
                    ${file.thumb && !file.is_dir
                        ? `<img class="thumb-sm" src="${file.thumb}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">${file.is_dir ? '📁' : (file.is_video ? '🎬' : '📄')}</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-row-sub"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            row.querySelector('.dl-row-title').textContent = file.filename;
            row.querySelector('.dl-row-sub').textContent = file.is_dir ? 'Folder' : `${file.size_formatted || '0 B'} • ${file.mime_type || 'file'}`;

            const actions = row.querySelector('.dl-row-actions');
            if (file.is_dir && isTerabox) {
                const openBtn = document.createElement('button');
                openBtn.type = 'button';
                openBtn.className = 'btn btn-secondary btn-sm';
                openBtn.textContent = 'Open';
                openBtn.onclick = () => resolveMedia(currentShareUrl, file.path);
                actions.appendChild(openBtn);
            } else if (file.download_url || file.stream_url) {
                const streamUrl = appendCustomParams(file.stream_url);
                const downloadUrl = appendCustomParams(file.download_url);
                if (file.is_video && streamUrl !== '#') {
                    const playBtn = document.createElement('button');
                    playBtn.type = 'button';
                    playBtn.className = 'btn btn-sm';
                    playBtn.textContent = 'Play';
                    playBtn.onclick = () => playStream(file.filename, streamUrl, downloadUrl, file.thumb, 'original', 'mp4', file.size_bytes || 0, file.size_formatted || '');
                    actions.appendChild(playBtn);
                }
                const fileExt = (file.filename || '').split('.').pop() || 'mp4';
                const dlLink = createDownloadButton({
                    url: downloadUrl,
                    title: file.filename,
                    filename: file.filename,
                    quality: 'original',
                    format: fileExt,
                    sizeBytes: file.size_bytes || 0,
                    sizeFormatted: file.size_formatted || '',
                    label: 'Download',
                });
                actions.appendChild(dlLink);

                if (file.hls_url) {
                    const hlsBtn = document.createElement('button');
                    hlsBtn.type = 'button';
                    hlsBtn.className = 'btn btn-secondary btn-sm';
                    hlsBtn.textContent = 'HLS';
                    hlsBtn.onclick = async () => {
                        const hlsUrl = appendCustomParams(file.hls_url);
                        try {
                            await navigator.clipboard.writeText(hlsUrl);
                            hlsBtn.textContent = 'Copied!';
                            setTimeout(() => { hlsBtn.textContent = 'HLS'; }, 1500);
                        } catch {
                            showAlert('HLS URL: ' + hlsUrl, 'info');
                        }
                    };
                    actions.appendChild(hlsBtn);
                }
            }
            frag.appendChild(row);
        }
        fileList.appendChild(frag);
    }

    function openRecentVideo(item) {
        setPlatform(item.platform || 'auto');
        urlInput.value = item.source_url;
        currentShareUrl = item.source_url;
        resolveMedia(item.source_url, '/');
    }

    function renderActivityList(container, items, emptyText) {
        container.innerHTML = '';
        if (!items || !items.length) {
            container.innerHTML = `<div class="muted">${emptyText}</div>`;
            return;
        }

        const frag = document.createDocumentFragment();
        for (const item of items) {
            const row = document.createElement('div');
            row.className = 'activity-row';
            row.innerHTML = `
                <div class="activity-left">
                    ${item.thumbnail
                        ? `<img class="thumb-sm" src="${item.thumbnail}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">🎬</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-row-sub"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            row.querySelector('.dl-row-title').textContent = item.title || 'Untitled';
            const metaParts = [item.platform_label, item.quality, item.size_formatted, item.when].filter(Boolean);
            row.querySelector('.dl-row-sub').textContent = metaParts.join(' • ');

            const openBtn = document.createElement('button');
            openBtn.type = 'button';
            openBtn.className = 'btn btn-secondary btn-sm';
            openBtn.textContent = item.action_type === 'played' ? 'Play Again' : 'Open';
            openBtn.onclick = () => openRecentVideo(item);
            row.querySelector('.dl-row-actions').appendChild(openBtn);
            frag.appendChild(row);
        }
        container.appendChild(frag);
    }

    function renderPlatformDrawer(entry) {
        platformDrawerTitle.textContent = `${entry.platform_label} (${entry.video_count} ${entry.video_count === 1 ? 'video' : 'videos'})`;
        platformDrawerList.innerHTML = '';
        const frag = document.createDocumentFragment();
        for (const vid of (entry.recent_videos || [])) {
            const row = document.createElement('div');
            row.className = 'activity-row';
            row.innerHTML = `
                <div class="activity-left">
                    ${vid.thumbnail
                        ? `<img class="thumb-sm" src="${vid.thumbnail}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">`
                        : `<span class="thumb-sm">🎬</span>`}
                    <div class="dl-row-info">
                        <div class="dl-row-title"></div>
                        <div class="dl-row-sub"></div>
                    </div>
                </div>
                <div class="dl-row-actions"></div>
            `;
            row.querySelector('.dl-row-title').textContent = vid.title || 'Untitled';
            row.querySelector('.dl-row-sub').textContent = [vid.quality, vid.size_formatted, vid.when].filter(Boolean).join(' • ');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm';
            btn.textContent = 'Load';
            btn.onclick = () => openRecentVideo(vid);
            row.querySelector('.dl-row-actions').appendChild(btn);
            frag.appendChild(row);
        }
        platformDrawerList.appendChild(frag);
        platformDrawer.classList.add('active');
    }

    function renderHistorySections(summary) {
        const platforms = summary?.platforms || [];
        platformCardsGrid.innerHTML = '';

        if (!platforms.length) {
            platformCardsGrid.innerHTML = '<div class="muted">No platforms used yet. Resolve a link above to populate platform counts.</div>';
        } else {
            const frag = document.createDocumentFragment();
            for (const entry of platforms) {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'plat-stat-card' + (activeDrawerPlatform === entry.platform ? ' active' : '');
                const label = `${entry.video_count} ${entry.video_count === 1 ? 'video' : 'videos'}`;
                card.innerHTML = `
                    <div class="plat-stat-top">
                        <span class="plat-stat-name">${entry.platform_label}</span>
                        <span class="pill ok">${label}</span>
                    </div>
                    <div class="plat-stat-count">Click to view videos</div>
                `;
                card.onclick = () => {
                    activeDrawerPlatform = entry.platform;
                    renderPlatformDrawer(entry);
                    renderHistorySections(historyState);
                };
                frag.appendChild(card);

                if (activeDrawerPlatform === entry.platform) {
                    renderPlatformDrawer(entry);
                }
            }
            platformCardsGrid.appendChild(frag);
        }

        renderActivityList(recentPlayedList, summary?.recent_played || [], 'No videos played yet.');
        renderActivityList(recentDownloadedList, summary?.recent_downloaded || [], 'No videos downloaded yet.');
    }

    renderHistorySections(historyState);

    const prefillUrl = new URLSearchParams(window.location.search).get('url');
    if (prefillUrl && urlInput) {
        urlInput.value = prefillUrl;
        currentShareUrl = prefillUrl;
    }
})();
</script>
</body>
</html>
