{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    @php
        $__brandSvc = app(\App\Services\SiteBrandingService::class);
        $__b = $__brandSvc->get();
        $__siteName = (string) ($__b['brand_name'] ?? config('app.name', 'HOA Downloader'));
        $__seoTitle = (string) ($__b['seo_title'] ?? "{$__siteName} — Free Online Video & Audio Downloader");
        $__seoDesc = (string) ($__b['seo_meta_description'] ?? 'Download videos, Reels, MP3 audio, and shared files from TeraBox, YouTube, Facebook, Instagram, X (Twitter), xHamster, and XNXX in HD or 4K. Fast, free, and mobile-ready.');
        $__faqs = [
            [
                'cat' => 'downloads',
                'q' => 'How do I download a video using HOA Downloader?',
                'a' => 'Copy your video or share link, paste it into the box on the home page, tap Resolve Link, choose your video quality or MP3 format, and tap Download.',
            ],
            [
                'cat' => 'downloads',
                'q' => 'Which websites are supported?',
                'a' => 'You can save public videos, Reels, audio, and shared files from TeraBox, YouTube, Facebook, Instagram, X (Twitter), xHamster, and XNXX.',
            ],
            [
                'cat' => 'mobile',
                'q' => 'Does it work on mobile phones?',
                'a' => 'Yes. Every page is mobile-first for Android, iPhone, tablets, and desktop browsers with fast loading, pause and resume, and live download speed tracking.',
            ],
            [
                'cat' => 'downloads',
                'q' => 'Is HOA Downloader free to use?',
                'a' => 'Yes. Visitors can paste a link and save videos or MP3 audio right away with no account required. Developers can also register a free account to get API keys.',
            ],
            [
                'cat' => 'formats',
                'q' => 'Can I convert videos to MP3 or other formats?',
                'a' => 'Yes. Native audio streams save directly, and you can convert videos to MP3 (128 to 360 kbps), M4A, Opus, WAV, MKV, AVI, WEBM, or MOV using server or browser FFmpeg.',
            ],
            [
                'cat' => 'api',
                'q' => 'Can developers connect an app, website, or bot?',
                'a' => 'Yes. Open the Developer Portal to create apps, generate hoa_live_ API keys, embed our responsive iframe video player, and integrate our OpenAPI 3.1 REST endpoints.',
            ],
            [
                'cat' => 'downloads',
                'q' => 'How does the TeraBox folder downloader work?',
                'a' => 'Paste any public TeraBox share link (including mirror domains like 1024terabox.com or dm.terabox.app). Click any folder to browse inside subfolders and download individual files or stream videos.',
            ],
            [
                'cat' => 'formats',
                'q' => 'Can I download Instagram Reels and X / Twitter videos?',
                'a' => 'Yes. Paste any public instagram.com/reel/ link or x.com/user/status/ post link on the home page or on the dedicated Instagram and X / Twitter pages to save MP4 video and audio.',
            ],
            [
                'cat' => 'mobile',
                'q' => 'How do I handle very large or 5-hour+ videos?',
                'a' => 'Files over 500 MB bypass browser memory limits and download directly to your disk. The Download Manager supports pause and resume, and the Browser Extension uses native disk downloads.',
            ],
            [
                'cat' => 'privacy',
                'q' => 'Is my privacy protected when using HOA Downloader?',
                'a' => 'Yes. You never give us your social media password. Optional user-submitted cookies are stored masked, signed media tokens expire automatically, and we never sell your personal data.',
            ],
        ];
    @endphp
    <meta name="robots" content="{{ $__b['seo_robots'] ?? 'index, follow' }}">
    <title>{{ $__seoTitle }}</title>
    <meta name="description" content="{{ $__seoDesc }}">
    <meta name="keywords" content="{{ $__b['seo_meta_keywords'] ?? 'HOA Downloader, free video downloader, TeraBox downloader, YouTube to MP3, Instagram Reel downloader, X video downloader, developer video API' }}">
    <meta name="author" content="{{ $__b['seo_author'] ?? config('app.author', 'Rajib Adhikary and the HelpOfAi team') }}">
    <link rel="canonical" href="{{ ! empty($__b['seo_canonical_base']) ? rtrim((string) $__b['seo_canonical_base'], '/').'/welcome' : route('welcome') }}">

    {{-- Open Graph & Social Sharing --}}
    <meta property="og:type" content="{{ $__b['og_type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $__siteName }}">
    <meta property="og:title" content="{{ $__seoTitle }}">
    <meta property="og:description" content="{{ $__seoDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="{{ $__b['twitter_card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $__seoTitle }}">
    <meta name="twitter:description" content="{{ $__seoDesc }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), [
        'schemaContext' => [
            'page_url' => route('welcome'),
            'page_title' => $__seoTitle,
            'page_description' => $__seoDesc,
            'include_webapp' => true,
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
                ['name' => 'Guide', 'url' => route('welcome')],
            ],
            'faqs' => $__faqs,
        ],
    ])->render() !!}

    <style>
        :root {
            --bg: #070b14;
            --surface: #0e1628;
            --surface-2: #141f38;
            --surface-3: #1b2847;
            --border: rgba(148, 163, 184, 0.14);
            --border-strong: rgba(56, 189, 248, 0.36);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --accent: #2563eb;
            --accent-2: #0ea5e9;
            --ok: #10b981;
            --purple: #8b5cf6;
        }
        * { box-sizing: border-box; }
        html { overflow-x: clip; -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background:
                radial-gradient(960px 480px at 14% -4%, rgba(37, 99, 235, 0.17), transparent 60%),
                radial-gradient(820px 460px at 88% 2%, rgba(16, 185, 129, 0.13), transparent 58%),
                var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100dvh;
        }
        a, button { touch-action: manipulation; }
        .wrap { max-width: 1140px; margin: 0 auto; padding: 14px 18px 56px; }

        /* Sticky Glassmorphic Navigation Bar */
        header.nav {
            position: sticky; top: 12px; z-index: 40;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            padding: 10px 14px; margin-bottom: 26px; border-radius: 16px;
            background: rgba(10, 16, 30, 0.84);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(148, 163, 184, 0.16);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.32);
        }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); flex-shrink: 0; }
        .brand-meta { display: flex; flex-direction: column; line-height: 1.12; }
        .brand-name { font-weight: 800; font-size: 0.98rem; letter-spacing: -0.01em; color: #f8fafc; }
        .brand-sub { font-size: 0.66rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 2px; }
        .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .nav-group { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
        .nav-link {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 10px; border-radius: 9px; font-size: 0.83rem; font-weight: 600;
            color: #cbd5e1; text-decoration: none; border: 1px solid transparent;
            transition: background .14s, color .14s, border-color .14s;
        }
        .nav-link:hover { background: rgba(30, 41, 59, 0.72); color: #f8fafc; border-color: rgba(148, 163, 184, 0.16); }
        .nav-divider { width: 1px; height: 22px; background: rgba(148, 163, 184, 0.18); margin: 0 2px; }
        .user-pill {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 4px 12px 4px 5px; border-radius: 999px;
            background: rgba(20, 31, 56, 0.9); border: 1px solid var(--border-strong);
            font-size: 0.82rem; font-weight: 600; color: var(--text);
        }
        .user-avatar {
            width: 24px; height: 24px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--ok));
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.72rem; font-weight: 800; color: #fff;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            padding: 10px 17px; border-radius: 10px; font-size: 0.87rem; font-weight: 600;
            text-decoration: none; color: #fff;
            background: linear-gradient(135deg, #2563eb, #0ea5e9);
            border: 1px solid rgba(56, 189, 248, 0.35); min-height: 42px; cursor: pointer;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.28);
            transition: transform .12s, box-shadow .14s, filter .14s, border-color .14s;
        }
        .btn:hover { transform: translateY(-1px); filter: brightness(1.06); box-shadow: 0 10px 24px rgba(37, 99, 235, 0.38); }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; min-height: 34px; border-radius: 9px; }
        .btn-outline { background: rgba(20, 31, 56, 0.74); border-color: rgba(148, 163, 184, 0.22); color: #e2e8f0; box-shadow: none; }
        .btn-outline:hover { background: rgba(30, 41, 59, 0.94); border-color: rgba(56, 189, 248, 0.45); color: #fff; box-shadow: none; }
        .btn-logout:hover { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.38); color: #fca5a5; }
        .btn-ok { background: linear-gradient(135deg, #059669, #10b981); border-color: rgba(52, 211, 153, 0.4); box-shadow: 0 6px 18px rgba(16, 185, 129, 0.26); }

        /* Hero Section */
        .hero {
            position: relative; overflow: hidden;
            background:
                radial-gradient(560px 260px at 88% 12%, rgba(14, 165, 233, 0.2), transparent 65%),
                radial-gradient(480px 260px at 8% 92%, rgba(16, 185, 129, 0.14), transparent 68%),
                linear-gradient(160deg, #101a32 0%, #0b1224 100%);
            border: 1px solid var(--border-strong);
            border-radius: 22px; padding: 44px 34px 32px; margin-bottom: 36px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.38);
        }
        .badge {
            display: inline-flex; align-items: center; gap: 7px;
            font-size: 0.74rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase;
            color: #bae6fd; background: rgba(14, 165, 233, 0.14);
            border: 1px solid rgba(56, 189, 248, 0.34);
            padding: 5px 12px; border-radius: 999px; margin-bottom: 16px;
        }
        .badge-dot { width: 7px; height: 7px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px rgba(16, 185, 129, 0.85); }
        h1 {
            margin: 0 0 14px; font-size: clamp(1.85rem, 4.3vw, 2.85rem); line-height: 1.14;
            letter-spacing: -0.025em; font-weight: 800; max-width: 18ch;
            background: linear-gradient(135deg, #f8fafc 28%, #bae6fd 72%, #6ee7b7 100%);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .lead { margin: 0 0 24px; color: #cbd5e1; font-size: 1.03rem; max-width: 62ch; }
        .cta-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }

        /* Hero Trust Stats Strip */
        .trust-grid {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px;
            margin-top: 28px; padding-top: 22px; border-top: 1px solid rgba(148, 163, 184, 0.13);
        }
        .trust-stat {
            background: rgba(9, 14, 26, 0.62); border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 12px; padding: 12px 14px;
        }
        .trust-stat strong { display: block; font-size: 1.12rem; color: #f8fafc; line-height: 1.2; }
        .trust-stat span { font-size: 0.76rem; color: var(--muted); }

        /* Section Shell */
        .section { margin-bottom: 42px; }
        .section-head { margin-bottom: 18px; }
        .section-kicker {
            display: inline-block; font-size: 0.7rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.09em; color: #38bdf8; margin-bottom: 4px;
        }
        h2 { margin: 0; font-size: clamp(1.24rem, 2.5vw, 1.52rem); font-weight: 800; letter-spacing: -0.015em; color: #f8fafc; }
        .section-sub { margin: 5px 0 0; color: var(--muted); font-size: 0.92rem; max-width: 66ch; }

        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .card {
            background: linear-gradient(180deg, rgba(16, 24, 44, 0.95), rgba(11, 18, 34, 0.95));
            border: 1px solid var(--border); border-radius: 16px; padding: 20px; min-width: 0;
            transition: border-color .15s, transform .15s;
        }
        .card:hover { border-color: rgba(56, 189, 248, 0.34); transform: translateY(-2px); }
        .card h3 { margin: 0 0 6px; font-size: 1rem; color: #f8fafc; }
        .card p, .faq p { margin: 0; color: var(--muted); font-size: 0.89rem; }

        /* Platform Hub Cards */
        .plat-card {
            display: flex; flex-direction: column; gap: 8px; text-decoration: none; color: inherit;
            background: linear-gradient(180deg, rgba(16, 24, 44, 0.95), rgba(10, 16, 30, 0.95));
            border: 1px solid var(--border); border-radius: 14px; padding: 15px;
            transition: border-color .15s, transform .15s;
        }
        .plat-card:hover { border-color: rgba(56, 189, 248, 0.45); transform: translateY(-2px); }
        .plat-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .plat-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .plat-tag { font-size: 0.66rem; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: rgba(16, 185, 129, 0.14); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.28); }
        .plat-card strong { font-size: 0.96rem; color: #f8fafc; }
        .plat-card span.desc { font-size: 0.79rem; color: var(--muted); line-height: 1.4; }

        /* Icons & Steps */
        .icon-box {
            width: 38px; height: 38px; border-radius: 11px; margin-bottom: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(37, 99, 235, 0.14); border: 1px solid rgba(56, 189, 248, 0.28); color: #38bdf8;
        }
        .icon-box.ok { background: rgba(16, 185, 129, 0.14); border-color: rgba(52, 211, 153, 0.3); color: #6ee7b7; }
        .step-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .step-num {
            display: inline-flex; padding: 2px 9px; align-items: center; justify-content: center;
            border-radius: 999px; background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(52, 211, 153, 0.28);
            color: #6ee7b7; font-weight: 800; font-size: 0.71rem; letter-spacing: 0.04em;
        }

        /* Dual Audience Cards */
        .check-list { list-style: none; padding: 0; margin: 12px 0 18px; display: grid; gap: 8px; }
        .check-list li { display: flex; align-items: flex-start; gap: 8px; font-size: 0.87rem; color: #cbd5e1; }
        .check-list li::before { content: "✓"; color: #10b981; font-weight: 800; flex-shrink: 0; }

        /* SaaS Plans Grid */
        .plan-card {
            display: flex; flex-direction: column;
            background: linear-gradient(180deg, rgba(16, 24, 44, 0.96), rgba(11, 18, 34, 0.96));
            border: 1px solid var(--border); border-radius: 18px; padding: 22px;
        }
        .plan-card.featured {
            border-color: rgba(56, 189, 248, 0.52);
            background: linear-gradient(175deg, rgba(18, 32, 62, 0.98), rgba(11, 18, 34, 0.98));
            box-shadow: 0 20px 48px rgba(37, 99, 235, 0.16);
        }
        .plan-badge {
            display: inline-block; width: fit-content; font-size: 0.67rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.06em; padding: 3px 9px; border-radius: 999px;
            background: rgba(56, 189, 248, 0.16); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.34); margin-bottom: 10px;
        }
        .plan-price { font-size: 1.75rem; font-weight: 900; color: #f8fafc; line-height: 1.1; margin: 6px 0 4px; }
        .plan-price small { font-size: 0.82rem; font-weight: 600; color: var(--muted); }
        .plan-cta { margin-top: auto; width: 100%; }

        /* Player Showcase */
        .player-meta-grid {
            display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); gap: 22px;
            background: linear-gradient(160deg, rgba(16, 25, 46, 0.96), rgba(10, 16, 30, 0.96));
            border: 1px solid rgba(56, 189, 248, 0.26); border-radius: 18px; padding: 22px; align-items: center;
        }
        .vp-preview {
            aspect-ratio: 16 / 9; border-radius: 14px;
            background: radial-gradient(480px 240px at 70% 25%, rgba(14, 165, 233, 0.28), transparent 65%), linear-gradient(155deg, #091227, #040812);
            border: 1px solid rgba(148, 163, 184, 0.18); position: relative;
            display: flex; flex-direction: column; justify-content: space-between; padding: 14px; overflow: hidden;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.06), 0 16px 36px rgba(0, 0, 0, 0.4);
        }
        .vp-preview-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .vp-chip { font-size: 0.7rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.35); }
        .vp-preview-center { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; }
        .vp-play-orb {
            width: 58px; height: 58px; border-radius: 999px;
            background: linear-gradient(135deg, #2563eb, #0ea5e9 55%, #10b981);
            display: flex; align-items: center; justify-content: center;
            color: #fff; box-shadow: 0 12px 32px rgba(14, 165, 233, 0.48);
        }
        .vp-preview-bar { display: flex; flex-direction: column; gap: 6px; }
        .vp-bar-line { height: 5px; border-radius: 999px; background: rgba(255, 255, 255, 0.14); overflow: hidden; }
        .vp-bar-fill { width: 62%; height: 100%; background: linear-gradient(90deg, #38bdf8, #10b981); }
        .vp-bar-meta { display: flex; justify-content: space-between; font-size: 0.72rem; color: #cbd5e1; }
        .vp-meta-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 14px 0 16px; }
        .vp-meta-item { background: rgba(9, 14, 26, 0.78); border: 1px solid var(--border); border-radius: 11px; padding: 11px 12px; font-size: 0.82rem; }
        .vp-meta-item strong { display: block; font-size: 0.84rem; margin-bottom: 2px; color: #f8fafc; }
        .vp-meta-item span { color: var(--muted); font-size: 0.78rem; }
        code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.82em; padding: 1px 6px; border-radius: 6px; background: rgba(15, 23, 42, 0.9); border: 1px solid rgba(148, 163, 184, 0.2); color: #7dd3fc; }

        /* Extension & Bottom CTA Banners */
        .cta-banner {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px;
            background: radial-gradient(480px 200px at 85% 50%, rgba(16, 185, 129, 0.18), transparent 65%), linear-gradient(155deg, #11203d, #0a1224);
            border: 1px solid rgba(56, 189, 248, 0.36); border-radius: 20px; padding: 28px 26px;
        }
        .cta-banner h2 { margin: 0 0 6px; }
        .cta-banner p { margin: 0; color: #cbd5e1; font-size: 0.92rem; max-width: 56ch; }

        /* Supported Formats Table */
        .tbl-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 16px; background: rgba(11, 18, 34, 0.92); }
        table.fmt-tbl { width: 100%; border-collapse: collapse; font-size: 0.87rem; min-width: 560px; }
        table.fmt-tbl th, table.fmt-tbl td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(148, 163, 184, 0.1); }
        table.fmt-tbl th { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: #7dd3fc; background: rgba(16, 26, 48, 0.9); }
        table.fmt-tbl tr:last-child td { border-bottom: none; }
        table.fmt-tbl td { color: #cbd5e1; }
        table.fmt-tbl strong { color: #f8fafc; }

        /* Code Preview & Internal SEO Resource Pills */
        pre.code-box {
            margin: 0; padding: 14px 16px; border-radius: 12px;
            background: #060b16; border: 1px solid rgba(148, 163, 184, 0.2);
            color: #e2e8f0; font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 0.8rem; line-height: 1.55; overflow-x: auto;
        }
        .link-pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .link-pill {
            display: inline-flex; align-items: center; padding: 8px 14px; border-radius: 999px;
            font-size: 0.82rem; font-weight: 600; color: #cbd5e1; text-decoration: none;
            background: rgba(16, 24, 44, 0.92); border: 1px solid var(--border);
            transition: border-color .14s, color .14s, background .14s;
        }
        .link-pill:hover { border-color: rgba(56, 189, 248, 0.45); color: #fff; background: rgba(23, 37, 68, 0.95); }

        /* Upgraded Searchable & Categorized FAQ Accordion */
        .faq-shell {
            background: linear-gradient(175deg, rgba(14, 22, 40, 0.92), rgba(9, 14, 26, 0.92));
            border: 1px solid var(--border); border-radius: 20px; padding: 22px;
        }
        .faq-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .faq-search-wrap { position: relative; flex: 1 1 240px; max-width: 380px; }
        .faq-search-ico { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #64748b; pointer-events: none; }
        .faq-search {
            width: 100%; background: #070d1b; border: 1px solid rgba(148, 163, 184, 0.2);
            color: #f8fafc; border-radius: 10px; padding: 10px 12px 10px 36px; font-size: 0.88rem; outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .faq-search:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14); }
        .faq-count { font-size: 0.78rem; color: var(--muted); font-weight: 600; white-space: nowrap; }
        .faq-chips {
            display: flex; flex-wrap: wrap; gap: 6px; padding: 5px; margin-bottom: 16px;
            background: rgba(7, 12, 24, 0.72); border: 1px solid rgba(148, 163, 184, 0.12); border-radius: 12px;
        }
        .faq-chip {
            padding: 6px 12px; border-radius: 8px; border: 1px solid transparent;
            background: transparent; color: var(--muted); font-size: 0.78rem; font-weight: 600; cursor: pointer;
            transition: all .14s;
        }
        .faq-chip:hover { color: #f8fafc; background: rgba(30, 41, 59, 0.7); }
        .faq-chip.active {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.28), rgba(14, 165, 233, 0.22));
            border-color: rgba(56, 189, 248, 0.5); color: #fff;
        }
        .faq-list { display: grid; gap: 10px; }
        .faq details.faq-item {
            background: rgba(15, 24, 44, 0.92); border: 1px solid var(--border);
            border-left: 3px solid transparent; border-radius: 13px; padding: 0; margin: 0; overflow: hidden;
            transition: border-color .16s, background .16s, box-shadow .16s;
        }
        .faq details.faq-item:hover { border-color: rgba(56, 189, 248, 0.3); }
        .faq details.faq-item[open] {
            border-color: rgba(56, 189, 248, 0.36); border-left-color: #38bdf8;
            background: rgba(18, 30, 56, 0.96); box-shadow: 0 10px 26px rgba(2, 6, 23, 0.32);
        }
        .faq details.faq-item summary {
            cursor: pointer; list-style: none; padding: 15px 16px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            color: #f8fafc; font-weight: 700; font-size: 0.94rem;
        }
        .faq details.faq-item summary::-webkit-details-marker { display: none; }
        .faq-q-left { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
        .faq-num {
            font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.7rem; font-weight: 800;
            padding: 3px 7px; border-radius: 7px; background: rgba(56, 189, 248, 0.14);
            color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.25); flex-shrink: 0;
        }
        .faq-cat {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            padding: 2px 8px; border-radius: 999px; background: rgba(148, 163, 184, 0.12);
            color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.18); flex-shrink: 0;
        }
        .faq-chev {
            width: 26px; height: 26px; border-radius: 8px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(30, 41, 59, 0.8); color: #38bdf8; transition: transform .2s ease, background .16s;
        }
        .faq details.faq-item[open] .faq-chev { transform: rotate(180deg); background: rgba(14, 165, 233, 0.18); }
        .faq-ans {
            margin: 0; padding: 0 16px 16px 52px; color: #cbd5e1; font-size: 0.9rem; line-height: 1.65;
            border-top: 1px solid rgba(148, 163, 184, 0.08); padding-top: 12px;
        }
        .faq-empty {
            text-align: center; padding: 26px 16px; border-radius: 12px;
            background: rgba(7, 12, 24, 0.6); border: 1px dashed rgba(148, 163, 184, 0.25);
            color: var(--muted); font-size: 0.9rem;
        }
        @media (max-width: 640px) {
            .faq-shell { padding: 14px; }
            .faq-cat { display: none; }
            .faq-ans { padding: 10px 14px 14px 14px; }
            .faq-chips { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
            .faq-chips::-webkit-scrollbar { display: none; }
            .faq-chip { flex: 0 0 auto; }
        }

        @media (max-width: 960px) {
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .trust-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 820px) {
            .nav-divider { display: none; }
            .grid-3, .grid-2, .player-meta-grid, .vp-meta-list { grid-template-columns: 1fr; }
            .hero { padding: 26px 18px 22px; border-radius: 18px; }
            .cta-banner { padding: 22px 18px; }
        }
        @media (max-width: 480px) {
            .grid-4 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="nav">
        <a href="{{ route('home') }}" class="brand">
            @php $__wlHasCustomLogo = $__brandSvc->assetUrl('logo') !== null; @endphp
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 42, 'alt' => $__siteName])->render() !!}
            @if ($__wlHasCustomLogo && ! empty($__b['show_logo_text']))
                <span class="brand-meta">
                    <span class="brand-name">{{ $__siteName }}</span>
                    <span class="brand-sub">Media Platform</span>
                </span>
            @endif
        </a>
        <div class="nav-right">
            <nav class="nav-group" aria-label="Main navigation">
                <a href="#platforms" class="nav-link">Platforms</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#plans" class="nav-link">Plans</a>
                <a href="#faq" class="nav-link">FAQ</a>
                <a href="{{ route('docs') }}" class="nav-link">API Docs</a>
            </nav>
            <span class="nav-divider" aria-hidden="true"></span>
            <div class="nav-group">
                {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
                <a href="{{ route('home') }}" class="btn btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Open Downloader</span>
                </a>
                @auth
                    <span class="user-pill">
                        <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                        <span>{{ auth()->user()->name }}</span>
                    </span>
                    @if (auth()->user()->isActive())
                        <a href="{{ route('portal.index') }}" class="btn btn-outline btn-sm">My Account</a>
                    @else
                        <a href="{{ route('auth.pending') }}" class="btn btn-outline btn-sm">Account Pending</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('auth.logout') }}" style="display:inline-flex; margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm btn-logout">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('auth.login') }}" class="btn btn-outline btn-sm">Sign In</a>
                    <a href="{{ route('auth.register') }}" class="btn btn-outline btn-sm">Register Free</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        {{-- 1. HERO --}}
        <section class="hero">
            <span class="badge"><span class="badge-dot" aria-hidden="true"></span> Free &bull; Fast &bull; Built for Phones, Desktop &amp; Developers</span>
            <h1>Save Any Video or File in Seconds</h1>
            <p class="lead">
                {{ $__siteName }} makes saving videos, Reels, MP3 music, and shared files easy for everyone &mdash; no confusing menus, no cluttered pop-ups. Paste a link, preview first, pick HD, 4K, or MP3, and save straight to your device.
            </p>
            <div class="cta-row">
                <a href="{{ route('home') }}" class="btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Start Downloading Free</span>
                </a>
                <a href="{{ route('extension.index') }}" class="btn btn-ok">
                    <span>Get Browser Extension</span>
                </a>
                <a href="{{ route('docs') }}" class="btn btn-outline">
                    <span>Developer API Docs</span>
                </a>
            </div>
            <div class="trust-grid" aria-label="Platform highlights">
                <div class="trust-stat"><strong>7 Platforms</strong><span>One clean workspace &amp; API</span></div>
                <div class="trust-stat"><strong>360p to 4K / 8K</strong><span>Original quality or data-saver</span></div>
                <div class="trust-stat"><strong>MP3 &amp; Formats</strong><span>Audio-only + MKV, WEBM, AVI</span></div>
                <div class="trust-stat"><strong>Pause &amp; Resume</strong><span>Live speed &amp; background saves</span></div>
            </div>
        </section>

        {{-- 2. SUPPORTED PLATFORMS HUB --}}
        <section class="section" id="platforms" aria-labelledby="platforms-title">
            <div class="section-head">
                <span class="section-kicker">Supported Sites</span>
                <h2 id="platforms-title">All Your Favorite Platforms in One Place</h2>
                <p class="section-sub">Use the universal downloader on the home page, or open a dedicated tool below.</p>
            </div>
            <div class="grid-4">
                <a href="{{ route('home') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#38bdf8;"></span><span class="plat-tag">Folders + HLS</span></div>
                    <strong>TeraBox</strong>
                    <span class="desc">Share links, subfolders, original files, and smooth HLS playback.</span>
                </a>
                <a href="{{ route('youtube.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#ef4444;"></span><span class="plat-tag">HD&ndash;8K</span></div>
                    <strong>YouTube</strong>
                    <span class="desc">Public videos, Shorts, live streams, M4A audio, and MP3 export.</span>
                </a>
                <a href="{{ route('facebook.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#1877f2;"></span><span class="plat-tag">HD / SD</span></div>
                    <strong>Facebook</strong>
                    <span class="desc">Watch clips, Reels, and fb.watch links in MP4 or audio.</span>
                </a>
                <a href="{{ route('instagram.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#e1306c;"></span><span class="plat-tag">Reels</span></div>
                    <strong>Instagram</strong>
                    <span class="desc">Public Reels, video posts, IGTV, and instagr.am links.</span>
                </a>
                <a href="{{ route('twitter.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#e2e8f0;"></span><span class="plat-tag">MP4 + GIF</span></div>
                    <strong>X / Twitter</strong>
                    <span class="desc">Multi-bitrate MP4 videos and GIFs from x.com &amp; twitter.com.</span>
                </a>
                <a href="{{ route('xhamster.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#f97316;"></span><span class="plat-tag">Mirrors</span></div>
                    <strong>xHamster</strong>
                    <span class="desc">Direct MP4 ladder, adaptive HLS, and multi-mirror fallback.</span>
                </a>
                <a href="{{ route('xnxx.index') }}" class="plat-card">
                    <div class="plat-top"><span class="plat-dot" style="background:#a855f7;"></span><span class="plat-tag">Multi-Domain</span></div>
                    <strong>XNXX</strong>
                    <span class="desc">Fast MP4 &amp; HLS streams across all configured XNXX domains.</span>
                </a>
                <a href="{{ route('extension.index') }}" class="plat-card" style="border-color:rgba(56,189,248,0.34);">
                    <div class="plat-top"><span class="plat-dot" style="background:linear-gradient(135deg,#38bdf8,#10b981);"></span><span class="plat-tag">Chrome &amp; FF</span></div>
                    <strong>Browser Extension</strong>
                    <span class="desc">Detect videos while browsing and download with your own browser.</span>
                </a>
            </div>
        </section>

        {{-- 3. HOW IT WORKS --}}
        <section class="section" aria-labelledby="how-title">
            <div class="section-head">
                <span class="section-kicker">Quick Start</span>
                <h2 id="how-title">How It Works in 3 Easy Steps</h2>
                <p class="section-sub">Go from copied link to saved video or MP3 in under a minute.</p>
            </div>
            <div class="grid-3">
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box ok" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        </span>
                        <span class="step-num">STEP 1</span>
                    </div>
                    <h3>Copy &amp; Paste Your Link</h3>
                    <p>Copy any public link from TeraBox, YouTube, Facebook, Instagram, X, xHamster, or XNXX and tap Paste.</p>
                </article>
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/></svg>
                        </span>
                        <span class="step-num">STEP 2</span>
                    </div>
                    <h3>Choose Quality or MP3</h3>
                    <p>Pick a smaller data-saver resolution, crisp HD/4K MP4, or convert straight to MP3 (128&ndash;360 kbps).</p>
                </article>
                <article class="card">
                    <div class="step-top">
                        <span class="icon-box ok" style="margin-bottom:0;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                        </span>
                        <span class="step-num">STEP 3</span>
                    </div>
                    <h3>Preview &amp; Save</h3>
                    <p>Watch inside the built-in player first, or download in the background with live speed, pause &amp; resume.</p>
                </article>
            </div>
        </section>

        {{-- 4. DUAL AUDIENCE: EVERYDAY USERS VS DEVELOPERS --}}
        <section class="section" id="features" aria-labelledby="features-title">
            <div class="section-head">
                <span class="section-kicker">Built for Everyone</span>
                <h2 id="features-title">Simple for Visitors. Powerful for Developers.</h2>
                <p class="section-sub">Clean everyday controls on top of a modern, self-hosted SaaS media engine.</p>
            </div>
            <div class="grid-2">
                <article class="card">
                    <span class="icon-box ok" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </span>
                    <h3>For Everyday Users</h3>
                    <p>Everything you need to save videos &amp; files without technical jargon.</p>
                    <ul class="check-list">
                        <li>Works smoothly on Android, iPhone, tablets, and desktop browsers</li>
                        <li>Built-in live Net Speed Meter with offline/reconnect alerts</li>
                        <li>Background Download Manager with Pause, Resume &amp; mini window</li>
                        <li>Play videos before saving with low-network adaptive buffering</li>
                        <li>Browse inside TeraBox subfolders and save individual files</li>
                    </ul>
                    <a href="{{ route('home') }}" class="btn btn-sm">Open Downloader</a>
                </article>
                <article class="card">
                    <span class="icon-box" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    </span>
                    <h3>For Developers &amp; App Builders</h3>
                    <p>Production-ready REST API &amp; embeddable player with zero third-party fees.</p>
                    <ul class="check-list">
                        <li>Unified <code>/api/media/resolve</code> plus dedicated endpoints per platform</li>
                        <li>Scoped <code>hoa_live_...</code> API keys, rate limits &amp; daily quotas</li>
                        <li>Range-seekable video proxy &amp; iframe-ready HLS/MP4 embed player</li>
                        <li>Live OpenAPI 3.1 JSON spec ready for bots, mobile apps &amp; scripts</li>
                        <li>Admin panel with Proxy Pool, relays &amp; optional self-hosted yt-dlp</li>
                    </ul>
                    <div class="cta-row">
                        <a href="{{ route('docs') }}" class="btn btn-outline btn-sm">Read API Docs</a>
                        <a href="{{ url('/api/openapi.json') }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">OpenAPI JSON</a>
                    </div>
                </article>
            </div>
        </section>

        {{-- 5. SAAS-READY ACCESS PLANS --}}
        <section class="section" id="plans" aria-labelledby="plans-title">
            <div class="section-head">
                <span class="section-kicker">Access Options</span>
                <h2 id="plans-title">Start Free &mdash; Scale Whenever You Need</h2>
                <p class="section-sub">Use the web downloader instantly, create a free developer account for API keys, or deploy your own server.</p>
            </div>
            <div class="grid-3">
                <article class="plan-card">
                    <span class="plan-badge">Everyday Use</span>
                    <h3>Visitor</h3>
                    <div class="plan-price">$0 <small>/ no signup needed</small></div>
                    <p class="section-sub" style="font-size:0.84rem;">Perfect for quick personal downloads on phone or laptop.</p>
                    <ul class="check-list">
                        <li>All 7 supported platforms</li>
                        <li>MP4 (360p&ndash;4K) &amp; MP3 audio</li>
                        <li>Built-in player &amp; speed meter</li>
                        <li>Browser extension compatible</li>
                    </ul>
                    <a href="{{ route('home') }}" class="btn btn-outline plan-cta">Start Now</a>
                </article>
                <article class="plan-card featured">
                    <span class="plan-badge" style="background:rgba(16,185,129,0.18); color:#6ee7b7; border-color:rgba(52,211,153,0.4);">Most Popular for Builders</span>
                    <h3>Developer Account</h3>
                    <div class="plan-price">Free <small>/ API portal access</small></div>
                    <p class="section-sub" style="font-size:0.84rem;">Connect bots, websites, and mobile apps with managed API keys.</p>
                    <ul class="check-list">
                        <li>Everything in Visitor</li>
                        <li>Personal play &amp; download history</li>
                        <li><code>hoa_live_...</code> keys &amp; rotation</li>
                        <li>App usage stats &amp; embed URLs</li>
                    </ul>
                    <a href="{{ route('auth.register') }}" class="btn plan-cta">Create Free Account</a>
                </article>
                <article class="plan-card">
                    <span class="plan-badge">Full Control</span>
                    <h3>Admin &amp; Self-Hosted</h3>
                    <div class="plan-price">Custom <small>/ your own server</small></div>
                    <p class="section-sub" style="font-size:0.84rem;">Run your own branded SaaS instance with complete privacy.</p>
                    <ul class="check-list">
                        <li>Admin Control Center &amp; toggles</li>
                        <li>Multi-region Proxy &amp; Relay Pool</li>
                        <li>Custom logo, favicon &amp; SEO schema</li>
                        <li>1-click GitHub updater &amp; backups</li>
                    </ul>
                    <a href="{{ route('pages.contact') }}" class="btn btn-outline plan-cta">Contact Us</a>
                </article>
            </div>
        </section>

        {{-- 6. PRO PLAYER SHOWCASE --}}
        <section class="section" aria-labelledby="player-showcase-title">
            <div class="section-head">
                <span class="section-kicker">Embed &amp; Playback</span>
                <h2 id="player-showcase-title">Built-in Pro Video Player &amp; Developer Embed</h2>
            </div>
            <div class="player-meta-grid">
                <div class="vp-preview">
                    <div class="vp-preview-top">
                        <span style="font-size:0.78rem; font-weight:700; color:#e2e8f0;">HOA Pro Player</span>
                        <span class="vp-chip">HLS.js + MP4 Range</span>
                    </div>
                    <div class="vp-preview-center">
                        <div class="vp-play-orb" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                        </div>
                        <div style="font-size:0.82rem; color:#e2e8f0; font-weight:600;">Smooth Playback Even on Slow Networks</div>
                    </div>
                    <div class="vp-preview-bar">
                        <div class="vp-bar-line"><div class="vp-bar-fill"></div></div>
                        <div class="vp-bar-meta">
                            <span>01:42 / 02:48 &bull; 1x</span>
                            <span>1080p HD &bull; PiP &bull; Fullscreen</span>
                        </div>
                    </div>
                </div>
                <div>
                    <h3 style="margin:0 0 6px; font-size:1.12rem; color:#f8fafc;">Ready for Visitors &amp; API Developers</h3>
                    <p style="margin:0; color:var(--muted); font-size:0.9rem;">
                        Every resolve API call returns a signed, iframe-ready <code>embed_url</code> powered by our self-hosted HLS &amp; MP4 player &mdash; no external CDN player scripts needed.
                    </p>
                    <div class="vp-meta-list">
                        <div class="vp-meta-item"><strong>Quality Switcher</strong><span>Switch MP4 &amp; HLS levels seamlessly.</span></div>
                        <div class="vp-meta-item"><strong>Pro Controls</strong><span>Speed (0.5x&ndash;2x), &plusmn;10s skip, PiP &amp; keys.</span></div>
                        <div class="vp-meta-item"><strong>Plug-and-Play Iframe</strong><span>Embed via <code>/player?token=...</code></span></div>
                        <div class="vp-meta-item"><strong>Direct Download Sync</strong><span>Saves active quality with live progress.</span></div>
                    </div>
                    <div class="cta-row">
                        <a href="{{ route('home') }}" class="btn">Try Pro Player</a>
                        <a href="{{ route('docs') }}#embed-player" class="btn btn-outline">Embed API Docs</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- 6b. SUPPORTED FORMATS & QUALITY GUIDE (SEO TABLE) --}}
        <section class="section" aria-labelledby="formats-title">
            <div class="section-head">
                <span class="section-kicker">Formats &amp; Quality</span>
                <h2 id="formats-title">Supported Video, Audio &amp; Container Formats</h2>
                <p class="section-sub">Choose small files to save mobile data or original HD/4K quality for big screens.</p>
            </div>
            <div class="tbl-wrap">
                <table class="fmt-tbl">
                    <thead>
                        <tr>
                            <th>Format</th>
                            <th>Quality / Bitrate</th>
                            <th>Best For</th>
                            <th>Device Support</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>MP4 (Direct)</strong></td><td>360p, 480p, 720p, 1080p, 2K, 4K, 8K</td><td>Everyday watching, WhatsApp &amp; social sharing</td><td>Android, iPhone, PC, Mac, TV</td></tr>
                        <tr><td><strong>HLS &rarr; MP4</strong></td><td>Adaptive HD (480p&ndash;1080p+)</td><td>Smooth streaming &amp; full-video downloads from M3U8 sources</td><td>All modern browsers</td></tr>
                        <tr><td><strong>MP3 Audio</strong></td><td>128, 192, 320, 360 kbps</td><td>Music, podcasts, speeches &amp; offline listening</td><td>Every phone &amp; music player</td></tr>
                        <tr><td><strong>M4A / Opus / WAV</strong></td><td>Native or lossless 1411 kbps (WAV)</td><td>Smaller crisp audio (M4A/Opus) or editing (WAV)</td><td>Mobile, desktop &amp; editors</td></tr>
                        <tr><td><strong>MKV / WEBM / AVI / MOV</strong></td><td>Source quality conversion</td><td>Desktop players, Apple QuickTime &amp; video editors</td><td>VLC, macOS, Windows</td></tr>
                        <tr><td><strong>Original Share File</strong></td><td>Unchanged source bytes</td><td>TeraBox archives, docs &amp; multi-GB videos</td><td>Direct disk download</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 6c. PRIVACY, SAFETY & TRUST STRIP --}}
        <section class="section" aria-labelledby="trust-title">
            <div class="section-head">
                <span class="section-kicker">Safe &amp; Transparent</span>
                <h2 id="trust-title">Privacy, Speed &amp; Safety Built In</h2>
                <p class="section-sub">Clear rules and honest expectations &mdash; designed for global visitors and SaaS teams.</p>
            </div>
            <div class="grid-3">
                <article class="card">
                    <h3>No Passwords Required</h3>
                    <p>You never enter your account password. Public links resolve directly, and optional cookies sent for Admin review are masked everywhere.</p>
                </article>
                <article class="card">
                    <h3>Signed, Expiring Links</h3>
                    <p>Every stream, download, and player embed link uses short-lived signed tokens so private upstream URLs stay protected.</p>
                </article>
                <article class="card">
                    <h3>Clear Policies &amp; Reporting</h3>
                    <p>Review our <a href="{{ route('pages.privacy') }}" style="color:#7dd3fc;">Privacy Policy</a>, <a href="{{ route('pages.terms') }}" style="color:#7dd3fc;">Terms</a>, or send a takedown/copyright notice via our <a href="{{ route('pages.report') }}" style="color:#7dd3fc;">Report page</a>.</p>
                </article>
            </div>
        </section>

        {{-- 6d. BROWSER EXTENSION SPOTLIGHT --}}
        <section class="section" aria-label="Browser extension">
            <div class="cta-banner" style="border-color:rgba(16,185,129,0.36);">
                <div>
                    <span class="plan-badge" style="background:rgba(16,185,129,0.16); color:#6ee7b7; border-color:rgba(52,211,153,0.35);">Chrome &bull; Edge &bull; Brave &bull; Firefox</span>
                    <h2>Download Directly in Your Own Browser</h2>
                    <p>Install the free HOA Browser Extension (Manifest V3) to detect videos automatically on YouTube, TeraBox, Facebook, Instagram, X, xHamster, and XNXX &mdash; ideal for very large 5-hour+ files with native pause and resume.</p>
                </div>
                <div class="cta-row">
                    <a href="{{ route('extension.index') }}" class="btn btn-ok">Download Extension</a>
                </div>
            </div>
        </section>

        {!! view()->file(resource_path('views/welcome.extra-sections.blade.php'), array_merge($__data, ['__siteName' => $__siteName]))->render() !!}

        {{-- 7. UPGRADED SEARCHABLE & CATEGORIZED FAQ ACCORDION --}}
        <section class="section faq" id="faq" aria-labelledby="faq-title">
            <div class="section-head">
                <span class="section-kicker">Help &amp; FAQ</span>
                <h2 id="faq-title">Common Questions</h2>
                <p class="section-sub">Search or pick a topic to get quick, clear answers.</p>
            </div>
            <div class="faq-shell">
                <div class="faq-toolbar">
                    <div class="faq-search-wrap">
                        <svg class="faq-search-ico" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="search" id="welcomeFaqSearch" class="faq-search" placeholder="Search questions (e.g. MP3, TeraBox, API)..." aria-label="Search FAQ">
                    </div>
                    <span class="faq-count" id="welcomeFaqCount">{{ count($__faqs) }} questions</span>
                </div>
                <div class="faq-chips" role="tablist" aria-label="FAQ categories">
                    <button type="button" class="faq-chip active" data-faq-cat="all">All</button>
                    <button type="button" class="faq-chip" data-faq-cat="downloads">Downloads</button>
                    <button type="button" class="faq-chip" data-faq-cat="formats">Formats</button>
                    <button type="button" class="faq-chip" data-faq-cat="mobile">Mobile</button>
                    <button type="button" class="faq-chip" data-faq-cat="privacy">Privacy</button>
                    <button type="button" class="faq-chip" data-faq-cat="api">API</button>
                </div>
                <div class="faq-list" id="welcomeFaqList">
                    @foreach ($__faqs as $idx => $faq)
                        <details class="faq-item" data-cat="{{ $faq['cat'] }}" {{ $idx === 0 ? 'open' : '' }}>
                            <summary>
                                <span class="faq-q-left">
                                    <span class="faq-num">{{ sprintf('%02d', $idx + 1) }}</span>
                                    <span>{{ $faq['q'] }}</span>
                                </span>
                                <span class="faq-cat">{{ ucfirst($faq['cat']) }}</span>
                                <span class="faq-chev" aria-hidden="true">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                                </span>
                            </summary>
                            <p class="faq-ans">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
                <div class="faq-empty" id="welcomeFaqEmpty" hidden>
                    No matching questions found. <a href="{{ route('pages.contact') }}" style="color:#7dd3fc;">Contact support</a> or browse the <a href="{{ route('pages.faq') }}" style="color:#7dd3fc;">full FAQ page</a>.
                </div>
            </div>
        </section>
        <script>
            (() => {
                const search = document.getElementById('welcomeFaqSearch');
                const chips = document.querySelectorAll('[data-faq-cat]');
                const items = Array.from(document.querySelectorAll('#welcomeFaqList .faq-item'));
                const countEl = document.getElementById('welcomeFaqCount');
                const emptyEl = document.getElementById('welcomeFaqEmpty');
                let activeCat = 'all';

                const applyFilter = () => {
                    const q = (search?.value || '').trim().toLowerCase();
                    let shown = 0;
                    items.forEach((el) => {
                        const matchCat = activeCat === 'all' || el.dataset.cat === activeCat;
                        const matchText = !q || el.textContent.toLowerCase().includes(q);
                        const visible = matchCat && matchText;
                        el.hidden = !visible;
                        if (visible) {
                            shown++;
                            if (q) el.open = true;
                        }
                    });
                    if (countEl) countEl.textContent = `${shown} ${shown === 1 ? 'question' : 'questions'}`;
                    if (emptyEl) emptyEl.hidden = shown > 0;
                };

                chips.forEach((btn) => btn.addEventListener('click', () => {
                    activeCat = btn.dataset.faqCat || 'all';
                    chips.forEach((c) => c.classList.toggle('active', c === btn));
                    applyFilter();
                }));
                search?.addEventListener('input', applyFilter);
            })();
        </script>

        {{-- 8. BOTTOM CONVERSION CTA --}}
        <section class="section" aria-label="Get started">
            <div class="cta-banner">
                <div>
                    <h2>Ready to Save Your First Video?</h2>
                    <p>Open the downloader and paste any public link, or install the browser extension for instant detection while you browse.</p>
                </div>
                <div class="cta-row">
                    <a href="{{ route('home') }}" class="btn">Open Downloader</a>
                    <a href="{{ route('extension.index') }}" class="btn btn-outline">Browser Extension</a>
                </div>
            </div>
        </section>
    </main>

    {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
</div>
</body>
</html>
