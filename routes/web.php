<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

use App\Http\Controllers\Admin\InstagramAdminController;
use App\Http\Controllers\Admin\PlatformToggleAdminController;
use App\Http\Controllers\Admin\ProxyAdminController;
use App\Http\Controllers\Admin\SiteBrandingAdminController;
use App\Http\Controllers\Admin\SitePagesAdminController;
use App\Http\Controllers\Admin\SubmittedCookieAdminController;
use App\Http\Controllers\Admin\TwitterAdminController;
use App\Http\Controllers\Admin\XnxxAdminController;
use App\Http\Controllers\Admin\YouTubeAdminController;
use App\Http\Controllers\Admin\YtDlpAdminController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeveloperPortalController;
use App\Http\Controllers\ExtensionController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\SystemUpdaterController;
use App\Models\MediaActivity;
use App\Services\CookiePoolService;
use App\Services\HumanVerificationService;
use App\Services\MediaExtractorService;
use App\Services\SiteBrandingService;
use App\Services\WebUiAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (
    Request $request,
    CookiePoolService $cookiePool,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('downloader', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'allowCustomCookie' => (bool) config('terabox.allow_custom_cookie', true),
        'cookieStatus' => $cookiePool->status(),
        'platforms' => MediaExtractorService::enabledPlatforms(),
        'ffmpegAvailable' => $mediaExtractor->isFfmpegAvailable(),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'activitySummary' => MediaActivity::buildDashboardSummary($user?->id),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('home');

Route::view('/welcome', 'welcome')->name('welcome');

Route::get('/manifest.webmanifest', function (SiteBrandingService $branding) {
    $data = $branding->get();
    if (empty($data['pwa_enabled'])) {
        abort(404);
    }

    return response()
        ->json($branding->buildManifest())
        ->header('Content-Type', 'application/manifest+json; charset=UTF-8')
        ->header('Cache-Control', 'public, max-age=300');
})->name('manifest');

Route::get('/extension', [ExtensionController::class, 'index'])->name('extension.index');
Route::get('/extension/download', [ExtensionController::class, 'download'])->name('extension.download');

Route::get('/facebook', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('facebook.index', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('facebook.index');

Route::get('/xhamster', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('xhamster.xhamster', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('xhamster.index');

Route::get('/xnxx', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('xnxx.index', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'xnxxAllowedHosts' => (array) config('terabox.xnxx.allowed_hosts', []),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('xnxx.index');

Route::get('/instagram', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('instagram.index', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('instagram.index');

Route::get('/twitter', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('twitter.index', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('twitter.index');
Route::get('/x', fn () => redirect()->route('twitter.index'));

Route::get('/youtube', function (
    Request $request,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify,
    WebUiAccessService $webUiAccess
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('youtube.index', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'webUiToken' => $webUiAccess->issueToken($request),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('youtube.index');

Route::get('/player', [PlayerController::class, 'show'])->name('player.show');
Route::get('/embed', [PlayerController::class, 'show'])->name('player.embed');

Route::get('/docs', function () {
    return view('docs.api', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'allowCustomCookie' => (bool) config('terabox.allow_custom_cookie', true),
        'rateLimitPerMinute' => (int) config('terabox.rate_limit_per_minute', 60),
        'defaultDailyQuota' => (int) config('terabox.default_app_daily_quota', 1000),
        'facebookEnabled' => (bool) config('terabox.facebook.enabled', true),
        'facebookReelsEnabled' => (bool) config('terabox.facebook.enable_reels', true),
        'facebookRequireApiKey' => (bool) config('terabox.facebook.require_api_key', false),
        'facebookRateLimit' => (int) config('terabox.facebook.rate_limit_per_minute', 60),
        'facebookAllowedHosts' => (array) config('terabox.facebook.allowed_hosts', []),
        'xhamsterEnabled' => (bool) config('terabox.xhamster.enabled', true),
        'xhamsterHlsEnabled' => (bool) config('terabox.xhamster.enable_hls', true),
        'xhamsterRequireApiKey' => (bool) config('terabox.xhamster.require_api_key', false),
        'xhamsterRateLimit' => (int) config('terabox.xhamster.rate_limit_per_minute', 60),
        'xhamsterAllowedHosts' => (array) config('terabox.xhamster.allowed_hosts', []),
        'xnxxEnabled' => (bool) config('terabox.xnxx.enabled', true),
        'xnxxHlsEnabled' => (bool) config('terabox.xnxx.enable_hls', true),
        'xnxxRequireApiKey' => (bool) config('terabox.xnxx.require_api_key', false),
        'xnxxRateLimit' => (int) config('terabox.xnxx.rate_limit_per_minute', 60),
        'xnxxAllowedHosts' => (array) config('terabox.xnxx.allowed_hosts', []),
    ]);
})->name('docs');
Route::get('/api-docs', fn () => redirect()->route('docs'))->name('api.docs');

// Managed Legal & Info Pages (controlled via /admin#pages)
Route::get('/privacy-policy', [SitePageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [SitePageController::class, 'terms'])->name('pages.terms');
Route::get('/about', [SitePageController::class, 'about'])->name('pages.about');
Route::get('/contact', [SitePageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [SitePageController::class, 'submitContact'])->middleware('throttle:10,1')->name('pages.contact.submit');
Route::get('/report', [SitePageController::class, 'report'])->name('pages.report');
Route::post('/report', [SitePageController::class, 'submitReport'])->middleware('throttle:10,1')->name('pages.report.submit');
Route::get('/disclaimer', [SitePageController::class, 'disclaimer'])->name('pages.disclaimer');
Route::get('/cookie-policy', [SitePageController::class, 'cookies'])->name('pages.cookies');
Route::get('/faq', [SitePageController::class, 'faq'])->name('pages.faq');
Route::get('/disclosure', [SitePageController::class, 'disclosure'])->name('pages.disclosure');
Route::get('/acceptable-use', [SitePageController::class, 'acceptableUse'])->name('pages.acceptable_use');
Route::get('/refund-policy', [SitePageController::class, 'refundPolicy'])->name('pages.refund');
Route::get('/page/{slug}', [SitePageController::class, 'showCustom'])->where('slug', '[a-z0-9-]+')->name('pages.custom');
Route::get('/sitemap.xml', [SitePageController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitePageController::class, 'robots'])->name('robots');

// User Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('auth.login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('auth.register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register')->name('auth.register.submit');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('auth.logout');
Route::get('/pending-approval', [AuthController::class, 'pending'])->middleware('auth')->name('auth.pending');

// Standard Laravel 'login' alias for auth middleware redirects
Route::get('/auth/redirect-login', fn () => redirect()->route('auth.login'))->name('login');

// Developer Portal (Approved Users & Admins)
Route::prefix('portal')->name('portal.')->middleware(['auth', 'terabox.approved'])->group(function (): void {
    Route::get('/', [DeveloperPortalController::class, 'index'])->name('index');
    Route::post('/apps', [DeveloperPortalController::class, 'createApp'])->name('apps.create');
    Route::patch('/apps/{app}', [DeveloperPortalController::class, 'updateApp'])->name('apps.update');
    Route::delete('/apps/{app}', [DeveloperPortalController::class, 'deleteApp'])->name('apps.delete');

    Route::post('/apps/{app}/tokens', [DeveloperPortalController::class, 'createToken'])->name('tokens.create');
    Route::post('/apps/{app}/tokens/{token}/rotate', [DeveloperPortalController::class, 'rotateToken'])->name('tokens.rotate');
    Route::post('/apps/{app}/tokens/{token}/revoke', [DeveloperPortalController::class, 'revokeToken'])->name('tokens.revoke');

    Route::post('/profile', [DeveloperPortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/password', [DeveloperPortalController::class, 'changePassword'])->name('password.update');
    Route::delete('/history/{activity}', [DeveloperPortalController::class, 'deleteHistory'])->name('history.delete');
    Route::post('/history/clear', [DeveloperPortalController::class, 'clearHistory'])->name('history.clear');
});

// Admin Control Center
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/setup', [AdminController::class, 'setupForm'])->name('setup');
    Route::post('/setup', [AdminController::class, 'setupSave'])->name('setup.save');

    Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:auth-login')->name('login.submit');

    Route::middleware('terabox.admin')->group(function (): void {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

        // User approvals & role management
        Route::post('/users/{user}/approve', [AdminController::class, 'approveUser'])->name('users.approve');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])->name('users.suspend');
        Route::post('/users/{user}/role', [AdminController::class, 'toggleUserRole'])->name('users.role');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');

        // Developer App approvals & quotas
        Route::post('/apps/{app}/approve', [AdminController::class, 'approveApp'])->name('apps.approve');
        Route::post('/apps/{app}/reject', [AdminController::class, 'rejectApp'])->name('apps.reject');
        Route::post('/apps/{app}/suspend', [AdminController::class, 'suspendApp'])->name('apps.suspend');

        // TeraBox Cookie Pool
        Route::post('/cookies', [AdminController::class, 'addCookie'])->name('cookies.add');
        Route::post('/cookies/{id}/toggle', [AdminController::class, 'toggleCookie'])->name('cookies.toggle');
        Route::delete('/cookies/{id}', [AdminController::class, 'deleteCookie'])->name('cookies.delete');
        Route::post('/cookies/randomize', [AdminController::class, 'randomizeCookies'])->name('cookies.randomize');
        Route::post('/cookies/reset', [AdminController::class, 'resetCookieCooldowns'])->name('cookies.reset');

        // Opt-in User-Submitted TeraBox Cookie Review Queue
        Route::post('/submitted-cookies/{id}/verify', [SubmittedCookieAdminController::class, 'verify'])->name('submitted_cookies.verify');
        Route::post('/submitted-cookies/{id}/approve', [SubmittedCookieAdminController::class, 'approve'])->name('submitted_cookies.approve');
        Route::post('/submitted-cookies/{id}/reject', [SubmittedCookieAdminController::class, 'reject'])->name('submitted_cookies.reject');
        Route::delete('/submitted-cookies/{id}', [SubmittedCookieAdminController::class, 'delete'])->name('submitted_cookies.delete');

        // Global Master API Keys
        Route::post('/api-keys', [AdminController::class, 'addApiKey'])->name('keys.add');
        Route::post('/api-keys/{id}/toggle', [AdminController::class, 'toggleApiKey'])->name('keys.toggle');
        Route::delete('/api-keys/{id}', [AdminController::class, 'deleteApiKey'])->name('keys.delete');

        // Settings, domains, Cloudflare, .env sync & diagnostics
        Route::post('/settings', [AdminController::class, 'saveSettings'])->name('settings.save');
        Route::post('/settings/cloudflare', [AdminController::class, 'saveCloudflareSettings'])->name('settings.cloudflare');
        Route::post('/settings/sync-env', [AdminController::class, 'syncEnv'])->name('settings.sync_env');
        Route::post('/settings/clear-cache', [AdminController::class, 'clearCache'])->name('settings.clear_cache');
        Route::post('/settings/password', [AdminController::class, 'changePassword'])->name('settings.password');
        Route::post('/test-share', [AdminController::class, 'testShare'])->name('test_share');
        Route::post('/diagnostics/clear', [AdminController::class, 'clearDiagnosticsLog'])->name('diagnostics.clear');

        // Shared-hosting-safe System Updater, Migrations & Rollback
        Route::prefix('updater')->name('updater.')->group(function (): void {
            Route::get('/status', [SystemUpdaterController::class, 'status'])->name('status');
            Route::post('/check', [SystemUpdaterController::class, 'checkUpdate'])->name('check');
            Route::post('/settings', [SystemUpdaterController::class, 'saveSettings'])->name('settings');
            Route::post('/backup', [SystemUpdaterController::class, 'createBackup'])->name('backup');
            Route::get('/backups/{id}/download', [SystemUpdaterController::class, 'downloadBackup'])->name('backups.download');
            Route::delete('/backups/{id}', [SystemUpdaterController::class, 'deleteBackup'])->name('backups.delete');
            Route::post('/apply/github', [SystemUpdaterController::class, 'applyGithub'])->name('apply.github');
            Route::post('/apply/url', [SystemUpdaterController::class, 'applyUrl'])->name('apply.url');
            Route::post('/apply/upload', [SystemUpdaterController::class, 'applyUpload'])->name('apply.upload');
            Route::post('/rollback/{id}', [SystemUpdaterController::class, 'rollback'])->name('rollback');
            Route::post('/migrations/run', [SystemUpdaterController::class, 'runMigrations'])->name('migrations.run');
            Route::post('/migrations/rollback', [SystemUpdaterController::class, 'rollbackMigrations'])->name('migrations.rollback');
            Route::post('/maintenance/{action}', [SystemUpdaterController::class, 'maintenance'])->name('maintenance');
        });

        // Multi-domain & mirror management (auto-syncs cloudflare-worker/relay.js)
        Route::post('/domains', [AdminController::class, 'addDomain'])->name('domains.add');
        Route::post('/domains/delete', [AdminController::class, 'deleteDomain'])->name('domains.delete');
        Route::post('/domains/reset', [AdminController::class, 'resetDomains'])->name('domains.reset');
        Route::post('/platform-domains', [AdminController::class, 'addPlatformDomain'])->name('platform_domains.add');
        Route::post('/platform-domains/delete', [AdminController::class, 'deletePlatformDomain'])->name('platform_domains.delete');
        Route::post('/platform-domains/reset', [AdminController::class, 'resetPlatformDomains'])->name('platform_domains.reset');
        Route::post('/relay/sync', [AdminController::class, 'syncRelayWorker'])->name('relay.sync');
        Route::post('/mirrors', [AdminController::class, 'addMirror'])->name('mirrors.add');
        Route::post('/mirrors/delete', [AdminController::class, 'deleteMirror'])->name('mirrors.delete');
        Route::post('/mirrors/reset', [AdminController::class, 'resetMirrors'])->name('mirrors.reset');

        // Unified Master Platform Enable / Disable Controls (all 8 platforms)
        Route::post('/platforms/toggle', [PlatformToggleAdminController::class, 'toggle'])->name('platforms.toggle');
        Route::post('/platforms/save', [PlatformToggleAdminController::class, 'saveAll'])->name('platforms.save');

        // Facebook Video & Reels API Control
        Route::post('/facebook/settings', [AdminController::class, 'saveFacebookSettings'])->name('facebook.settings');
        Route::post('/facebook/reset', [AdminController::class, 'resetFacebookSettings'])->name('facebook.reset');
        Route::post('/facebook/test', [AdminController::class, 'testFacebookUrl'])->name('facebook.test');

        // xHamster Hybrid Video & HLS API Control
        Route::post('/xhamster/settings', [AdminController::class, 'saveXhamsterSettings'])->name('xhamster.settings');
        Route::post('/xhamster/reset', [AdminController::class, 'resetXhamsterSettings'])->name('xhamster.reset');
        Route::post('/xhamster/test', [AdminController::class, 'testXhamsterUrl'])->name('xhamster.test');

        // XNXX Multi-Domain Video & HLS API Control
        Route::prefix('xnxx')->name('xnxx.')->group(function (): void {
            Route::post('/settings', [XnxxAdminController::class, 'saveSettings'])->name('settings');
            Route::post('/reset', [XnxxAdminController::class, 'resetSettings'])->name('reset');
            Route::post('/domains', [XnxxAdminController::class, 'addDomain'])->name('domains.add');
            Route::post('/domains/delete', [XnxxAdminController::class, 'deleteDomain'])->name('domains.delete');
            Route::post('/domains/reset', [XnxxAdminController::class, 'resetDomains'])->name('domains.reset');
            Route::post('/mirrors', [XnxxAdminController::class, 'addMirror'])->name('mirrors.add');
            Route::post('/mirrors/delete', [XnxxAdminController::class, 'deleteMirror'])->name('mirrors.delete');
            Route::post('/mirrors/reset', [XnxxAdminController::class, 'resetMirrors'])->name('mirrors.reset');
            Route::post('/test', [XnxxAdminController::class, 'testUrl'])->name('test');
        });

        // Instagram Reels, Posts & IGTV API Control
        Route::prefix('instagram')->name('instagram.')->group(function (): void {
            Route::post('/settings', [InstagramAdminController::class, 'saveSettings'])->name('settings');
            Route::post('/reset', [InstagramAdminController::class, 'resetSettings'])->name('reset');
            Route::post('/domains', [InstagramAdminController::class, 'addDomain'])->name('domains.add');
            Route::post('/domains/delete', [InstagramAdminController::class, 'deleteDomain'])->name('domains.delete');
            Route::post('/domains/reset', [InstagramAdminController::class, 'resetDomains'])->name('domains.reset');
            Route::post('/test', [InstagramAdminController::class, 'testUrl'])->name('test');
        });

        // X / Twitter Video & GIF API Control
        Route::prefix('twitter')->name('twitter.')->group(function (): void {
            Route::post('/settings', [TwitterAdminController::class, 'saveSettings'])->name('settings');
            Route::post('/reset', [TwitterAdminController::class, 'resetSettings'])->name('reset');
            Route::post('/domains', [TwitterAdminController::class, 'addDomain'])->name('domains.add');
            Route::post('/domains/delete', [TwitterAdminController::class, 'deleteDomain'])->name('domains.delete');
            Route::post('/domains/reset', [TwitterAdminController::class, 'resetDomains'])->name('domains.reset');
            Route::post('/test', [TwitterAdminController::class, 'testUrl'])->name('test');
        });

        // YouTube Video, Shorts & Music API Control
        Route::post('/youtube/settings', [YouTubeAdminController::class, 'saveSettings'])->name('youtube.settings');
        Route::post('/youtube/reset', [YouTubeAdminController::class, 'resetSettings'])->name('youtube.reset');
        Route::post('/youtube/test', [YouTubeAdminController::class, 'testUrl'])->name('youtube.test');

        // Smart Proxy & Multi-Region Relay Pool
        Route::post('/proxies', [ProxyAdminController::class, 'add'])->name('proxies.add');
        Route::post('/proxies/settings', [ProxyAdminController::class, 'saveSettings'])->name('proxies.settings');
        Route::post('/proxies/reset', [ProxyAdminController::class, 'resetCooldowns'])->name('proxies.reset');
        Route::post('/proxies/{id}/toggle', [ProxyAdminController::class, 'toggle'])->name('proxies.toggle');
        Route::post('/proxies/{id}/test', [ProxyAdminController::class, 'test'])->name('proxies.test');
        Route::delete('/proxies/{id}', [ProxyAdminController::class, 'delete'])->name('proxies.delete');

        // Self-Hosted yt-dlp Engine (optional helper binary, zero third-party APIs)
        Route::post('/ytdlp/settings', [YtDlpAdminController::class, 'saveSettings'])->name('ytdlp.settings');
        Route::post('/ytdlp/reset', [YtDlpAdminController::class, 'resetSettings'])->name('ytdlp.reset');
        Route::post('/ytdlp/probe', [YtDlpAdminController::class, 'probe'])->name('ytdlp.probe');
        Route::post('/ytdlp/test', [YtDlpAdminController::class, 'testUrl'])->name('ytdlp.test');
        Route::post('/ytdlp/install', [YtDlpAdminController::class, 'installBinary'])->name('ytdlp.install');
        Route::post('/ytdlp/update', [YtDlpAdminController::class, 'updateBinary'])->name('ytdlp.update');
        Route::post('/ytdlp/logs/clear', [YtDlpAdminController::class, 'clearLogs'])->name('ytdlp.logs.clear');

        // Site Branding, Favicon, Logo & Global SEO
        Route::prefix('branding')->name('branding.')->group(function (): void {
            Route::post('/settings', [SiteBrandingAdminController::class, 'saveBranding'])->name('settings');
            Route::post('/seo', [SiteBrandingAdminController::class, 'saveSeo'])->name('seo');
            Route::post('/upload/{slot}', [SiteBrandingAdminController::class, 'uploadAsset'])->where('slot', '[a-z_]+')->name('upload');
            Route::delete('/asset/{slot}', [SiteBrandingAdminController::class, 'deleteAsset'])->where('slot', '[a-z_]+')->name('delete');
        });

        // Managed Site Pages, Header/Footer Menus & Contact/Report Inbox
        Route::prefix('pages')->name('pages.')->group(function (): void {
            Route::post('/config', [SitePagesAdminController::class, 'saveConfig'])->name('config');
            Route::post('/create', [SitePagesAdminController::class, 'createPage'])->name('create');
            Route::post('/inbox/clear-resolved', [SitePagesAdminController::class, 'clearResolvedInbox'])->name('inbox.clear_resolved');
            Route::post('/inbox/{id}/toggle', [SitePagesAdminController::class, 'toggleInboxMessage'])->name('inbox.toggle');
            Route::delete('/inbox/{id}', [SitePagesAdminController::class, 'deleteInboxMessage'])->name('inbox.delete');
            Route::post('/{slug}/reset', [SitePagesAdminController::class, 'resetPage'])->where('slug', '[a-z0-9-]+')->name('reset');
            Route::post('/{slug}', [SitePagesAdminController::class, 'savePage'])->where('slug', '[a-z0-9-]+')->name('save');
            Route::delete('/{slug}', [SitePagesAdminController::class, 'deletePage'])->where('slug', '[a-z0-9-]+')->name('delete');
        });
    });
});
