<?php

namespace Database\Seeders;

use App\Models\MatchEvent;
use App\Models\MatchModel;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Services\StandingCalculatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoTournamentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoTournamentSeeder hanya dapat dijalankan di local atau testing.');

            return;
        }

        DB::transaction(function (): void {
            $admin = User::updateOrCreate(
                ['email' => 'admin@arena.test'],
                [
                    'name' => 'Admin Arena',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'email_verified_at' => now(),
                ],
            );

            $coaches = $this->seedCoaches();
            $pendingDocumentPath = 'licenses/demo-pengajuan-legalitas.pdf';
            if (! Storage::disk('public')->put($pendingDocumentPath, $this->demoLicensePdf())) {
                throw new RuntimeException('Dokumen legalitas demo gagal disimpan ke disk public.');
            }
            $teams = $this->seedTeams($admin, $coaches, $pendingDocumentPath);
            $players = $this->seedPlayers($teams);

            $completedLeague = $this->seedCompletedLeague($admin, $teams, $players);
            $ongoingCup = $this->seedOngoingFutsalCup($admin, $teams, $players);
            $upcomingCup = $this->seedUpcomingCup($admin, $teams, $players);

            $calculator = new StandingCalculatorService;
            $calculator->recalculate($completedLeague);
            $calculator->recalculate($ongoingCup);
            $calculator->recalculate($upcomingCup);
        });
    }

    /**
     * @return array<string, User>
     */
    private function seedCoaches(): array
    {
        $coachNames = [
            'bandung' => 'Raka Pratama',
            'jakarta' => 'Dimas Putra',
            'surabaya' => 'Fajar Santoso',
            'makassar' => 'Andi Ramadhan',
            'garuda' => 'Yudha Prasetya',
            'bintang' => 'Naufal Hidayat',
            'elang' => 'Rizky Maulana',
            'raja' => 'Bima Saputra',
            'vortex' => 'Galih Permana',
        ];

        $coaches = [];
        foreach ($coachNames as $key => $name) {
            $coaches[$key] = User::updateOrCreate(
                ['email' => 'coach.'.$key.'@arena.test'],
                [
                    'name' => 'Coach '.$name,
                    'password' => Hash::make('password'),
                    'role' => 'coach',
                    'email_verified_at' => now(),
                ],
            );
        }

        return $coaches;
    }

    /**
     * @param  array<string, User>  $coaches
     * @return array<string, Team>
     */
    private function seedTeams(User $admin, array $coaches, string $pendingDocumentPath): array
    {
        $teamSpecs = [
            'bandung' => ['name' => 'Bandung Atlas FC', 'sport_type' => 'football', 'license_status' => 'licensed'],
            'jakarta' => ['name' => 'Jakarta Comets', 'sport_type' => 'football', 'license_status' => 'licensed'],
            'surabaya' => ['name' => 'Surabaya Mariners', 'sport_type' => 'football', 'license_status' => 'licensed'],
            'makassar' => ['name' => 'Makassar Storm', 'sport_type' => 'football', 'license_status' => 'licensed'],
            'garuda' => ['name' => 'Garuda Muda FC', 'sport_type' => 'football', 'license_status' => 'rejected'],
            'bintang' => ['name' => 'Bintang Futsal Club', 'sport_type' => 'futsal', 'license_status' => 'licensed'],
            'elang' => ['name' => 'Elang Futsal', 'sport_type' => 'futsal', 'license_status' => 'pending'],
            'raja' => ['name' => 'Raja Lima FC', 'sport_type' => 'futsal', 'license_status' => 'unlicensed'],
            'vortex' => ['name' => 'Vortex Futsal', 'sport_type' => 'futsal', 'license_status' => 'licensed'],
        ];

        $teams = [];
        foreach ($teamSpecs as $key => $spec) {
            $isReviewed = in_array($spec['license_status'], ['licensed', 'rejected'], true);
            $teams[$key] = Team::updateOrCreate(
                ['user_id' => $coaches[$key]->id],
                [
                    'name' => $spec['name'],
                    'sport_type' => $spec['sport_type'],
                    'license_status' => $spec['license_status'],
                    'license_document_path' => $spec['license_status'] === 'pending' ? $pendingDocumentPath : null,
                    'rejection_note' => $spec['license_status'] === 'rejected'
                        ? 'Dokumen legalitas perlu dilengkapi dengan tanda tangan pengurus.'
                        : null,
                    'verified_by' => $isReviewed ? $admin->id : null,
                    'verified_at' => $isReviewed ? now()->subDays(30) : null,
                ],
            );
        }

        return $teams;
    }

    /**
     * @param  array<string, Team>  $teams
     * @return array<string, array<int, Player>>
     */
    private function seedPlayers(array $teams): array
    {
        $rosters = [
            'bandung' => [['Arga Firmansyah', 'Kiper'], ['Rendi Kurniawan', 'Bek'], ['Ilham Akbar', 'Gelandang'], ['Rafi Nugraha', 'Sayap'], ['Daffa Prakoso', 'Penyerang']],
            'jakarta' => [['Bram Wicaksono', 'Kiper'], ['Rizal Hakim', 'Bek'], ['Bagas Saputra', 'Gelandang'], ['Reza Ananda', 'Sayap'], ['Aldi Pratama', 'Penyerang']],
            'surabaya' => [['Yoga Mahendra', 'Kiper'], ['Tegar Wijaya', 'Bek'], ['Rangga Putra', 'Gelandang'], ['Dion Prakoso', 'Sayap'], ['Rama Setiawan', 'Penyerang']],
            'makassar' => [['Akbar Fadli', 'Kiper'], ['Fikri Ramadhan', 'Bek'], ['Rizwan Yusuf', 'Gelandang'], ['Ammar Ilham', 'Sayap'], ['Farhan Malik', 'Penyerang']],
            'garuda' => [['Dani Prasetyo', 'Kiper'], ['Dito Firmansyah', 'Bek'], ['Hafiz Rahman', 'Gelandang'], ['Rizki Darmawan', 'Sayap'], ['Eko Saputro', 'Penyerang']],
            'bintang' => [['Reno Kurnia', 'Kiper'], ['Adit Pramana', 'Anchor'], ['Fauzan Arif', 'Flank'], ['Reyhan Putra', 'Flank'], ['Dimas Kurnia', 'Pivot']],
            'elang' => [['Rafi Syahputra', 'Kiper'], ['Yusuf Ramli', 'Anchor'], ['Ardiansyah Putra', 'Flank'], ['Rizal Fikri', 'Flank'], ['Fajar Nugroho', 'Pivot']],
            'raja' => [['Beni Saputra', 'Kiper'], ['Rian Hidayat', 'Anchor'], ['Sandi Akmal', 'Flank'], ['Dio Setiawan', 'Flank'], ['Evan Kurnia', 'Pivot']],
            'vortex' => [['Dicky Pranata', 'Kiper'], ['Alif Ramadhan', 'Anchor'], ['Raka Firmansyah', 'Flank'], ['Gilang Maulana', 'Flank'], ['Reno Akbar', 'Pivot']],
        ];

        $players = [];
        foreach ($rosters as $teamKey => $roster) {
            foreach ($roster as $index => [$name, $position]) {
                $birthYear = 2000 + ($index % 6);
                $birthMonth = $index + 1;
                $birthDay = 8 + $index;
                $players[$teamKey][$index] = Player::updateOrCreate(
                    ['team_id' => $teams[$teamKey]->id, 'jersey_number' => ($index + 1) * 7],
                    [
                        'name' => $name,
                        'position' => $position,
                        'birth_date' => sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay),
                    ],
                );
            }
        }

        return $players;
    }

    /**
     * @param  array<string, Team>  $teams
     * @param  array<string, array<int, Player>>  $players
     */
    private function seedCompletedLeague(User $admin, array $teams, array $players): Tournament
    {
        $tournament = Tournament::updateOrCreate(
            ['slug' => 'liga-nusantara-2025'],
            [
                'name' => 'Liga Nusantara 2025',
                'description' => 'Kompetisi liga sepak bola musim 2025. Bandung Atlas FC keluar sebagai juara.',
                'sport_type' => 'football',
                'format' => 'league',
                'require_licensed_team' => true,
                'status' => 'completed',
                'starts_at' => '2025-08-01 09:00:00',
                'ends_at' => '2025-08-24 18:00:00',
            ],
        );

        $this->seedRegistrations($tournament, $admin, [
            ['bandung', 'approved'],
            ['jakarta', 'approved'],
            ['surabaya', 'approved'],
            ['makassar', 'approved'],
        ], $teams);

        $fixtures = [
            ['Pekan 1', 'bandung', 'jakarta', '2025-08-10 15:00:00', [['team' => 'bandung', 'player' => 4, 'type' => 'goal', 'minute' => 12], ['team' => 'bandung', 'player' => 2, 'type' => 'goal', 'minute' => 66], ['team' => 'jakarta', 'player' => 1, 'type' => 'yellow_card', 'minute' => 72]]],
            ['Pekan 1', 'surabaya', 'makassar', '2025-08-10 18:00:00', [['team' => 'surabaya', 'player' => 4, 'type' => 'goal', 'minute' => 23], ['team' => 'surabaya', 'player' => 2, 'type' => 'goal', 'minute' => 57]]],
            ['Pekan 2', 'bandung', 'surabaya', '2025-08-17 15:00:00', [['team' => 'bandung', 'player' => 4, 'type' => 'goal', 'minute' => 9], ['team' => 'bandung', 'player' => 3, 'type' => 'goal', 'minute' => 41], ['team' => 'bandung', 'player' => 4, 'type' => 'goal', 'minute' => 78], ['team' => 'surabaya', 'player' => 4, 'type' => 'goal', 'minute' => 83]]],
            ['Pekan 2', 'jakarta', 'makassar', '2025-08-17 18:00:00', [['team' => 'jakarta', 'player' => 4, 'type' => 'goal', 'minute' => 54], ['team' => 'makassar', 'player' => 2, 'type' => 'red_card', 'minute' => 70]]],
            ['Pekan 3', 'makassar', 'bandung', '2025-08-24 15:00:00', [['team' => 'makassar', 'player' => 4, 'type' => 'goal', 'minute' => 31], ['team' => 'makassar', 'player' => 2, 'type' => 'own_goal', 'minute' => 64]]],
            ['Pekan 3', 'jakarta', 'surabaya', '2025-08-24 18:00:00', [['team' => 'jakarta', 'player' => 4, 'type' => 'goal', 'minute' => 20], ['team' => 'jakarta', 'player' => 3, 'type' => 'goal', 'minute' => 49], ['team' => 'surabaya', 'player' => 4, 'type' => 'goal', 'minute' => 77]]],
        ];

        foreach ($fixtures as [$round, $homeKey, $awayKey, $scheduledAt, $events]) {
            $this->seedMatch($tournament, $teams, $players, $round, $homeKey, $awayKey, $scheduledAt, 'finished', $events);
        }

        $tournament->update(['champion_team_id' => $teams['bandung']->id]);

        return $tournament->fresh();
    }

    /**
     * @param  array<string, Team>  $teams
     * @param  array<string, array<int, Player>>  $players
     */
    private function seedOngoingFutsalCup(User $admin, array $teams, array $players): Tournament
    {
        $tournament = Tournament::updateOrCreate(
            ['slug' => 'futsal-blue-cup-2026'],
            [
                'name' => 'Futsal Blue Cup 2026',
                'description' => 'Kompetisi futsal yang sedang berjalan dengan empat klub peserta.',
                'sport_type' => 'futsal',
                'format' => 'league',
                'require_licensed_team' => false,
                'status' => 'ongoing',
                'champion_team_id' => null,
                'starts_at' => now()->subDays(10),
                'ends_at' => now()->addDays(8),
            ],
        );

        $this->seedRegistrations($tournament, $admin, [
            ['bintang', 'approved'],
            ['elang', 'approved'],
            ['raja', 'approved'],
            ['vortex', 'approved'],
        ], $teams);

        $this->seedMatch($tournament, $teams, $players, 'Pekan 1', 'bintang', 'elang', now()->subDays(2)->setTime(16, 0), 'finished', [
            ['team' => 'bintang', 'player' => 4, 'type' => 'goal', 'minute' => 4],
            ['team' => 'elang', 'player' => 4, 'type' => 'goal', 'minute' => 9],
            ['team' => 'bintang', 'player' => 2, 'type' => 'goal', 'minute' => 14],
            ['team' => 'bintang', 'player' => 4, 'type' => 'goal', 'minute' => 27],
            ['team' => 'elang', 'player' => 2, 'type' => 'goal', 'minute' => 32],
            ['team' => 'bintang', 'player' => 4, 'type' => 'goal', 'minute' => 38],
            ['team' => 'elang', 'player' => 1, 'type' => 'yellow_card', 'minute' => 40],
        ]);
        $this->seedMatch($tournament, $teams, $players, 'Pekan 1', 'vortex', 'raja', now()->subMinutes(24), 'live', [
            ['team' => 'vortex', 'player' => 3, 'type' => 'goal', 'minute' => 7],
            ['team' => 'raja', 'player' => 4, 'type' => 'goal', 'minute' => 16],
        ]);
        $this->seedMatch($tournament, $teams, $players, 'Pekan 2', 'bintang', 'vortex', now()->addDays(2)->setTime(19, 0), 'scheduled', []);

        return $tournament;
    }

    /**
     * @param  array<string, Team>  $teams
     * @param  array<string, array<int, Player>>  $players
     */
    private function seedUpcomingCup(User $admin, array $teams, array $players): Tournament
    {
        $tournament = Tournament::updateOrCreate(
            ['slug' => 'arena-youth-cup-2027'],
            [
                'name' => 'Arena Youth Cup 2027',
                'description' => 'Turnamen sepak bola usia muda dengan persyaratan tim berlisensi.',
                'sport_type' => 'football',
                'format' => 'knockout',
                'require_licensed_team' => true,
                'status' => 'upcoming',
                'champion_team_id' => null,
                'starts_at' => now()->addDays(30)->setTime(9, 0),
                'ends_at' => now()->addDays(35)->setTime(18, 0),
            ],
        );

        $this->seedRegistrations($tournament, $admin, [
            ['bandung', 'approved'],
            ['jakarta', 'approved'],
            ['surabaya', 'pending'],
            ['makassar', 'rejected'],
        ], $teams);

        $this->seedMatch($tournament, $teams, $players, 'Perempat final', 'bandung', 'jakarta', now()->addDays(30)->setTime(10, 0), 'scheduled', []);

        return $tournament;
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $entries
     * @param  array<string, Team>  $teams
     */
    private function seedRegistrations(Tournament $tournament, User $admin, array $entries, array $teams): void
    {
        foreach ($entries as [$teamKey, $status]) {
            TournamentRegistration::updateOrCreate(
                ['tournament_id' => $tournament->id, 'team_id' => $teams[$teamKey]->id],
                [
                    'status' => $status,
                    'reviewed_by' => $status === 'pending' ? null : $admin->id,
                    'reviewed_at' => $status === 'pending' ? null : now()->subDays(2),
                    'review_note' => $status === 'rejected' ? 'Kuota peserta dan dokumen pendaftaran perlu diperiksa kembali.' : null,
                ],
            );
        }
    }

    /**
     * @param  array<string, Team>  $teams
     * @param  array<string, array<int, Player>>  $players
     * @param  array<int, array{team: string, player: int, type: string, minute: int}>  $events
     */
    private function seedMatch(
        Tournament $tournament,
        array $teams,
        array $players,
        string $round,
        string $homeKey,
        string $awayKey,
        \DateTimeInterface|string $scheduledAt,
        string $status,
        array $events,
    ): MatchModel {
        $homeScore = 0;
        $awayScore = 0;
        foreach ($events as $event) {
            if (! in_array($event['type'], ['goal', 'own_goal'], true)) {
                continue;
            }

            $scoringTeamKey = $event['type'] === 'own_goal'
                ? ($event['team'] === $homeKey ? $awayKey : $homeKey)
                : $event['team'];
            if ($scoringTeamKey === $homeKey) {
                $homeScore++;
            } else {
                $awayScore++;
            }
        }

        $match = MatchModel::updateOrCreate(
            [
                'tournament_id' => $tournament->id,
                'home_team_id' => $teams[$homeKey]->id,
                'away_team_id' => $teams[$awayKey]->id,
                'round' => $round,
            ],
            [
                'scheduled_at' => $scheduledAt,
                'venue' => 'Arena '.$tournament->sport_type,
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'status' => $status,
                'finished_at' => $status === 'finished' ? $scheduledAt : null,
            ],
        );

        foreach ($events as $event) {
            MatchEvent::firstOrCreate([
                'match_id' => $match->id,
                'team_id' => $teams[$event['team']]->id,
                'player_id' => $players[$event['team']][$event['player']]->id,
                'event_type' => $event['type'],
                'minute' => $event['minute'],
            ]);
        }

        return $match;
    }

    private function demoLicensePdf(): string
    {
        $content = 'BT /F1 18 Tf 50 740 Td (DEMO - DOKUMEN LEGALITAS KLUB) Tj 0 -30 Td /F1 12 Tf (File contoh untuk pengujian alur verifikasi Arena.) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $objectNumber = $index + 1;
            $offsets[$objectNumber] = strlen($pdf);
            $pdf .= $objectNumber." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($objectNumber = 1; $objectNumber <= count($objects); $objectNumber++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectNumber]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }
}
