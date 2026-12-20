<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use App\Services\StandingCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LiveMatchController extends Controller
{
    public function show(MatchModel $match): View
    {
        abort_unless($match->tournament->approval_status === 'approved', 404);

        $match->load([
            'tournament',
            'homeTeam.players',
            'awayTeam.players',
            'events.player',
            'events.relatedPlayer',
            'events.team',
            'lineups.player',
            'lineups.team',
        ]);

        return view('public.match', compact('match'));
    }

    public function data(MatchModel $match): JsonResponse
    {
        abort_unless($match->tournament->approval_status === 'approved', 404);

        $match->load([
            'homeTeam:id,name',
            'awayTeam:id,name',
            'events.player:id,name',
            'events.relatedPlayer:id,name',
            'events.team:id,name',
        ]);

        return response()->json([
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'status' => $match->status,
            'period' => $match->period,
            'events' => $match->events
                ->sortBy(['minute', 'id'])
                ->values()
                ->map(fn (MatchEvent $event): array => [
                    'id' => $event->id,
                    'minute' => $event->minute,
                    'event_type' => $event->event_type,
                    'player' => $event->player?->name ?? $event->team?->name ?? 'Pertandingan',
                    'related_player' => $event->relatedPlayer?->name,
                    'metadata' => $event->metadata ?? [],
                ]),
        ]);
    }

    public function saveLineups(Request $request, MatchModel $match): RedirectResponse
    {
        Gate::authorize('control', $match);

        $data = $request->validate([
            'starting_players' => ['required', 'array'],
            'starting_players.*' => ['present', 'array'],
            'starting_players.*.*' => ['required', 'integer', 'distinct', 'exists:players,id'],
        ]);

        DB::transaction(function () use ($match, $data): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            Gate::authorize('control', $lockedMatch);
            abort_unless($lockedMatch->status === 'scheduled', 422, 'Susunan pemain hanya dapat diubah sebelum kick-off.');

            $teamIds = [(int) $lockedMatch->home_team_id, (int) $lockedMatch->away_team_id];
            $submittedTeamIds = array_map('intval', array_keys($data['starting_players']));
            sort($teamIds);
            sort($submittedTeamIds);
            abort_unless($teamIds === $submittedTeamIds, 422, 'Susunan pemain harus dikirim untuk kedua tim.');

            $rosters = Player::query()->whereIn('team_id', $teamIds)->get()->groupBy('team_id');
            $maxStartingPlayers = $lockedMatch->tournament->sport_type === 'futsal' ? 5 : 11;
            $lineupRows = [];

            foreach ($teamIds as $teamId) {
                $startingPlayerIds = array_map('intval', $data['starting_players'][$teamId]);
                abort_unless(
                    count($startingPlayerIds) > 0 && count($startingPlayerIds) <= $maxStartingPlayers,
                    422,
                    'Jumlah pemain inti tidak sesuai dengan cabang olahraga.',
                );

                $rosterIds = $rosters->get($teamId, collect())->modelKeys();
                abort_unless(
                    array_diff($startingPlayerIds, $rosterIds) === [],
                    422,
                    'Pemain inti harus berasal dari tim yang sedang bertanding.',
                );

                foreach ($rosters->get($teamId, collect()) as $player) {
                    $isStarting = in_array($player->id, $startingPlayerIds, true);
                    $lineupRows[] = [
                        'match_id' => $lockedMatch->id,
                        'team_id' => $teamId,
                        'player_id' => $player->id,
                        'is_starting' => $isStarting,
                        'is_on_pitch' => $isStarting,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            $lockedMatch->lineups()->delete();
            MatchLineup::query()->insert($lineupRows);
        });

        return back()->with('status', 'Susunan pemain dan cadangan berhasil disimpan.');
    }

    public function start(MatchModel $match, StandingCalculatorService $calculator): RedirectResponse
    {
        DB::transaction(function () use ($match, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            Gate::authorize('control', $lockedMatch);
            abort_unless($lockedMatch->status === 'scheduled', 422, 'Pertandingan ini tidak dapat dimulai.');

            foreach ([$lockedMatch->home_team_id, $lockedMatch->away_team_id] as $teamId) {
                abort_unless(
                    $lockedMatch->lineups()->where('team_id', $teamId)->where('is_on_pitch', true)->exists(),
                    422,
                    'Simpan susunan pemain kedua tim sebelum kick-off.',
                );
            }

            $lockedMatch->update(['status' => 'live', 'period' => 'first_half']);
            $lockedMatch->events()->create([
                'event_type' => 'match_status',
                'minute' => 0,
                'metadata' => ['period' => 'first_half'],
            ]);
            $calculator->recalculate($lockedMatch->tournament);
        });

        return back()->with('status', 'Kick-off! Pertandingan dimulai.');
    }

    public function setPeriod(
        Request $request,
        MatchModel $match,
        StandingCalculatorService $calculator,
    ): RedirectResponse {
        Gate::authorize('control', $match);

        $data = $request->validate([
            'period' => ['required', Rule::in(['half_time', 'second_half', 'full_time'])],
            'minute' => ['required', 'integer', 'between:0,999'],
        ]);

        $this->transitionPeriod($match, $data['period'], $data['minute'], $calculator);

        return back()->with('status', 'Status pertandingan diperbarui.');
    }

    public function finish(MatchModel $match, StandingCalculatorService $calculator): RedirectResponse
    {
        $this->transitionPeriod($match, 'full_time', 0, $calculator);

        return back()->with('status', 'Pertandingan selesai dan klasemen diperbarui.');
    }

    public function storeEvent(
        Request $request,
        MatchModel $match,
        StandingCalculatorService $calculator,
    ): RedirectResponse {
        Gate::authorize('control', $match);

        $data = $request->validate([
            'event_type' => ['required', Rule::in(['goal', 'own_goal', 'yellow_card', 'red_card', 'substitution'])],
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'related_player_id' => [
                'required_if:event_type,substitution',
                'integer',
                'different:player_id',
                'exists:players,id',
            ],
            'goal_type' => ['required_if:event_type,goal', Rule::in(['normal', 'penalty', 'own_goal'])],
            'card_type' => ['required_if:event_type,red_card', Rule::in(['direct', 'second_yellow'])],
            'minute' => ['required', 'integer', 'between:0,999'],
        ]);

        DB::transaction(function () use ($match, $data, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            Gate::authorize('control', $lockedMatch);
            abort_unless($lockedMatch->status === 'live', 422, 'Kejadian hanya dapat dicatat saat pertandingan berlangsung.');

            $teamId = (int) $data['team_id'];
            abort_unless(
                in_array($teamId, [(int) $lockedMatch->home_team_id, (int) $lockedMatch->away_team_id], true),
                422,
                'Tim tidak terlibat dalam pertandingan ini.',
            );

            $playerLineup = $this->onPitchPlayer($lockedMatch, $teamId, (int) $data['player_id']);
            $eventType = $data['event_type'];
            $metadata = [];

            if ($eventType === 'goal') {
                abort_unless($playerLineup !== null, 422, 'Pencetak gol harus berada di lapangan.');
                $metadata['goal_type'] = $data['goal_type'];
                if ($data['goal_type'] === 'own_goal') {
                    $eventType = 'own_goal';
                } elseif (! empty($data['related_player_id'])) {
                    $this->onPitchPlayer($lockedMatch, $teamId, (int) $data['related_player_id']);
                    $metadata['goal_assist_id'] = (int) $data['related_player_id'];
                }
            } elseif ($eventType === 'own_goal') {
                $metadata['goal_type'] = 'own_goal';
            } elseif ($eventType === 'yellow_card' || $eventType === 'red_card') {
                abort_unless($playerLineup !== null, 422, 'Pemain yang menerima kartu harus berada di lapangan.');

                if ($eventType === 'red_card') {
                    $metadata['card_type'] = $data['card_type'];
                    if ($data['card_type'] === 'second_yellow') {
                        abort_unless(
                            $lockedMatch->events()
                                ->where('player_id', $data['player_id'])
                                ->where('event_type', 'yellow_card')
                                ->exists(),
                            422,
                            'Kartu kuning kedua hanya berlaku untuk pemain yang sudah menerima kartu kuning.',
                        );
                    }
                }
            } elseif ($eventType === 'substitution') {
                abort_unless($playerLineup !== null, 422, 'Pemain yang keluar harus berada di lapangan.');
                abort_if(empty($data['related_player_id']), 422, 'Pilih pemain cadangan yang masuk.');
                $incomingPlayer = MatchLineup::query()
                    ->where('match_id', $lockedMatch->id)
                    ->where('team_id', $teamId)
                    ->where('player_id', $data['related_player_id'])
                    ->lockForUpdate()
                    ->first();
                abort_unless(
                    $incomingPlayer && ! $incomingPlayer->is_on_pitch
                    && $incomingPlayer->subbed_out_minute === null
                    && $incomingPlayer->red_card_minute === null,
                    422,
                    'Pemain pengganti harus berasal dari bangku cadangan dan belum pernah keluar.',
                );
                $metadata['substitution'] = true;
            }

            $lockedMatch->events()->create([
                'team_id' => $teamId,
                'player_id' => (int) $data['player_id'],
                'related_player_id' => $eventType === 'substitution'
                    ? (int) $data['related_player_id']
                    : ($metadata['goal_assist_id'] ?? null),
                'event_type' => $eventType,
                'minute' => (int) $data['minute'],
                'metadata' => $metadata,
            ]);

            if ($eventType === 'substitution') {
                $playerLineup->update([
                    'is_on_pitch' => false,
                    'subbed_out_minute' => (int) $data['minute'],
                ]);
                $incomingPlayer->update([
                    'is_on_pitch' => true,
                    'subbed_in_minute' => (int) $data['minute'],
                ]);
            } elseif ($eventType === 'red_card') {
                $playerLineup->update([
                    'is_on_pitch' => false,
                    'red_card_minute' => (int) $data['minute'],
                ]);
            }

            $this->refreshScore($lockedMatch);
            $calculator->recalculate($lockedMatch->tournament);
        });

        return back()->with('status', 'Kejadian pertandingan berhasil dicatat.');
    }

    public function destroyEvent(
        MatchModel $match,
        MatchEvent $event,
        StandingCalculatorService $calculator,
    ): RedirectResponse {
        abort_unless($event->match_id === $match->id, 404);

        DB::transaction(function () use ($match, $event, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            Gate::authorize('control', $lockedMatch);
            $lockedEvent = MatchEvent::query()
                ->where('match_id', $lockedMatch->id)
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedEvent->event_type !== 'match_status', 422, 'Fase pertandingan tidak dapat dihapus dari timeline.');

            if (in_array($lockedEvent->event_type, ['yellow_card', 'red_card', 'substitution'], true)) {
                $playerIds = array_filter([$lockedEvent->player_id, $lockedEvent->related_player_id]);
                $hasLaterPlayerEvents = $lockedMatch->events()
                    ->where('id', '>', $lockedEvent->id)
                    ->where(function ($query) use ($playerIds): void {
                        $query->whereIn('player_id', $playerIds)
                            ->orWhereIn('related_player_id', $playerIds);
                    })
                    ->exists();
                abort_unless(! $hasLaterPlayerEvents, 422, 'Hapus kejadian pemain yang lebih baru terlebih dahulu.');
            }

            if ($lockedEvent->event_type === 'substitution') {
                $outgoingPlayer = MatchLineup::query()
                    ->where('match_id', $lockedMatch->id)
                    ->where('player_id', $lockedEvent->player_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $incomingPlayer = MatchLineup::query()
                    ->where('match_id', $lockedMatch->id)
                    ->where('player_id', $lockedEvent->related_player_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $outgoingPlayer->update([
                    'is_on_pitch' => true,
                    'subbed_out_minute' => null,
                ]);
                $incomingPlayer->update([
                    'is_on_pitch' => false,
                    'subbed_in_minute' => null,
                ]);
            } elseif ($lockedEvent->event_type === 'red_card') {
                $redCardedPlayer = MatchLineup::query()
                    ->where('match_id', $lockedMatch->id)
                    ->where('player_id', $lockedEvent->player_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $redCardedPlayer->update([
                    'is_on_pitch' => true,
                    'red_card_minute' => null,
                ]);
            }

            $lockedEvent->delete();
            $this->refreshScore($lockedMatch);
            $calculator->recalculate($lockedMatch->tournament);
        });

        return back()->with('status', 'Kejadian pertandingan dihapus.');
    }

    private function transitionPeriod(
        MatchModel $match,
        string $period,
        int $minute,
        StandingCalculatorService $calculator,
    ): void {
        DB::transaction(function () use ($match, $period, $minute, $calculator): void {
            $lockedMatch = MatchModel::query()->lockForUpdate()->findOrFail($match->id);
            Gate::authorize('control', $lockedMatch);
            abort_unless($lockedMatch->status === 'live', 422, 'Hanya pertandingan Live yang dapat diperbarui fasenya.');

            $nextPeriods = [
                'first_half' => ['half_time', 'full_time'],
                'half_time' => ['second_half', 'full_time'],
                'second_half' => ['full_time'],
                null => ['full_time'],
            ];
            abort_unless(
                in_array($period, $nextPeriods[$lockedMatch->period] ?? [], true),
                422,
                'Perubahan fase pertandingan tidak berurutan.',
            );

            $lockedMatch->update([
                'period' => $period,
                'status' => $period === 'full_time' ? 'finished' : 'live',
                'finished_at' => $period === 'full_time' ? now() : null,
            ]);
            $lockedMatch->events()->create([
                'event_type' => 'match_status',
                'minute' => $minute,
                'metadata' => ['period' => $period],
            ]);
            $calculator->recalculate($lockedMatch->tournament);
        });
    }

    private function onPitchPlayer(MatchModel $match, int $teamId, int $playerId): ?MatchLineup
    {
        $lineup = MatchLineup::query()
            ->where('match_id', $match->id)
            ->where('team_id', $teamId)
            ->where('player_id', $playerId)
            ->lockForUpdate()
            ->first();

        abort_unless($lineup && $lineup->is_on_pitch, 422, 'Pemain tidak berada di lapangan pada pertandingan ini.');

        return $lineup;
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
