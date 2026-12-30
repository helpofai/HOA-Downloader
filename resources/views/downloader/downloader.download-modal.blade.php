{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<div class="dl-manager-modal" id="downloadManagerModal" role="dialog" aria-label="Download Manager" aria-live="polite">
    <div class="dlm-header" id="downloadManagerHeader" title="Drag to move download popup">
        <div class="dlm-title-wrap">
            <span class="dlm-grip" aria-hidden="true">⋮⋮</span>
            <span class="dlm-title">Downloads</span>
            <span class="dlm-count-pill" id="dlmSummaryPill">0 active</span>
        </div>
        <div class="dlm-head-actions">
            <select id="dlmThreadsSelect" class="dlm-icon-btn" title="Parallel Range connections (IDM-style multi-part download)" aria-label="Download connections" style="padding:2px 4px;">
                <option value="1">1x</option>
                <option value="2">2x</option>
                <option value="4" selected>4x</option>
            </select>
            <select id="dlmSpeedLimitSelect" class="dlm-icon-btn" title="Download speed limit (live throttle, like Flixmate -r)" aria-label="Speed limit" style="padding:2px 4px;">
                <option value="0" selected>∞</option>
                <option value="524288">512K</option>
                <option value="1048576">1M</option>
                <option value="2097152">2M</option>
                <option value="5242880">5M</option>
                <option value="10485760">10M</option>
            </select>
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
    <div class="dlm-resize" id="dlmResizeHandle" title="Drag to resize" aria-hidden="true"></div>
</div>
<style>
.dlm-parts-bar{display:flex;gap:2px;margin-top:4px;height:5px;border-radius:999px;overflow:hidden;background:rgba(148,163,184,0.12)}
.dlm-parts-bar[hidden]{display:none}
.dlm-part-seg{flex:1;min-width:2px;background:rgba(148,163,184,0.22);transition:background .18s ease}
.dlm-part-seg.active{background:linear-gradient(90deg,#38bdf8,#60a5fa)}
.dlm-part-seg.done{background:#10b981}
</style>
<script defer src="{{ asset('js/hoa-dlm-store.js') }}?v=1.0.0"></script>
<script defer src="{{ asset('js/hoa-dlm-engine.js') }}?v=1.1.0"></script>
<script defer src="{{ asset('js/hoa-dlm-disk.js') }}?v=1.0.0"></script>
<script defer src="{{ asset('js/hoa-dlm-resize.js') }}?v=1.0.1"></script>

<button type="button" class="dl-bg-pill" id="dlBgPill" title="Open background downloads">
    <span class="dl-bg-dot" id="dlBgDot"></span>
    <span id="dlBgPillText">Downloads</span>
    <span class="dl-bg-bar"><span id="dlBgPillBar"></span></span>
    <span id="dlBgPillMeta" style="color:#67e8f9;font-size:0.74rem;">0 B/s</span>
</button>
