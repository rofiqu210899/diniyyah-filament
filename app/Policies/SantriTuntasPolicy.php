<?php

namespace App\Policies;

use App\Models\Muhafadzoh\User;
use App\Models\Muhafadzoh\SantriTuntas;

class SantriTuntasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'inputer'], 'mhfd');
    }

    public function view(User $user, SantriTuntas $model): bool
    {
        return $user->hasAnyRole(['admin', 'inputer'], 'mhfd');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SantriTuntas $model): bool
    {
        return false;
    }

    public function delete(User $user, SantriTuntas $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}