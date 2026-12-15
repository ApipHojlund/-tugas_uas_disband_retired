<?php

namespace App\Services;

use App\Models\MatchModel;
use App\Models\Standing;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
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
                ->whereIn('status', ['live', 'finished'])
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

    /**
     * @return Collection<int, Standing>
     */
    public function orderedStandings(Tournament $tournament): Collection
    {
        $standings = $tournament->standings()->with('team')->get();
        $matches = $tournament->matches()
            ->whereIn('status', ['live', 'finished'])
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get(['id', 'home_team_id', 'away_team_id', 'home_score', 'away_score', 'status']);

        $forms = [];
        $liveTeamIds = [];
        foreach ($matches as $match) {
            if ($match->status === 'live') {
                $liveTeamIds[] = (int) $match->home_team_id;
                $liveTeamIds[] = (int) $match->away_team_id;

                continue;
            }

            $homeScore = (int) $match->home_score;
            $awayScore = (int) $match->away_score;
            $homeForm = $homeScore > $awayScore
                ? 'W'
                : ($homeScore === $awayScore ? 'D' : 'L');
            $awayForm = $awayScore > $homeScore
                ? 'W'
                : ($awayScore === $homeScore ? 'D' : 'L');
            $forms[$match->home_team_id][] = $homeForm;
            $forms[$match->away_team_id][] = $awayForm;
        }

        foreach ($standings as $standing) {
            $teamId = (int) $standing->team_id;
            $recentForm = array_slice($forms[$teamId] ?? [], 0, 5);
            $standing->setAttribute('form', implode('', array_reverse($recentForm)));
            $standing->setAttribute('is_live', in_array($teamId, $liveTeamIds, true));
        }

        $orderedStandings = collect();
        $pointsGroups = $standings->groupBy('points')->sortKeysDesc();

        foreach ($pointsGroups as $samePoints) {
            $goalDifferenceGroups = $samePoints->groupBy('goal_difference')->sortKeysDesc();

            foreach ($goalDifferenceGroups as $sameGoalDifference) {
                $goalsForGroups = $sameGoalDifference->groupBy('goals_for')->sortKeysDesc();

                foreach ($goalsForGroups as $tiedStandings) {
                    if ($tiedStandings->count() > 1) {
                        $headToHead = $this->headToHeadScores($tiedStandings, $matches);
                        $tiedStandings = $tiedStandings->sort(function (Standing $left, Standing $right) use ($headToHead): int {
                            $leftScore = $headToHead[$left->team_id];
                            $rightScore = $headToHead[$right->team_id];

                            return ($rightScore['points'] <=> $leftScore['points'])
                                ?: ($rightScore['goal_difference'] <=> $leftScore['goal_difference'])
                                ?: ($rightScore['goals_for'] <=> $leftScore['goals_for'])
                                ?: strcmp(mb_strtolower($left->team->name), mb_strtolower($right->team->name));
                        });
                    }

                    $orderedStandings = $orderedStandings->concat($tiedStandings->values());
                }
            }
        }

        return $orderedStandings->values();
    }

    /**
     * @param  EloquentCollection<int, Standing>  $standings
     * @param  EloquentCollection<int, MatchModel>  $matches
     * @return array<int, array{points: int, goal_difference: int, goals_for: int}>
     */
    private function headToHeadScores(EloquentCollection $standings, EloquentCollection $matches): array
    {
        $teamIds = $standings->pluck('team_id')->map(fn ($teamId): int => (int) $teamId)->all();
        $scores = [];

        foreach ($teamIds as $teamId) {
            $scores[$teamId] = ['points' => 0, 'goal_difference' => 0, 'goals_for' => 0];
        }

        foreach ($matches as $match) {
            $homeTeamId = (int) $match->home_team_id;
            $awayTeamId = (int) $match->away_team_id;
            if (! isset($scores[$homeTeamId], $scores[$awayTeamId])) {
                continue;
            }

            $scores[$homeTeamId]['goals_for'] += $match->home_score;
            $scores[$homeTeamId]['goal_difference'] += $match->home_score - $match->away_score;
            $scores[$awayTeamId]['goals_for'] += $match->away_score;
            $scores[$awayTeamId]['goal_difference'] += $match->away_score - $match->home_score;

            if ($match->home_score > $match->away_score) {
                $scores[$homeTeamId]['points'] += 3;
            } elseif ($match->home_score < $match->away_score) {
                $scores[$awayTeamId]['points'] += 3;
            } else {
                $scores[$homeTeamId]['points']++;
                $scores[$awayTeamId]['points']++;
            }
        }

        return $scores;
    }
}
