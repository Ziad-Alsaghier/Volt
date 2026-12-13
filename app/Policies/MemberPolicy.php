<?php

declare(strict_types=1);

namespace App\Policies;

class MemberPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'members';
    }
}
