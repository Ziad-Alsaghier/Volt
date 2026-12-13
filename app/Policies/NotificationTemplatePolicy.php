<?php

declare(strict_types=1);

namespace App\Policies;

class NotificationTemplatePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'settings';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
