<?php

declare(strict_types=1);

namespace App\Policies;

class PaymentPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'payments';
    }
}
