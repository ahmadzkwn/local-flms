<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Guest-only pages: a logged-in user (e.g. pressing Back after login) is sent to /home.
Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'showLoginForm'])->name('login.form');
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login.get');
    Route::post('/login', [LoginController::class, 'login'])->name('login');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.store');

    // Forgot password -> emailed one-time link -> choose a new password
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/home', [HomeController::class, 'index'])
    ->middleware('auth')
    ->name('home');

use App\Http\Controllers\CreateLeagueController;
use App\Http\Controllers\CreateTeamController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\LeagueFixtureController;
use App\Http\Controllers\MyLeagueController;
use App\Http\Controllers\MyTeamController;

Route::middleware('auth')->group(function () {
    // Top-bar search: teams + leagues
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Teams Overview & Friendly Matches Tabs
    Route::get('/teams', [MyTeamController::class, 'index'])->name('teams.index');

    // Create Team (1 team limit per user)
    Route::get('/teams/create', [CreateTeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [CreateTeamController::class, 'store'])->name('teams.store');

    // My Team Management ("Manage squad")
    Route::get('/my-team', [MyTeamController::class, 'show'])->name('teams.my');
    Route::put('/my-team/{team}', [MyTeamController::class, 'update'])->name('teams.update');
    Route::delete('/my-team/{team}', [MyTeamController::class, 'destroy'])->name('teams.destroy');

    // Roster Management
    Route::post('/my-team/{team}/players', [MyTeamController::class, 'addPlayer'])->name('teams.players.add');
    Route::patch('/my-team/{team}/players/{player}/approve', [MyTeamController::class, 'approvePlayer'])->name('teams.players.approve');
    Route::delete('/my-team/{team}/players/{player}', [MyTeamController::class, 'removePlayer'])->name('teams.players.remove');

    // Other Team Public Profile & Join Request
    Route::get('/teams/{team}', [MyTeamController::class, 'showOther'])->name('teams.show');
    Route::post('/teams/{team}/join', [MyTeamController::class, 'requestJoin'])->name('teams.join');

    // Friendly Fixture Proposals (request -> opponent accepts/declines, like a friend request)
    Route::post('/friendlies/propose', [MyTeamController::class, 'proposeFriendly'])->name('friendlies.propose');
    Route::patch('/friendlies/{fixture}/accept', [MyTeamController::class, 'acceptProposal'])->name('friendlies.accept');
    Route::patch('/friendlies/{fixture}/decline', [MyTeamController::class, 'declineProposal'])->name('friendlies.decline');
    Route::delete('/friendlies/{fixture}/cancel', [MyTeamController::class, 'cancelProposal'])->name('friendlies.cancel');

    // Accepted friendlies: either manager can propose a new date or call the match off
    Route::patch('/friendlies/{fixture}/reschedule', [MyTeamController::class, 'rescheduleFriendly'])->name('friendlies.reschedule');
    Route::delete('/friendlies/{fixture}', [MyTeamController::class, 'cancelFriendly'])->name('friendlies.cancel-match');

    // Mutual Score Verification
    Route::post('/fixtures/{fixture}/score',[MyTeamController::class, 'submitScore'])->name('fixtures.score.submit');
    Route::patch('/fixtures/{fixture}/confirm', [MyTeamController::class, 'confirmScore'])->name('fixtures.score.confirm');
    Route::patch('/fixtures/{fixture}/dispute', [MyTeamController::class, 'disputeScore'])->name('fixtures.score.dispute');

    // ---------------------------------------------------------------- Leagues
    // My Leagues + Browse Leagues + Create League
    Route::get('/leagues', [LeagueController::class, 'index'])->name('leagues.index');
    Route::get('/leagues/create', [CreateLeagueController::class, 'create'])->name('leagues.create');
    Route::post('/leagues', [CreateLeagueController::class, 'store'])->name('leagues.store');

    // Private join code (rate limited against brute-force guessing)
    Route::post('/leagues/join', [LeagueController::class, 'joinByCode'])
        ->middleware('throttle:league-code')
        ->name('leagues.join-code');

    Route::whereNumber(['league', 'team', 'fixture'])->group(function () {
        // Public / participant league page + team actions
        Route::get('/leagues/{league}', [LeagueController::class, 'show'])->name('leagues.show');
        Route::post('/leagues/{league}/request', [LeagueController::class, 'requestToJoin'])->name('leagues.request');
        Route::delete('/leagues/{league}/withdraw', [LeagueController::class, 'withdraw'])->name('leagues.withdraw');

        // League Admin console
        Route::get('/leagues/{league}/manage', [MyLeagueController::class, 'manage'])->name('leagues.manage');
        Route::put('/leagues/{league}', [MyLeagueController::class, 'update'])->name('leagues.update');
        Route::delete('/leagues/{league}', [MyLeagueController::class, 'destroy'])->name('leagues.destroy');
        Route::post('/leagues/{league}/regenerate-code', [MyLeagueController::class, 'regenerateCode'])->name('leagues.code.regenerate');
        Route::patch('/leagues/{league}/teams/{team}/approve', [MyLeagueController::class, 'approve'])->name('leagues.teams.approve');
        Route::patch('/leagues/{league}/teams/{team}/reject', [MyLeagueController::class, 'reject'])->name('leagues.teams.reject');
        Route::delete('/leagues/{league}/teams/{team}', [MyLeagueController::class, 'removeTeam'])->name('leagues.teams.remove');

        // Fixtures & results (fixture must belong to the league in the URL)
        Route::scopeBindings()->group(function () {
            Route::get('/leagues/{league}/fixtures', [LeagueFixtureController::class, 'index'])->name('leagues.fixtures.index');
            Route::post('/leagues/{league}/fixtures/generate', [LeagueFixtureController::class, 'generate'])->name('leagues.fixtures.generate');
            Route::delete('/leagues/{league}/fixtures/reset', [LeagueFixtureController::class, 'reset'])->name('leagues.fixtures.reset');
            Route::post('/leagues/{league}/fixtures', [LeagueFixtureController::class, 'store'])->name('leagues.fixtures.store');
            Route::put('/leagues/{league}/fixtures/{fixture}', [LeagueFixtureController::class, 'update'])->name('leagues.fixtures.update');
            Route::delete('/leagues/{league}/fixtures/{fixture}', [LeagueFixtureController::class, 'destroy'])->name('leagues.fixtures.destroy');
            Route::get('/leagues/{league}/fixtures/{fixture}/result', [LeagueFixtureController::class, 'editResult'])->name('leagues.fixtures.result');
            Route::put('/leagues/{league}/fixtures/{fixture}/result', [LeagueFixtureController::class, 'saveResult'])->name('leagues.fixtures.result.save');
            Route::delete('/leagues/{league}/fixtures/{fixture}/result', [LeagueFixtureController::class, 'clearResult'])->name('leagues.fixtures.result.clear');
        });
    });
});

use App\Http\Controllers\CreateRefereeController;
use App\Http\Controllers\MyRefereeController;
use App\Http\Controllers\OfficiatingRequestController;
use App\Http\Controllers\RefereeController;
use App\Http\Controllers\RefereeVerificationController;

Route::middleware('auth')->group(function () {
    // --------------------------------------------------------------- Referees
    // Referee Directory + My Referee Profile tabs
    Route::get('/referees', [RefereeController::class, 'index'])->name('referees.index');

    // Become a Referee (one profile per user)
    Route::get('/referees/register', [CreateRefereeController::class, 'create'])->name('referees.create');
    Route::post('/referees', [CreateRefereeController::class, 'store'])->name('referees.store');

    // My Referee Profile
    Route::put('/referees/me', [MyRefereeController::class, 'update'])->name('referees.update');
    Route::patch('/referees/me/availability', [MyRefereeController::class, 'toggleAvailability'])->name('referees.availability');
    Route::delete('/referees/me', [MyRefereeController::class, 'destroy'])->name('referees.destroy');

    Route::whereNumber(['referee', 'officiatingRequest'])->group(function () {
        Route::get('/referees/{referee}', [RefereeController::class, 'show'])->name('referees.show');
        // Private certificate file (owner + admins only)
        Route::get('/referees/{referee}/certificate', [MyRefereeController::class, 'certificate'])->name('referees.certificate');

        // Officiating requests (hiring workflow)
        Route::post('/officiating-requests', [OfficiatingRequestController::class, 'store'])->name('officiating.store');
        Route::patch('/officiating-requests/{officiatingRequest}/accept', [OfficiatingRequestController::class, 'accept'])->name('officiating.accept');
        Route::patch('/officiating-requests/{officiatingRequest}/decline', [OfficiatingRequestController::class, 'decline'])->name('officiating.decline');
        Route::patch('/officiating-requests/{officiatingRequest}/cancel', [OfficiatingRequestController::class, 'cancel'])->name('officiating.cancel');
        Route::patch('/officiating-requests/{officiatingRequest}/withdraw', [OfficiatingRequestController::class, 'withdraw'])->name('officiating.withdraw');

        // Admin: certificate approval
        Route::middleware('admin')->prefix('admin/referee-verifications')->group(function () {
            Route::get('/', [RefereeVerificationController::class, 'index'])->name('admin.verifications.index');
            Route::patch('/{referee}/approve', [RefereeVerificationController::class, 'approve'])->name('admin.verifications.approve');
            Route::patch('/{referee}/reject', [RefereeVerificationController::class, 'reject'])->name('admin.verifications.reject');
            Route::patch('/{referee}/revoke', [RefereeVerificationController::class, 'revoke'])->name('admin.verifications.revoke');
        });
    });
});