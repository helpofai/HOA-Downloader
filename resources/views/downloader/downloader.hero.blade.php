{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    {{-- Collapsible Multi-Platform Sidebar --}}
    <aside class="sidebar" id="landingSidebar">
        <div class="sb-head">
            <div class="sb-brand">
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 56, 'maxWidth' => '236px', 'class' => 'sb-logo-full'])->render() !!}
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 40, 'class' => 'sb-logo-mini'])->render() !!}
            </div>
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
    <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar" aria-label="Toggle sidebar" aria-expanded="true">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>

    {{-- Main Area --}}
    <div class="main">
        <header class="topbar">
            <div class="topbar-left" style="flex:1; min-width:0;">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-expanded="false">&#9776;</button>
                <div class="topbar-status-group">
                    <button type="button" class="status-chip" id="openDownloadManagerBtn" style="cursor:pointer; display:none;" title="Open Download Manager" aria-label="Open Download Manager">
                        <span class="dot"></span>
                        <span class="status-chip-label">Downloads:</span> <strong id="topbarDlCount">0</strong>
                    </button>
                    {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
                </div>
            </div>
            <div class="topbar-right">
                @php
                    $__pagesSvc = app(\App\Services\SitePagesService::class);
                    $__siteCfg = $__pagesSvc->getConfig();
                    $__headerPages = $__pagesSvc->getHeaderPages();
                @endphp
                <nav class="header-auth-bar" aria-label="Main Header Navigation">
                    @if (! empty($__headerPages))
                        <div class="hoa-pages-links">
                            @foreach ($__headerPages as $__hp)
                                <a href="{{ $__pagesSvc->urlForSlug($__hp['slug']) }}" class="header-btn">{{ $__hp['nav_label'] }}</a>
                            @endforeach
                        </div>
                        <div class="hoa-pages-menu" id="hoaPagesMenu">
                            <button type="button" class="header-btn hoa-pages-btn" id="hoaPagesMenuBtn" aria-expanded="false" aria-haspopup="menu" aria-controls="hoaPagesDropdown">
                                <span>Pages</span>
                                <span class="hoa-pages-caret" aria-hidden="true">&#9662;</span>
                            </button>
                            <div class="hoa-pages-dropdown" id="hoaPagesDropdown" role="menu">
                                @foreach ($__headerPages as $__hp)
                                    <a href="{{ $__pagesSvc->urlForSlug($__hp['slug']) }}" class="hoa-ud-item" role="menuitem">{{ $__hp['nav_label'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @auth
                        <div class="hoa-user-menu" id="hoaUserMenu">
                            <button type="button" class="user-chip" id="hoaUserChipBtn" aria-expanded="false" aria-haspopup="menu" title="{{ auth()->user()->email }}">
                                <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                                <span class="user-chip-name">{{ auth()->user()->name }}</span>
                                <span class="user-chip-caret" aria-hidden="true">&#9662;</span>
                            </button>
                            <div class="hoa-user-dropdown" id="hoaUserDropdown" role="menu">
                                <div class="hoa-ud-head">
                                    <strong>{{ auth()->user()->name }}</strong>
                                    <span>{{ auth()->user()->email }}</span>
                                </div>
                                <div class="hoa-ud-sep"></div>
                                @if (auth()->user()->isActive())
                                    <a href="{{ route('portal.index') }}" class="hoa-ud-item" role="menuitem">My Account</a>
                                @else
                                    <a href="{{ route('auth.pending') }}" class="hoa-ud-item" role="menuitem">Account Pending</a>
                                @endif
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="hoa-ud-item" role="menuitem">Admin Dashboard</a>
                                @endif
                                <div class="hoa-ud-sep"></div>
                                @if (! empty($__siteCfg['show_header_guide']))
                                    <a href="{{ route('welcome') }}" class="hoa-ud-item" role="menuitem">Guide</a>
                                @endif
                                @if (! empty($__siteCfg['show_header_extension']))
                                    <a href="{{ route('extension.index') }}" class="hoa-ud-item" role="menuitem">Extension</a>
                                @endif
                                @if (! empty($__siteCfg['show_header_docs']))
                                    <a href="{{ route('docs') }}" class="hoa-ud-item" role="menuitem">API Docs</a>
                                @endif
                                <div class="hoa-ud-sep"></div>
                                <form method="POST" action="{{ route('auth.logout') }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="hoa-ud-item hoa-ud-logout" role="menuitem">Log Out</button>
                                </form>
                            </div>
                        </div>
                    @else
                        @if (! empty($__siteCfg['show_header_guide']))
                            <a href="{{ route('welcome') }}" class="header-btn">Guide</a>
                        @endif
                        @if (! empty($__siteCfg['show_header_extension']))
                            <a href="{{ route('extension.index') }}" class="header-btn">Extension</a>
                        @endif
                        @if (! empty($__siteCfg['show_header_docs']))
                            <a href="{{ route('docs') }}" class="header-btn">API Docs</a>
                        @endif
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
                        <span class="eyebrow">Free &bull; Fast &bull; Mobile &amp; Desktop</span>
                        <h1 class="hero-heading">Download Videos, Reels &amp; MP3 Audio in Seconds</h1>
                        <p class="hero-desc">Paste any public link from TeraBox, YouTube, Facebook, Instagram, X (Twitter), xHamster, or XNXX. Preview first, choose HD, 4K, or MP3, and save directly to your device.</p>

                        @php
                            $__chipColors = [
                                'auto' => 'linear-gradient(135deg,#38bdf8,#10b981)',
                                'terabox' => '#38bdf8',
                                'youtube' => '#ef4444',
                                'facebook' => '#1877f2',
                                'instagram' => '#e1306c',
                                'twitter' => '#e2e8f0',
                                'xhamster' => '#f97316',
                                'xnxx' => '#a855f7',
                            ];
                        @endphp
                        <div class="quick-chips" role="tablist" aria-label="Choose platform">
                            @foreach ($platforms as $key => $plat)
                                <button
                                    type="button"
                                    class="q-chip {{ $key === 'auto' ? 'active' : '' }}"
                                    data-chip-platform="{{ $key }}"
                                    role="tab"
                                    aria-selected="{{ $key === 'auto' ? 'true' : 'false' }}"
                                >
                                    <span class="q-chip-dot" style="background:{{ $__chipColors[$key] ?? '#38bdf8' }};" aria-hidden="true"></span>
                                    <span>{{ $plat['label'] }}</span>
                                </button>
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

                        {{-- Inline Smart Resolve Status Notification (directly below progress bar) --}}
                        <div class="hoa-resolve-notice" id="resolveNoticeBox" role="status" aria-live="polite" hidden></div>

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

                    </form>
                </div>

                {{-- Public API Key & Custom TeraBox Cookie Options Card (Collapsible) --}}
                <div class="card api-options-card" id="apiOptionsCard" data-api-required="{{ $apiKeyRequired ? '1' : '0' }}">
                    <button type="button" class="api-options-toggle" id="apiOptionsToggle" aria-expanded="true" aria-controls="apiOptionsBody">
                        <span class="api-options-toggle-left">
                            <span class="api-options-ico" aria-hidden="true">&#9881;</span>
                            <span class="api-options-heading">
                                <span class="bento-title" style="font-size:0.96rem; display:flex; align-items:center; gap:7px; flex-wrap:wrap;">
                                    <span>API Key &amp; Custom Cookie Options</span>
                                    <span class="api-options-badge {{ $apiKeyRequired ? 'req' : '' }}">{{ $apiKeyRequired ? 'Required' : 'Optional' }}</span>
                                </span>
                                <span class="bento-text api-options-sub">
                                    Optional overrides for TeraBox &amp; protected API requests. Leave blank to use server defaults.
                                </span>
                            </span>
                        </span>
                        <svg class="api-options-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>

                    <div class="api-options-body" id="apiOptionsBody">
                        <div class="api-options-body-inner">
                            <div class="field">
                                <label for="apiKeyInput">API Key {{ $apiKeyRequired ? '(Required by server)' : '(Optional)' }}</label>
                                <div style="display:flex; gap:6px;">
                                    <input type="text" id="apiKeyInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc;" placeholder="Enter X-API-Key">
                                    <button type="button" id="clearApiKeyBtn" class="btn btn-secondary btn-sm">Clear</button>
                                </div>
                            </div>

                            @if ($allowCustomCookie)
                                <div class="field">
                                    <label for="cookieInput" id="cookieInputLabel">Custom TeraBox Cookie / <code>ndus</code> (Optional)</label>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <input type="text" id="cookieInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc; flex:1 1 180px;" placeholder="ndus=... or raw token">
                                        <button type="button" id="sendCookieAdminBtn" class="btn btn-secondary btn-sm" style="white-space:nowrap;">Send Cookie to Admin</button>
                                    </div>
                                </div>

                                <label style="display:flex; align-items:flex-start; gap:8px; font-size:0.78rem; color:var(--muted); line-height:1.45; cursor:pointer;">
                                    <input type="checkbox" id="shareCookieAdminToggle" style="margin-top:2px; width:auto;">
                                    <span>Also share automatically when resolving <span id="cookieAdminTargetHint">(&rarr; Admin TeraBox queue; stored masked, never shown publicly)</span>.</span>
                                </label>

                                <div id="cookieSubmitNotice" role="status" aria-live="polite" style="display:none; font-size:0.79rem; padding:8px 10px; border-radius:8px; line-height:1.4;"></div>

                                {!! view()->file(resource_path('views/downloader/downloader.cookie-guide.blade.php'), $__data)->render() !!}
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div id="alertBox" class="alert"></div>
            <div class="hoa-toast-stack" id="hoaToastStack" aria-live="polite" aria-atomic="false"></div>

