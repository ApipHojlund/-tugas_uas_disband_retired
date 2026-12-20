<?php

namespace App\Http\Controllers\Broadcaster;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tournaments = Tournament::query()
            ->where(fn ($query) => $query
                ->where('organizer_id', $user->id)
                ->orWhereHas('broadcasters', fn ($broadcasters) => $broadcasters->whereKey($user->id)))
            ->with('registrations.team')
            ->withCount(['registrations', 'matches'])
            ->latest()
            ->paginate(12);

        return view('broadcaster.dashboard', compact('tournaments'));
    }
}
