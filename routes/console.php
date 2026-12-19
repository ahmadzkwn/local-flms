<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use App\Models\Fixture;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// There is no screen for this on purpose: nobody can make themselves an admin from the app.
Artisan::command('flms:make-admin {email} {--revoke : Remove admin rights instead}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user with email {$email}.");

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();

    $this->info($this->option('revoke')
        ? "{$user->name} is no longer an admin."
        : "{$user->name} is now an admin and can approve referee certificates.");

    return 0;
})->purpose('Give (or with --revoke, remove) admin rights for referee certificate approval');

// Friendly proposals whose match date has passed are declined automatically.
// (They are also cleaned up whenever the friendlies pages load, so this works
// without the scheduler; run `php artisan schedule:work` to use it.)
Schedule::call(fn () => Fixture::declineExpiredProposals())
    ->hourly()
    ->name('decline-expired-friendly-proposals');
