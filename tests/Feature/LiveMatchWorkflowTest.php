<?php

namespace Tests\Feature;

use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Services\StandingCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class LiveMatchWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_control_access_is_limited_to_admin_owner_and_assigned_broadcaster(): void
    {
        $organizer = $this->user('organizer', 'owner@example.test');
        $fixture = $this->liveFixture(organizer: $organizer);
        $broadcaster = $this->user('broadcaster', 'authorized@example.test');
        $otherBroadcaster = $this->user('broadcaster', 'foreign@example.test');
        $coach = $this->user('coach', 'coach@example.test');
        $admin = $this->user('admin', 'admin@example.test');

        $fixture['tournament']->broadcasters()->attach($broadcaster->id, ['assigned_by' => $admin->id]);
        $otherTournament = Tournament::create([
            'name' => 'Other Cup',
            'slug' => 'other-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
        ]);
        $otherTournament->broadcasters()->attach($otherBroadcaster->id, ['assigned_by' => $admin->id]);

        $this->assertTrue(Gate::forUser($admin)->allows('control', $fixture['match']));
        $this->assertTrue(Gate::forUser($organizer)->allows('control', $fixture['match']));
        $this->assertTrue(Gate::forUser($broadcaster)->allows('control', $fixture['match']));
        $this->assertFalse(Gate::forUser($otherBroadcaster)->allows('control', $fixture['match']));
        $this->assertFalse(Gate::forUser($coach)->allows('control', $fixture['match']));
    }

    public function test_broadcaster_assigned_to_another_competition_cannot_post_match_events(): void
    {
        $fixture = $this->liveFixture();
        $admin = $this->user('admin', 'admin@example.test');
        $foreignBroadcaster = $this->user('broadcaster', 'foreign@example.test');
        $otherTournament = Tournament::create([
            'name' => 'Foreign Cup',
            'slug' => 'foreign-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
        ]);
        $otherTournament->broadcasters()->attach($foreignBroadcaster->id, ['assigned_by' => $admin->id]);

        $this->actingAs($foreignBroadcaster)
            ->post(route('broadcaster.matches.events.store', $fixture['match']), [
                'team_id' => $fixture['home']->id,
                'player_id' => $fixture['homePlayer']->id,
                'event_type' => 'goal',
                'goal_type' => 'normal',
                'minute' => 12,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.matches.events.store', $fixture['match']), [
                'team_id' => $fixture['home']->id,
                'player_id' => $fixture['homePlayer']->id,
                'event_type' => 'goal',
                'goal_type' => 'normal',
                'minute' => 12,
            ])
            ->assertRedirect();
        $event = MatchEvent::query()->where('match_id', $fixture['match']->id)->firstOrFail();

        $this->actingAs($foreignBroadcaster)
            ->delete(route('admin.matches.events.destroy', [$fixture['match'], $event]))
            ->assertForbidden();

        $this->assertDatabaseHas('match_events', ['id' => $event->id]);
    }

    public function test_match_detail_shows_control_only_to_a_broadcaster_assigned_to_its_competition(): void
    {
        $fixture = $this->liveFixture();
        $broadcaster = $this->user('broadcaster', 'authorized@example.test');
        $fixture['tournament']->broadcasters()->attach($broadcaster->id);

        $this->get(route('matches.show', $fixture['match']))
            ->assertOk()
            ->assertSee('Timeline pertandingan')
            ->assertDontSee('Live Match Control');

        $this->actingAs($broadcaster)
            ->get(route('matches.show', $fixture['match']))
            ->assertOk()
            ->assertSee('Live Match Control')
            ->assertSee('Catat kejadian');
    }

    public function test_assigned_broadcaster_records_a_goal_and_updates_the_live_table(): void
    {
        $fixture = $this->liveFixture();
        $broadcaster = $this->user('broadcaster', 'authorized@example.test');
        $fixture['tournament']->broadcasters()->attach($broadcaster->id);

        $this->actingAs($broadcaster)
            ->post(route('broadcaster.matches.events.store', $fixture['match']), [
                'team_id' => $fixture['home']->id,
                'player_id' => $fixture['homePlayer']->id,
                'event_type' => 'goal',
                'goal_type' => 'penalty',
                'minute' => 22,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'id' => $fixture['match']->id,
            'home_score' => 1,
            'away_score' => 0,
        ]);
        $goal = MatchEvent::query()->where('match_id', $fixture['match']->id)->where('event_type', 'goal')->firstOrFail();
        $this->assertSame('penalty', $goal->metadata['goal_type']);

        $this->get(route('tournaments.live-data', $fixture['tournament']))
            ->assertOk()
            ->assertJsonPath('standings.0.team', $fixture['home']->name)
            ->assertJsonPath('standings.0.played', 1)
            ->assertJsonPath('standings.0.won', 1)
            ->assertJsonPath('standings.0.points', 3)
            ->assertJsonPath('standings.0.is_live', true)
            ->assertJsonPath('matches.0.home_score', 1);
    }

    public function test_admin_can_assign_an_organizer_and_broadcaster_to_a_competition(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        $organizer = $this->user('coach', 'organizer@example.test');
        $broadcaster = $this->user('broadcaster', 'broadcaster@example.test');

        $this->actingAs($admin)
            ->post(route('admin.tournaments.store'), [
                'name' => 'Assignment Cup',
                'sport_type' => 'futsal',
                'format' => 'league',
                'status' => 'upcoming',
                'organizer_id' => $organizer->id,
                'broadcaster_ids' => [$broadcaster->id],
            ])
            ->assertRedirect(route('admin.tournaments.index'));

        $tournament = Tournament::query()->where('slug', 'assignment-cup')->firstOrFail();
        $this->assertSame($organizer->id, $tournament->organizer_id);
        $this->assertDatabaseHas('competition_broadcasters', [
            'tournament_id' => $tournament->id,
            'user_id' => $broadcaster->id,
            'assigned_by' => $admin->id,
        ]);
    }

    public function test_admin_cannot_assign_a_non_broadcaster_to_a_competition(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        $coach = $this->user('coach', 'coach@example.test');

        $response = $this->actingAs($admin)->from(route('admin.tournaments.create'))
            ->post(route('admin.tournaments.store'), [
                'name' => 'Invalid Assignment Cup',
                'sport_type' => 'futsal',
                'format' => 'league',
                'status' => 'upcoming',
                'broadcaster_ids' => [$coach->id],
            ]);

        $response->assertRedirect(route('admin.tournaments.create'));
        $response->assertSessionHasErrors('broadcaster_ids.0');
        $this->assertDatabaseMissing('tournaments', ['name' => 'Invalid Assignment Cup']);
    }

    public function test_substituted_and_sent_off_players_cannot_be_selected_for_later_events(): void
    {
        $fixture = $this->liveFixture();
        $admin = $this->user('admin', 'admin@example.test');

        $this->actingAs($admin)
            ->post(route('admin.matches.events.store', $fixture['match']), [
                'team_id' => $fixture['home']->id,
                'player_id' => $fixture['homePlayer']->id,
                'related_player_id' => $fixture['substitute']->id,
                'event_type' => 'substitution',
                'minute' => 30,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['homePlayer']->id,
            'is_on_pitch' => false,
            'subbed_out_minute' => 30,
        ]);
        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['substitute']->id,
            'is_on_pitch' => true,
            'subbed_in_minute' => 30,
        ]);

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['home']->id,
            'player_id' => $fixture['homePlayer']->id,
            'event_type' => 'goal',
            'goal_type' => 'normal',
            'minute' => 35,
        ])->assertUnprocessable();

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['home']->id,
            'player_id' => $fixture['substitute']->id,
            'event_type' => 'red_card',
            'card_type' => 'direct',
            'minute' => 40,
        ])->assertRedirect();

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['home']->id,
            'player_id' => $fixture['substitute']->id,
            'event_type' => 'yellow_card',
            'minute' => 42,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['substitute']->id,
            'is_on_pitch' => false,
            'red_card_minute' => 40,
        ]);
        $this->assertDatabaseCount('match_events', 2);
    }

    public function test_deleting_events_restores_lineups_and_recalculates_the_score(): void
    {
        $fixture = $this->liveFixture();
        $admin = $this->user('admin', 'admin@example.test');
        $this->actingAs($admin);

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['home']->id,
            'player_id' => $fixture['homePlayer']->id,
            'related_player_id' => $fixture['substitute']->id,
            'event_type' => 'substitution',
            'minute' => 30,
        ])->assertRedirect();
        $substitution = MatchEvent::query()->where('event_type', 'substitution')->firstOrFail();

        $this->delete(route('admin.matches.events.destroy', [$fixture['match'], $substitution]))
            ->assertRedirect();

        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['homePlayer']->id,
            'is_on_pitch' => true,
            'subbed_out_minute' => null,
        ]);
        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['substitute']->id,
            'is_on_pitch' => false,
            'subbed_in_minute' => null,
        ]);

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['home']->id,
            'player_id' => $fixture['homePlayer']->id,
            'event_type' => 'goal',
            'goal_type' => 'normal',
            'minute' => 35,
        ])->assertRedirect();
        $goal = MatchEvent::query()->where('event_type', 'goal')->firstOrFail();

        $this->delete(route('admin.matches.events.destroy', [$fixture['match'], $goal]))
            ->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'id' => $fixture['match']->id,
            'home_score' => 0,
            'away_score' => 0,
        ]);
    }

    public function test_second_yellow_red_card_requires_a_prior_yellow_and_removes_player_from_pitch(): void
    {
        $fixture = $this->liveFixture();
        $admin = $this->user('admin', 'admin@example.test');
        $this->actingAs($admin);

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['away']->id,
            'player_id' => $fixture['awayPlayer']->id,
            'event_type' => 'red_card',
            'card_type' => 'second_yellow',
            'minute' => 28,
        ])->assertUnprocessable();

        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['away']->id,
            'player_id' => $fixture['awayPlayer']->id,
            'event_type' => 'yellow_card',
            'minute' => 16,
        ])->assertRedirect();
        $this->post(route('admin.matches.events.store', $fixture['match']), [
            'team_id' => $fixture['away']->id,
            'player_id' => $fixture['awayPlayer']->id,
            'event_type' => 'red_card',
            'card_type' => 'second_yellow',
            'minute' => 28,
        ])->assertRedirect();

        $redCard = MatchEvent::query()
            ->where('match_id', $fixture['match']->id)
            ->where('event_type', 'red_card')
            ->firstOrFail();
        $this->assertSame('second_yellow', $redCard->metadata['card_type']);
        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['awayPlayer']->id,
            'is_on_pitch' => false,
        ]);
    }

    public function test_lineups_must_be_saved_before_kickoff_and_live_match_counts_in_standings(): void
    {
        $fixture = $this->liveFixture(status: 'scheduled');
        $admin = $this->user('admin', 'admin@example.test');
        $this->actingAs($admin);

        $this->post(route('admin.matches.start', $fixture['match']))->assertUnprocessable();
        $this->post(route('admin.matches.lineups.store', $fixture['match']), [
            'starting_players' => [
                $fixture['home']->id => [$fixture['homePlayer']->id],
                $fixture['away']->id => [$fixture['awayPlayer']->id],
            ],
        ])->assertRedirect();

        $this->post(route('admin.matches.start', $fixture['match']))->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'id' => $fixture['match']->id,
            'status' => 'live',
            'period' => 'first_half',
        ]);
        $this->assertDatabaseHas('standings', [
            'tournament_id' => $fixture['tournament']->id,
            'team_id' => $fixture['home']->id,
            'played' => 1,
            'drawn' => 1,
            'points' => 1,
        ]);
        $this->assertDatabaseHas('match_lineups', [
            'match_id' => $fixture['match']->id,
            'player_id' => $fixture['substitute']->id,
            'is_starting' => false,
            'is_on_pitch' => false,
        ]);
    }

    public function test_match_periods_advance_in_order_and_full_time_finishes_the_match(): void
    {
        $fixture = $this->liveFixture();
        $this->actingAs($this->user('admin', 'admin@example.test'));

        $this->post(route('admin.matches.period', $fixture['match']), [
            'period' => 'half_time',
            'minute' => 45,
        ])->assertRedirect();
        $this->assertDatabaseHas('matches', [
            'id' => $fixture['match']->id,
            'status' => 'live',
            'period' => 'half_time',
        ]);

        $this->post(route('admin.matches.period', $fixture['match']), [
            'period' => 'full_time',
            'minute' => 90,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'id' => $fixture['match']->id,
            'status' => 'finished',
            'period' => 'full_time',
        ]);
        $this->assertDatabaseHas('match_events', [
            'match_id' => $fixture['match']->id,
            'event_type' => 'match_status',
            'minute' => 90,
        ]);
        $this->assertNotNull($fixture['match']->fresh()->finished_at);
    }

    public function test_live_table_includes_the_last_five_completed_results_in_form_order(): void
    {
        $fixture = $this->liveFixture();
        $fixture['match']->update([
            'status' => 'finished',
            'period' => 'full_time',
            'scheduled_at' => now()->subDays(10),
        ]);
        $results = [[1, 0], [1, 1], [0, 1], [2, 0], [0, 0], [0, 1]];
        foreach ($results as [$homeScore, $awayScore]) {
            $this->createFinishedMatch(
                $fixture['tournament'],
                $fixture['home'],
                $fixture['away'],
                $homeScore,
                $awayScore,
            );
        }

        app(StandingCalculatorService::class)->recalculate($fixture['tournament']);

        $standings = $this->get(route('tournaments.live-data', $fixture['tournament']))
            ->assertOk()
            ->json('standings');
        $homeStanding = collect($standings)->firstWhere('team_id', $fixture['home']->id);

        $this->assertSame('DLWDL', $homeStanding['form']);
    }

    public function test_head_to_head_breaks_a_tie_after_points_goal_difference_and_goals_for(): void
    {
        $fixture = $this->liveFixture();
        $thirdTeam = $this->teamWithPlayer('Third FC', 'third@example.test');
        $fourthTeam = $this->teamWithPlayer('Fourth FC', 'fourth@example.test');
        foreach ([$thirdTeam, $fourthTeam] as $team) {
            TournamentRegistration::create([
                'tournament_id' => $fixture['tournament']->id,
                'team_id' => $team->id,
                'status' => 'approved',
            ]);
        }

        $fixture['match']->update([
            'status' => 'finished',
            'period' => 'full_time',
            'home_score' => 1,
            'away_score' => 0,
        ]);
        $this->createFinishedMatch($fixture['tournament'], $fixture['home'], $thirdTeam, 0, 1);
        $this->createFinishedMatch($fixture['tournament'], $fixture['home'], $fourthTeam, 1, 0);
        $this->createFinishedMatch($fixture['tournament'], $fixture['away'], $thirdTeam, 1, 0);
        $this->createFinishedMatch($fixture['tournament'], $fixture['away'], $fourthTeam, 1, 0);

        $calculator = app(StandingCalculatorService::class);
        $calculator->recalculate($fixture['tournament']);
        $table = $calculator->orderedStandings($fixture['tournament']);

        $this->assertSame($fixture['home']->id, $table[0]->team_id);
        $this->assertSame($fixture['away']->id, $table[1]->team_id);
        $this->assertSame($table[0]->points, $table[1]->points);
        $this->assertSame($table[0]->goal_difference, $table[1]->goal_difference);
        $this->assertSame($table[0]->goals_for, $table[1]->goals_for);
    }

    /**
     * @return array{
     *     tournament: Tournament,
     *     match: MatchModel,
     *     home: Team,
     *     away: Team,
     *     homePlayer: Player,
     *     substitute: Player,
     *     awayPlayer: Player
     * }
     */
    private function liveFixture(
        string $status = 'live',
        ?User $organizer = null,
        string $sportType = 'futsal',
    ): array {
        $homeCoach = $this->user('coach', 'home-coach@example.test');
        $awayCoach = $this->user('coach', 'away-coach@example.test');
        $home = Team::create(['user_id' => $homeCoach->id, 'name' => 'Home FC', 'sport_type' => $sportType]);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Away FC', 'sport_type' => $sportType]);
        $tournament = Tournament::create([
            'name' => 'Live Cup',
            'slug' => 'live-cup',
            'sport_type' => $sportType,
            'format' => 'league',
            'status' => 'ongoing',
            'organizer_id' => $organizer?->id,
        ]);

        foreach ([$home, $away] as $team) {
            TournamentRegistration::create([
                'tournament_id' => $tournament->id,
                'team_id' => $team->id,
                'status' => 'approved',
            ]);
        }

        $homePlayer = $this->player($home, 'Home Starter', 9);
        $substitute = $this->player($home, 'Home Substitute', 12);
        $awayPlayer = $this->player($away, 'Away Starter', 10);
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now()->subHour(),
            'status' => $status,
            'period' => $status === 'live' ? 'first_half' : null,
        ]);

        if ($status === 'live') {
            foreach ([[$home, $homePlayer, true], [$home, $substitute, false], [$away, $awayPlayer, true]] as [$team, $player, $isStarting]) {
                MatchLineup::create([
                    'match_id' => $match->id,
                    'team_id' => $team->id,
                    'player_id' => $player->id,
                    'is_starting' => $isStarting,
                    'is_on_pitch' => $isStarting,
                ]);
            }
        }

        return compact('tournament', 'match', 'home', 'away', 'homePlayer', 'substitute', 'awayPlayer');
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')),
            'email' => $email,
            'password' => 'secret',
            'role' => $role,
        ]);
    }

    private function player(Team $team, string $name, int $jerseyNumber): Player
    {
        return Player::create([
            'team_id' => $team->id,
            'name' => $name,
            'jersey_number' => $jerseyNumber,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
    }

    private function teamWithPlayer(string $name, string $email): Team
    {
        $coach = $this->user('coach', $email);
        $team = Team::create(['user_id' => $coach->id, 'name' => $name, 'sport_type' => 'futsal']);
        $this->player($team, $name.' Player', 7);

        return $team;
    }

    private function createFinishedMatch(
        Tournament $tournament,
        Team $home,
        Team $away,
        int $homeScore,
        int $awayScore,
    ): MatchModel {
        return MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now()->subDays(2),
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'status' => 'finished',
            'period' => 'full_time',
            'finished_at' => now()->subDays(1),
        ]);
    }
}
