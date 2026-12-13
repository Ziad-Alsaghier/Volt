<?php

declare(strict_types=1);

namespace App\Policies;

class CheckInPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'checkins';
    }
}
