<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'coach';
    }

    public function create(User $user): bool
    {
        return $user->role === 'coach' && ! $user->team()->exists();
    }

    public function view(User $user, Team $team): bool
    {
        return $user->role === 'admin' || ($user->role === 'coach' && $team->user_id === $user->id);
    }

    public function update(User $user, Team $team): bool
    {
        return $user->role === 'coach' && $team->user_id === $user->id;
    }

    public function delete(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }

    public function managePlayers(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }
}
