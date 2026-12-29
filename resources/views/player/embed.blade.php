{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} - {{ config('app.name', 'HOA Downloader') }}</title>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            background: #020617;
            color: #f8fafc;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            overflow: hidden;
        }
        .embed-stage {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .embed-expired {
            text-align: center;
            padding: 24px;
            max-width: 420px;
        }
        .embed-expired h1 { font-size: 1.05rem; margin: 0 0 8px; }
        .embed-expired p { margin: 0; color: #94a3b8; font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="embed-stage">
    @if ($expired)
        <div class="embed-expired">
            <h1>Video Token Missing or Expired</h1>
            <p>Re-resolve the media URL via the API to obtain a fresh signed <code>embed_url</code>.</p>
        </div>
    @else
        <div id="hoaEmbedPlayer" style="width:100%; height:100%;"></div>
    @endif
</div>

@if (! $expired)
    <script src="/js/hoa-player-abr.js?v=2.1.1"></script>
    <script src="/js/hoa-player.js?v=2.1.1"></script>
    <script>
        (() => {
            const container = document.getElementById('hoaEmbedPlayer');
            if (!container || typeof window.HoaProPlayer !== 'function') return;
            const player = new window.HoaProPlayer(container, { embed: true });
            player.load({
                title: @json($title),
                platform: @json($platform),
                poster: @json($poster),
                qualities: @json($qualities),
                autoplay: @json($autoplay),
                showDownload: @json($showDownload),
            });
        })();
    </script>
@endif
</body>
</html>
