<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchLineup extends Model
{
    protected $fillable = [
        'match_id',
        'team_id',
        'player_id',
        'is_starting',
        'is_on_pitch',
        'subbed_in_minute',
        'subbed_out_minute',
        'red_card_minute',
    ];

    protected function casts(): array
    {
        return [
            'is_starting' => 'boolean',
            'is_on_pitch' => 'boolean',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchModel::class, 'match_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
