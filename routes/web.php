<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'showLoginForm'])->name('login.form');
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login.get');
Route::post('/login', [LoginController::class, 'login'])->name('login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.store');

Route::get('/home', [HomeController::class, 'index'])
    ->middleware('auth')
    ->name('home');

use App\Http\Controllers\CreateTeamController;
use App\Http\Controllers\MyTeamController;

Route::middleware('auth')->group(function () {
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

    // Mutual Score Verification
    Route::post('/fixtures/{fixture}/score',[MyTeamController::class, 'submitScore'])->name('fixtures.score.submit');
    Route::patch('/fixtures/{fixture}/confirm', [MyTeamController::class, 'confirmScore'])->name('fixtures.score.confirm');
    Route::patch('/fixtures/{fixture}/dispute', [MyTeamController::class, 'disputeScore'])->name('fixtures.score.dispute');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/teams', [MyTeamController::class, 'index'])->name('teams.index');
    Route::get('/leagues', [LeagueController::class, 'index'])->name('leagues.index');
    Route::get('/referees', [RefereeController::class, 'index'])->name('referees.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
});