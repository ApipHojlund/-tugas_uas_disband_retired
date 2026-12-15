<?php

namespace App\Policies;

use App\Models\MatchModel;
use App\Models\User;

class MatchPolicy
{
    public function control(User $user, MatchModel $match): bool
    {
        return $user->canControlMatch($match);
    }
}
