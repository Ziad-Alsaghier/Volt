<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Member ownership history is append-only: the ownership service writes it, nobody edits it.
 */
class MemberOwnerHistoryPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'members';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    protected function ownerColumns(): array
    {
        return ['member.sales_owner_id'];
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
