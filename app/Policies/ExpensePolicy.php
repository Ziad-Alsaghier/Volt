<?php

declare(strict_types=1);

namespace App\Policies;

class ExpensePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'expenses';
    }

    protected function ownerColumns(): array
    {
        return ['recorded_by'];
    }
}
