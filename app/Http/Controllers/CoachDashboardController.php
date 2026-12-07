<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CoachDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $team = $request->user()->team()
            ->with(['players', 'registrations.tournament'])
            ->first();

        return view('coach.dashboard', compact('team'));
    }

    public function storeTeam(Request $request): RedirectResponse
    {
        Gate::authorize('create', Team::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sport_type' => ['required', 'in:futsal,football'],
        ]);

        $request->user()->team()->create($data + ['license_status' => 'unlicensed']);

        return redirect()->route('coach.dashboard')->with('status', 'Profil tim berhasil dibuat.');
    }
}
