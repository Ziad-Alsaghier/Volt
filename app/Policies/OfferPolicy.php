<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OfferPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'offers';
    }

    protected function ownerColumns(): array
    {
        return ['created_by'];
    }

    public function approve(User $user, Model $record): bool
    {
        return $user->can('offers.approve') && $this->sameBranchOrGlobal($user, $record);
    }

    public function reject(User $user, Model $record): bool
    {
        return $user->can('offers.reject') && $this->sameBranchOrGlobal($user, $record);
    }
}
