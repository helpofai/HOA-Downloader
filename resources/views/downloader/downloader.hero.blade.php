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
                @php
                    $__pagesSvc = app(\App\Services\SitePagesService::class);
                    $__siteCfg = $__pagesSvc->getConfig();
                    $__headerPages = $__pagesSvc->getHeaderPages();
                @endphp
                <nav class="header-auth-bar" aria-label="Main Header Navigation">
                    @if (! empty($__siteCfg['show_header_guide']))
                        <a href="{{ route('welcome') }}" class="header-btn">Guide</a>
                    @endif
                    @if (! empty($__siteCfg['show_header_extension']))
                        <a href="{{ route('extension.index') }}" class="header-btn">Extension</a>
                    @endif
                    @if (! empty($__siteCfg['show_header_docs']))
                        <a href="{{ route('docs') }}" class="header-btn">API Docs</a>
                    @endif
                    @foreach ($__headerPages as $__hp)
                        <a href="{{ $__pagesSvc->urlForSlug($__hp['slug']) }}" class="header-btn">{{ $__hp['nav_label'] }}</a>
                    @endforeach
                    @auth
                        <span class="user-chip" title="{{ auth()->user()->email }}">
                            <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                            <span>{{ auth()->user()->name }}</span>
                        </span>
                        @if (auth()->user()->isActive())
                            <a href="{{ route('portal.index') }}" class="header-btn header-btn-primary">My Account</a>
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

                    </form>
                </div>

                {{-- Public API Key & Custom TeraBox Cookie Options Card --}}
                <div class="card" style="padding:18px; display:flex; flex-direction:column; gap:14px; justify-content:center;">
                    <div>
                        <div class="bento-title" style="font-size:0.98rem; display:flex; align-items:center; gap:8px;">
                            <span>&#9881;</span>
                            <span>API Key &amp; Custom Cookie Options</span>
                        </div>
                        <div class="bento-text" style="margin-top:4px;">
                            Optional overrides for TeraBox &amp; protected API requests. Leave blank to use server defaults.
                        </div>
                    </div>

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

            <div id="alertBox" class="alert"></div>

