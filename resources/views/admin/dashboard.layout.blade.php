{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<div class="sidebar-backdrop" id="sbBackdrop"></div>

<div class="layout">
    {{-- Modern Categorized Admin Sidebar Navigation --}}
    <aside class="sidebar" id="adminSidebar" aria-label="Admin sidebar navigation">
        {{-- Brand Header --}}
        <div class="sb-head">
            <div class="sb-brand">
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 56, 'maxWidth' => '238px', 'class' => 'sb-logo-full'])->render() !!}
                {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'icon', 'height' => 40, 'class' => 'sb-logo-mini'])->render() !!}
            </div>
        </div>

        {{-- Quick Menu Search --}}
        <div class="sb-search-wrap">
            <svg class="sb-search-ico" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="sbSearchInput" class="sb-search" placeholder="Search menu..." autocomplete="off" aria-label="Filter admin menu">
            <span class="sb-search-kbd">/</span>
        </div>

        <nav class="sb-nav" id="sbNavList">
            {{-- Pinned Dashboard Overview --}}
            <button type="button" class="sb-link active" data-section="overview" title="Overview">
                <span class="sb-link-left">
                    <span class="sb-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                    </span>
                    <span class="sb-label">Overview</span>
                </span>
                @if ($pendingUsersCount + $pendingAppsCount > 0)
                    <span class="sb-badge warn">{{ $pendingUsersCount + $pendingAppsCount }}</span>
                @endif
            </button>

            {{-- Category 1: Platforms --}}
            <div class="sb-group" data-group="platforms">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Platforms</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="cookies" title="TeraBox Cookie Pool">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/></svg>
                            </span>
                            <span class="sb-label">TeraBox Cookies</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingCount ?? 0) > 0 ? 'warn' : ($cookieSummary['healthy'] > 0 ? 'ok' : 'warn') }}">
                            {{ $cookieSummary['healthy'] }}/{{ $cookieSummary['total'] }}{{ ($submittedCookiesPendingCount ?? 0) > 0 ? ' +'.$submittedCookiesPendingCount : '' }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="youtube" title="YouTube API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="4"/><polygon points="10 9 15 12 10 15 10 9" fill="currentColor" stroke="none"/></svg>
                            </span>
                            <span class="sb-label">YouTube API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['youtube'] ?? 0) > 0 ? 'warn' : (!empty($youtubeSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['youtube'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['youtube'] : (!empty($youtubeSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="facebook" title="Facebook API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                            </span>
                            <span class="sb-label">Facebook API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['facebook'] ?? 0) > 0 ? 'warn' : (!empty($facebookSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['facebook'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['facebook'] : (!empty($facebookSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="instagram" title="Instagram API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                            </span>
                            <span class="sb-label">Instagram API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['instagram'] ?? 0) > 0 ? 'warn' : (!empty($instagramSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['instagram'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['instagram'] : (!empty($instagramSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="twitter" title="X / Twitter API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4l11.733 16h4.267l-11.733 -16z"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/></svg>
                            </span>
                            <span class="sb-label">X / Twitter API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['twitter'] ?? 0) > 0 ? 'warn' : (!empty($twitterSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['twitter'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['twitter'] : (!empty($twitterSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="xhamster" title="xHamster API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m10 9 5 3-5 3z"/></svg>
                            </span>
                            <span class="sb-label">xHamster API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['xhamster'] ?? 0) > 0 ? 'warn' : (!empty($xhamsterSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['xhamster'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['xhamster'] : (!empty($xhamsterSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="xnxx" title="XNXX Multi-Domain API">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4V8z"/></svg>
                            </span>
                            <span class="sb-label">XNXX API</span>
                        </span>
                        <span class="sb-badge {{ ($submittedCookiesPendingByPlatform['xnxx'] ?? 0) > 0 ? 'warn' : (!empty($xnxxSettings['enabled']) ? 'ok' : 'warn') }}">
                            {{ ($submittedCookiesPendingByPlatform['xnxx'] ?? 0) > 0 ? '+'.$submittedCookiesPendingByPlatform['xnxx'] : (!empty($xnxxSettings['enabled']) ? 'On' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="domains" title="Domains & Cloudflare">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            </span>
                            <span class="sb-label">Domains &amp; Cloudflare</span>
                        </span>
                        <span class="sb-badge">{{ count($supportedDomains) }}</span>
                    </button>
                </div>
            </div>

            {{-- Category 2: Engine & Network --}}
            <div class="sb-group" data-group="network">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Engine &amp; Network</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="proxies" title="Proxy & Relay Pool">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></svg>
                            </span>
                            <span class="sb-label">Proxy &amp; Relay Pool</span>
                        </span>
                        <span class="sb-badge {{ ($proxySummary['healthy'] ?? 0) > 0 && !empty($proxySettings['enabled']) ? 'ok' : '' }}">
                            {{ $proxySummary['healthy'] ?? 0 }}/{{ $proxySummary['total'] ?? 0 }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="ytdlp" title="yt-dlp Engine">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/></svg>
                            </span>
                            <span class="sb-label">yt-dlp Engine</span>
                        </span>
                        <span class="sb-badge {{ !empty($ytdlpStatus['ready']) ? 'ok' : (!empty($ytdlpStatus['enabled']) ? 'warn' : '') }}">
                            {{ !empty($ytdlpStatus['ready']) ? 'Ready' : (!empty($ytdlpStatus['enabled']) ? 'No Bin' : 'Off') }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="runtime" title="Proxy & Runtime">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            </span>
                            <span class="sb-label">Proxy &amp; Runtime</span>
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="tester" title="Live Tester & .env">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                            </span>
                            <span class="sb-label">Live Tester &amp; .env</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Category 3: Content & Site --}}
            <div class="sb-group" data-group="content">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Content &amp; Site</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="pages" title="Pages & Menus">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                            </span>
                            <span class="sb-label">Pages &amp; Menus</span>
                        </span>
                        <span class="sb-badge {{ ($siteInboxOpenCount ?? 0) > 0 ? 'warn' : 'ok' }}">
                            {{ ($siteInboxOpenCount ?? 0) > 0 ? $siteInboxOpenCount.' new' : count($sitePages ?? []) }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="branding" title="Branding, Favicon & SEO">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                            </span>
                            <span class="sb-label">Branding &amp; SEO</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Category 4: Access & Security --}}
            <div class="sb-group" data-group="security">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">Access &amp; Security</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="users" title="User Approvals">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <span class="sb-label">User Approvals</span>
                        </span>
                        <span class="sb-badge {{ $pendingUsersCount > 0 ? 'warn' : '' }}">{{ $pendingUsersCount > 0 ? $pendingUsersCount : $users->count() }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="apps" title="Developer Apps">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 9h6"/><path d="M9 15h4"/></svg>
                            </span>
                            <span class="sb-label">Developer Apps</span>
                        </span>
                        <span class="sb-badge {{ $pendingAppsCount > 0 ? 'warn' : '' }}">{{ $pendingAppsCount > 0 ? $pendingAppsCount : $apps->count() }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="api-keys" title="Master API Keys">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                            </span>
                            <span class="sb-label">Master API Keys</span>
                        </span>
                        <span class="sb-badge">{{ count($apiKeys) }}</span>
                    </button>
                    <button type="button" class="sb-link" data-section="audit" title="Audit Log">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <span class="sb-label">Audit Log</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Category 5: System & Logs --}}
            <div class="sb-group" data-group="system">
                <button type="button" class="sb-group-btn" aria-expanded="true">
                    <span class="sb-group-title">System &amp; Logs</span>
                    <span class="sb-caret">&#9662;</span>
                </button>
                <div class="sb-group-items">
                    <button type="button" class="sb-link" data-section="diagnostics" title="Diagnostics Logs">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
                            </span>
                            <span class="sb-label">Diagnostics Logs</span>
                        </span>
                        <span class="sb-badge {{ count($diagnosticsLog['entries']) > 0 ? 'warn' : 'ok' }}">
                            {{ count($diagnosticsLog['entries']) }}
                        </span>
                    </button>
                    <button type="button" class="sb-link" data-section="updater" title="System Updater">
                        <span class="sb-link-left">
                            <span class="sb-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                            </span>
                            <span class="sb-label">System Updater</span>
                        </span>
                        <span class="sb-badge {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? 'warn' : 'ok' }}">
                            {{ ($updater['migrations']['pending_count'] ?? 0) > 0 ? $updater['migrations']['pending_count'].' DB' : 'v'.($updater['version']['version'] ?? '2.1.0') }}
                        </span>
                    </button>
                </div>
            </div>

            <div class="sb-empty-search" id="sbEmptySearch" hidden>No matching menu items</div>
        </nav>

        {{-- Footer Quick Actions --}}
        <div class="sb-footer">
            <a href="{{ route('home') }}" class="sb-link" title="Downloader UI">
                <span class="sb-link-left">
                    <span class="sb-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </span>
                    <span class="sb-label">Downloader UI</span>
                </span>
            </a>
            @if (auth()->check() && auth()->user()->isActive())
                <a href="{{ route('portal.index') }}" class="sb-link" title="Developer Portal">
                    <span class="sb-link-left">
                        <span class="sb-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        </span>
                        <span class="sb-label">Developer Portal</span>
                    </span>
                </a>
            @endif
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="sb-link sb-link-logout" title="Log Out">
                    <span class="sb-link-left">
                        <span class="sb-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        </span>
                        <span class="sb-label">Log Out</span>
                    </span>
                </button>
            </form>
        </div>
    </aside>
    <button type="button" class="sb-toggle" id="sbCollapseBtn" title="Collapse sidebar" aria-label="Toggle sidebar" aria-expanded="true">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>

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
                {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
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
