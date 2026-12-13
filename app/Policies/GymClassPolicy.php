<?php

declare(strict_types=1);

namespace App\Policies;

class GymClassPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'classes';
    }
}
