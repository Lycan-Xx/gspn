<?php

namespace App\Policies;

use App\Models\User;

/**
 * Governs the "Admins" resource. Only super admins manage admin accounts, and never their own role.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && $model->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && $model->isAdmin() && $model->isNot($user);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && $model->isAdmin() && $model->isNot($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
