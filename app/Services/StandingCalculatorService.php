<?php

namespace App\Services;

use App\Models\Standing;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;

class StandingCalculatorService
{
    public function recalculate(Tournament $tournament): void
    {
        DB::transaction(function () use ($tournament): void {
            $lockedTournament = Tournament::query()->lockForUpdate()->findOrFail($tournament->id);
            $approvedTeamIds = $lockedTournament->registrations()
                ->where('status', 'approved')
                ->lockForUpdate()
                ->pluck('team_id');

            $rows = [];
            foreach ($approvedTeamIds as $teamId) {
                $rows[$teamId] = [
                    'tournament_id' => $tournament->id,
                    'team_id' => $teamId,
                    'played' => 0,
                    'won' => 0,
                    'drawn' => 0,
                    'lost' => 0,
                    'goals_for' => 0,
                    'goals_against' => 0,
                    'goal_difference' => 0,
                    'points' => 0,
                ];
            }

            $finishedMatches = $lockedTournament->matches()
                ->where('status', 'finished')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['home_team_id', 'away_team_id', 'home_score', 'away_score']);

            foreach ($finishedMatches as $match) {
                if (! isset($rows[$match->home_team_id], $rows[$match->away_team_id])) {
                    continue;
                }

                $home = &$rows[$match->home_team_id];
                $away = &$rows[$match->away_team_id];
                $home['played']++;
                $away['played']++;
                $home['goals_for'] += $match->home_score;
                $home['goals_against'] += $match->away_score;
                $away['goals_for'] += $match->away_score;
                $away['goals_against'] += $match->home_score;

                if ($match->home_score > $match->away_score) {
                    $home['won']++;
                    $home['points'] += 3;
                    $away['lost']++;
                } elseif ($match->home_score < $match->away_score) {
                    $away['won']++;
                    $away['points'] += 3;
                    $home['lost']++;
                } else {
                    $home['drawn']++;
                    $away['drawn']++;
                    $home['points']++;
                    $away['points']++;
                }

                unset($home, $away);
            }

            foreach ($rows as &$row) {
                $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];
            }
            unset($row);

            $lockedTournament->standings()->delete();
            if ($rows !== []) {
                Standing::query()->insert(array_map(
                    static fn (array $row): array => $row + [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    array_values($rows),
                ));
            }
        });
    }
}
