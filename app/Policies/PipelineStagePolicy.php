<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pipeline stages are CRM configuration; they change only through
 * `pipelines.manage_stages`.
 */
class PipelineStagePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'pipelines';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('pipelines.manage_stages');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('pipelines.manage_stages');
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('pipelines.manage_stages');
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->can('pipelines.manage_stages');
    }
}
