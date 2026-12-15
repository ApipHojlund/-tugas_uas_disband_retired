<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentAward;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TournamentAwardController extends Controller
{
    public function index(Tournament $tournament): View
    {
        $eligibleTeamIds = $tournament->registrations()
            ->where('status', 'approved')
            ->pluck('team_id');

        return view('admin.tournaments.awards', [
            'tournament' => $tournament,
            'players' => Player::query()
                ->where(function ($query) use ($eligibleTeamIds, $tournament): void {
                    $query->whereIn('team_id', $eligibleTeamIds)
                        ->orWhereHas('tournamentAwards', fn ($query) => $query->where('tournament_id', $tournament->id));
                })
                ->with('team:id,name')
                ->orderBy('name')
                ->get(),
            'awards' => $tournament->awards()
                ->with('player.team')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        $tournament->awards()->create($this->validated($request, $tournament));

        return redirect()
            ->route('admin.tournaments.awards.index', $tournament)
            ->with('status', 'Penghargaan pemain berhasil ditambahkan.');
    }

    public function update(Request $request, Tournament $tournament, TournamentAward $award): RedirectResponse
    {
        $award->update($this->validated($request, $tournament, $award));

        return redirect()
            ->route('admin.tournaments.awards.index', $tournament)
            ->with('status', 'Penghargaan pemain berhasil diperbarui.');
    }

    public function destroy(Tournament $tournament, TournamentAward $award): RedirectResponse
    {
        $award->delete();

        return redirect()
            ->route('admin.tournaments.awards.index', $tournament)
            ->with('status', 'Penghargaan pemain berhasil dihapus.');
    }

    private function validated(
        Request $request,
        Tournament $tournament,
        ?TournamentAward $award = null,
    ): array {
        $eligibleTeamIds = $tournament->registrations()
            ->where('status', 'approved')
            ->pluck('team_id')
            ->all();

        $eligiblePlayerIds = Player::query()
            ->whereIn('team_id', $eligibleTeamIds)
            ->pluck('id')
            ->all();

        if ($award !== null) {
            $eligiblePlayerIds[] = $award->player_id;
        }

        $nameRule = Rule::unique('tournament_awards', 'name')
            ->where('tournament_id', $tournament->id);

        if ($award !== null) {
            $nameRule->ignore($award->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120', $nameRule],
            'description' => ['nullable', 'string', 'max:2000'],
            'player_id' => [
                'required',
                'integer',
                Rule::exists('players', 'id')->whereIn('id', $eligiblePlayerIds),
            ],
        ], [
            'name.unique' => 'Nama penghargaan tersebut sudah digunakan dalam kompetisi ini.',
            'player_id.exists' => 'Pilih pemain dari tim yang pendaftarannya telah disetujui.',
        ]);
    }
}
