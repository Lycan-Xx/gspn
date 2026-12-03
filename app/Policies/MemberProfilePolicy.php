<?php

namespace App\Policies;

use App\Models\MemberProfile;
use App\Models\User;

/**
 * Admins can see and manage members; nobody creates member profiles from the panel.
 */
class MemberProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, MemberProfile $profile): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MemberProfile $profile): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, MemberProfile $profile): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
