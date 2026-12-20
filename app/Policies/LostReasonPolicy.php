<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Lost reasons are global CRM reference data.
 */
class LostReasonPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'leads';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
