<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
