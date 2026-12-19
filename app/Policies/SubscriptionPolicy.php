<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'subscriptions';
    }

    protected function ownerColumns(): array
    {
        return ['sales_owner_id', 'created_by'];
    }

    public function renew(User $user, Model $record): bool
    {
        return $user->can('subscriptions.renew')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function extend(User $user, Model $record): bool
    {
        return $user->can('subscriptions.extend') && $this->sameBranchOrGlobal($user, $record);
    }

    public function cancel(User $user, Model $record): bool
    {
        return $user->can('subscriptions.cancel') && $this->sameBranchOrGlobal($user, $record);
    }
}
