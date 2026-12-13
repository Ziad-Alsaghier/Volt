<?php

declare(strict_types=1);

namespace App\Policies;

class AddonPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'plans';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
