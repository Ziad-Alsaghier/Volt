<?php

declare(strict_types=1);

namespace App\Policies;

class FreezePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'freezes';
    }
}
