<?php

namespace App\Providers;

use App\Models\RefereeProfile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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

        // Player card link codes: same limit, so codes cannot be guessed.
        RateLimiter::for('player-code', function (Request $request) {
            return Limit::perMinute(6)
                ->by('player-code:' . ($request->user()?->id ?: $request->ip()))
                ->response(fn () => back()->with('error', 'Too many link code attempts. Please wait a minute and try again.'));
        });

        // Sidebar badges: officiating requests waiting for this referee, certificates waiting for an admin.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with('navRefereeCount', $user ? $user->refereeRequests()->open()->count() : 0);
            $view->with('navVerificationCount', $user?->isAdmin()
                ? RefereeProfile::where('verification_status', RefereeProfile::STATUS_PENDING)->count()
                : 0);
        });
    }
}
