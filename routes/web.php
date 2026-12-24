<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeveloperPortalController;
use App\Http\Controllers\SystemUpdaterController;
use App\Models\MediaActivity;
use App\Services\CookiePoolService;
use App\Services\HumanVerificationService;
use App\Services\MediaExtractorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (
    Request $request,
    CookiePoolService $cookiePool,
    MediaExtractorService $mediaExtractor,
    HumanVerificationService $humanVerify
) {
    $user = $request->user();
    $requireHuman = (bool) config('terabox.require_guest_human_verify', true) && $user === null;

    return view('downloader', [
        'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        'allowCustomCookie' => (bool) config('terabox.allow_custom_cookie', true),
        'cookieStatus' => $cookiePool->status(),
        'platforms' => MediaExtractorService::PLATFORMS,
        'ffmpegAvailable' => $mediaExtractor->isFfmpegAvailable(),
        'ffmpegStatus' => $mediaExtractor->ffmpegStatus(),
        'activitySummary' => MediaActivity::buildDashboardSummary($user?->id),
        'requireHumanVerify' => $requireHuman,
        'humanChallenge' => $requireHuman ? $humanVerify->issueChallenge() : null,
    ]);
})->name('home');

Route::view('/welcome', 'welcome')->name('welcome');

// User Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('auth.login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('auth.register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register')->name('auth.register.submit');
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

        // Multi-domain & mirror management
        Route::post('/domains', [AdminController::class, 'addDomain'])->name('domains.add');
        Route::post('/domains/delete', [AdminController::class, 'deleteDomain'])->name('domains.delete');
        Route::post('/domains/reset', [AdminController::class, 'resetDomains'])->name('domains.reset');
        Route::post('/mirrors', [AdminController::class, 'addMirror'])->name('mirrors.add');
        Route::post('/mirrors/delete', [AdminController::class, 'deleteMirror'])->name('mirrors.delete');
        Route::post('/mirrors/reset', [AdminController::class, 'resetMirrors'])->name('mirrors.reset');
    });
});
