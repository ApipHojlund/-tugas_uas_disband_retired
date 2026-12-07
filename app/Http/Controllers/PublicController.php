<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'liveMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'live')->latest('scheduled_at')->get(),
            'upcomingMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')->limit(8)->get(),
            'tournaments' => Tournament::whereIn('status', ['upcoming', 'ongoing'])
                ->orderBy('starts_at')->limit(6)->get(),
        ]);
    }

    public function tournaments(): View
    {
        return view('public.tournaments', [
            'tournaments' => Tournament::withCount('registrations')->latest()->paginate(12),
        ]);
    }

    public function tournament(Tournament $tournament): View
    {
        $tournament->load([
            'standings' => fn ($query) => $query
                ->orderByDesc('points')
                ->orderByDesc('goal_difference')
                ->orderByDesc('goals_for'),
            'standings.team',
            'matches.homeTeam',
            'matches.awayTeam',
            'matches.events.player',
            'registrations.team',
        ]);
        $topScorers = MatchEvent::query()
            ->where('event_type', 'goal')
            ->whereHas('match', fn ($query) => $query
                ->where('tournament_id', $tournament->id)
                ->whereIn('status', ['live', 'finished']))
            ->selectRaw('player_id, team_id, COUNT(*) as goals')
            ->with(['player', 'team'])
            ->groupBy('player_id', 'team_id')
            ->orderByDesc('goals')
            ->limit(10)
            ->get();

        return view('public.tournament', compact('tournament', 'topScorers'));
    }

    public function teams(): View
    {
        return view('public.teams', [
            'teams' => Team::with('players')->latest()->paginate(12),
        ]);
    }
}
