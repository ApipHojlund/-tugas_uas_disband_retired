<?php

namespace Tests\Feature;

use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TournamentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_events_update_score_and_finished_match_rebuilds_standings(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret', 'role' => 'admin']);
        $homeCoach = User::create(['name' => 'Home', 'email' => 'home@example.test', 'password' => 'secret', 'role' => 'coach']);
        $awayCoach = User::create(['name' => 'Away', 'email' => 'away@example.test', 'password' => 'secret', 'role' => 'coach']);
        $home = Team::create(['user_id' => $homeCoach->id, 'name' => 'Home FC', 'sport_type' => 'futsal']);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Away FC', 'sport_type' => 'futsal']);
        $tournament = Tournament::create([
            'name' => 'Test Cup', 'slug' => 'test-cup', 'sport_type' => 'futsal',
            'format' => 'league', 'status' => 'ongoing',
        ]);
        foreach ([$home, $away] as $team) {
            TournamentRegistration::create([
                'tournament_id' => $tournament->id, 'team_id' => $team->id, 'status' => 'approved',
            ]);
        }
        $homePlayer = Player::create([
            'team_id' => $home->id,
            'name' => 'Home Player',
            'jersey_number' => 9,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        $awayPlayer = Player::create([
            'team_id' => $away->id,
            'name' => 'Away Player',
            'jersey_number' => 10,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now(),
            'status' => 'live',
        ]);
        foreach ([[$home, $homePlayer], [$away, $awayPlayer]] as [$team, $player]) {
            MatchLineup::create([
                'match_id' => $match->id,
                'team_id' => $team->id,
                'player_id' => $player->id,
                'is_starting' => true,
                'is_on_pitch' => true,
            ]);
        }

        $this->actingAs($admin)
            ->post(route('admin.matches.events.store', $match), [
                'team_id' => $home->id,
                'player_id' => $homePlayer->id,
                'event_type' => 'goal',
                'goal_type' => 'normal',
                'minute' => 12,
            ])->assertRedirect();
        $this->post(route('admin.matches.events.store', $match), [
            'team_id' => $home->id,
            'player_id' => $homePlayer->id,
            'event_type' => 'own_goal',
            'minute' => 31,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', ['id' => $match->id, 'home_score' => 1, 'away_score' => 1]);
        $this->post(route('admin.matches.finish', $match))->assertRedirect();

        $this->assertDatabaseHas('standings', [
            'tournament_id' => $tournament->id,
            'team_id' => $home->id,
            'played' => 1,
            'drawn' => 1,
            'goals_for' => 1,
            'goals_against' => 1,
            'points' => 1,
        ]);
        $this->assertDatabaseHas('standings', [
            'tournament_id' => $tournament->id,
            'team_id' => $away->id,
            'played' => 1,
            'drawn' => 1,
            'goals_for' => 1,
            'goals_against' => 1,
            'points' => 1,
        ]);
    }

    public function test_coach_cannot_edit_or_delete_another_coachs_player(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret', 'role' => 'coach']);
        $otherCoach = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret', 'role' => 'coach']);
        $team = Team::create(['user_id' => $owner->id, 'name' => 'Owner FC', 'sport_type' => 'football']);
        $player = Player::create([
            'team_id' => $team->id,
            'name' => 'Player One',
            'jersey_number' => 7,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);

        $this->actingAs($otherCoach)
            ->put(route('coach.players.update', $player), [
                'name' => 'Changed',
                'jersey_number' => 8,
                'position' => 'Forward',
                'birth_date' => '2000-01-01',
            ])->assertForbidden();

        $this->delete(route('coach.players.destroy', $player))->assertForbidden();
        $this->assertDatabaseHas('players', ['id' => $player->id, 'name' => 'Player One']);
    }

    public function test_unlicensed_team_cannot_register_for_a_license_required_tournament(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $team = Team::create(['user_id' => $coach->id, 'name' => 'New Team', 'sport_type' => 'futsal']);
        $tournament = Tournament::create([
            'name' => 'Licensed Cup',
            'slug' => 'licensed-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
            'require_licensed_team' => true,
        ]);

        $this->actingAs($coach)
            ->from(route('tournaments.show', $tournament))
            ->post(route('coach.tournaments.register', $tournament))
            ->assertRedirect(route('tournaments.show', $tournament))
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('tournament_registrations', 0);
    }

    public function test_public_pages_render_team_directory_and_tournament_by_slug(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'public@example.test', 'password' => 'secret', 'role' => 'coach']);
        $team = Team::create([
            'user_id' => $coach->id,
            'name' => 'Public Futsal',
            'sport_type' => 'futsal',
            'license_status' => 'licensed',
        ]);
        Player::create([
            'team_id' => $team->id,
            'name' => 'Public Player',
            'jersey_number' => 10,
            'position' => 'Pivot',
            'birth_date' => '2000-01-01',
        ]);
        $tournament = Tournament::create([
            'name' => 'Public Cup',
            'slug' => 'public-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
        ]);

        $this->get(route('home'))->assertOk();
        $this->get(route('teams.index'))->assertOk()->assertSee('Licensed')->assertSee('Public Player');
        $this->get(route('tournaments.show', ['tournament' => $tournament->slug]))->assertOk()->assertSee('Public Cup');
    }

    public function test_license_document_moves_team_to_pending_and_admin_can_approve_it(): void
    {
        Storage::fake('public');
        $coach = User::create(['name' => 'Coach', 'email' => 'license@example.test', 'password' => 'secret', 'role' => 'coach']);
        $admin = User::create(['name' => 'Admin', 'email' => 'reviewer@example.test', 'password' => 'secret', 'role' => 'admin']);
        $team = Team::create(['user_id' => $coach->id, 'name' => 'License FC', 'sport_type' => 'football']);

        $this->actingAs($coach)
            ->post(route('coach.license.submit'), [
                'license_document' => UploadedFile::fake()->create('club-license.pdf', 200, 'application/pdf'),
            ])->assertRedirect();

        $team->refresh();
        $this->assertSame('pending', $team->license_status);
        Storage::disk('public')->assertExists($team->license_document_path);

        $this->actingAs($admin)
            ->post(route('admin.licenses.approve', $team))
            ->assertRedirect();

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'license_status' => 'licensed',
            'verified_by' => $admin->id,
        ]);
        $this->assertNotNull($team->fresh()->verified_at);
    }

    public function test_approving_a_registration_adds_a_zeroed_standing_and_rejection_removes_it(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'entrant@example.test', 'password' => 'secret', 'role' => 'coach']);
        $admin = User::create(['name' => 'Admin', 'email' => 'entries@example.test', 'password' => 'secret', 'role' => 'admin']);
        $team = Team::create(['user_id' => $coach->id, 'name' => 'Entrant FC', 'sport_type' => 'football']);
        $tournament = Tournament::create([
            'name' => 'Entries Cup',
            'slug' => 'entries-cup',
            'sport_type' => 'football',
            'format' => 'league',
        ]);
        $registration = TournamentRegistration::create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.registrations.approve', $registration))
            ->assertRedirect();
        $this->assertDatabaseHas('standings', [
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
            'played' => 0,
            'points' => 0,
        ]);

        $this->post(route('admin.registrations.reject', $registration))
            ->assertRedirect();
        $this->assertDatabaseMissing('standings', [
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
        ]);
    }
}
