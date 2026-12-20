<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Member sources are global reference data for the members module.
 */
class MemberSourcePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'members';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
