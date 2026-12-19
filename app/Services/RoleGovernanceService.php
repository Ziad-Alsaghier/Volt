<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\VoltPermissionRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleGovernanceService
{
    public function isImmutableRole(Role|string $role): bool
    {
        $name = $role instanceof Role ? (string) $role->name : $role;

        return in_array(strtolower(trim($name)), array_map('strtolower', VoltPermissionRegistry::IMMUTABLE_ROLES), true);
    }

    public function isSystemRole(Role|string $role): bool
    {
        $name = $role instanceof Role ? (string) $role->name : $role;

        return in_array(strtolower(trim($name)), array_map('strtolower', VoltPermissionRegistry::SYSTEM_ROLES), true);
    }

    public function getDeleteBlockReason(Role $role): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        if ($this->isImmutableRole($role)) {
            return $isAr
                ? 'دور Super Admin محمي من النظام ولا يمكن حذفه.'
                : 'The Super Admin role is immutable and cannot be deleted.';
        }

        if ($this->isSystemRole($role) && strtolower((string) $role->name) === 'owner') {
            return $isAr
                ? 'دور Owner أساسي في النظام ولا يمكن حذفه.'
                : 'The Owner role is a core system role and cannot be deleted.';
        }

        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            return $isAr
                ? "لا يمكن حذف هذا الدور لأنه مرتبط بـ ({$usersCount}) موظف حالياً. انقل الموظفين لدور آخر أولاً."
                : "Cannot delete this role because it is assigned to ({$usersCount}) staff member(s). Reassign them first.";
        }

        return null;
    }

    public function canDeleteRole(Role $role): bool
    {
        return $this->getDeleteBlockReason($role) === null;
    }

    /**
     * Filter requested permissions to prevent privilege escalation:
     * non-SuperAdmin/Owner actors cannot grant permissions they do not personally hold.
     *
     * @param  list<string>  $requestedPermissions
     * @return list<string>
     */
    public function filterGrantablePermissions(User $actor, array $requestedPermissions): array
    {
        $validCatalog = array_flip(VoltPermissionRegistry::allPermissionNames());
        $cleaned = [];

        foreach (array_unique($requestedPermissions) as $perm) {
            if (! is_string($perm) || $perm === '' || ! isset($validCatalog[$perm])) {
                continue;
            }

            if ($actor->isOwnerOrSuperAdmin() || $actor->can($perm)) {
                $cleaned[] = $perm;
            }
        }

        return $cleaned;
    }

    /**
     * Return unauthorized permission names an actor attempted to grant (for audit/error reporting).
     *
     * @param  list<string>  $requestedPermissions
     * @return list<string>
     */
    public function findEscalatedPermissions(User $actor, array $requestedPermissions): array
    {
        if ($actor->isOwnerOrSuperAdmin()) {
            return [];
        }

        $escalated = [];
        foreach (array_unique($requestedPermissions) as $perm) {
            if (is_string($perm) && $perm !== '' && ! $actor->can($perm)) {
                $escalated[] = $perm;
            }
        }

        return $escalated;
    }

    /**
     * Safely sync validated catalog permissions onto a role and flush Spatie cache.
     *
     * @param  list<string>  $permissionNames
     */
    public function syncRolePermissions(Role $role, array $permissionNames, string $guardName = 'web'): void
    {
        $models = collect($permissionNames)
            ->unique()
            ->filter(static fn (mixed $p): bool => is_string($p) && $p !== '')
            ->map(static fn (string $name): Permission => Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => $guardName,
            ]))
            ->values();

        $role->syncPermissions($models);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
