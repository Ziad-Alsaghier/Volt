<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Expense categories are global reference data; they carry no branch or owner.
 */
class ExpenseCategoryPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'expenses';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
