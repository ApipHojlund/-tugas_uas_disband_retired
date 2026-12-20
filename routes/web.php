<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MatchCenterController;
use App\Http\Controllers\Admin\TournamentAwardController;
use App\Http\Controllers\Admin\TournamentController as AdminTournamentController;
use App\Http\Controllers\Admin\TournamentRegistrationReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Broadcaster\DashboardController as BroadcasterDashboardController;
use App\Http\Controllers\Broadcaster\TournamentController as BroadcasterTournamentController;
use App\Http\Controllers\Coach\MatchLineupController;
use App\Http\Controllers\CoachDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LicenseVerificationController;
use App\Http\Controllers\LiveMatchController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TournamentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/live-scores', [PublicController::class, 'liveScores'])->name('live-scores');
Route::get('/livescore', [PublicController::class, 'livescore'])->name('livescore.index');
Route::get('/turnamen', [PublicController::class, 'tournaments'])->name('tournaments.index');
Route::get('/turnamen/{tournament:slug}/live-data', [PublicController::class, 'liveData'])
    ->name('tournaments.live-data');
Route::get('/turnamen/{tournament:slug}', [PublicController::class, 'tournament'])
    ->name('tournaments.show');
Route::get('/pertandingan/{match}/live-data', [LiveMatchController::class, 'data'])
    ->name('matches.live-data');
Route::get('/pertandingan/{match}', [LiveMatchController::class, 'show'])
    ->name('matches.show');
Route::get('/tim', [PublicController::class, 'teams'])->name('teams.index');
Route::get('/cari', [SearchController::class, 'index'])->name('search');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/admin/matches/{match}/lineups', [LiveMatchController::class, 'saveLineups'])
        ->name('admin.matches.lineups.store');
    Route::post('/admin/matches/{match}/events', [LiveMatchController::class, 'storeEvent'])
        ->name('admin.matches.events.store');
    Route::delete('/admin/matches/{match}/events/{event}', [LiveMatchController::class, 'destroyEvent'])
        ->name('admin.matches.events.destroy');
    Route::post('/admin/matches/{match}/period', [LiveMatchController::class, 'setPeriod'])
        ->name('admin.matches.period');
    Route::post('/admin/matches/{match}/start', [LiveMatchController::class, 'start'])
        ->name('admin.matches.start');
    Route::post('/admin/matches/{match}/finish', [LiveMatchController::class, 'finish'])
        ->name('admin.matches.finish');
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
    Route::post('/matches/{match}/lineup', [MatchLineupController::class, 'store'])
        ->name('matches.lineup.store');
    Route::post('/tournaments/{tournament}/register', [TournamentRegistrationController::class, 'store'])
        ->name('tournaments.register');
});

Route::prefix('broadcaster')->name('broadcaster.')->middleware(['auth', 'role:broadcaster'])->group(function () {
    Route::get('/dashboard', [BroadcasterDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tournaments/create', [BroadcasterTournamentController::class, 'create'])
        ->name('tournaments.create');
    Route::post('/tournaments', [BroadcasterTournamentController::class, 'store'])
        ->name('tournaments.store');
    Route::post('/registrations/{registration}/approve', [TournamentRegistrationReviewController::class, 'approve'])
        ->name('registrations.approve');
    Route::post('/registrations/{registration}/reject', [TournamentRegistrationReviewController::class, 'reject'])
        ->name('registrations.reject');
    Route::get('/matches', [MatchCenterController::class, 'index'])->name('matches.index');
    Route::post('/matches', [MatchCenterController::class, 'store'])->name('matches.store');
    Route::post('/matches/{match}/lineups', [LiveMatchController::class, 'saveLineups'])
        ->name('matches.lineups.store');
    Route::post('/matches/{match}/events', [LiveMatchController::class, 'storeEvent'])
        ->name('matches.events.store');
    Route::delete('/matches/{match}/events/{event}', [LiveMatchController::class, 'destroyEvent'])
        ->name('matches.events.destroy');
    Route::post('/matches/{match}/period', [LiveMatchController::class, 'setPeriod'])
        ->name('matches.period');
    Route::post('/matches/{match}/start', [LiveMatchController::class, 'start'])
        ->name('matches.start');
    Route::post('/matches/{match}/finish', [LiveMatchController::class, 'finish'])
        ->name('matches.finish');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/licenses', [LicenseVerificationController::class, 'index'])->name('licenses.index');
    Route::get('/licenses/{team}/document', [LicenseVerificationController::class, 'document'])
        ->name('licenses.document');
    Route::post('/licenses/{team}/approve', [LicenseVerificationController::class, 'approve'])
        ->name('licenses.approve');
    Route::post('/licenses/{team}/reject', [LicenseVerificationController::class, 'reject'])
        ->name('licenses.reject');
    Route::resource('tournaments', AdminTournamentController::class)->except('show');
    Route::get('/tournaments/{tournament}/awards', [TournamentAwardController::class, 'index'])
        ->name('tournaments.awards.index');
    Route::post('/tournaments/{tournament}/awards', [TournamentAwardController::class, 'store'])
        ->name('tournaments.awards.store');
    Route::put('/tournaments/{tournament}/awards/{award}', [TournamentAwardController::class, 'update'])
        ->scopeBindings()
        ->name('tournaments.awards.update');
    Route::delete('/tournaments/{tournament}/awards/{award}', [TournamentAwardController::class, 'destroy'])
        ->scopeBindings()
        ->name('tournaments.awards.destroy');
    Route::post('/tournaments/{tournament}/approve', [AdminTournamentController::class, 'approve'])
        ->name('tournaments.approve');
    Route::post('/tournaments/{tournament}/reject', [AdminTournamentController::class, 'reject'])
        ->name('tournaments.reject');
    Route::post('/registrations/{registration}/approve', [TournamentRegistrationReviewController::class, 'approve'])
        ->name('registrations.approve');
    Route::post('/registrations/{registration}/reject', [TournamentRegistrationReviewController::class, 'reject'])
        ->name('registrations.reject');
    Route::get('/matches', [MatchCenterController::class, 'index'])->name('matches.index');
    Route::post('/matches', [MatchCenterController::class, 'store'])->name('matches.store');
});
