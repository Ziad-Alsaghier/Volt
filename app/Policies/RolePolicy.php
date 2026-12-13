<?php

declare(strict_types=1);

namespace App\Policies;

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
}
