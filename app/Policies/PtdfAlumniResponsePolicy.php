<?php

namespace App\Policies;

use App\Models\PtdfAlumniResponse;
use App\Models\User;

/**
 * Any admin can read, export and delete PTDF alumni responses. They come only from the public form.
 */
class PtdfAlumniResponsePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, PtdfAlumniResponse $response): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PtdfAlumniResponse $response): bool
    {
        return false;
    }

    public function delete(User $user, PtdfAlumniResponse $response): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
