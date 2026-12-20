<?php

declare(strict_types=1);

namespace App\Policies;

class MemberCallPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_calls';
    }

    protected function ownerColumns(): array
    {
        return ['logged_by_id', 'staff_id'];
    }
}
