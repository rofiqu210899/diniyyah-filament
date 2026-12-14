<?php

namespace App\Policies;

use App\Models\Muhafadzoh\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }
}
