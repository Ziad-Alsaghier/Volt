<?php

declare(strict_types=1);

namespace App\Policies;

class PlanPolicy extends BaseVoltPolicy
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
