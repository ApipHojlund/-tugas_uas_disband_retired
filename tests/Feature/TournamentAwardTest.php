<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentAward;
use App\Models\TournamentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentAwardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_publicly_display_a_custom_award(): void
    {
        $this->withoutVite();
        $fixture = $this->createCompetitionFixture();

        $this->actingAs($fixture['admin'])
            ->get(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->assertOk()
            ->assertSee('Buat penghargaan');

        $this->actingAs($fixture['admin'])
            ->post(route('admin.tournaments.awards.store', $fixture['tournament']), [
                'name' => 'Pemain Pilihan',
                'description' => '<strong>Penampilan luar biasa</strong>',
                'player_id' => $fixture['player']->id,
            ])
            ->assertRedirect(route('admin.tournaments.awards.index', $fixture['tournament']));

        $this->assertDatabaseHas('tournament_awards', [
            'tournament_id' => $fixture['tournament']->id,
            'player_id' => $fixture['player']->id,
            'name' => 'Pemain Pilihan',
            'description' => '<strong>Penampilan luar biasa</strong>',
        ]);

        $this->get(route('tournaments.show', $fixture['tournament']->slug))
            ->assertOk()
            ->assertSee('Pemain Pilihan')
            ->assertSee('Pemain Pertama')
            ->assertSee('&lt;strong&gt;Penampilan luar biasa&lt;/strong&gt;', false)
            ->assertDontSee('<strong>Penampilan luar biasa</strong>', false);
    }

    public function test_admin_cannot_award_a_player_from_an_unapproved_team(): void
    {
        $fixture = $this->createCompetitionFixture();
        $otherCoach = $this->createUser('Coach Lain', 'other-coach@example.test', 'coach');
        $otherTeam = Team::create([
            'user_id' => $otherCoach->id,
            'name' => 'Tim Belum Terdaftar',
            'sport_type' => 'futsal',
        ]);
        $otherPlayer = Player::create([
            'team_id' => $otherTeam->id,
            'name' => 'Pemain Lain',
            'jersey_number' => 8,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);

        $this->actingAs($fixture['admin'])
            ->from(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->post(route('admin.tournaments.awards.store', $fixture['tournament']), [
                'name' => 'Pemain Pilihan',
                'player_id' => $otherPlayer->id,
            ])
            ->assertRedirect(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->assertSessionHasErrors([
                'player_id' => 'Pilih pemain dari tim yang pendaftarannya telah disetujui.',
            ]);

        $this->assertDatabaseCount('tournament_awards', 0);
    }

    public function test_award_names_are_unique_within_a_competition(): void
    {
        $fixture = $this->createCompetitionFixture();
        $secondPlayer = Player::create([
            'team_id' => $fixture['team']->id,
            'name' => 'Pemain Kedua',
            'jersey_number' => 11,
            'position' => 'Defender',
            'birth_date' => '2001-01-01',
        ]);
        TournamentAward::create([
            'tournament_id' => $fixture['tournament']->id,
            'player_id' => $fixture['player']->id,
            'name' => 'Pemain Terbaik',
        ]);

        $this->actingAs($fixture['admin'])
            ->from(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->post(route('admin.tournaments.awards.store', $fixture['tournament']), [
                'name' => 'Pemain Terbaik',
                'player_id' => $secondPlayer->id,
            ])
            ->assertRedirect(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->assertSessionHasErrors([
                'name' => 'Nama penghargaan tersebut sudah digunakan dalam kompetisi ini.',
            ]);

        $this->assertDatabaseCount('tournament_awards', 1);
    }

    public function test_coach_cannot_access_award_management(): void
    {
        $fixture = $this->createCompetitionFixture();

        $this->actingAs($fixture['coach'])
            ->get(route('admin.tournaments.awards.index', $fixture['tournament']))
            ->assertForbidden();
    }

    public function test_admin_can_update_and_delete_a_tournament_award(): void
    {
        $fixture = $this->createCompetitionFixture();
        $award = TournamentAward::create([
            'tournament_id' => $fixture['tournament']->id,
            'player_id' => $fixture['player']->id,
            'name' => 'Pemain Terbaik',
        ]);

        $this->actingAs($fixture['admin'])
            ->put(route('admin.tournaments.awards.update', [$fixture['tournament'], $award]), [
                'name' => 'Pemain Terbaik Final',
                'description' => 'Dipilih setelah pertandingan final.',
                'player_id' => $fixture['player']->id,
            ])
            ->assertRedirect(route('admin.tournaments.awards.index', $fixture['tournament']));

        $this->assertDatabaseHas('tournament_awards', [
            'id' => $award->id,
            'name' => 'Pemain Terbaik Final',
            'description' => 'Dipilih setelah pertandingan final.',
        ]);

        $this->delete(route('admin.tournaments.awards.destroy', [$fixture['tournament'], $award]))
            ->assertRedirect(route('admin.tournaments.awards.index', $fixture['tournament']));

        $this->assertDatabaseMissing('tournament_awards', ['id' => $award->id]);
    }

    public function test_award_cannot_be_updated_through_another_competition_route(): void
    {
        $fixture = $this->createCompetitionFixture();
        $otherTournament = Tournament::create([
            'name' => 'Kompetisi Lain',
            'slug' => 'kompetisi-lain',
            'sport_type' => 'futsal',
            'format' => 'league',
        ]);
        $award = TournamentAward::create([
            'tournament_id' => $fixture['tournament']->id,
            'player_id' => $fixture['player']->id,
            'name' => 'Pemain Terbaik',
        ]);

        $this->actingAs($fixture['admin'])
            ->put(route('admin.tournaments.awards.update', [$otherTournament, $award]), [
                'name' => 'Penghargaan Asing',
                'player_id' => $fixture['player']->id,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('tournament_awards', [
            'id' => $award->id,
            'tournament_id' => $fixture['tournament']->id,
            'name' => 'Pemain Terbaik',
        ]);
    }

    /**
     * @return array{admin: User, coach: User, team: Team, tournament: Tournament, player: Player}
     */
    private function createCompetitionFixture(): array
    {
        $admin = $this->createUser('Admin', 'admin-awards@example.test', 'admin');
        $coach = $this->createUser('Coach', 'coach-awards@example.test', 'coach');
        $team = Team::create([
            'user_id' => $coach->id,
            'name' => 'Tim Contoh',
            'sport_type' => 'futsal',
        ]);
        $tournament = Tournament::create([
            'name' => 'Kompetisi Penghargaan',
            'slug' => 'kompetisi-penghargaan',
            'sport_type' => 'futsal',
            'format' => 'league',
            'status' => 'ongoing',
        ]);
        TournamentRegistration::create([
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);
        $player = Player::create([
            'team_id' => $team->id,
            'name' => 'Pemain Pertama',
            'jersey_number' => 10,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);

        return compact('admin', 'coach', 'team', 'tournament', 'player');
    }

    private function createUser(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
        ]);
    }
}
