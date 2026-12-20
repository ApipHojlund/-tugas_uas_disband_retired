<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_data_without_duplicates_when_repeated(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 12);
        $this->assertDatabaseCount('teams', 8);
        $this->assertDatabaseCount('players', 40);
        $this->assertDatabaseCount('tournaments', 2);
        $this->assertDatabaseCount('tournament_registrations', 8);
        $this->assertDatabaseCount('matches', 4);
        $this->assertDatabaseCount('match_events', 4);
        $this->assertDatabaseCount('match_lineups', 20);
        $this->assertDatabaseCount('standings', 6);
        $this->assertDatabaseCount('competition_broadcasters', 2);
        $this->assertDatabaseCount('tournament_awards', 3);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.test',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('matches', [
            'round' => 'Matchday 2',
            'status' => 'live',
            'period' => 'first_half',
            'home_score' => 1,
        ]);
        $this->assertDatabaseHas('tournament_registrations', [
            'status' => 'pending',
            'reviewed_by' => null,
        ]);
    }

    public function test_database_seeder_does_not_create_demo_accounts_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
    }
}
