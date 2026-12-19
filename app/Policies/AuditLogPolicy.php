<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwnerOrSuperAdmin()
            || $user->can('audit_logs.view')
            || $user->can('audit_logs.view_branch')
            || $user->can('audit_logs.view_all');
    }

    public function view(User $user, AuditLog $log): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->canViewAllBranches() || $user->can('audit_logs.view_all')) {
            return true;
        }

        return $log->branch_id === null || ($user->branch_id !== null && (int) $user->branch_id === (int) $log->branch_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function export(User $user): bool
    {
        return $user->isOwnerOrSuperAdmin() || $user->can('audit_logs.export');
    }

    public function print(User $user): bool
    {
        return $user->isOwnerOrSuperAdmin() || $user->can('audit_logs.print');
    }
}
