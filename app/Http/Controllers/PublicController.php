<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentAward;
use App\Services\StandingCalculatorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'liveMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->withMax('events', 'minute')
                ->where('status', 'live')
                ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
                ->latest('scheduled_at')
                ->get(),
            'upcomingMatches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'scheduled')
                ->where('scheduled_at', '>=', now())
                ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
                ->orderBy('scheduled_at')
                ->limit(8)
                ->get(),
            'recentResults' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
                ->where('status', 'finished')
                ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
                ->latest('scheduled_at')
                ->limit(6)
                ->get(),
            'recentAwards' => TournamentAward::query()
                ->with(['tournament:id,name,slug', 'player:id,name,team_id', 'player.team:id,name'])
                ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
                ->latest()
                ->limit(5)
                ->get(),
            'tournaments' => Tournament::whereIn('status', ['upcoming', 'ongoing'])
                ->where('approval_status', 'approved')
                ->orderBy('starts_at')
                ->limit(6)
                ->get(),
        ]);
    }

    public function livescore(): View
    {
        $liveMatches = MatchModel::with([
            'tournament',
            'homeTeam',
            'awayTeam',
            'lineups.player',
            'lineups.team',
            'events.player',
            'events.relatedPlayer',
            'events.team',
        ])
            ->withMax('events', 'minute')
            ->where('status', 'live')
            ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
            ->orderByDesc('scheduled_at')
            ->get();
        $upcomingMatches = MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
            ->orderBy('scheduled_at')
            ->limit(12)
            ->get();
        $recentMatches = MatchModel::with(['tournament', 'homeTeam', 'awayTeam'])
            ->where('status', 'finished')
            ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
            ->orderByDesc('finished_at')
            ->limit(12)
            ->get();

        return view('public.dashboard', compact('liveMatches', 'upcomingMatches', 'recentMatches'));
    }

    public function liveScores(): JsonResponse
    {
        return $this->liveScoresResponse(MatchModel::query());
    }

    public function tournaments(): View
    {
        return view('public.tournaments', [
            'tournaments' => Tournament::with('champion:id,name')
                ->where('approval_status', 'approved')
                ->withCount('registrations')
                ->latest()
                ->paginate(12),
        ]);
    }

    public function tournament(Tournament $tournament, StandingCalculatorService $calculator): View
    {
        abort_unless($tournament->approval_status === 'approved', 404);

        $tournament->load([
            'matches' => fn ($query) => $query->withMax('events', 'minute'),
            'matches.homeTeam.players',
            'matches.awayTeam.players',
            'matches.events.player',
            'matches.events.relatedPlayer',
            'matches.events.team',
            'matches.lineups.player',
            'matches.lineups.team',
            'standings.team',
            'registrations.team',
            'awards.player.team',
            'champion',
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
        abort_unless($tournament->approval_status === 'approved', 404);

        $matches = $tournament->matches()
            ->withMax('events', 'minute')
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
            'matches' => $matches->map(fn (MatchModel $match): array => [
                'id' => $match->id,
                'home_team' => $match->homeTeam->name,
                'away_team' => $match->awayTeam->name,
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'status' => $match->status,
                'period' => $match->period,
                'minute' => $match->events_max_minute,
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
        ])->header('Cache-Control', 'no-store, private');
    }

    public function teams(): View
    {
        return view('public.teams', [
            'teams' => Team::with('players')->latest()->paginate(12),
        ]);
    }

    private function liveScoresResponse(Builder $matches): JsonResponse
    {
        $liveMatches = $matches
            ->where('status', 'live')
            ->whereHas('tournament', fn ($query) => $query->where('approval_status', 'approved'))
            ->withMax('events', 'minute')
            ->withCount('events')
            ->get(['id', 'home_score', 'away_score'])
            ->map(fn (MatchModel $match): array => [
                'id' => $match->id,
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'minute' => $match->events_max_minute,
                'event_count' => $match->events_count,
            ])
            ->values();

        return response()->json(['matches' => $liveMatches])
            ->header('Cache-Control', 'no-store, private');
    }
}
