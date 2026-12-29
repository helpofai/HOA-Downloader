{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    $__ptSvc = app(\App\Services\Admin\PlatformToggleService::class);
    $__ptCatalog = \App\Services\Admin\PlatformToggleService::CATALOG;
    $__ptMap = $__ptSvc->getEnabledMap();
    $__ptOnCount = count(array_filter($__ptMap));
@endphp
<div class="card">
    <div class="card-head">
        <div>
            <h2>Platform Availability Switches ({{ $__ptOnCount }} / {{ count($__ptCatalog) }} Active)</h2>
            <div class="sub">Enable or disable any platform in 1 click. Disabled platforms are hidden from the Downloader UI and return <code>HTTP 503</code> on API endpoints.</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; margin-bottom:14px;">
        @foreach ($__ptCatalog as $pKey => $pMeta)
            @php $isOn = ! empty($__ptMap[$pKey]); @endphp
            <div style="background:rgba(15,23,42,0.72); border:1px solid {{ $isOn ? 'rgba(16,185,129,0.38)' : 'rgba(239,68,68,0.32)' }}; border-radius:11px; padding:11px 12px; display:flex; flex-direction:column; gap:8px;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                    <div style="display:flex; align-items:center; gap:7px; min-width:0;">
                        <span class="pill {{ $isOn ? 'ok' : 'off' }}">{{ $pMeta['badge'] }}</span>
                        <strong style="font-size:0.88rem; color:#f8fafc;">{{ $pMeta['label'] }}</strong>
                    </div>
                    <span class="pill {{ $isOn ? 'ok' : 'warn' }}">{{ $isOn ? 'ON' : 'OFF' }}</span>
                </div>
                <div class="sub" style="font-size:0.74rem; line-height:1.35;">{{ $pMeta['note'] }}</div>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-top:auto;">
                    <form method="POST" action="{{ route('admin.platforms.toggle') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="platform" value="{{ $pKey }}">
                        <input type="hidden" name="enabled" value="{{ $isOn ? '0' : '1' }}">
                        <input type="hidden" name="return_tab" value="overview">
                        <button type="submit" class="btn-sm {{ $isOn ? 'btn-warn' : 'btn-ok' }}">{{ $isOn ? 'Disable' : 'Enable' }}</button>
                    </form>
                    @if (! empty($pMeta['admin_tab']))
                        <button type="button" class="btn-sm btn-sec" data-jump="{{ $pMeta['admin_tab'] }}">Settings</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <details class="collapse-box">
        <summary>How Platform Switches Work &amp; Env Key Reference</summary>
        <div class="sub" style="margin-top:8px; line-height:1.6;">
            <strong>Single source of truth:</strong> Turning <strong>YouTube</strong>, <strong>Facebook</strong>, <strong>Instagram</strong>, <strong>X / Twitter</strong>, <strong>xHamster</strong>, or <strong>XNXX</strong> OFF here automatically updates the checkbox inside its own Admin tab (<code>#youtube</code>, <code>#facebook</code>, <code>#instagram</code>, <code>#twitter</code>, <code>#xhamster</code>, <code>#xnxx</code>).
        </div>
        <pre style="margin:8px 0 0; font-size:0.76rem; line-height:1.55;"># Example .env defaults (safe boolean flags)
TERABOX_ENABLED=true
YT_DOWNLOADER_ENABLED=true
FB_DOWNLOADER_ENABLED=true
IG_DOWNLOADER_ENABLED=true
X_DOWNLOADER_ENABLED=true
XH_DOWNLOADER_ENABLED=true
XNXX_DOWNLOADER_ENABLED=true</pre>
    </details>
</div>
