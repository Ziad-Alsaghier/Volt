<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\RoleGovernanceService;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class RolePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'roles';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        if ($record instanceof Role && app(RoleGovernanceService::class)->isImmutableRole($record)) {
            return false;
        }

        return parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        if ($record instanceof Role && app(RoleGovernanceService::class)->isImmutableRole($record)) {
            return false;
        }

        if ($record instanceof Role && app(RoleGovernanceService::class)->isSystemRole($record) && strtolower((string) $record->name) === 'owner') {
            return false;
        }

        return parent::delete($user, $record);
    }
}
