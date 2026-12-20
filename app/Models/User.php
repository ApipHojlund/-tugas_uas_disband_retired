<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function team(): HasOne
    {
        return $this->hasOne(Team::class);
    }

    public function verifiedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'verified_by');
    }

    public function reviewedRegistrations(): HasMany
    {
        return $this->hasMany(TournamentRegistration::class, 'reviewed_by');
    }

    public function organizedTournaments(): HasMany
    {
        return $this->hasMany(Tournament::class, 'organizer_id');
    }

    public function broadcastCompetitions(): BelongsToMany
    {
        return $this->belongsToMany(Tournament::class, 'competition_broadcasters')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBroadcaster(): bool
    {
        return $this->role === 'broadcaster';
    }

    public function canControlMatch(MatchModel $match): bool
    {
        $tournament = $match->tournament;

        if ($tournament->approval_status !== 'approved') {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return $tournament->organizer_id === $this->id
            || ($this->isBroadcaster()
                && $this->broadcastCompetitions()->whereKey($tournament->id)->exists());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
