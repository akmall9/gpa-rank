<?php

namespace App\Policies;

use App\Models\Semester;
use App\Models\User;

class SemesterPolicy
{
    public function view(User $user, Semester $semester): bool
    {
        if ($semester->user_id === $user->id) {
            return true;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isCampusAdmin()) {
            $semester->loadMissing('user.prodi.faculty');

            return $user->canManageUniversity($semester->user?->effectiveUniversityId());
        }

        return false;
    }

    public function update(User $user, Semester $semester): bool
    {
        return $semester->user_id === $user->id
            && in_array($semester->status, [Semester::STATUS_DRAFT, Semester::STATUS_REJECTED], true);
    }

    public function delete(User $user, Semester $semester): bool
    {
        return $this->update($user, $semester);
    }

    public function submit(User $user, Semester $semester): bool
    {
        return $this->update($user, $semester);
    }
}
