<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(SettingsService $settings): void
    {
        Schema::defaultStringLength(191);
        $settings->applyToConfig();

        RateLimiter::for('terabox-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by((string) $key);
        });

        RateLimiter::for('facebook-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.facebook.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('fb|'.(string) $key);
        });

        RateLimiter::for('xhamster-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.xhamster.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('xh|'.(string) $key);
        });

        RateLimiter::for('xnxx-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.xnxx.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('xnxx|'.(string) $key);
        });

        RateLimiter::for('youtube-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.youtube.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('yt|'.(string) $key);
        });

        RateLimiter::for('instagram-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.instagram.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('ig|'.(string) $key);
        });

        RateLimiter::for('twitter-api', function (Request $request): Limit {
            $perMinute = max(1, (int) config('terabox.twitter.rate_limit_per_minute', 60));
            $key = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute($perMinute)->by('x|'.(string) $key);
        });

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('auth-register', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });
    }
}
