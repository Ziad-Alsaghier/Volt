<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Class bookings are scoped through the member they belong to: a trainer with
 * `classes.view_own` only sees bookings for members assigned to them.
 */
class ClassBookingPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'classes';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    protected function ownerColumns(): array
    {
        return ['member.assigned_trainer_id'];
    }
}
