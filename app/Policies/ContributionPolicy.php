<?php

namespace App\Policies;

use App\Models\Contribution;
use App\Models\User;

class ContributionPolicy
{
    public function view(User $user, Contribution $contribution): bool
    {
        return $contribution->user_id === $user->id
            || $user->role === User::ROLE_ADMIN;
    }

    public function update(User $user, Contribution $contribution): bool
    {
        return $contribution->user_id === $user->id
            && in_array($contribution->status, [
                Contribution::STATUS_PENDING,
                Contribution::STATUS_REJECTED,
            ], true);
    }

    public function delete(User $user, Contribution $contribution): bool
    {
        return $this->update($user, $contribution);
    }
}
