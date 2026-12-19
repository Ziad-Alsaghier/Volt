<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwnerOrSuperAdmin()
            || $user->can('users.view')
            || $user->can('users.view_branch')
            || $user->can('users.view_all');
    }

    public function view(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() && ! $user->isSupportAdmin()) {
            return false;
        }

        if ($user->id === $target->id) {
            return true;
        }

        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->canViewAllBranches() || $user->can('users.view_all')) {
            return true;
        }

        return $user->branch_id !== null && (int) $user->branch_id === (int) $target->branch_id;
    }

    public function create(User $user): bool
    {
        return $user->isOwnerOrSuperAdmin() || $user->can('users.create');
    }

    public function update(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() && ! $user->isSupportAdmin()) {
            return false;
        }

        if ($user->isOwnerOrSuperAdmin()) {
            return true;
        }

        if (! $user->can('users.update')) {
            return false;
        }

        if ($user->canViewAllBranches() || $user->can('users.view_all')) {
            return true;
        }

        return $user->branch_id !== null && (int) $user->branch_id === (int) $target->branch_id;
    }

    public function assignRoles(User $user, ?User $target = null): bool
    {
        if ($target !== null && $target->isSupportAdmin() && ! $user->isSupportAdmin()) {
            return false;
        }

        return $user->isOwnerOrSuperAdmin() || $user->can('users.assign_roles');
    }

    public function delete(User $user, User $target): bool
    {
        if ($target->isSupportAdmin() || $user->id === $target->id) {
            return false;
        }

        return $user->isOwnerOrSuperAdmin() || $user->can('users.delete');
    }
}
