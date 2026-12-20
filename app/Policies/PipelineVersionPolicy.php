<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pipeline versions are an append-only snapshot log.
 */
class PipelineVersionPolicy extends BaseVoltPolicy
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
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function restore(User $user, Model $record): bool
    {
        return false;
    }
}
