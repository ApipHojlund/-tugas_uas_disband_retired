<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MatchCenterController;
use App\Http\Controllers\Admin\TournamentController as AdminTournamentController;
use App\Http\Controllers\Admin\TournamentRegistrationReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CoachDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LicenseVerificationController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TournamentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/turnamen', [PublicController::class, 'tournaments'])->name('tournaments.index');
Route::get('/turnamen/{tournament:slug}', [PublicController::class, 'tournament'])->name('tournaments.show');
Route::get('/tim', [PublicController::class, 'teams'])->name('teams.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::prefix('coach')->name('coach.')->middleware(['auth', 'role:coach'])->group(function () {
    Route::get('/dashboard', [CoachDashboardController::class, 'index'])->name('dashboard');
    Route::post('/team', [CoachDashboardController::class, 'storeTeam'])->name('team.store');
    Route::post('/team/license', [LicenseVerificationController::class, 'submit'])->name('license.submit');
    Route::get('/players/create', [PlayerController::class, 'create'])->name('players.create');
    Route::post('/players', [PlayerController::class, 'store'])->name('players.store');
    Route::get('/players/{player}/edit', [PlayerController::class, 'edit'])->name('players.edit');
    Route::put('/players/{player}', [PlayerController::class, 'update'])->name('players.update');
    Route::delete('/players/{player}', [PlayerController::class, 'destroy'])->name('players.destroy');
    Route::post('/tournaments/{tournament}/register', [TournamentRegistrationController::class, 'store'])
        ->name('tournaments.register');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/licenses', [LicenseVerificationController::class, 'index'])->name('licenses.index');
    Route::get('/licenses/{team}/document', [LicenseVerificationController::class, 'document'])->name('licenses.document');
    Route::post('/licenses/{team}/approve', [LicenseVerificationController::class, 'approve'])->name('licenses.approve');
    Route::post('/licenses/{team}/reject', [LicenseVerificationController::class, 'reject'])->name('licenses.reject');

    Route::resource('tournaments', AdminTournamentController::class)->except('show');
    Route::post('/registrations/{registration}/approve', [TournamentRegistrationReviewController::class, 'approve'])
        ->name('registrations.approve');
    Route::post('/registrations/{registration}/reject', [TournamentRegistrationReviewController::class, 'reject'])
        ->name('registrations.reject');

    Route::get('/matches', [MatchCenterController::class, 'index'])->name('matches.index');
    Route::post('/matches', [MatchCenterController::class, 'store'])->name('matches.store');
    Route::post('/matches/{match}/events', [MatchCenterController::class, 'storeEvent'])->name('matches.events.store');
    Route::delete('/matches/{match}/events/{event}', [MatchCenterController::class, 'destroyEvent'])->name('matches.events.destroy');
    Route::post('/matches/{match}/start', [MatchCenterController::class, 'start'])->name('matches.start');
    Route::post('/matches/{match}/finish', [MatchCenterController::class, 'finish'])->name('matches.finish');
});
