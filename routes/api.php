<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

use App\Http\Controllers\Api\FacebookController;
use App\Http\Controllers\Api\InstagramController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\NetworkMeterController;
use App\Http\Controllers\Api\SubmittedCookieController;
use App\Http\Controllers\Api\TeraboxController;
use App\Http\Controllers\Api\TwitterController;
use App\Http\Controllers\Api\XhamsterController;
use App\Http\Controllers\Api\XnxxController;
use App\Http\Controllers\Api\YouTubeController;
use App\Http\Controllers\ExtensionController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::get('/health', [TeraboxController::class, 'health'])->name('api.health');
Route::get('/openapi.json', [TeraboxController::class, 'openapi'])->name('api.openapi');
Route::match(['get', 'head'], '/segment', [TeraboxController::class, 'segment'])->name('api.segment');

// Built-in real-time Net Speed Meter endpoints (no API key, strictly rate-limited & bounded)
Route::prefix('network')->name('api.network.')->group(function (): void {
    Route::get('/ping', [NetworkMeterController::class, 'ping'])->middleware('throttle:60,1')->name('ping');
    Route::get('/probe', [NetworkMeterController::class, 'probe'])->middleware('throttle:20,1')->name('probe');
});

$sessionAwareApi = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
];

Route::middleware(['throttle:terabox-api'])->group(function () use ($sessionAwareApi): void {
    Route::get('/cookies/status', [TeraboxController::class, 'cookieStatus'])
        ->middleware('terabox.api_key:admin')
        ->name('api.cookies.status');
    Route::post('/cookies/reset', [TeraboxController::class, 'resetCookies'])
        ->middleware('terabox.api_key:admin')
        ->name('api.cookies.reset');

    Route::match(['get', 'post'], '/resolve', [TeraboxController::class, 'resolve'])
        ->middleware('terabox.api_key:resolve')
        ->name('api.resolve');
    Route::post('/batch', [TeraboxController::class, 'batch'])
        ->middleware('terabox.api_key:resolve')
        ->name('api.batch');

    Route::match(['get', 'head'], '/stream', [TeraboxController::class, 'stream'])
        ->middleware('terabox.api_key:stream')
        ->name('api.stream');
    Route::match(['get', 'head'], '/download', [TeraboxController::class, 'download'])
        ->middleware('terabox.api_key:download')
        ->name('api.download');
    Route::get('/hls', [TeraboxController::class, 'hls'])
        ->middleware('terabox.api_key:stream')
        ->name('api.hls');

    // Session-aware Multi-Platform Media endpoints + Bot Protection
    Route::middleware($sessionAwareApi)->group(function (): void {
        Route::get('/human/challenge', [MediaController::class, 'humanChallenge'])->name('api.human.challenge');
        Route::post('/human/verify', [MediaController::class, 'verifyHuman'])->name('api.human.verify');

        Route::match(['get', 'post'], '/media/resolve', [MediaController::class, 'resolve'])
            ->middleware('terabox.api_key:resolve')
            ->name('api.media.resolve');
        Route::match(['get', 'head'], '/media/stream', [MediaController::class, 'stream'])
            ->middleware('terabox.api_key:stream')
            ->name('api.media.stream');
        Route::match(['get', 'head'], '/media/download', [MediaController::class, 'download'])
            ->middleware('terabox.api_key:download')
            ->name('api.media.download');
        Route::get('/media/transcode', [MediaController::class, 'transcode'])
            ->middleware('terabox.api_key:download')
            ->name('api.media.transcode');
        Route::get('/media/history', [MediaController::class, 'history'])->name('api.media.history');
        Route::post('/media/activity', [MediaController::class, 'recordActivity'])->name('api.media.activity');

        // Dedicated Facebook Video & Reels Downloader API
        Route::middleware(['throttle:facebook-api'])->group(function (): void {
            Route::match(['get', 'post'], '/facebook/resolve', [FacebookController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.facebook.resolve');
            Route::match(['get', 'head'], '/facebook/stream', [FacebookController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.facebook.stream');
            Route::match(['get', 'head'], '/facebook/download', [FacebookController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.facebook.download');
        });

        // Dedicated xHamster Hybrid Video & HLS Downloader API
        Route::middleware(['throttle:xhamster-api'])->group(function (): void {
            Route::match(['get', 'post'], '/xhamster/resolve', [XhamsterController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.xhamster.resolve');
            Route::match(['get', 'head'], '/xhamster/stream', [XhamsterController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.xhamster.stream');
            Route::match(['get', 'head'], '/xhamster/download', [XhamsterController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.xhamster.download');
            Route::get('/xhamster/hls', [XhamsterController::class, 'hls'])
                ->middleware('terabox.api_key:stream')
                ->name('api.xhamster.hls');
            Route::match(['get', 'head'], '/xhamster/segment', [XhamsterController::class, 'segment'])
                ->name('api.xhamster.segment');
        });

        // Dedicated XNXX Multi-Domain Video & HLS Downloader API
        Route::middleware(['throttle:xnxx-api'])->group(function (): void {
            Route::match(['get', 'post'], '/xnxx/resolve', [XnxxController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.xnxx.resolve');
            Route::match(['get', 'head'], '/xnxx/stream', [XnxxController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.xnxx.stream');
            Route::match(['get', 'head'], '/xnxx/download', [XnxxController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.xnxx.download');
            Route::get('/xnxx/hls', [XnxxController::class, 'hls'])
                ->middleware('terabox.api_key:stream')
                ->name('api.xnxx.hls');
            Route::match(['get', 'head'], '/xnxx/segment', [XnxxController::class, 'segment'])
                ->name('api.xnxx.segment');
        });

        // Opt-in public cookie submission routed to matching Admin review tab
        Route::post('/cookies/submit', [SubmittedCookieController::class, 'submit'])
            ->middleware('throttle:20,1')
            ->name('api.cookies.submit');

        // Browser extension live version check, Firefox auto-update feed & dynamic host config (no GitHub calls)
        Route::get('/extension/version', [ExtensionController::class, 'version'])
            ->middleware('throttle:30,1')
            ->name('api.extension.version');
        Route::get('/extension/firefox-updates.json', [ExtensionController::class, 'firefoxUpdates'])
            ->middleware('throttle:30,1')
            ->name('api.extension.firefox_updates');

        // Dedicated Instagram Reels, Posts & IGTV Downloader API
        Route::middleware(['throttle:instagram-api'])->group(function (): void {
            Route::match(['get', 'post'], '/instagram/resolve', [InstagramController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.instagram.resolve');
            Route::match(['get', 'head'], '/instagram/stream', [InstagramController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.instagram.stream');
            Route::match(['get', 'head'], '/instagram/download', [InstagramController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.instagram.download');
        });

        // Dedicated X / Twitter Video & GIF Downloader API
        Route::middleware(['throttle:twitter-api'])->group(function (): void {
            Route::match(['get', 'post'], '/twitter/resolve', [TwitterController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.twitter.resolve');
            Route::match(['get', 'head'], '/twitter/stream', [TwitterController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.twitter.stream');
            Route::match(['get', 'head'], '/twitter/download', [TwitterController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.twitter.download');
        });

        // Dedicated YouTube Video, Shorts & Music Downloader API
        Route::middleware(['throttle:youtube-api'])->group(function (): void {
            Route::match(['get', 'post'], '/youtube/resolve', [YouTubeController::class, 'resolve'])
                ->middleware('terabox.api_key:resolve')
                ->name('api.youtube.resolve');
            Route::match(['get', 'head'], '/youtube/stream', [YouTubeController::class, 'stream'])
                ->middleware('terabox.api_key:stream')
                ->name('api.youtube.stream');
            Route::match(['get', 'head'], '/youtube/download', [YouTubeController::class, 'download'])
                ->middleware('terabox.api_key:download')
                ->name('api.youtube.download');
        });
    });
});
