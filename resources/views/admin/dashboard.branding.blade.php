{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    $__bs = $siteBrandingService ?? app(\App\Services\SiteBrandingService::class);
    $__b = $siteBranding ?? $__bs->get();
    $__slots = \App\Services\SiteBrandingService::ASSET_SLOTS;
    $__favUrl = $__bs->effectiveAssetUrl('favicon');
    $__favCustom = $__bs->assetUrl('favicon') !== null;
    $__logoUrl = $__bs->effectiveAssetUrl('logo');
    $__logoCustom = $__bs->assetUrl('logo') !== null;
    $__ogUrl = $__bs->assetUrl('og_image');
    $__siteHost = parse_url(url('/'), PHP_URL_HOST) ?: 'downloader.helpofai.com';
    $__uploadedCount = collect(array_keys($__slots))->filter(fn ($s) => $__bs->assetUrl($s) !== null)->count();
@endphp
<style>
    .brd-tabs { display: flex; flex-wrap: wrap; gap: 6px; border-bottom: 1px solid var(--border); padding-bottom: 12px; margin-bottom: 16px; }
    .brd-tab { background: var(--surface-2); border: 1px solid var(--border); color: var(--muted); border-radius: 9px; padding: 7px 14px; font-size: 0.82rem; font-weight: 600; cursor: pointer; }
    .brd-tab:hover { color: var(--text); border-color: rgba(96, 165, 250, 0.35); }
    .brd-tab.active { background: linear-gradient(135deg, rgba(37,99,235,0.28), rgba(14,165,233,0.16)); border-color: rgba(56,189,248,0.48); color: #fff; }
    .brd-pane { display: none; }
    .brd-pane.active { display: block; }
    .brd-preview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; }
    .brd-mock { background: rgba(9, 14, 26, 0.72); border: 1px solid var(--border); border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    .brd-mock-label { font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; }
    .brd-browser-tab { display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border-radius: 9px 9px 4px 4px; background: #1e293b; border: 1px solid rgba(148,163,184,0.2); font-size: 0.78rem; color: #e2e8f0; max-width: 100%; overflow: hidden; }
    .brd-browser-tab img { width: 16px; height: 16px; object-fit: contain; flex-shrink: 0; }
    .brd-browser-tab span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .brd-serp-url { font-size: 0.72rem; color: #86efac; }
    .brd-serp-title { font-size: 0.9rem; font-weight: 700; color: #93c5fd; line-height: 1.25; }
    .brd-serp-desc { font-size: 0.76rem; color: #94a3b8; line-height: 1.4; }
    .brd-og-card { border: 1px solid rgba(148,163,184,0.2); border-radius: 10px; overflow: hidden; background: #0f172a; }
    .brd-og-img { height: 74px; background: linear-gradient(135deg, #1e3a8a, #0e7490 55%, #047857); display: flex; align-items: center; justify-content: center; overflow: hidden; color: rgba(255,255,255,0.85); font-size: 0.74rem; font-weight: 700; }
    .brd-og-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .brd-asset-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; }
    .brd-asset-card { background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
    .brd-checker {
        height: 92px; border-radius: 10px; border: 1px solid rgba(148,163,184,0.22);
        background-color: #111827;
        background-image: linear-gradient(45deg, rgba(148,163,184,0.12) 25%, transparent 25%), linear-gradient(-45deg, rgba(148,163,184,0.12) 25%, transparent 25%), linear-gradient(45deg, transparent 75%, rgba(148,163,184,0.12) 75%), linear-gradient(-45deg, transparent 75%, rgba(148,163,184,0.12) 75%);
        background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 8px;
    }
    .brd-checker img { max-width: 100%; max-height: 76px; object-fit: contain; display: block; }
    .brd-checker.og img { max-height: 82px; width: 100%; object-fit: cover; border-radius: 6px; }
    .brd-field-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    .brd-field label { display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
    .brd-field input[type="text"], .brd-field input[type="url"], .brd-field input[type="number"], .brd-field select, .brd-field textarea {
        width: 100%; background: #090e1c; border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 8px 11px; font-size: 0.86rem;
    }
    .brd-field input[type="color"] { width: 46px; height: 36px; border: 1px solid var(--border); border-radius: 7px; background: #090e1c; padding: 2px; cursor: pointer; }
    .brd-check { display: inline-flex; align-items: center; gap: 8px; font-size: 0.83rem; color: var(--text); cursor: pointer; }
    .brd-counter.ok { color: #6ee7b7; }
    .brd-counter.warn { color: #fcd34d; }
    .brd-counter.err { color: #fca5a5; }
    .brd-help { display: block; margin-top: 4px; font-size: 0.72rem; line-height: 1.4; color: #8fa1c7; }
    .brd-doc-box {
        margin-top: 16px; padding: 13px 15px; border-radius: 11px;
        background: rgba(15, 23, 42, 0.68); border: 1px solid rgba(56, 189, 248, 0.24);
        font-size: 0.8rem; line-height: 1.6; color: #cbd5e1;
    }
    .brd-doc-box strong { color: #f8fafc; }
    .brd-doc-box h4 { margin: 0 0 6px; font-size: 0.84rem; color: #7dd3fc; }
    .brd-doc-box ul { margin: 4px 0 0; padding-left: 18px; }
    .brd-doc-box li { margin-bottom: 4px; }
</style>

<section class="section-panel" data-section-panel="branding" data-title="Site Branding, Favicon, Logo &amp; Global SEO">
    {{-- KPI Summary --}}
    <div class="stats">
        <div class="stat">
            <div class="stat-label">Uploaded Assets</div>
            <div class="stat-val">{{ $__uploadedCount }} / {{ count($__slots) }}</div>
            <div class="stat-sub">Stored in <code>public/uploads/branding/</code> (safe across updates)</div>
        </div>
        <div class="stat">
            <div class="stat-label">Brand Name</div>
            <div class="stat-val" style="font-size:1.15rem;">{{ $__b['brand_name'] }}</div>
            <div class="stat-sub">Theme: <code>{{ $__b['theme_color'] }}</code> &bull; Logo height: {{ $__b['logo_height'] }}px</div>
        </div>
        <div class="stat">
            <div class="stat-label">Search Indexing</div>
            <div class="stat-val" style="font-size:1.15rem;">{{ str_contains($__b['seo_robots'], 'noindex') ? 'Hidden' : 'Indexable' }}</div>
            <div class="stat-sub"><code>{{ $__b['seo_robots'] }}</code></div>
        </div>
        <div class="stat">
            <div class="stat-label">Analytics / PWA</div>
            <div class="stat-val" style="font-size:1.15rem;">{{ !empty($__b['ga_measurement_id']) ? $__b['ga_measurement_id'] : 'No GA4' }}</div>
            <div class="stat-sub">Manifest: {{ !empty($__b['pwa_enabled']) ? 'Enabled (/manifest.webmanifest)' : 'Disabled' }}</div>
        </div>
    </div>

    {{-- Live Preview Strip --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Live Brand &amp; SEO Preview</h2>
                <div class="sub">See how your uploaded favicon, logo, title, and social preview image appear to visitors and search engines.</div>
            </div>
            @if (!empty($__b['pwa_enabled']))
                <a href="{{ route('manifest') }}" target="_blank" rel="noopener" class="btn-sm btn-sec" style="text-decoration:none;">View manifest.webmanifest</a>
            @endif
        </div>
        <div class="brd-preview-grid">
            <div class="brd-mock">
                <div class="brd-mock-label">Browser Tab (Favicon)</div>
                <div class="brd-browser-tab">
                    @if ($__favUrl)
                        <img src="{{ $__favUrl }}" alt="Favicon preview">
                    @else
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    @endif
                    <span id="brdPrevTabTitle">{{ $__b['seo_title'] }}</span>
                </div>
                <div class="sub" style="font-size:0.74rem;">Active: {{ $__favCustom ? 'Custom ('.strtoupper($__bs->assetMeta('favicon')['ext'] ?? 'file').')' : 'Built-in Animated SVG' }}</div>
            </div>

            <div class="brd-mock">
                <div class="brd-mock-label">Navbar Brand Logo</div>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;background:#070b14;border:1px solid rgba(148,163,184,0.16);min-height:52px;">
                    @if ($__logoUrl)
                        <img src="{{ $__logoUrl }}" alt="Logo preview" style="height:{{ min(48, (int) $__b['logo_height']) }}px;width:auto;max-width:240px;object-fit:contain;">
                    @endif
                    @if ($__logoCustom && !empty($__b['show_logo_text']))
                        <strong style="font-size:0.9rem;color:#f8fafc;">{{ $__b['brand_name'] }}</strong>
                    @endif
                </div>
                <div class="sub" style="font-size:0.74rem;">{{ $__logoCustom ? 'Custom Upload Active' : 'Built-in Animated SVG Default' }}</div>
            </div>

            <div class="brd-mock">
                <div class="brd-mock-label">Google Search Result (SERP)</div>
                <div class="brd-serp-url">{{ $__siteHost }}</div>
                <div class="brd-serp-title" id="brdPrevSerpTitle">{{ \Illuminate\Support\Str::limit($__b['seo_title'], 62) }}</div>
                <div class="brd-serp-desc" id="brdPrevSerpDesc">{{ \Illuminate\Support\Str::limit($__b['seo_meta_description'], 155) }}</div>
            </div>

            <div class="brd-mock">
                <div class="brd-mock-label">Social Card (WhatsApp / X / FB)</div>
                <div class="brd-og-card">
                    <div class="brd-og-img">
                        @if ($__ogUrl)
                            <img src="{{ $__ogUrl }}" alt="Open Graph preview">
                        @else
                            <span>1200 &times; 630 OG Image</span>
                        @endif
                    </div>
                    <div style="padding:7px 9px;">
                        <div style="font-size:0.72rem;font-weight:700;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $__b['seo_title'] }}</div>
                        <div style="font-size:0.68rem;color:#64748b;">{{ $__siteHost }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Tabbed Management Card --}}
    <div class="card">
        <div class="brd-tabs" role="tablist">
            <button type="button" class="brd-tab active" data-brd-tab="assets">Favicon &amp; Brand Logos</button>
            <button type="button" class="brd-tab" data-brd-tab="seo">Website SEO &amp; Social Cards</button>
            <button type="button" class="brd-tab" data-brd-tab="verify">Verification, Analytics &amp; PWA</button>
            <button type="button" class="brd-tab" data-brd-tab="guide">Beginner Setup Guide</button>
        </div>

        {{-- TAB 1: ASSETS & IDENTITY --}}
        <div class="brd-pane active" data-brd-pane="assets">
            <div class="brd-asset-grid" style="margin-bottom:20px;">
                @foreach ($__slots as $slotKey => $spec)
                    @php
                        $__meta = $__bs->assetMeta($slotKey);
                        $__url = $__bs->assetUrl($slotKey);
                        $__effUrl = $__bs->effectiveAssetUrl($slotKey);
                        $__accept = implode(',', array_map(fn ($e) => '.'.$e, $spec['exts']));
                    @endphp
                    <div class="brd-asset-card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                            <div>
                                <div style="font-weight:700;font-size:0.9rem;color:#f8fafc;">{{ $spec['label'] }}</div>
                                <div class="sub" style="font-size:0.72rem;">{{ strtoupper(implode(', ', $spec['exts'])) }} &bull; Max {{ round($spec['max_kb'] / 1024, 1) }} MB</div>
                            </div>
                            <span class="pill {{ $__url ? 'ok' : '' }}">{{ $__url ? strtoupper($__meta['ext'] ?? 'SET') : ($__effUrl ? 'Default SVG' : 'None') }}</span>
                        </div>
                        <div class="brd-checker {{ $slotKey === 'og_image' ? 'og' : '' }}">
                            @if ($__effUrl)
                                <img src="{{ $__effUrl }}" alt="{{ $spec['label'] }}">
                            @else
                                <span class="sub" style="font-size:0.76rem;">No custom file uploaded</span>
                            @endif
                        </div>
                        @if ($__url && $__meta)
                            <div class="sub" style="font-size:0.72rem;">
                                {{ number_format(($__meta['bytes'] ?? 0) / 1024, 1) }} KB
                                @if (!empty($__meta['width']) && !empty($__meta['height'])) &bull; {{ $__meta['width'] }}&times;{{ $__meta['height'] }} px @endif
                                &bull; <a href="{{ $__url }}" target="_blank" rel="noopener" style="color:#93c5fd;">Open Full</a>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('admin.branding.upload', $slotKey) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
                            @csrf
                            <input type="file" name="asset_file" accept="{{ $__accept }}" required style="font-size:0.78rem;width:100%;">
                            <div class="row-actions">
                                <button type="submit" class="btn-sm btn-ok">Upload {{ $__url ? 'New' : 'File' }}</button>
                            </div>
                        </form>
                        @if ($__url)
                            <form method="POST" action="{{ route('admin.branding.delete', $slotKey) }}" onsubmit="return confirm('Remove this uploaded asset and revert to default?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-sm btn-danger">Remove</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.branding.settings') }}" style="border-top:1px solid var(--border);padding-top:16px;">
                @csrf
                <h3 style="margin:0 0 10px;">Brand Identity, Colors &amp; Display Options</h3>
                <div class="brd-field-grid">
                    <div class="brd-field">
                        <label>Brand / Site Name</label>
                        <input type="text" name="brand_name" value="{{ $__b['brand_name'] }}" required maxlength="80">
                        <span class="brd-help">Shown in page titles, footer, Organization schema, and PWA app name.</span>
                    </div>
                    <div class="brd-field">
                        <label>Short Name / Monogram</label>
                        <input type="text" name="brand_short_name" value="{{ $__b['brand_short_name'] }}" maxlength="12" placeholder="HOA">
                        <span class="brd-help">Compact 2–4 letter fallback label (e.g., <code>HOA</code>) used on tight layouts.</span>
                    </div>
                    <div class="brd-field">
                        <label>Logo Height (px)</label>
                        <input type="number" name="logo_height" min="20" max="80" value="{{ $__b['logo_height'] }}" required>
                        <span class="brd-help">Controls navbar/header logo height in pixels (recommended: <code>36–46</code> px).</span>
                    </div>
                    <div class="brd-field">
                        <label>Browser Theme Color</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <input type="color" id="brdThemePick" value="{{ $__b['theme_color'] }}">
                            <input type="text" name="theme_color" id="brdThemeHex" value="{{ $__b['theme_color'] }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                        <span class="brd-help">Tints the mobile Chrome/Safari address bar &amp; task switcher (e.g., <code>#070b14</code>).</span>
                    </div>
                    <div class="brd-field">
                        <label>Accent Color</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <input type="color" id="brdAccentPick" value="{{ $__b['accent_color'] }}">
                            <input type="text" name="accent_color" id="brdAccentHex" value="{{ $__b['accent_color'] }}" pattern="^#[0-9A-Fa-f]{6}$" required>
                        </div>
                        <span class="brd-help">Primary brand highlight color in hex format (e.g., <code>#2563eb</code>).</span>
                    </div>
                    <div class="brd-field" style="grid-column:span 2;">
                        <label>Brand Tagline</label>
                        <input type="text" name="brand_tagline" value="{{ $__b['brand_tagline'] }}" maxlength="200">
                        <span class="brd-help">Short one-line description of your site (max 200 chars).</span>
                    </div>
                </div>
                {{-- Preserve PWA + Social values submitted alongside branding form --}}
                <input type="hidden" name="pwa_short_name" value="{{ $__b['pwa_short_name'] }}">
                <input type="hidden" name="pwa_description" value="{{ $__b['pwa_description'] }}">
                <input type="hidden" name="pwa_bg_color" value="{{ $__b['pwa_bg_color'] }}">
                <input type="hidden" name="pwa_enabled" value="{{ !empty($__b['pwa_enabled']) ? '1' : '0' }}">
                @foreach (['social_facebook', 'social_twitter', 'social_instagram', 'social_youtube', 'social_telegram', 'social_github'] as $__sk)
                    <input type="hidden" name="{{ $__sk }}" value="{{ $__b[$__sk] ?? '' }}">
                @endforeach
                <div style="margin:12px 0;">
                    <label class="brd-check"><input type="checkbox" name="show_logo_text" value="1" {{ !empty($__b['show_logo_text']) ? 'checked' : '' }}> Show site name text beside the logo image</label>
                    <span class="brd-help">Turn this <strong>OFF</strong> if your uploaded logo already contains your site name text (avoids duplicate text).</span>
                </div>
                <button type="submit" class="btn-sm btn-ok">Save Brand Identity</button>
            </form>
            <div class="brd-doc-box">
                <h4>Quick Asset Notes</h4>
                <ul>
                    <li>If no custom logo or favicon is uploaded, the site automatically uses the built-in animated SVGs (<code>public/brand/</code>).</li>
                    <li>Clicking <strong>Remove</strong> deletes your uploaded file from <code>public/uploads/branding/</code> and restores the built-in SVG immediately.</li>
                    <li>All uploaded SVGs are auto-sanitized (strips scripts, event handlers &amp; external entities) before saving.</li>
                </ul>
            </div>
            {!! view()->file(resource_path('views/admin/dashboard.branding-docs.blade.php'), ['section' => 'assets'])->render() !!}
        </div>

        {{-- TAB 2: WEBSITE SEO & SOCIAL CARDS --}}
        <div class="brd-pane" data-brd-pane="seo">
            <form method="POST" action="{{ route('admin.branding.seo') }}">
                @csrf
                <div class="brd-field-grid">
                    <div class="brd-field">
                        <label>Homepage SEO Title <span id="brdTitleCount" class="brd-counter ok">0/60</span></label>
                        <input type="text" name="seo_title" id="brdSeoTitle" value="{{ $__b['seo_title'] }}" required maxlength="120">
                        <span class="brd-help">Main clickable headline on Google &amp; browser tabs. Keep <strong>50–60 chars</strong> so it doesn&rsquo;t get cut off (e.g., <code>MyApp — Free Video &amp; MP3 Downloader</code>).</span>
                    </div>
                    <div class="brd-field">
                        <label>Inner Page Title Suffix</label>
                        <input type="text" name="seo_title_suffix" value="{{ $__b['seo_title_suffix'] }}" maxlength="60" placeholder="— HOA Downloader">
                        <span class="brd-help">Appended after page titles like Privacy Policy or About (e.g., <code>Privacy Policy — HOA Downloader</code>).</span>
                    </div>
                    <div class="brd-field" style="grid-column:1 / -1;">
                        <label>Meta Description <span id="brdDescCount" class="brd-counter ok">0/160</span></label>
                        <textarea name="seo_meta_description" id="brdSeoDesc" rows="3" required maxlength="320">{{ $__b['seo_meta_description'] }}</textarea>
                        <span class="brd-help">Short summary shown under your Google title and in WhatsApp/Telegram link previews. Best length: <strong>120–155 characters</strong> with clear action words.</span>
                    </div>
                    <div class="brd-field" style="grid-column:1 / -1;">
                        <label>Meta Keywords (comma-separated)</label>
                        <input type="text" name="seo_meta_keywords" value="{{ $__b['seo_meta_keywords'] }}" maxlength="400">
                        <span class="brd-help">Optional topic keywords separated by commas (e.g., <code>video downloader, mp3 converter, hd saver</code>). Google ignores this tag, though some minor engines read it.</span>
                    </div>
                    <div class="brd-field">
                        <label>Author / Publisher</label>
                        <input type="text" name="seo_author" value="{{ $__b['seo_author'] }}" maxlength="120">
                        <span class="brd-help">Outputs <code>&lt;meta name="author"&gt;</code>. Example: <code>Your Name / Your Brand Team</code>.</span>
                    </div>
                    <div class="brd-field">
                        <label>Robots Indexing Directive</label>
                        <select name="seo_robots">
                            @foreach (['index, follow' => 'Index & Follow (Recommended)', 'index, nofollow' => 'Index, No Follow', 'noindex, follow' => 'No Index, Follow', 'noindex, nofollow' => 'No Index & No Follow (Private)'] as $val => $lbl)
                                <option value="{{ $val }}" {{ $__b['seo_robots'] === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <span class="brd-help"><strong>index, follow</strong> lets Google list your site. Use <strong>noindex, nofollow</strong> only for private/staging sites.</span>
                    </div>
                    <div class="brd-field">
                        <label>Canonical Base URL (optional)</label>
                        <input type="url" name="seo_canonical_base" value="{{ $__b['seo_canonical_base'] }}" placeholder="{{ url('/') }}">
                        <span class="brd-help">Prevents duplicate URL issues between <code>http</code>/<code>https</code> or <code>www</code>/non-<code>www</code>. Leave blank to auto-use your current domain.</span>
                    </div>
                    <div class="brd-field">
                        <label>Open Graph Type</label>
                        <select name="og_type">
                            <option value="website" {{ $__b['og_type'] === 'website' ? 'selected' : '' }}>website</option>
                            <option value="webapp" {{ $__b['og_type'] === 'webapp' ? 'selected' : '' }}>webapp</option>
                        </select>
                        <span class="brd-help">Sets <code>og:type</code> for Facebook, WhatsApp, Telegram &amp; LinkedIn previews. <code>website</code> works best for almost all sites.</span>
                    </div>
                    <div class="brd-field">
                        <label>Twitter / X Card Layout</label>
                        <select name="twitter_card">
                            <option value="summary_large_image" {{ $__b['twitter_card'] === 'summary_large_image' ? 'selected' : '' }}>Large Image Card (1200&times;630)</option>
                            <option value="summary" {{ $__b['twitter_card'] === 'summary' ? 'selected' : '' }}>Compact Summary Card</option>
                        </select>
                        <span class="brd-help">Use <strong>Large Image Card</strong> when you upload a 1200&times;630 OG Image in Tab 1 for bigger social thumbnails.</span>
                    </div>
                    <div class="brd-field">
                        <label>Twitter / X Handle</label>
                        <input type="text" name="twitter_handle" value="{{ $__b['twitter_handle'] }}" placeholder="@yourhandle" maxlength="60">
                        <span class="brd-help">Adds <code>twitter:site</code> attribution (the <code>@</code> is added automatically if omitted). Example: <code>@example</code>.</span>
                    </div>
                </div>
                <input type="hidden" name="verify_google" value="{{ $__b['verify_google'] }}">
                <input type="hidden" name="verify_bing" value="{{ $__b['verify_bing'] }}">
                <input type="hidden" name="verify_yandex" value="{{ $__b['verify_yandex'] }}">
                <input type="hidden" name="verify_pinterest" value="{{ $__b['verify_pinterest'] }}">
                <input type="hidden" name="ga_measurement_id" value="{{ $__b['ga_measurement_id'] }}">
                <div style="margin:14px 0;padding:12px 14px;border-radius:10px;background:rgba(15,23,42,0.55);border:1px solid var(--border);display:grid;gap:8px;">
                    <div style="font-size:0.78rem;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#7dd3fc;">Advanced Schema.org JSON-LD (@graph)</div>
                    <label class="brd-check"><input type="checkbox" name="organization_jsonld" value="1" {{ !empty($__b['organization_jsonld']) ? 'checked' : '' }}> <strong>Organization</strong> &mdash; Logo <code>ImageObject</code>, <code>ContactPoint</code> email &amp; social <code>sameAs</code></label>
                    <label class="brd-check"><input type="checkbox" name="schema_website" value="1" {{ !empty($__b['schema_website']) ? 'checked' : '' }}> <strong>WebSite</strong> &mdash; Site identity &amp; <code>SearchAction</code> sitelinks box</label>
                    <label class="brd-check"><input type="checkbox" name="schema_webapp" value="1" {{ !empty($__b['schema_webapp']) ? 'checked' : '' }}> <strong>WebApplication</strong> &mdash; Free <code>Offer</code> ($0), OS compatibility &amp; feature list</label>
                    <label class="brd-check"><input type="checkbox" name="schema_breadcrumbs" value="1" {{ !empty($__b['schema_breadcrumbs']) ? 'checked' : '' }}> <strong>BreadcrumbList</strong> &mdash; Structured navigation trail on inner pages</label>
                    <label class="brd-check"><input type="checkbox" name="schema_faq" value="1" {{ !empty($__b['schema_faq']) ? 'checked' : '' }}> <strong>FAQPage</strong> &mdash; Rich Q&amp;A snippets on Guide / Welcome page</label>
                    <span class="brd-help">All enabled entities link together in a single unified <code>@graph</code> with stable <code>@id</code> references (recommended by Google).</span>
                </div>
                <button type="submit" class="btn-sm btn-ok">Save SEO &amp; Schema Settings</button>
            </form>
            @php
                $__prevSchemaSvc = app(\App\Services\SiteSchemaService::class);
                $__prevGraph = $__prevSchemaSvc->buildGraph([
                    'page_url' => url('/'),
                    'page_title' => $__b['seo_title'],
                    'page_description' => $__b['seo_meta_description'],
                    'include_webapp' => true,
                    'breadcrumbs' => [
                        ['name' => 'Home', 'url' => url('/')],
                        ['name' => 'Guide', 'url' => route('welcome')],
                    ],
                ]);
                $__prevGraphJson = $__prevGraph ? $__prevSchemaSvc->encode($__prevGraph, true) : '{}';
            @endphp
            <details style="margin-top:14px;background:rgba(9,14,26,0.7);border:1px solid var(--border);border-radius:10px;padding:10px 14px;">
                <summary style="cursor:pointer;font-size:0.82rem;font-weight:700;color:#bae6fd;display:flex;align-items:center;justify-content:space-between;gap:8px;">
                    <span>Live JSON-LD <code>@graph</code> Preview</span>
                    <span class="sub" style="font-size:0.72rem;font-weight:600;">Click to expand</span>
                </summary>
                <div class="row-actions" style="margin:10px 0 8px;">
                    <button type="button" class="btn-sm btn-sec" id="brdCopySchemaBtn">Copy JSON-LD</button>
                    <a href="https://search.google.com/test/rich-results?url={{ urlencode(url('/')) }}" target="_blank" rel="noopener" class="btn-sm btn-sec" style="text-decoration:none;">Validate in Google Rich Results</a>
                </div>
                <pre id="brdSchemaPre" style="margin:0;max-height:280px;overflow:auto;font-size:0.74rem;line-height:1.45;background:#050811;padding:10px;border-radius:8px;border:1px solid var(--border);color:#a7f3d0;">{{ $__prevGraphJson }}</pre>
            </details>
            <div class="brd-doc-box">
                <h4>SEO &amp; Social Preview Guide</h4>
                <ul>
                    <li><strong>Test link previews:</strong> After saving &amp; uploading a 1200&times;630 OG image, check your URL in Facebook Sharing Debugger, X Card Validator, or send it to Telegram&rsquo;s <code>@WebpageBot</code> to refresh cached previews.</li>
                    <li><strong>Sitemap &amp; Robots:</strong> Automatically served at <code>/sitemap.xml</code> and <code>/robots.txt</code> — submit <code>{{ url('/sitemap.xml') }}</code> inside Google Search Console.</li>
                    <li><strong>Troubleshooting:</strong> If Google still shows an old title/description, request re-indexing in Search Console (updates usually take 1–7 days).</li>
                </ul>
            </div>
            {!! view()->file(resource_path('views/admin/dashboard.branding-docs.blade.php'), ['section' => 'seo'])->render() !!}
        </div>

        {{-- TAB 3: VERIFICATION, ANALYTICS, SOCIAL & PWA --}}
        <div class="brd-pane" data-brd-pane="verify">
            <form method="POST" action="{{ route('admin.branding.seo') }}" style="margin-bottom:22px;">
                @csrf
                <h3 style="margin:0 0 10px;">Search Console Verification &amp; Google Analytics (GA4)</h3>
                <div class="brd-field-grid">
                    <div class="brd-field">
                        <label>Google Search Console Code</label>
                        <input type="text" name="verify_google" value="{{ $__b['verify_google'] }}" placeholder="EXAMPLE_GOOGLE_TOKEN">
                        <span class="brd-help">Paste <strong>only the token</strong> inside <code>content="..."</code> from Google&rsquo;s HTML tag method (do not paste the full <code>&lt;meta&gt;</code> tag).</span>
                    </div>
                    <div class="brd-field">
                        <label>Bing Webmaster Code</label>
                        <input type="text" name="verify_bing" value="{{ $__b['verify_bing'] }}" placeholder="EXAMPLE_BING_TOKEN">
                        <span class="brd-help">From Bing Webmaster Tools &rarr; <em>HTML Meta Tag</em>. Outputs <code>msvalidate.01</code>.</span>
                    </div>
                    <div class="brd-field">
                        <label>Yandex Verification Code</label>
                        <input type="text" name="verify_yandex" value="{{ $__b['verify_yandex'] }}" placeholder="EXAMPLE_YANDEX_TOKEN">
                        <span class="brd-help">From Yandex Webmaster &rarr; <em>Meta tag</em>. Outputs <code>yandex-verification</code>.</span>
                    </div>
                    <div class="brd-field">
                        <label>Pinterest Verification Code</label>
                        <input type="text" name="verify_pinterest" value="{{ $__b['verify_pinterest'] }}" placeholder="EXAMPLE_PINTEREST_TOKEN">
                        <span class="brd-help">From Pinterest Settings &rarr; <em>Claimed accounts</em>. Outputs <code>p:domain_verify</code>.</span>
                    </div>
                    <div class="brd-field">
                        <label>Google Analytics 4 ID</label>
                        <input type="text" name="ga_measurement_id" value="{{ $__b['ga_measurement_id'] }}" placeholder="G-EXAMPLE123">
                        <span class="brd-help">Format: <code>G-XXXXXXXXXX</code> (Admin &rarr; Data Streams in GA4). Leave blank to load zero analytics scripts.</span>
                    </div>
                </div>
                {{-- Preserve SEO tab values --}}
                <input type="hidden" name="seo_title" value="{{ $__b['seo_title'] }}">
                <input type="hidden" name="seo_title_suffix" value="{{ $__b['seo_title_suffix'] }}">
                <input type="hidden" name="seo_meta_description" value="{{ $__b['seo_meta_description'] }}">
                <input type="hidden" name="seo_meta_keywords" value="{{ $__b['seo_meta_keywords'] }}">
                <input type="hidden" name="seo_author" value="{{ $__b['seo_author'] }}">
                <input type="hidden" name="seo_robots" value="{{ $__b['seo_robots'] }}">
                <input type="hidden" name="seo_canonical_base" value="{{ $__b['seo_canonical_base'] }}">
                <input type="hidden" name="og_type" value="{{ $__b['og_type'] }}">
                <input type="hidden" name="twitter_card" value="{{ $__b['twitter_card'] }}">
                <input type="hidden" name="twitter_handle" value="{{ $__b['twitter_handle'] }}">
                <input type="hidden" name="organization_jsonld" value="{{ !empty($__b['organization_jsonld']) ? '1' : '0' }}">
                <input type="hidden" name="schema_website" value="{{ !empty($__b['schema_website']) ? '1' : '0' }}">
                <input type="hidden" name="schema_webapp" value="{{ !empty($__b['schema_webapp']) ? '1' : '0' }}">
                <input type="hidden" name="schema_breadcrumbs" value="{{ !empty($__b['schema_breadcrumbs']) ? '1' : '0' }}">
                <input type="hidden" name="schema_faq" value="{{ !empty($__b['schema_faq']) ? '1' : '0' }}">
                <div style="margin-top:12px;">
                    <button type="submit" class="btn-sm btn-ok">Save Verification &amp; GA4</button>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.branding.settings') }}" style="border-top:1px solid var(--border);padding-top:16px;">
                @csrf
                <h3 style="margin:0 0 10px;">Social Profiles &amp; PWA Web App Manifest</h3>
                <div class="brd-field-grid">
                    <div class="brd-field">
                        <label>Facebook URL</label>
                        <input type="url" name="social_facebook" value="{{ $__b['social_facebook'] }}" placeholder="https://facebook.com/yourpage">
                        <span class="brd-help">Full <code>https://</code> link — added to Organization JSON-LD <code>sameAs</code>.</span>
                    </div>
                    <div class="brd-field">
                        <label>X / Twitter URL</label>
                        <input type="url" name="social_twitter" value="{{ $__b['social_twitter'] }}" placeholder="https://x.com/yourhandle">
                        <span class="brd-help">Your official X profile URL (optional).</span>
                    </div>
                    <div class="brd-field">
                        <label>Instagram URL</label>
                        <input type="url" name="social_instagram" value="{{ $__b['social_instagram'] }}" placeholder="https://instagram.com/yourhandle">
                        <span class="brd-help">Your official Instagram page URL (optional).</span>
                    </div>
                    <div class="brd-field">
                        <label>YouTube URL</label>
                        <input type="url" name="social_youtube" value="{{ $__b['social_youtube'] }}" placeholder="https://youtube.com/@yourchannel">
                        <span class="brd-help">Your official YouTube channel URL (optional).</span>
                    </div>
                    <div class="brd-field">
                        <label>Telegram URL</label>
                        <input type="url" name="social_telegram" value="{{ $__b['social_telegram'] }}" placeholder="https://t.me/yourchannel">
                        <span class="brd-help">Public Telegram channel or group link (optional).</span>
                    </div>
                    <div class="brd-field">
                        <label>GitHub URL</label>
                        <input type="url" name="social_github" value="{{ $__b['social_github'] }}" placeholder="https://github.com/yourorg">
                        <span class="brd-help">Public GitHub profile or repository URL (optional).</span>
                    </div>
                    <div class="brd-field">
                        <label>PWA Short Name</label>
                        <input type="text" name="pwa_short_name" value="{{ $__b['pwa_short_name'] }}" maxlength="30" placeholder="HOA DL">
                        <span class="brd-help">Short label shown under the home-screen app icon (max 12 chars looks best on phones).</span>
                    </div>
                    <div class="brd-field">
                        <label>PWA Splash Background</label>
                        <input type="text" name="pwa_bg_color" value="{{ $__b['pwa_bg_color'] }}" pattern="^#[0-9A-Fa-f]{6}$" placeholder="#070b14">
                        <span class="brd-help">Background color shown briefly while launching the installed app (hex format).</span>
                    </div>
                    <div class="brd-field" style="grid-column:1 / -1;">
                        <label>PWA Description</label>
                        <input type="text" name="pwa_description" value="{{ $__b['pwa_description'] }}" maxlength="200">
                        <span class="brd-help">Brief description included inside <code>/manifest.webmanifest</code> for app install prompts.</span>
                    </div>
                </div>
                <input type="hidden" name="brand_name" value="{{ $__b['brand_name'] }}">
                <input type="hidden" name="brand_short_name" value="{{ $__b['brand_short_name'] }}">
                <input type="hidden" name="brand_tagline" value="{{ $__b['brand_tagline'] }}">
                <input type="hidden" name="logo_height" value="{{ $__b['logo_height'] }}">
                <input type="hidden" name="show_logo_text" value="{{ !empty($__b['show_logo_text']) ? '1' : '0' }}">
                <input type="hidden" name="theme_color" value="{{ $__b['theme_color'] }}">
                <input type="hidden" name="accent_color" value="{{ $__b['accent_color'] }}">
                <div style="margin:12px 0;">
                    <label class="brd-check"><input type="checkbox" name="pwa_enabled" value="1" {{ !empty($__b['pwa_enabled']) ? 'checked' : '' }}> Enable dynamic Web App Manifest (<code>/manifest.webmanifest</code>) so visitors can "Add to Home Screen"</label>
                    <span class="brd-help">When enabled, Android &amp; desktop browsers can install your site like an app. Open <a href="{{ route('manifest') }}" target="_blank" rel="noopener" style="color:#93c5fd;">/manifest.webmanifest</a> to preview the live JSON.</span>
                </div>
                <button type="submit" class="btn-sm btn-ok">Save Social &amp; PWA Settings</button>
            </form>
            <div class="brd-doc-box">
                <h4>Step-by-Step Verification &amp; Privacy Notes</h4>
                <ul>
                    <li><strong>1. Verify on Google Search Console:</strong> Open Search Console &rarr; <em>Add Property</em> &rarr; <em>URL Prefix</em> &rarr; <em>HTML Tag</em> &rarr; copy only the code inside <code>content="..."</code> &rarr; paste above &rarr; click <strong>Save Verification &amp; GA4</strong> &rarr; click <strong>Verify</strong> in Google.</li>
                    <li><strong>2. GA4 not showing visits?</strong> Ad-blockers hide GA4, and newly added Measurement IDs take 24–48 hours for full reports (check <em>Realtime</em> in GA4 first).</li>
                    <li><strong>3. Privacy Policy sync:</strong> If you enable GA4, mention Google Analytics cookies inside <code>/admin#pages</code> &rarr; <strong>Privacy Policy</strong> &amp; <strong>Cookie Policy</strong>.</li>
                </ul>
            </div>
            {!! view()->file(resource_path('views/admin/dashboard.branding-docs.blade.php'), ['section' => 'verify'])->render() !!}
        </div>

        {{-- TAB 4: BEGINNER SETUP GUIDE --}}
        <div class="brd-pane" data-brd-pane="guide">
            <h3 style="margin:0 0 8px;">Recommended Image Sizes &amp; Formats</h3>
            <div class="table-wrap" style="margin-bottom:14px;">
                <table>
                    <thead><tr><th>Slot</th><th>Best Size</th><th>Best Format</th><th>Where It Appears</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Site Favicon</strong></td><td>32&times;32 or 64&times;64 px</td><td><code>SVG</code>, <code>PNG</code>, or <code>ICO</code></td><td>Browser tabs, bookmarks, Google Search</td></tr>
                        <tr><td><strong>Apple Touch Icon</strong></td><td>180&times;180 px</td><td><code>PNG</code></td><td>iPhone / iPad home screen shortcut</td></tr>
                        <tr><td><strong>Primary Brand Logo</strong></td><td>200&times;48 px (or square)</td><td><code>SVG</code> or <code>WebP</code></td><td>Navbar, sidebar, Welcome, Docs, Legal pages</td></tr>
                        <tr><td><strong>Social / OG Image</strong></td><td>1200&times;630 px</td><td><code>JPG</code>, <code>PNG</code>, or <code>WebP</code></td><td>WhatsApp, Telegram, Facebook, X link previews</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="upd-release-box idle" style="line-height:1.65;">
                <strong>Step-by-step Tips:</strong><br>
                1. <strong>Google Search Console:</strong> Choose the <em>HTML tag</em> method, copy only the code inside <code>content="..."</code> (example: <code>EXAMPLE_VERIFY_TOKEN</code>), paste it in Tab 3, and click <strong>Verify</strong>.<br>
                2. <strong>SVG Security:</strong> Uploaded SVGs are automatically sanitized to remove any scripts, event handlers, or external entities before saving.<br>
                3. <strong>Safe Across Updates:</strong> Files are stored in <code>public/uploads/branding/</code>, which the System Updater never deletes.<br>
                4. <strong>Old Favicon Cached?</strong> Browsers cache favicons aggressively. Try <code>Ctrl + Shift + R</code> or an Incognito tab after uploading.
            </div>
        </div>
    </div>
</section>

<script>
(() => {
    document.querySelectorAll('.brd-tab[data-brd-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.brdTab;
            document.querySelectorAll('.brd-tab').forEach((t) => t.classList.toggle('active', t === tab));
            document.querySelectorAll('.brd-pane').forEach((p) => p.classList.toggle('active', p.dataset.brdPane === target));
        });
    });

    const bindColor = (pickId, hexId) => {
        const p = document.getElementById(pickId);
        const h = document.getElementById(hexId);
        if (!p || !h) return;
        p.addEventListener('input', () => { h.value = p.value; });
        h.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(h.value)) p.value = h.value; });
    };
    bindColor('brdThemePick', 'brdThemeHex');
    bindColor('brdAccentPick', 'brdAccentHex');

    const titleIn = document.getElementById('brdSeoTitle');
    const titleCount = document.getElementById('brdTitleCount');
    const descIn = document.getElementById('brdSeoDesc');
    const descCount = document.getElementById('brdDescCount');
    const updateCounts = () => {
        if (titleIn && titleCount) {
            const n = titleIn.value.length;
            titleCount.textContent = `${n}/60`;
            titleCount.className = 'brd-counter ' + (n <= 60 ? 'ok' : (n <= 75 ? 'warn' : 'err'));
            const pt = document.getElementById('brdPrevTabTitle');
            const st = document.getElementById('brdPrevSerpTitle');
            if (pt) pt.textContent = titleIn.value || 'Site Title';
            if (st) st.textContent = titleIn.value.slice(0, 62) || 'Site Title';
        }
        if (descIn && descCount) {
            const n = descIn.value.length;
            descCount.textContent = `${n}/160`;
            descCount.className = 'brd-counter ' + (n >= 50 && n <= 160 ? 'ok' : (n <= 200 ? 'warn' : 'err'));
            const sd = document.getElementById('brdPrevSerpDesc');
            if (sd) sd.textContent = descIn.value.slice(0, 155);
        }
    };
    titleIn?.addEventListener('input', updateCounts);
    descIn?.addEventListener('input', updateCounts);
    updateCounts();

    const copySchemaBtn = document.getElementById('brdCopySchemaBtn');
    const schemaPre = document.getElementById('brdSchemaPre');
    copySchemaBtn?.addEventListener('click', async () => {
        if (!schemaPre) return;
        try {
            await navigator.clipboard.writeText(schemaPre.textContent || '');
            const prev = copySchemaBtn.textContent;
            copySchemaBtn.textContent = 'Copied!';
            setTimeout(() => { copySchemaBtn.textContent = prev; }, 1600);
        } catch {}
    });
})();
</script>
