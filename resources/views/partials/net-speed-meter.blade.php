{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    /**
     * Reusable built-in Net Speed Meter header pill + popover partial.
     *
     * Loads `public/css/hoa-net-meter.css` and `public/js/hoa-net-meter.js`
     * at most once per request.
     */
    static $__hoaNetMeterAssetsPrinted = false;
    $__emitAssets = ! $__hoaNetMeterAssetsPrinted;
    $__hoaNetMeterAssetsPrinted = true;
@endphp
@if ($__emitAssets)
    <link rel="stylesheet" href="{{ asset('css/hoa-net-meter.css') }}?v=1.4.4">
    <script defer src="{{ asset('js/hoa-net-meter.js') }}?v=1.4.4"></script>
@endif
<div class="hoa-nm-wrap" data-hoa-nm-ping="{{ route('api.network.ping') }}" data-hoa-nm-probe="{{ route('api.network.probe') }}">
    <button type="button" class="hoa-nm-pill" title="Live Network &amp; Download Speed — click for speed test" aria-label="Network speed meter">
        <span class="hoa-nm-dot good" aria-hidden="true"></span>
        <span class="hoa-nm-arrow" aria-hidden="true">&darr;</span>
        <span class="hoa-nm-val">...</span>
        <span class="hoa-nm-meta"></span>
    </button>
    <div class="hoa-nm-pop" role="dialog" aria-label="Live Network Speed Details">
        <div class="hoa-nm-pop-head" title="Drag to move (double-click to reset)">
            <span class="hoa-nm-pop-title-wrap">
                <span class="hoa-nm-grip" aria-hidden="true">&#8942;&#8942;</span>
                <span class="hoa-nm-pop-title">Live Net Speed Meter</span>
            </span>
            <span style="display:inline-flex;align-items:center;gap:5px;">
                <button type="button" class="hoa-nm-dock-btn" data-nm="dock" title="Reset position">Reset</button>
                <span class="hoa-nm-badge good" data-nm="badge">Ready</span>
            </span>
        </div>
        <div class="hoa-nm-big-row">
            <div class="hoa-nm-big" data-nm="big">&mdash;<small>Mbps</small></div>
            <div class="hoa-nm-sub-mode" data-nm="mode">Measuring...</div>
        </div>
        <svg class="hoa-nm-spark" viewBox="0 0 260 44" preserveAspectRatio="none" data-nm="spark" aria-hidden="true"></svg>
        <div class="hoa-nm-stats">
            <div class="hoa-nm-stat">
                <div class="hoa-nm-stat-k">Page Load</div>
                <div class="hoa-nm-stat-v" data-nm="page">&mdash;</div>
            </div>
            <div class="hoa-nm-stat">
                <div class="hoa-nm-stat-k">Ping</div>
                <div class="hoa-nm-stat-v" data-nm="ping">&mdash;</div>
            </div>
            <div class="hoa-nm-stat">
                <div class="hoa-nm-stat-k">Active DL</div>
                <div class="hoa-nm-stat-v" data-nm="dl">Idle</div>
            </div>
        </div>
        <div class="hoa-nm-meta-line" data-nm="info">Online &bull; Waiting for speed sample</div>
        <div class="hoa-nm-actions">
            <button type="button" class="hoa-nm-btn" data-nm="test">Run Live Speed Test</button>
            <label class="hoa-nm-auto" title="Optional: auto-test every 15s (uses ~512 KB per check)">
                <input type="checkbox" data-nm="auto">
                <span>Auto 15s</span>
            </label>
        </div>
        <div class="hoa-nm-resize" data-nm="resize" title="Drag to resize" aria-hidden="true"></div>
    </div>
</div>
