<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('coach')->change();
        });

        Schema::table('tournaments', function (Blueprint $table): void {
            $table->foreignId('organizer_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('matches', function (Blueprint $table): void {
            $table->string('period')->nullable()->after('status');
        });

        Schema::table('match_events', function (Blueprint $table): void {
            $table->dropForeign(['team_id']);
            $table->unsignedBigInteger('team_id')->nullable()->change();
            $table->foreign('team_id')->references('id')->on('teams')->cascadeOnDelete();
            $table->string('event_type')->change();
            $table->foreignId('related_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->index(['match_id', 'minute', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('match_events')
            ->whereNotIn('event_type', ['goal', 'own_goal', 'yellow_card', 'red_card'])
            ->delete();

        DB::table('users')
            ->whereIn('role', ['organizer', 'broadcaster'])
            ->update(['role' => 'coach']);

        Schema::table('match_events', function (Blueprint $table): void {
            $table->dropIndex(['match_id', 'minute', 'id']);
            $table->dropForeign(['team_id']);
            $table->unsignedBigInteger('team_id')->nullable(false)->change();
            $table->foreign('team_id')->references('id')->on('teams')->cascadeOnDelete();
            $table->dropConstrainedForeignId('related_player_id');
            $table->dropColumn('metadata');
            $table->enum('event_type', ['goal', 'own_goal', 'yellow_card', 'red_card'])->change();
        });

        Schema::table('matches', function (Blueprint $table): void {
            $table->dropColumn('period');
        });

        Schema::table('tournaments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organizer_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'coach'])->default('coach')->change();
        });
    }
};
