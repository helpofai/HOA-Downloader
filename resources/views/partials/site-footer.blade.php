{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    $__pagesSvc = app(\App\Services\SitePagesService::class);
    $__siteCfg = $__pagesSvc->getConfig();
    $__footerPages = $__pagesSvc->getFooterPages();
@endphp
<footer class="hoa-site-footer" style="margin-top:20px; padding:18px 20px; border-radius:14px; border:1px solid rgba(148,163,184,0.18); background:rgba(15,23,42,0.72); display:flex; flex-direction:column; gap:12px; font-size:0.82rem; color:#94a3b8;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
        <div style="display:flex; flex-direction:column; gap:3px;">
            <strong style="color:#f1f5f9; font-size:0.9rem;">{{ $__siteCfg['site_name'] ?? config('app.name', 'HOA Downloader') }}</strong>
            @if (! empty($__siteCfg['footer_tagline']))
                <span>{{ $__siteCfg['footer_tagline'] }}</span>
            @endif
        </div>
        @if (! empty($__siteCfg['show_footer_links']) && count($__footerPages) > 0)
            <nav aria-label="Footer navigation" style="display:flex; flex-wrap:wrap; align-items:center; gap:8px 16px;">
                @foreach ($__footerPages as $__fp)
                    <a href="{{ $__pagesSvc->urlForSlug($__fp['slug']) }}" style="color:#cbd5e1; text-decoration:none; font-weight:500; transition:color .15s;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='#cbd5e1'">{{ $__fp['title'] }}</a>
                @endforeach
            </nav>
        @endif
    </div>
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding-top:10px; border-top:1px solid rgba(148,163,184,0.12); font-size:0.78rem; color:#64748b;">
        <span>{{ $__siteCfg['footer_copyright'] ?? ('© '.date('Y').' HOA Downloader. All rights reserved.') }}</span>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:14px;">
            @if (! empty($__siteCfg['contact_email']))
                <a href="mailto:{{ $__siteCfg['contact_email'] }}" style="color:#94a3b8; text-decoration:none;">{{ $__siteCfg['contact_email'] }}</a>
            @endif
            <a href="{{ route('extension.index') }}" style="color:#94a3b8; text-decoration:none;">Extension</a>
            <a href="{{ route('docs') }}" style="color:#94a3b8; text-decoration:none;">API Docs</a>
        </div>
    </div>
</footer>
