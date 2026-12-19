<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LeadPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'leads';
    }

    protected function ownerColumns(): array
    {
        return ['owner_id', 'created_by'];
    }

    public function assign(User $user, Model $record): bool
    {
        return $user->can('leads.assign')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function convert(User $user, Model $record): bool
    {
        return $user->can('leads.convert')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function logActivity(User $user, Model $record): bool
    {
        return $user->can('leads.log_activity')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }
}
