<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CashRegisterPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'cash_registers';
    }

    protected function ownerColumns(): array
    {
        return ['opened_by', 'closed_by'];
    }

    public function close(User $user, Model $record): bool
    {
        return $user->can('cash_registers.close')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }
}
