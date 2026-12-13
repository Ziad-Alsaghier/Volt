<?php

declare(strict_types=1);

namespace App\Policies;

class CashRegisterPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'cash_registers';
    }
}
