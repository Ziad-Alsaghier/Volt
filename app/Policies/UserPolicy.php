<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']);
    }

    public function view(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() && ! $user->isSupportAdmin()) {
            return false;
        }

        return $user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->id === $target->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']);
    }

    public function update(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() && ! $user->isSupportAdmin()) {
            return false;
        }

        return $user->hasAnyRole(['Super Admin', 'Owner']);
    }

    public function delete(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() || $user->id === $target->id) {
            return false;
        }

        return $user->hasAnyRole(['Super Admin', 'Owner']);
    }
}
