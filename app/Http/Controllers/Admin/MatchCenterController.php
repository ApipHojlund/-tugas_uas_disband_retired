<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MatchModel;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchCenterController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isBroadcaster = $user->isBroadcaster();
        $managedTournament = fn ($query) => $query
            ->where('approval_status', 'approved')
            ->when($isBroadcaster, fn ($tournaments) => $tournaments->where(
                fn ($tournament) => $tournament
                    ->where('organizer_id', $user->id)
                    ->orWhereHas('broadcasters', fn ($broadcasters) => $broadcasters->whereKey($user->id)),
            ));

        return view('admin.matches.index', [
            'tournaments' => Tournament::with(['registrations' => fn ($query) => $query
                ->where('status', 'approved')
                ->with('team')])
                ->where($managedTournament)
                ->orderBy('starts_at')
                ->get(),
            'matches' => MatchModel::with([
                'tournament',
                'homeTeam',
                'awayTeam',
                'lineups.player',
                'lineups.team',
                'events.player',
                'events.relatedPlayer',
                'events.team',
            ])
                ->whereHas('tournament', $managedTournament)
                ->orderByDesc('scheduled_at')
                ->paginate(15),
            'teams' => Team::with('players')
                ->whereHas('registrations', fn ($registrations) => $registrations
                    ->where('status', 'approved')
                    ->whereHas('tournament', $managedTournament))
                ->orderBy('name')
                ->get(),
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
        $this->authorizeTournamentManagement($request->user(), $tournament);
        abort_unless(
            $tournament->status !== 'completed',
            422,
            'Turnamen yang sudah selesai tidak menerima jadwal baru.',
        );

        $approvedTeamIds = $tournament->registrations
            ->where('status', 'approved')
            ->pluck('team_id');
        abort_unless(
            $approvedTeamIds->contains((int) $data['home_team_id'])
                && $approvedTeamIds->contains((int) $data['away_team_id']),
            422,
            'Kedua tim harus disetujui sebagai peserta turnamen.',
        );
        abort_unless(
            Team::whereKey([$data['home_team_id'], $data['away_team_id']])
                ->where('sport_type', $tournament->sport_type)
                ->count() === 2,
            422,
            'Cabang olahraga tim harus sesuai dengan turnamen.',
        );

        $tournament->matches()->create($data);

        return back()->with('status', 'Jadwal pertandingan berhasil dibuat.');
    }

    private function authorizeTournamentManagement(User $user, Tournament $tournament): void
    {
        abort_unless($tournament->approval_status === 'approved', 403);
        abort_unless(
            $user->isAdmin()
                || ($user->isBroadcaster()
                    && ($tournament->organizer_id === $user->id
                        || $user->broadcastCompetitions()->whereKey($tournament->id)->exists())),
            403,
        );
    }
}
