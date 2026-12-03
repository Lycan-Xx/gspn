<?php

namespace App\Policies;

use App\Models\ContributionType;
use App\Models\User;

/**
 * Lookup lists are managed by super admins only. Items in use are deactivated, not deleted.
 */
class ContributionTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, ContributionType $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, ContributionType $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, ContributionType $model): bool
    {
        return $user->isSuperAdmin() && ! $model->memberProfiles()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
