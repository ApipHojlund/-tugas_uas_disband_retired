<?php

namespace Tests\Feature;

use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use Database\Seeders\DemoTournamentSeeder;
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

    public function test_navigation_shows_public_links_and_role_specific_dashboard_sidebar(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'navigation-coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $admin = User::create(['name' => 'Admin', 'email' => 'navigation-admin@example.test', 'password' => 'secret', 'role' => 'admin']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Direktori Tim')
            ->assertDontSee('Panel Coach')
            ->assertDontSee('Panel Admin');

        $this->actingAs($coach)
            ->get(route('coach.dashboard'))
            ->assertOk()
            ->assertSee('Panel Coach')
            ->assertSee(route('coach.players.create'))
            ->assertDontSee(route('admin.matches.index'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Panel Admin')
            ->assertSee(route('admin.matches.index'))
            ->assertDontSee(route('coach.players.create'));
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
            'organizer_id' => $coach->id,
        ]);
        $registration = TournamentRegistration::create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tournaments.index'))
            ->assertOk()
            ->assertSee('Setujui');
        $this->post(route('admin.registrations.approve', $registration))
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

    public function test_demo_seeder_is_repeatable_and_records_a_completed_champion(): void
    {
        Storage::fake('public');

        $this->seed(DemoTournamentSeeder::class);
        $this->seed(DemoTournamentSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('teams', 9);
        $this->assertDatabaseCount('players', 45);
        $this->assertDatabaseCount('tournaments', 3);
        $this->assertDatabaseCount('matches', 10);
        $this->assertDatabaseHas('teams', ['name' => 'Elang Futsal', 'license_status' => 'pending']);
        $this->assertDatabaseHas('tournament_registrations', ['status' => 'rejected']);
        $this->assertDatabaseHas('matches', ['status' => 'live']);
        $this->assertDatabaseHas('matches', ['status' => 'scheduled']);

        $tournament = Tournament::where('slug', 'liga-nusantara-2025')->firstOrFail();
        $this->assertSame('completed', $tournament->status);
        $this->assertSame('Bandung Atlas FC', $tournament->champion->name);
        $this->assertDatabaseHas('standings', [
            'tournament_id' => $tournament->id,
            'team_id' => $tournament->champion_team_id,
            'played' => 3,
            'won' => 2,
            'drawn' => 1,
            'points' => 7,
        ]);
        Storage::disk('public')->assertExists('licenses/demo-pengajuan-legalitas.pdf');

        $this->get(route('tournaments.index'))
            ->assertOk()
            ->assertSee('Juara: Bandung Atlas FC');
        $this->get(route('tournaments.show', ['tournament' => $tournament->slug]))
            ->assertOk()
            ->assertSee('Juara: Bandung Atlas FC');
    }

    public function test_public_search_finds_partial_team_player_and_coach_names_but_hides_admins(): void
    {
        $coach = User::create([
            'name' => 'Atlas Coach',
            'email' => 'atlas-coach@example.test',
            'password' => 'secret',
            'role' => 'coach',
        ]);
        User::create([
            'name' => 'Atlas Admin',
            'email' => 'atlas-admin@example.test',
            'password' => 'secret',
            'role' => 'admin',
        ]);
        $team = Team::create([
            'user_id' => $coach->id,
            'name' => 'Atlas FC',
            'sport_type' => 'football',
            'license_status' => 'licensed',
        ]);
        Player::create([
            'team_id' => $team->id,
            'name' => 'Atlas Striker',
            'jersey_number' => 9,
            'position' => 'Forward',
            'birth_date' => '2002-03-10',
        ]);

        $this->get(route('search', ['q' => 'Atla']))
            ->assertOk()
            ->assertSee('Atlas FC')
            ->assertSee('Atlas Striker')
            ->assertSee('Atlas Coach')
            ->assertDontSee('Atlas Admin');
    }

    public function test_public_search_shows_a_specific_empty_message_for_each_result_group(): void
    {
        $this->get(route('search', ['q' => 'Zeta']))
            ->assertOk()
            ->assertSee('Tidak ada tim dengan nama “Zeta”.')
            ->assertSee('Tidak ada pemain dengan nama “Zeta”.')
            ->assertSee('Tidak ada pengguna dengan nama “Zeta”.');
    }

    public function test_public_search_treats_like_wildcards_as_literal_characters(): void
    {
        $coach = User::create([
            'name' => 'Wildcard Coach',
            'email' => 'wildcard@example.test',
            'password' => 'secret',
            'role' => 'coach',
        ]);
        Team::create([
            'user_id' => $coach->id,
            'name' => 'Percent % FC',
            'sport_type' => 'football',
        ]);
        $otherCoach = User::create([
            'name' => 'Regular Coach',
            'email' => 'regular@example.test',
            'password' => 'secret',
            'role' => 'coach',
        ]);
        Team::create([
            'user_id' => $otherCoach->id,
            'name' => 'Regular FC',
            'sport_type' => 'football',
        ]);

        $this->get(route('search', ['q' => '%']))
            ->assertOk()
            ->assertSee('Percent % FC')
            ->assertDontSee('Regular FC');
    }

    public function test_broadcaster_registration_creates_pending_competition_until_admin_approval(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Event Organizer',
            'email' => 'broadcaster@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'broadcaster',
        ])->assertRedirect(route('broadcaster.dashboard'));

        $broadcaster = User::where('email', 'broadcaster@example.test')->firstOrFail();
        $this->actingAs($broadcaster)->post(route('broadcaster.tournaments.store'), [
            'name' => 'New Event Cup',
            'sport_type' => 'futsal',
            'format' => 'league',
            'starts_at' => '2027-01-10 09:00:00',
        ])->assertRedirect(route('broadcaster.dashboard'));

        $tournament = Tournament::where('name', 'New Event Cup')->firstOrFail();
        $this->assertSame('broadcaster', $broadcaster->role);
        $this->assertSame('pending', $tournament->approval_status);
        $this->assertSame($broadcaster->id, $tournament->organizer_id);
        $this->actingAs($broadcaster)
            ->get(route('broadcaster.dashboard'))
            ->assertOk()
            ->assertSee('Kompetisi Saya');
        $this->get(route('broadcaster.tournaments.create'))->assertOk()->assertSee('Ajukan kompetisi');
        $this->get(route('tournaments.show', ['tournament' => $tournament->slug]))->assertNotFound();

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'approval-admin@example.test',
            'password' => 'secret',
            'role' => 'admin',
        ]);
        $this->actingAs($admin)
            ->get(route('admin.tournaments.index'))
            ->assertOk()
            ->assertSee('Setujui kompetisi');
        $this->post(route('admin.tournaments.approve', $tournament))
            ->assertRedirect();
        $this->get(route('tournaments.show', ['tournament' => $tournament->slug]))->assertOk();
    }

    public function test_broadcaster_score_updates_are_owner_scoped_and_public_livescore_refreshes(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'score-owner@example.test', 'password' => 'secret', 'role' => 'broadcaster']);
        $otherBroadcaster = User::create(['name' => 'Other', 'email' => 'score-other@example.test', 'password' => 'secret', 'role' => 'broadcaster']);
        $homeCoach = User::create(['name' => 'Home', 'email' => 'score-home@example.test', 'password' => 'secret', 'role' => 'coach']);
        $awayCoach = User::create(['name' => 'Away', 'email' => 'score-away@example.test', 'password' => 'secret', 'role' => 'coach']);
        $home = Team::create(['user_id' => $homeCoach->id, 'name' => 'Home FC', 'sport_type' => 'futsal']);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Away FC', 'sport_type' => 'futsal']);
        $tournament = Tournament::create([
            'name' => 'Owned Cup',
            'slug' => 'owned-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
            'organizer_id' => $owner->id,
            'approval_status' => 'approved',
        ]);
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now(),
            'status' => 'live',
        ]);
        $player = Player::create([
            'team_id' => $home->id,
            'name' => 'Home Player',
            'jersey_number' => 9,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        MatchLineup::create([
            'match_id' => $match->id,
            'team_id' => $home->id,
            'player_id' => $player->id,
            'is_starting' => true,
            'is_on_pitch' => true,
        ]);

        $this->actingAs($otherBroadcaster)
            ->post(route('broadcaster.matches.events.store', $match), [
                'team_id' => $home->id,
                'event_type' => 'goal',
                'minute' => 12,
            ])->assertForbidden();
        $this->assertDatabaseCount('match_events', 0);

        $this->actingAs($homeCoach)
            ->post(route('broadcaster.matches.events.store', $match), [
                'team_id' => $home->id,
                'event_type' => 'goal',
                'minute' => 12,
            ])->assertForbidden();
        $this->assertDatabaseCount('match_events', 0);

        $this->actingAs($owner)
            ->get(route('broadcaster.matches.index'))
            ->assertOk()
            ->assertSee('Catat gol / kejadian');
        $this->post(route('broadcaster.matches.events.store', $match), [
            'team_id' => $home->id,
            'player_id' => $player->id,
            'event_type' => 'goal',
            'goal_type' => 'normal',
            'minute' => 12,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'home_score' => 1,
            'away_score' => 0,
        ]);
        $this->get(route('live-scores'))
            ->assertOk()
            ->assertJsonPath('matches.0.id', $match->id)
            ->assertJsonPath('matches.0.home_score', 1)
            ->assertJsonPath('matches.0.away_score', 0);
        $this->get(route('tournaments.live-data', ['tournament' => $tournament->slug]))
            ->assertOk()
            ->assertJsonPath('matches.0.id', $match->id)
            ->assertJsonPath('matches.0.home_score', 1);
    }

    public function test_only_competition_broadcaster_can_approve_its_squad_registrations(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'review-owner@example.test', 'password' => 'secret', 'role' => 'broadcaster']);
        $otherBroadcaster = User::create(['name' => 'Other', 'email' => 'review-other@example.test', 'password' => 'secret', 'role' => 'broadcaster']);
        $coach = User::create(['name' => 'Coach', 'email' => 'review-coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $team = Team::create(['user_id' => $coach->id, 'name' => 'Applicant FC', 'sport_type' => 'football']);
        $tournament = Tournament::create([
            'name' => 'Review Cup',
            'slug' => 'review-cup',
            'sport_type' => 'football',
            'format' => 'league',
            'organizer_id' => $owner->id,
            'approval_status' => 'approved',
        ]);
        $registration = TournamentRegistration::create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'status' => 'pending',
        ]);

        $admin = User::create(['name' => 'Admin', 'email' => 'review-admin@example.test', 'password' => 'secret', 'role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('broadcaster.registrations.approve', $registration))
            ->assertForbidden();

        $this->actingAs($otherBroadcaster)
            ->post(route('broadcaster.registrations.approve', $registration))
            ->assertForbidden();
        $this->assertDatabaseHas('tournament_registrations', ['id' => $registration->id, 'status' => 'pending']);

        $this->actingAs($owner)
            ->post(route('broadcaster.registrations.approve', $registration))
            ->assertRedirect();
        $this->assertDatabaseHas('tournament_registrations', [
            'id' => $registration->id,
            'status' => 'approved',
            'reviewed_by' => $owner->id,
        ]);
    }

    public function test_assigned_broadcaster_can_view_and_review_competition_registrations(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'assigned-admin@example.test', 'password' => 'secret', 'role' => 'admin']);
        $broadcaster = User::create(['name' => 'Assigned', 'email' => 'assigned-broadcaster@example.test', 'password' => 'secret', 'role' => 'broadcaster']);
        $coach = User::create(['name' => 'Coach', 'email' => 'assigned-coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $team = Team::create(['user_id' => $coach->id, 'name' => 'Assigned Entry FC', 'sport_type' => 'football']);
        $tournament = Tournament::create([
            'name' => 'Assigned Cup',
            'slug' => 'assigned-cup',
            'sport_type' => 'football',
            'format' => 'league',
            'approval_status' => 'approved',
        ]);
        $tournament->broadcasters()->attach($broadcaster->id, ['assigned_by' => $admin->id]);
        $registration = TournamentRegistration::create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'status' => 'pending',
        ]);

        $this->actingAs($broadcaster)
            ->get(route('broadcaster.dashboard'))
            ->assertOk()
            ->assertSee('Assigned Cup')
            ->assertSee('Setujui squad');
        $this->post(route('broadcaster.registrations.approve', $registration))
            ->assertRedirect();

        $this->assertDatabaseHas('tournament_registrations', [
            'id' => $registration->id,
            'status' => 'approved',
            'reviewed_by' => $broadcaster->id,
        ]);
    }

    public function test_login_and_registration_pages_identify_account_fields_and_broadcaster_role(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Username / Email')
            ->assertSee('Kata sandi (Password)');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('value="coach"', false)
            ->assertSee('value="broadcaster"', false)
            ->assertSee('value="user"', false)
            ->assertSee('Email (digunakan untuk login)');
    }

    public function test_regular_user_can_register_and_browse_livescore_and_match_details(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'regular-coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $awayCoach = User::create(['name' => 'Away Coach', 'email' => 'regular-away@example.test', 'password' => 'secret', 'role' => 'coach']);
        $home = Team::create(['user_id' => $coach->id, 'name' => 'Public Home', 'sport_type' => 'football']);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Public Away', 'sport_type' => 'football']);
        $tournament = Tournament::create([
            'name' => 'Public Live Cup',
            'slug' => 'public-live-cup',
            'sport_type' => 'football',
            'format' => 'league',
            'approval_status' => 'approved',
        ]);
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now(),
            'status' => 'live',
        ]);

        $this->post(route('register.store'), [
            'name' => 'Regular Viewer',
            'email' => 'regular-viewer@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'user',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', ['email' => 'regular-viewer@example.test', 'role' => 'user']);
        $this->get(route('livescore.index'))
            ->assertOk()
            ->assertSee('Livescore')
            ->assertSee('Public Live Cup');
        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('Public Home')
            ->assertSee('Public Away');
    }

    public function test_approved_team_coach_can_submit_futsal_lineup_before_kickoff(): void
    {
        $coach = User::create(['name' => 'Coach', 'email' => 'lineup-coach@example.test', 'password' => 'secret', 'role' => 'coach']);
        $awayCoach = User::create(['name' => 'Away Coach', 'email' => 'lineup-away@example.test', 'password' => 'secret', 'role' => 'coach']);
        $home = Team::create(['user_id' => $coach->id, 'name' => 'Lineup Home', 'sport_type' => 'futsal']);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Lineup Away', 'sport_type' => 'futsal']);
        $tournament = Tournament::create([
            'name' => 'Lineup Cup',
            'slug' => 'lineup-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
            'approval_status' => 'approved',
        ]);
        foreach ([$home, $away] as $team) {
            TournamentRegistration::create([
                'tournament_id' => $tournament->id,
                'team_id' => $team->id,
                'status' => 'approved',
            ]);
        }
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now(),
            'status' => 'scheduled',
        ]);
        $playerIds = [];
        foreach (range(1, 5) as $number) {
            $playerIds[] = Player::create([
                'team_id' => $home->id,
                'name' => 'Home Player '.$number,
                'jersey_number' => $number,
                'position' => 'Player',
                'birth_date' => '2000-01-01',
            ])->id;
        }

        $this->actingAs($coach)
            ->post(route('coach.matches.lineup.store', $match), ['player_ids' => $playerIds])
            ->assertRedirect();

        $this->assertDatabaseCount('match_lineups', 5);
        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('Home Player 1')
            ->assertSee('Starting lineup');
        $this->from(route('tournaments.show', ['tournament' => $tournament->slug]))
            ->post(route('coach.matches.lineup.store', $match), ['player_ids' => array_slice($playerIds, 0, 4)])
            ->assertInvalid(['player_ids']);
        $this->assertDatabaseCount('match_lineups', 5);
    }

    public function test_substitution_requires_two_distinct_players_and_does_not_change_score(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'sub-admin@example.test', 'password' => 'secret', 'role' => 'admin']);
        $homeCoach = User::create(['name' => 'Home Coach', 'email' => 'sub-home@example.test', 'password' => 'secret', 'role' => 'coach']);
        $awayCoach = User::create(['name' => 'Away Coach', 'email' => 'sub-away@example.test', 'password' => 'secret', 'role' => 'coach']);
        $home = Team::create(['user_id' => $homeCoach->id, 'name' => 'Sub Home', 'sport_type' => 'football']);
        $away = Team::create(['user_id' => $awayCoach->id, 'name' => 'Sub Away', 'sport_type' => 'football']);
        $incoming = Player::create([
            'team_id' => $home->id,
            'name' => 'Player Incoming',
            'jersey_number' => 12,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        $outgoing = Player::create([
            'team_id' => $home->id,
            'name' => 'Player Outgoing',
            'jersey_number' => 7,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        $tournament = Tournament::create([
            'name' => 'Substitution Cup',
            'slug' => 'substitution-cup',
            'sport_type' => 'football',
            'format' => 'league',
            'approval_status' => 'approved',
        ]);
        $match = MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'scheduled_at' => now(),
            'status' => 'live',
        ]);
        MatchLineup::create([
            'match_id' => $match->id,
            'team_id' => $home->id,
            'player_id' => $outgoing->id,
            'is_starting' => true,
            'is_on_pitch' => true,
        ]);
        MatchLineup::create([
            'match_id' => $match->id,
            'team_id' => $home->id,
            'player_id' => $incoming->id,
            'is_starting' => false,
            'is_on_pitch' => false,
        ]);
        $eventUrl = route('admin.matches.events.store', $match);
        $this->actingAs($admin);

        $this->from(route('admin.matches.index'))
            ->post($eventUrl, [
                'team_id' => $home->id,
                'event_type' => 'substitution',
                'player_id' => $outgoing->id,
                'related_player_id' => $outgoing->id,
                'minute' => 62,
            ])
            ->assertInvalid(['related_player_id']);
        $this->assertDatabaseCount('match_events', 0);

        $this->from(route('admin.matches.index'))
            ->post($eventUrl, [
                'team_id' => $home->id,
                'event_type' => 'substitution',
                'player_id' => $outgoing->id,
                'minute' => 62,
            ])
            ->assertInvalid(['related_player_id']);
        $this->assertDatabaseCount('match_events', 0);

        $this->post($eventUrl, [
            'team_id' => $home->id,
            'event_type' => 'substitution',
            'player_id' => $outgoing->id,
            'related_player_id' => $incoming->id,
            'minute' => 62,
        ])->assertRedirect();

        $this->assertDatabaseHas('match_events', [
            'match_id' => $match->id,
            'event_type' => 'substitution',
            'player_id' => $outgoing->id,
            'related_player_id' => $incoming->id,
        ]);
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'home_score' => 0,
            'away_score' => 0,
        ]);
        $this->get(route('matches.live-data', $match))
            ->assertOk()
            ->assertJsonPath('events.0.minute', 62)
            ->assertJsonPath('events.0.event_type', 'substitution');
        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('Player Incoming')
            ->assertSee('Player Outgoing');
    }

    public function test_registration_rejects_admin_as_self_selected_role(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Untrusted Admin',
                'email' => 'self-admin@example.test',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'admin',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'self-admin@example.test']);
    }
}
