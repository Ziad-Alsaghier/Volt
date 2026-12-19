<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class FreezePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'freezes';
    }

    protected function ownerColumns(): array
    {
        return ['approved_by'];
    }

    public function approve(User $user, Model $record): bool
    {
        return $user->can('freezes.approve') && $this->sameBranchOrGlobal($user, $record);
    }

    public function reject(User $user, Model $record): bool
    {
        return $user->can('freezes.reject') && $this->sameBranchOrGlobal($user, $record);
    }

    public function unfreeze(User $user, Model $record): bool
    {
        return $user->can('freezes.unfreeze') && $this->sameBranchOrGlobal($user, $record);
    }
}
