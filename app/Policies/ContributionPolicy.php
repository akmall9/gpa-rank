<?php

namespace App\Policies;

use App\Models\Contribution;
use App\Models\User;

class ContributionPolicy
{
    public function view(User $user, Contribution $contribution): bool
    {
        if ($contribution->user_id === $user->id) {
            return true;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isCampusAdmin()) {
            $contribution->loadMissing('user.prodi.faculty');

            return $user->canManageUniversity($contribution->user?->effectiveUniversityId());
        }

        return false;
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
