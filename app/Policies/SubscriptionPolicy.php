<?php

declare(strict_types=1);

namespace App\Policies;

class SubscriptionPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'subscriptions';
    }
}
