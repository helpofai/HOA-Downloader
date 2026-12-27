{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    /**
     * Reusable brand logo mark partial.
     *
     * Renders uploaded custom logo when present, otherwise renders the built-in
     * animated HOA Downloader SVG logo (`variant: 'full'`) or animated icon
     * favicon (`variant: 'icon'`).
     *
     * Params:
     *   - `$slot`    (string, optional: 'logo' or 'logo_dark', default 'logo')
     *   - `$variant` (string, optional: 'full' or 'icon', default 'full')
     *   - `$height`  (int, optional override)
     *   - `$alt`     (string, optional)
     *   - `$class`   (string, optional extra CSS class)
     */
    $__svc = app(\App\Services\SiteBrandingService::class);
    $__b = $__svc->get();
    $__variant = ($variant ?? 'full') === 'icon' ? 'icon' : 'full';
    $__slot = ($slot ?? 'logo') === 'logo_dark' ? 'logo_dark' : 'logo';
    $__url = $__variant === 'icon'
        ? $__svc->effectiveAssetUrl('favicon')
        : ($__svc->assetUrl($__slot) ?? $__svc->effectiveAssetUrl('logo'));
    $__defaultH = $__variant === 'icon' ? 34 : (int) ($__b['logo_height'] ?? 40);
    $__logoH = max(20, min(72, (int) ($height ?? $__defaultH)));
    $__alt = (string) ($alt ?? $__b['brand_name'] ?? config('app.name', 'HOA Downloader'));
    $__maxW = $__variant === 'icon' ? $__logoH.'px' : (string) ($maxWidth ?? '260px');
    $__extraClass = trim((string) ($class ?? ''));
@endphp
@if ($__url)
    <img src="{{ $__url }}" alt="{{ $__alt }}" class="hoa-brand-logo-img{{ $__extraClass !== '' ? ' '.$__extraClass : '' }}" style="height:{{ $__logoH }}px;width:auto;max-width:{{ $__maxW }};object-fit:contain;display:block;flex-shrink:0;">
@else
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
@endif
