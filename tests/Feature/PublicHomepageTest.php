<?php

namespace Tests\Feature;

use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentAward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_match_scoreboard_and_player_awards_sections(): void
    {
        $this->withoutVite();
        $coach = User::create([
            'name' => 'Coach',
            'email' => 'homepage-coach@example.test',
            'password' => 'password',
            'role' => 'coach',
        ]);
        $homeTeam = Team::create([
            'user_id' => $coach->id,
            'name' => 'Jakarta Comets',
            'sport_type' => 'futsal',
        ]);
        $awayCoach = User::create([
            'name' => 'Coach Tamu',
            'email' => 'homepage-away@example.test',
            'password' => 'password',
            'role' => 'coach',
        ]);
        $awayTeam = Team::create([
            'user_id' => $awayCoach->id,
            'name' => 'Bandung Sparks',
            'sport_type' => 'futsal',
        ]);
        $tournament = Tournament::create([
            'name' => 'Homepage Cup',
            'slug' => 'homepage-cup',
            'sport_type' => 'futsal',
            'format' => 'league',
            'status' => 'ongoing',
        ]);
        $player = Player::create([
            'team_id' => $homeTeam->id,
            'name' => 'Pemain Contoh',
            'jersey_number' => 10,
            'position' => 'Forward',
            'birth_date' => '2000-01-01',
        ]);
        MatchModel::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $homeTeam->id,
            'away_team_id' => $awayTeam->id,
            'scheduled_at' => now(),
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'live',
        ]);
        TournamentAward::create([
            'tournament_id' => $tournament->id,
            'player_id' => $player->id,
            'name' => 'Pemain Terbaik',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Skor, jadwal, dan hasil')
            ->assertSee('Sedang berlangsung')
            ->assertSee('Jakarta Comets')
            ->assertSee('Jadwal pertandingan')
            ->assertSee('Hasil terbaru')
            ->assertSee('Penghargaan pemain')
            ->assertSee('Pemain Terbaik')
            ->assertSee('Pemain Contoh');
    }
}
