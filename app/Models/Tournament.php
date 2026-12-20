<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'sport_type', 'format',
        'require_licensed_team', 'status', 'approval_status', 'organizer_id',
        'champion_team_id', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'require_licensed_team' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(TournamentRegistration::class);
    }

    public function champion(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'champion_team_id');
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(MatchModel::class);
    }

    public function standings(): HasMany
    {
        return $this->hasMany(Standing::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(TournamentAward::class);
    }

    public function broadcasters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'competition_broadcasters')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }
}
