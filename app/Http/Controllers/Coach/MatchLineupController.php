<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatchLineupController extends Controller
{
    public function store(Request $request, MatchModel $match): RedirectResponse
    {
        $team = $request->user()->team;
        abort_unless($team, 403);
        $match->loadMissing('tournament');
        abort_unless(
            in_array($team->id, [$match->home_team_id, $match->away_team_id], true),
            403,
        );
        abort_unless(
            $match->tournament->approval_status === 'approved'
                && $match->tournament->registrations()
                    ->where('team_id', $team->id)
                    ->where('status', 'approved')
                    ->exists(),
            403,
        );

        $lineupSize = $match->tournament->sport_type === 'futsal' ? 5 : 11;
        $data = $request->validate([
            'player_ids' => ['required', 'array', 'size:'.$lineupSize],
            'player_ids.*' => ['required', 'integer', 'distinct', 'exists:players,id'],
        ]);
        abort_unless(
            Player::where('team_id', $team->id)->whereIn('id', $data['player_ids'])->count() === $lineupSize,
            422,
            'Pemain harus berasal dari squad Anda.',
        );

        DB::transaction(function () use ($match, $team, $data, $lineupSize): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            abort_unless(
                $lockedMatch->status === 'scheduled',
                422,
                'Susunan pemain hanya dapat diubah sebelum pertandingan dimulai.',
            );

            $startingPlayerIds = array_map('intval', $data['player_ids']);
            $timestamp = now();
            $lineupRows = Player::query()
                ->where('team_id', $team->id)
                ->get(['id'])
                ->map(fn (Player $player): array => [
                    'match_id' => $lockedMatch->id,
                    'team_id' => $team->id,
                    'player_id' => $player->id,
                    'is_starting' => in_array($player->id, $startingPlayerIds, true),
                    'is_on_pitch' => in_array($player->id, $startingPlayerIds, true),
                    'subbed_in_minute' => null,
                    'subbed_out_minute' => null,
                    'red_card_minute' => null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])
                ->all();

            abort_unless(
                count(array_filter($lineupRows, fn (array $row): bool => $row['is_starting'])) === $lineupSize,
                422,
                'Jumlah pemain inti tidak sesuai dengan cabang olahraga.',
            );

            $lockedMatch->lineups()->where('team_id', $team->id)->delete();
            MatchLineup::query()->insert($lineupRows);
        });

        return back()->with('status', 'Susunan pemain utama berhasil disimpan.');
    }
}
