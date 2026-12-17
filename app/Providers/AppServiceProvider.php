<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
    public function boot(): void
    {
        // League join codes: max 6 attempts per minute per user, to stop brute-force guessing.
        RateLimiter::for('league-code', function (Request $request) {
            return Limit::perMinute(6)
                ->by('league-code:' . ($request->user()?->id ?: $request->ip()))
                ->response(fn () => back()->with('error', 'Too many join code attempts. Please wait a minute and try again.'));
        });
    }
}
