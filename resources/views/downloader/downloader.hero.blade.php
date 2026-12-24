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
                <nav class="header-auth-bar" aria-label="Account and Header Actions">
                    <a href="{{ route('facebook.index') }}" class="header-btn">FB Reels</a>
                    <a href="{{ route('xhamster.index') }}" class="header-btn">xHamster</a>
                    <a href="{{ route('welcome') }}" class="header-btn">Guide</a>
                    <a href="{{ route('docs') }}" class="header-btn">API Docs</a>
                    @auth
                        <span class="user-chip" title="{{ auth()->user()->email }}">
                            <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}</span>
                            <span>{{ auth()->user()->name }}</span>
                        </span>
                        @if (auth()->user()->isActive())
                            <a href="{{ route('portal.index') }}" class="header-btn header-btn-primary">My Account</a>
                            <a href="{{ route('portal.index') }}#history" class="header-btn">History</a>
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

                        <div class="options-toggle" id="optionsToggle">
                            <span>&#9881; API Key &amp; Custom Cookie Options</span>
                        </div>
                        <div class="options-grid {{ $apiKeyRequired ? 'open' : '' }}" id="optionsGrid">
                            <div class="field">
                                <label for="apiKeyInput">API Key {{ $apiKeyRequired ? '(Required by server)' : '(Optional)' }}</label>
                                <div style="display:flex; gap:6px;">
                                    <input type="text" id="apiKeyInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc;" placeholder="Enter X-API-Key">
                                    <button type="button" id="clearApiKeyBtn" class="btn btn-secondary btn-sm">Clear</button>
                                </div>
                            </div>
                            @if ($allowCustomCookie)
                                <div class="field">
                                    <label for="cookieInput">Custom TeraBox Cookie / ndus (Optional)</label>
                                    <input type="text" id="cookieInput" autocomplete="off" data-lpignore="true" data-1p-ignore style="-webkit-text-security: disc;" placeholder="ndus=... or raw token">
                                </div>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="bento-2x2">
                    <div class="bento-tile">
                        <span class="bento-icon">&#127909;</span>
                        <div>
                            <div class="bento-title">Multi-Quality Ladder</div>
                            <div class="bento-text">Original, 8K, 4K, 2K, 1080p, 720p, 480p, 360p &amp; 240p streams plus adaptive HLS M3U8.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#127925;</span>
                        <div>
                            <div class="bento-title">Audio &amp; Video Formats</div>
                            <div class="bento-text">MP4, MKV, AVI, WEBM containers and M4A, OPUS &amp; MP3 (128–360 kbps) audio lists.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#128737;</span>
                        <div>
                            <div class="bento-title">3-Strategy Anti-Block</div>
                            <div class="bento-text">Signed → Anonymous → WAP fallback, multi-cookie rotation, and Cloudflare relay support.</div>
                        </div>
                    </div>
                    <div class="bento-tile">
                        <span class="bento-icon">&#128273;</span>
                        <div>
                            <div class="bento-title">Developer API Ready</div>
                            <div class="bento-text">Scoped API keys, per-app quotas, batch resolving, and Range-seekable streaming proxy.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="alertBox" class="alert"></div>

