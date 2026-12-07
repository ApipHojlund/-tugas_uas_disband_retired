<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MatchEvent;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\StandingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MatchCenterController extends Controller
{
    public function index(): View
    {
        return view('admin.matches.index', [
            'tournaments' => Tournament::with(['registrations' => fn ($query) => $query
                ->where('status', 'approved')->with('team')])->orderBy('starts_at')->get(),
            'matches' => MatchModel::with(['tournament', 'homeTeam', 'awayTeam', 'events.player', 'events.team'])
                ->orderByDesc('scheduled_at')->paginate(15),
            'teams' => Team::with('players')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tournament_id' => ['required', 'exists:tournaments,id'],
            'home_team_id' => ['required', 'different:away_team_id', 'exists:teams,id'],
            'away_team_id' => ['required', 'exists:teams,id'],
            'round' => ['nullable', 'string', 'max:80'],
            'scheduled_at' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:160'],
        ]);

        $tournament = Tournament::with('registrations')->findOrFail($data['tournament_id']);
        abort_unless($tournament->status !== 'completed', 422, 'Turnamen yang sudah selesai tidak menerima jadwal baru.');
        $approvedTeamIds = $tournament->registrations->where('status', 'approved')->pluck('team_id');
        abort_unless(
            $approvedTeamIds->contains((int) $data['home_team_id']) && $approvedTeamIds->contains((int) $data['away_team_id']),
            422,
            'Kedua tim harus disetujui sebagai peserta turnamen.',
        );
        abort_unless(
            Team::whereKey([$data['home_team_id'], $data['away_team_id']])->where('sport_type', $tournament->sport_type)->count() === 2,
            422,
            'Cabang olahraga tim harus sesuai dengan turnamen.',
        );

        $tournament->matches()->create($data);

        return back()->with('status', 'Jadwal pertandingan berhasil dibuat.');
    }

    public function storeEvent(Request $request, MatchModel $match, StandingCalculatorService $calculator): RedirectResponse
    {
        $data = $request->validate([
            'team_id' => ['required', 'exists:teams,id'],
            'player_id' => ['nullable', 'exists:players,id'],
            'event_type' => ['required', 'in:goal,own_goal,yellow_card,red_card'],
            'minute' => ['required', 'integer', 'between:0,999'],
        ]);

        DB::transaction(function () use ($match, $data, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            $teamId = (int) $data['team_id'];
            abort_unless($lockedMatch->status === 'live', 422, 'Kejadian hanya dapat dicatat saat pertandingan berlangsung.');
            abort_unless(in_array($teamId, [$lockedMatch->home_team_id, $lockedMatch->away_team_id], true), 422, 'Tim tidak terlibat dalam pertandingan ini.');
            if (! empty($data['player_id'])) {
                abort_unless(
                    Team::whereKey($teamId)->whereHas('players', fn ($query) => $query->whereKey($data['player_id']))->exists(),
                    422,
                    'Pemain tidak terdaftar pada tim yang dipilih.',
                );
            }

            $lockedMatch->events()->create($data);
            $this->refreshScore($lockedMatch);
            if ($lockedMatch->status === 'finished') {
                $calculator->recalculate($lockedMatch->tournament);
            }
        });

        return back()->with('status', 'Kejadian pertandingan berhasil dicatat.');
    }

    public function destroyEvent(MatchModel $match, MatchEvent $event, StandingCalculatorService $calculator): RedirectResponse
    {
        abort_unless($event->match_id === $match->id, 404);

        DB::transaction(function () use ($match, $event, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            $event->delete();
            $this->refreshScore($lockedMatch);
            if ($lockedMatch->status === 'finished') {
                $calculator->recalculate($lockedMatch->tournament);
            }
        });

        return back()->with('status', 'Kejadian pertandingan dihapus.');
    }

    public function start(MatchModel $match): RedirectResponse
    {
        abort_unless($match->status === 'scheduled', 422, 'Pertandingan ini tidak dapat dimulai.');
        $match->update(['status' => 'live']);

        return back()->with('status', 'Pertandingan dimulai.');
    }

    public function finish(MatchModel $match, StandingCalculatorService $calculator): RedirectResponse
    {
        DB::transaction(function () use ($match, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            abort_unless($lockedMatch->status !== 'finished', 422, 'Pertandingan sudah selesai.');
            $this->refreshScore($lockedMatch);
            $lockedMatch->update(['status' => 'finished', 'finished_at' => now()]);
            $calculator->recalculate($lockedMatch->tournament);
        });

        return back()->with('status', 'Pertandingan selesai dan klasemen diperbarui.');
    }

    private function refreshScore(MatchModel $match): void
    {
        $score = ['home' => 0, 'away' => 0];
        foreach ($match->events()->whereIn('event_type', ['goal', 'own_goal'])->get(['team_id', 'event_type']) as $event) {
            $scoringTeamId = $event->event_type === 'goal'
                ? $event->team_id
                : ($event->team_id === $match->home_team_id ? $match->away_team_id : $match->home_team_id);
            $score[$scoringTeamId === $match->home_team_id ? 'home' : 'away']++;
        }

        $match->update(['home_score' => $score['home'], 'away_score' => $score['away']]);
    }
}
