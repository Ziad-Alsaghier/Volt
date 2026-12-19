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

    /**
     * Columns that denote record ownership for `.view_own` isolation.
     *
     * @return list<string>
     */
    protected function ownerColumns(): array
    {
        return [];
    }

    public function viewAny(User $user): bool
    {
        $module = $this->module();

        return $user->can("{$module}.view")
            || $user->can("{$module}.view_own")
            || $user->can("{$module}.view_branch")
            || $user->can("{$module}.view_all");
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user)
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function create(User $user): bool
    {
        return $user->can($this->module().'.create');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can($this->module().'.update')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can($this->module().'.delete')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }

    public function export(User $user): bool
    {
        return $user->can($this->module().'.export');
    }

    public function print(User $user, ?Model $record = null): bool
    {
        if (! $user->can($this->module().'.print')) {
            return false;
        }

        if ($record !== null) {
            return $this->sameBranchOrGlobal($user, $record)
                && $this->sameOwnerOrElevated($user, $record);
        }

        return true;
    }

    protected function sameBranchOrGlobal(User $user, Model $record): bool
    {
        if (! $this->enforcesBranchScope() || $user->canViewAllBranches()) {
            return true;
        }

        $scope = $user->resolveModuleScope($this->module());
        if ($scope === 'all') {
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

    protected function sameOwnerOrElevated(User $user, Model $record): bool
    {
        $ownerCols = $this->ownerColumns();
        if ($ownerCols === []) {
            return true;
        }

        $scope = $user->resolveModuleScope($this->module());
        if (in_array($scope, ['all', 'branch'], true)) {
            return true;
        }

        if ($scope !== 'own') {
            return false;
        }

        $userId = (int) $user->id;

        foreach ($ownerCols as $column) {
            if (str_contains($column, '.')) {
                [$relation, $relColumn] = explode('.', $column, 2);
                $related = $record->getRelationValue($relation);
                if ($related !== null && (int) $related->getAttribute($relColumn) === $userId) {
                    return true;
                }
            } elseif ((int) $record->getAttribute($column) === $userId) {
                return true;
            }
        }

        return false;
    }
}
