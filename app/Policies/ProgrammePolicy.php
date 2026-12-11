<?php

namespace App\Policies;

use App\Models\Programme;
use App\Models\User;

/**
 * Any admin can create and edit programmes. One members have added can't be deleted: switch it off.
 */
class ProgrammePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Programme $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Programme $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Programme $model): bool
    {
        return $user->isAdmin() && ! $model->memberProfiles()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
