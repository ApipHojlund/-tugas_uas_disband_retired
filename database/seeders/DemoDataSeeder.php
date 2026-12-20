<?php

namespace Database\Seeders;

use App\Models\MatchEvent;
use App\Models\MatchLineup;
use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Standing;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentAward;
use App\Models\TournamentRegistration;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $seededAt = now();

        $admin = User::updateOrCreate(
            ['email' => 'admin@example.test'],
            ['name' => 'Demo Admin', 'password' => 'password', 'role' => 'admin'],
        );
        $organizer = User::updateOrCreate(
            ['email' => 'organizer@example.test'],
            ['name' => 'Demo Organizer', 'password' => 'password', 'role' => 'organizer'],
        );
        $broadcaster = User::updateOrCreate(
            ['email' => 'broadcaster@example.test'],
            ['name' => 'Demo Broadcaster', 'password' => 'password', 'role' => 'broadcaster'],
        );

        $teamDefinitions = [
            [
                'name' => 'Jakarta Comets',
                'coach_name' => 'Rizky Pratama',
                'coach_email' => 'coach.jakarta@example.test',
                'sport_type' => 'futsal',
                'license_status' => 'licensed',
                'players' => ['Dimas Putra', 'Arif Nugraha', 'Bagas Santoso', 'Fajar Ramadhan', 'Rian Saputra'],
            ],
            [
                'name' => 'Bandung Sparks',
                'coach_name' => 'Dewi Anggraini',
                'coach_email' => 'coach.bandung@example.test',
                'sport_type' => 'futsal',
                'license_status' => 'licensed',
                'players' => ['Raka Firmansyah', 'Ilham Maulana', 'Yoga Permana', 'Aldi Kurniawan', 'Farhan Hidayat'],
            ],
            [
                'name' => 'Surabaya Strikers',
                'coach_name' => 'Budi Hartono',
                'coach_email' => 'coach.surabaya@example.test',
                'sport_type' => 'futsal',
                'license_status' => 'pending',
                'players' => ['Rizal Akbar', 'Teguh Wibowo', 'Andi Wijaya', 'Doni Setiawan', 'Eko Prabowo'],
            ],
            [
                'name' => 'Medan Tigers',
                'coach_name' => 'Siti Rahma',
                'coach_email' => 'coach.medan@example.test',
                'sport_type' => 'futsal',
                'license_status' => 'unlicensed',
                'players' => ['Hendra Gunawan', 'Taufik Ismail', 'Irfan Syahputra', 'Yusuf Siregar', 'Rendi Lubis'],
            ],
            [
                'name' => 'Bali United Demo',
                'coach_name' => 'Made Wirawan',
                'coach_email' => 'coach.bali@example.test',
                'sport_type' => 'football',
                'license_status' => 'licensed',
                'players' => ['Komang Adi', 'Putu Satria', 'Gede Mahendra', 'Wayan Dharma', 'Kadek Surya'],
            ],
            [
                'name' => 'Makassar Mariners',
                'coach_name' => 'Andi Purnama',
                'coach_email' => 'coach.makassar@example.test',
                'sport_type' => 'football',
                'license_status' => 'pending',
                'players' => ['Fikri Ramli', 'Ariansyah Basri', 'Ilham Yusuf', 'Risal Hamid', 'Fauzan Latif'],
            ],
            [
                'name' => 'Semarang Eagles',
                'coach_name' => 'Agus Setiawan',
                'coach_email' => 'coach.semarang@example.test',
                'sport_type' => 'football',
                'license_status' => 'unlicensed',
                'players' => ['Dimas Prakoso', 'Aji Pamungkas', 'Bima Wicaksono', 'Galih Prasetyo', 'Nanda Kusuma'],
            ],
            [
                'name' => 'Lombok Rovers',
                'coach_name' => 'Putri Lestari',
                'coach_email' => 'coach.lombok@example.test',
                'sport_type' => 'football',
                'license_status' => 'unlicensed',
                'players' => ['Rizki Fauzi', 'Aminullah Hadi', 'Fathur Rahman', 'Zainal Abidin', 'Haris Maulana'],
            ],
        ];
        $positions = ['Goalkeeper', 'Defender', 'Midfielder', 'Forward', 'Forward'];
        $teams = [];
        $playersByTeam = [];

        foreach ($teamDefinitions as $definition) {
            $coach = User::updateOrCreate(
                ['email' => $definition['coach_email']],
                ['name' => $definition['coach_name'], 'password' => 'password', 'role' => 'coach'],
            );
            $isLicensed = $definition['license_status'] === 'licensed';
            $team = Team::updateOrCreate(
                ['user_id' => $coach->id],
                [
                    'name' => $definition['name'],
                    'sport_type' => $definition['sport_type'],
                    'license_status' => $definition['license_status'],
                    'verified_by' => $isLicensed ? $admin->id : null,
                    'verified_at' => $isLicensed ? $seededAt : null,
                ],
            );

            $teams[$definition['name']] = $team;
            $playersByTeam[$team->id] = [];

            foreach ($definition['players'] as $index => $playerName) {
                $playersByTeam[$team->id][] = Player::updateOrCreate(
                    ['team_id' => $team->id, 'jersey_number' => $index + 1],
                    [
                        'name' => $playerName,
                        'position' => $positions[$index],
                        'birth_date' => $seededAt->copy()->subYears(20 + $index)->toDateString(),
                    ],
                );
            }
        }

        $futsalTournament = Tournament::updateOrCreate(
            ['slug' => 'demo-futsal-premier-league'],
            [
                'name' => 'Demo Futsal Premier League',
                'description' => 'Turnamen futsal contoh untuk mencoba fitur pendaftaran dan pertandingan.',
                'sport_type' => 'futsal',
                'format' => 'league',
                'require_licensed_team' => false,
                'status' => 'ongoing',
                'starts_at' => $seededAt->copy()->subDays(7),
                'ends_at' => $seededAt->copy()->addDays(14),
                'organizer_id' => $organizer->id,
            ],
        );
        $footballTournament = Tournament::updateOrCreate(
            ['slug' => 'demo-nusantara-football-cup'],
            [
                'name' => 'Demo Nusantara Football Cup',
                'description' => 'Turnamen sepak bola contoh dengan pendaftaran dalam beberapa status.',
                'sport_type' => 'football',
                'format' => 'knockout',
                'require_licensed_team' => false,
                'status' => 'upcoming',
                'starts_at' => $seededAt->copy()->addDays(7),
                'ends_at' => $seededAt->copy()->addDays(21),
                'organizer_id' => $organizer->id,
            ],
        );

        foreach ([
            $futsalTournament,
            $footballTournament,
        ] as $tournament) {
            $tournament->broadcasters()->syncWithoutDetaching([
                $broadcaster->id => ['assigned_by' => $admin->id],
            ]);
        }

        foreach ([
            $futsalTournament->id => [
                'Jakarta Comets' => 'approved',
                'Bandung Sparks' => 'approved',
                'Surabaya Strikers' => 'approved',
                'Medan Tigers' => 'approved',
            ],
            $footballTournament->id => [
                'Bali United Demo' => 'approved',
                'Makassar Mariners' => 'approved',
                'Semarang Eagles' => 'pending',
                'Lombok Rovers' => 'rejected',
            ],
        ] as $tournamentId => $registrations) {
            foreach ($registrations as $teamName => $status) {
                $isReviewed = $status !== 'pending';

                TournamentRegistration::updateOrCreate(
                    ['tournament_id' => $tournamentId, 'team_id' => $teams[$teamName]->id],
                    [
                        'status' => $status,
                        'reviewed_by' => $isReviewed ? $admin->id : null,
                        'reviewed_at' => $isReviewed ? $seededAt : null,
                        'review_note' => $status === 'rejected' ? 'Dokumen pendaftaran belum lengkap.' : null,
                    ],
                );
            }
        }

        $finishedMatch = MatchModel::updateOrCreate(
            [
                'tournament_id' => $futsalTournament->id,
                'home_team_id' => $teams['Jakarta Comets']->id,
                'away_team_id' => $teams['Bandung Sparks']->id,
                'round' => 'Matchday 1',
            ],
            [
                'scheduled_at' => $seededAt->copy()->subDays(3),
                'venue' => 'GOR Jakarta',
                'home_score' => 2,
                'away_score' => 1,
                'status' => 'finished',
                'period' => 'full_time',
                'finished_at' => $seededAt->copy()->subDays(3),
            ],
        );
        $liveMatch = MatchModel::updateOrCreate(
            [
                'tournament_id' => $futsalTournament->id,
                'home_team_id' => $teams['Surabaya Strikers']->id,
                'away_team_id' => $teams['Medan Tigers']->id,
                'round' => 'Matchday 2',
            ],
            [
                'scheduled_at' => $seededAt,
                'venue' => 'GOR Surabaya',
                'home_score' => 1,
                'away_score' => 0,
                'status' => 'live',
                'period' => 'first_half',
                'finished_at' => null,
            ],
        );
        MatchModel::updateOrCreate(
            [
                'tournament_id' => $futsalTournament->id,
                'home_team_id' => $teams['Bandung Sparks']->id,
                'away_team_id' => $teams['Medan Tigers']->id,
                'round' => 'Matchday 2',
            ],
            [
                'scheduled_at' => $seededAt->copy()->addDays(2),
                'venue' => 'GOR Bandung',
                'home_score' => 0,
                'away_score' => 0,
                'status' => 'scheduled',
                'period' => null,
                'finished_at' => null,
            ],
        );
        MatchModel::updateOrCreate(
            [
                'tournament_id' => $footballTournament->id,
                'home_team_id' => $teams['Bali United Demo']->id,
                'away_team_id' => $teams['Makassar Mariners']->id,
                'round' => 'Quarter-final',
            ],
            [
                'scheduled_at' => $seededAt->copy()->addDays(8),
                'venue' => 'Stadion Nusantara',
                'home_score' => 0,
                'away_score' => 0,
                'status' => 'scheduled',
                'period' => null,
                'finished_at' => null,
            ],
        );

        foreach ([
            [$finishedMatch, 'Jakarta Comets', false],
            [$finishedMatch, 'Bandung Sparks', false],
            [$liveMatch, 'Surabaya Strikers', true],
            [$liveMatch, 'Medan Tigers', true],
        ] as [$match, $teamName, $isOnPitch]) {
            $this->seedLineup($match, $teams[$teamName], $playersByTeam[$teams[$teamName]->id], $isOnPitch);
        }

        $this->seedGoal($finishedMatch, $teams['Jakarta Comets'], $playersByTeam[$teams['Jakarta Comets']->id][2], 12);
        $this->seedGoal($finishedMatch, $teams['Jakarta Comets'], $playersByTeam[$teams['Jakarta Comets']->id][3], 41);
        $this->seedGoal($finishedMatch, $teams['Bandung Sparks'], $playersByTeam[$teams['Bandung Sparks']->id][2], 28);
        $this->seedGoal($liveMatch, $teams['Surabaya Strikers'], $playersByTeam[$teams['Surabaya Strikers']->id][3], 8);

        $standings = [
            $futsalTournament->id => [
                'Jakarta Comets' => [1, 1, 0, 0, 2, 1, 1, 3],
                'Bandung Sparks' => [1, 0, 0, 1, 1, 2, -1, 0],
                'Surabaya Strikers' => [0, 0, 0, 0, 0, 0, 0, 0],
                'Medan Tigers' => [0, 0, 0, 0, 0, 0, 0, 0],
            ],
            $footballTournament->id => [
                'Bali United Demo' => [0, 0, 0, 0, 0, 0, 0, 0],
                'Makassar Mariners' => [0, 0, 0, 0, 0, 0, 0, 0],
            ],
        ];

        foreach ($standings as $tournamentId => $tournamentStandings) {
            foreach ($tournamentStandings as $teamName => [$played, $won, $drawn, $lost, $goalsFor, $goalsAgainst, $goalDifference, $points]) {
                Standing::updateOrCreate(
                    ['tournament_id' => $tournamentId, 'team_id' => $teams[$teamName]->id],
                    [
                        'played' => $played,
                        'won' => $won,
                        'drawn' => $drawn,
                        'lost' => $lost,
                        'goals_for' => $goalsFor,
                        'goals_against' => $goalsAgainst,
                        'goal_difference' => $goalDifference,
                        'points' => $points,
                    ],
                );
            }
        }

        foreach ([
            [
                'tournament' => $futsalTournament,
                'name' => 'Pemain Terbaik',
                'team' => 'Jakarta Comets',
                'player' => 2,
                'description' => 'Tampil konsisten dan memimpin permainan tim.',
            ],
            [
                'tournament' => $futsalTournament,
                'name' => 'Pencetak Gol Terbanyak',
                'team' => 'Jakarta Comets',
                'player' => 3,
                'description' => 'Mencetak dua gol pada pertandingan pembuka.',
            ],
            [
                'tournament' => $footballTournament,
                'name' => 'Pemain Muda Pilihan',
                'team' => 'Bali United Demo',
                'player' => 1,
                'description' => 'Penghargaan pilihan penyelenggara kompetisi.',
            ],
        ] as $award) {
            TournamentAward::updateOrCreate(
                ['tournament_id' => $award['tournament']->id, 'name' => $award['name']],
                [
                    'player_id' => $playersByTeam[$teams[$award['team']]->id][$award['player']]->id,
                    'description' => $award['description'],
                ],
            );
        }
    }

    /**
     * @param  list<Player>  $players
     */
    private function seedLineup(MatchModel $match, Team $team, array $players, bool $isOnPitch): void
    {
        foreach ($players as $player) {
            MatchLineup::updateOrCreate(
                ['match_id' => $match->id, 'player_id' => $player->id],
                [
                    'team_id' => $team->id,
                    'is_starting' => true,
                    'is_on_pitch' => $isOnPitch,
                ],
            );
        }
    }

    private function seedGoal(MatchModel $match, Team $team, Player $player, int $minute): void
    {
        MatchEvent::updateOrCreate(
            [
                'match_id' => $match->id,
                'team_id' => $team->id,
                'player_id' => $player->id,
                'event_type' => 'goal',
                'minute' => $minute,
            ],
            ['metadata' => ['goal_type' => 'normal']],
        );
    }
}
