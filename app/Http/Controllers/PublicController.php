<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentAward;
use App\Services\StandingCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'liveMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'live')->latest('scheduled_at')->limit(4)->get(),
            'upcomingMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')->limit(8)->get(),
            'recentResults' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'finished')->latest('scheduled_at')->limit(6)->get(),
            'recentAwards' => TournamentAward::query()
                ->with(['tournament:id,name,slug', 'player:id,name,team_id', 'player.team:id,name'])
                ->latest()
                ->limit(5)
                ->get(),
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

    public function tournament(Tournament $tournament, StandingCalculatorService $calculator): View
    {
        $tournament->load([
            'matches.homeTeam',
            'matches.awayTeam',
            'matches.events.player',
            'matches.events.relatedPlayer',
            'matches.events.team',
            'registrations.team',
            'awards.player.team',
        ]);
        $standings = $calculator->orderedStandings($tournament);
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

        return view('public.tournament', compact('tournament', 'topScorers', 'standings'));
    }

    public function liveData(Tournament $tournament, StandingCalculatorService $calculator): JsonResponse
    {
        $matches = $tournament->matches()
            ->with([
                'homeTeam:id,name',
                'awayTeam:id,name',
                'events.player:id,name',
                'events.relatedPlayer:id,name',
                'events.team:id,name',
            ])
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'standings' => $calculator->orderedStandings($tournament)
                ->map(fn ($standing): array => [
                    'team_id' => $standing->team_id,
                    'team' => $standing->team->name,
                    'played' => $standing->played,
                    'won' => $standing->won,
                    'drawn' => $standing->drawn,
                    'lost' => $standing->lost,
                    'goals_for' => $standing->goals_for,
                    'goals_against' => $standing->goals_against,
                    'goal_difference' => $standing->goal_difference,
                    'points' => $standing->points,
                    'form' => $standing->form,
                    'is_live' => $standing->is_live,
                ])
                ->values(),
            'matches' => $matches->map(fn ($match): array => [
                'id' => $match->id,
                'home_team' => $match->homeTeam->name,
                'away_team' => $match->awayTeam->name,
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'status' => $match->status,
                'period' => $match->period,
                'events' => $match->events
                    ->sortBy(['minute', 'id'])
                    ->values()
                    ->map(fn (MatchEvent $event): array => [
                        'minute' => $event->minute,
                        'event_type' => $event->event_type,
                        'player' => $event->player?->name ?? $event->team?->name ?? 'Pertandingan',
                        'related_player' => $event->relatedPlayer?->name,
                        'metadata' => $event->metadata ?? [],
                    ]),
            ]),
        ]);
    }

    public function teams(): View
    {
        return view('public.teams', [
            'teams' => Team::with('players')->latest()->paginate(12),
        ]);
    }
}
