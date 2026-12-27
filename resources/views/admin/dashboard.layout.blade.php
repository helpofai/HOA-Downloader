<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    {{-- Collapsible Sidebar Navigation --}}
    <aside class="sidebar" id="adminSidebar">
        <div class="sb-head">
            <div class="sb-brand">
                <span class="sb-logo">HOA</span>
                <span class="sb-brand-text">HOA Admin</span>
            </div>
            <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar">&#171;</button>
        </div>

        <nav class="sb-nav">
            <button type="button" class="sb-link active" data-section="overview">
                <span class="sb-link-left">
                    <span class="sb-icon">&#9635;</span>
                    <span class="sb-label">Overview</span>
                </span>
                @if ($pendingUsersCount + $pendingAppsCount > 0)
                    <span class="sb-badge warn">{{ $pendingUsersCount + $pendingAppsCount }}</span>
                @endif
            </button>

            {{-- Collapsible Group 1: TeraBox Engine --}}
            <div class="sb-group" data-group="engine">
                <button type="button" class="sb-group-btn">
                    <span class="sb-group-title">TeraBox Engine</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="cookies">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127850;</span>
                            <span class="sb-label">Cookie Pool</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingCount ?? 0) > 0 ? 'warn' : ($cookieSummary['healthy'] > 0 ? 'ok' : 'warn') }}">
                            {{ $cookieSummary['healthy'] }}/{{ $cookieSummary['total'] }}{{ ($submittedCookiesPendingCount ?? 0) > 0 ? ' +'.$submittedCookiesPendingCount : '' }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="domains">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127760;</span>
                            <span class="sb-label">Domains &amp; Cloudflare</span>
                        </span>
                        <span class="sb-badge">{{ count($supportedDomains) }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="facebook">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127916;</span>
                            <span class="sb-label">Facebook API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['facebook'] ?? 0) > 0 ? 'warn' : (!empty($facebookSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['facebook'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['facebook'] : (!empty($facebookSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="xhamster">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#127909;</span>
                            <span class="sb-label">xHamster API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['xhamster'] ?? 0) > 0 ? 'warn' : (!empty($xhamsterSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['xhamster'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['xhamster'] : (!empty($xhamsterSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="youtube">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#9654;</span>
                            <span class="sb-label">YouTube API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['youtube'] ?? 0) > 0 ? 'warn' : (!empty($youtubeSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['youtube'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['youtube'] : (!empty($youtubeSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="proxies">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128268;</span>
                            <span class="sb-label">Proxy &amp; Relay Pool</span>
                        </span>
                        <span class="sb-badge {{ ($proxySummary['healthy'] ?? 0) > 0 && !empty($proxySettings['enabled']) ? 'ok' : '' }}">
                            {{ $proxySummary['healthy'] ?? 0 }}/{{ $proxySummary['total'] ?? 0 }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="ytdlp">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128736;</span>
                            <span class="sb-label">yt-dlp Engine</span>
                        </span>
                        <span class="sb-badge {{ !empty($ytdlpStatus['ready']) ? 'ok' : (!empty($ytdlpStatus['enabled']) ? 'warn' : '') }}">
                            {{ !empty($ytdlpStatus['ready']) ? 'Ready' : (!empty($ytdlpStatus['enabled']) ? 'No Bin' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="runtime">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#9881;</span>
                            <span class="sb-label">Proxy &amp; Runtime</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="tester">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#9889;</span>
                            <span class="sb-label">Live Tester &amp; .env</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="diagnostics">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128269;</span>
                            <span class="sb-label">Diagnostics Logs</span>
                        </span>
                        <span class="sb-badge {{ count($diagnosticsLog['entries']) > 0 ? 'warn' : 'ok' }}">
                            {{ count($diagnosticsLog['entries']) }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="pages">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128196;</span>
                            <span class="sb-label">Pages &amp; Menus</span>
                        </span>
                        <span class="sb-badge {{ ($siteInboxOpenCount ?? 0) > 0 ? 'warn' : 'ok' }}">
                            {{ ($siteInboxOpenCount ?? 0) > 0 ? $siteInboxOpenCount.' new' : count($sitePages ?? []) }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="updater">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128640;</span>
                            <span class="sb-label">System Updater</span>
                        </span>
                        <span class="sb-badge {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? 'warn' : 'ok' }}">
                            {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? $updater['migrations']['pending_count'].' DB' : 'v'.($updater['version']['version'] ?? '2.1.0') }}
                        </span>
                    </button>
                </div>
            </div>

            {{-- Collapsible Group 2: Access & Security --}}
            <div class="sb-group" data-group="security">
                <button type="button" class="sb-group-btn">
                    <span class="sb-group-title">Access &amp; Security</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="users">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128101;</span>
                            <span class="sb-label">User Approvals</span>
                        </span>
                        @if ($pendingUsersCount > 0)
                            <span class="sb-badge warn">{{ $pendingUsersCount }}</span>
                        @else
                            <span class="sb-badge">{{ $users->count() }}</span>
                        @endif
                    </button>
                    <button type="button" class="sb-link" data-section="apps">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128273;</span>
                            <span class="sb-label">Developer Apps</span>
                        </span>
                        @if ($pendingAppsCount > 0)
                            <span class="sb-badge warn">{{ $pendingAppsCount }}</span>
                        @else
                            <span class="sb-badge">{{ $apps->count() }}</span>
                        @endif
                    </button>
                    <button type="button" class="sb-link" data-section="api-keys">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128274;</span>
                            <span class="sb-label">Master API Keys</span>
                        </span>
                        <span class="sb-badge">{{ count($apiKeys) }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="audit">
                        <span class="sb-link-left">
                            <span class="sb-icon">&#128220;</span>
                            <span class="sb-label">Audit Log</span>
                        </span>
                    </button>
                </div>
            </div>
        </nav>

        <div class="sb-footer">
            <a href="{{ route('home') }}" class="sb-link">
                <span class="sb-link-left">
                    <span class="sb-icon">&#127916;</span>
                    <span class="sb-label">Downloader UI</span>
                </span>
            </a>
            @if (auth()->check() && auth()->user()->isActive())
                <a href="{{ route('portal.index') }}" class="sb-link">
                    <span class="sb-link-left">
                        <span class="sb-icon">&#128187;</span>
                        <span class="sb-label">Developer Portal</span>
                    </span>
                </a>
            @endif
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="sb-link">
                    <span class="sb-link-left">
                        <span class="sb-icon">&#128682;</span>
                        <span class="sb-label">Log Out</span>
                    </span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content --}}
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn">&#9776;</button>
                <div>
                    <h1>Admin Control Center</h1>
                    <div class="topbar-sub" id="sectionTitle">System Overview &amp; Quick Controls</div>
                </div>
            </div>
            <div class="row-actions">
                <span class="pill {{ $general['require_api_key'] ? 'warn' : 'ok' }}">
                    API Auth: {{ $general['require_api_key'] ? 'Protected' : 'Open' }}
                </span>
                <span class="pill ok">DB: {{ strtoupper($dbDriver) }}</span>
            </div>
        </header>

        <div class="content">
            @if (session('status'))
                <div class="alert ok">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

