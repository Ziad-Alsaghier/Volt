<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lead ownership history is append-only: services write it, nobody edits it.
 */
class LeadOwnerHistoryPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'leads';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    protected function ownerColumns(): array
    {
        return ['lead.owner_id'];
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
