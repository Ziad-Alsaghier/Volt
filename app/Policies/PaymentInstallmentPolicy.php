<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Installments are money. Only the payments module may create or settle them.
 */
class PaymentInstallmentPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'payments';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    protected function ownerColumns(): array
    {
        return ['member.assigned_trainer_id'];
    }

    public function markPaid(User $user, Model $record): bool
    {
        return $user->can('payments.mark_paid')
            && $this->sameOwnerOrElevated($user, $record);
    }
}
