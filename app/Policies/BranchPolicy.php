<?php

declare(strict_types=1);

namespace App\Policies;

class BranchPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'branches';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
