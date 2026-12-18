<?php

use Illuminate\Foundation\Inspiring;
use App\Models\Fixture;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Friendly proposals whose match date has passed are declined automatically.
// (They are also cleaned up whenever the friendlies pages load, so this works
// without the scheduler; run `php artisan schedule:work` to use it.)
Schedule::call(fn () => Fixture::declineExpiredProposals())
    ->hourly()
    ->name('decline-expired-friendly-proposals');
