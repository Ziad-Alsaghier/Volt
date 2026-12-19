<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class BaseVoltPolicy
{
    abstract protected function module(): string;

    protected function enforcesBranchScope(): bool
    {
        return true;
    }

    public function viewAny(User $user): bool
    {
        return $user->can($this->module().'.view');
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can($this->module().'.view') && $this->sameBranchOrGlobal($user, $record);
    }

    public function create(User $user): bool
    {
        return $user->can($this->module().'.create');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can($this->module().'.update') && $this->sameBranchOrGlobal($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can($this->module().'.delete') && $this->sameBranchOrGlobal($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->can($this->module().'.delete') && $this->sameBranchOrGlobal($user, $record);
    }

    protected function sameBranchOrGlobal(User $user, Model $record): bool
    {
        if (! $this->enforcesBranchScope() || $user->hasAnyRole(['Super Admin', 'Owner'])) {
            return true;
        }

        $recordBranchId = $record->getAttribute('branch_id');

        if ($recordBranchId === null) {
            return true;
        }

        if ($user->branch_id === null) {
            return false;
        }

        return (int) $user->branch_id === (int) $recordBranchId;
    }
}
