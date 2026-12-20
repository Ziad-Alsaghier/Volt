<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Lead sources are global CRM reference data.
 */
class LeadSourcePolicy extends BaseVoltPolicy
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
