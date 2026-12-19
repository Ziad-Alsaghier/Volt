<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'payments';
    }

    protected function ownerColumns(): array
    {
        return ['subscription.sales_owner_id', 'subscription.created_by'];
    }

    public function markPaid(User $user, Model $record): bool
    {
        return $user->can('payments.mark_paid') && $this->sameBranchOrGlobal($user, $record);
    }

    public function refund(User $user, Model $record): bool
    {
        return $user->can('payments.refund') && $this->sameBranchOrGlobal($user, $record);
    }
}
