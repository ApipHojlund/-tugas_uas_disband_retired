<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('match_lineups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_starting')->default(false);
            $table->boolean('is_on_pitch')->default(false);
            $table->unsignedSmallInteger('subbed_in_minute')->nullable();
            $table->unsignedSmallInteger('subbed_out_minute')->nullable();
            $table->unsignedSmallInteger('red_card_minute')->nullable();
            $table->timestamps();
            $table->unique(['match_id', 'player_id']);
            $table->index(['match_id', 'team_id', 'is_on_pitch']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_lineups');
    }
};
