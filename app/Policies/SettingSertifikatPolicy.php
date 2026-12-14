<?php

namespace App\Policies;

use App\Models\Muhafadzoh\User;
use App\Models\Muhafadzoh\SettingSertifikat;

class SettingSertifikatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function view(User $user, SettingSertifikat $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function update(User $user, SettingSertifikat $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function delete(User $user, SettingSertifikat $model): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin', 'mhfd');
    }
}