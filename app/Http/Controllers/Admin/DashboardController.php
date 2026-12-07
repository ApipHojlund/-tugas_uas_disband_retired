<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'pendingLicenses' => Team::where('license_status', 'pending')->count(),
            'pendingRegistrations' => TournamentRegistration::where('status', 'pending')->count(),
            'activeTournaments' => Tournament::where('status', 'ongoing')->count(),
            'matchesToday' => MatchModel::whereDate('scheduled_at', today())->count(),
        ]);
    }
}
