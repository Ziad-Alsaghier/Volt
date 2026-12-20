<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MemberPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'members';
    }

    protected function ownerColumns(): array
    {
        // A member belongs to their trainer and, since the follow-up work, to the
        // sales person who owns the account. Both count for `.view_own` isolation.
        return ['assigned_trainer_id', 'sales_owner_id'];
    }

    public function block(User $user, Model $record): bool
    {
        return $user->can('members.block') && $this->sameBranchOrGlobal($user, $record);
    }

    public function unblock(User $user, Model $record): bool
    {
        return $user->can('members.unblock') && $this->sameBranchOrGlobal($user, $record);
    }

    /**
     * Handing a member over to another sales person. The select is hidden without
     * this right, and the service path is refused server-side.
     */
    public function assignSalesOwner(User $user, Model $record): bool
    {
        return $user->can('members.reassign_owner') && $this->sameBranchOrGlobal($user, $record);
    }

    public function viewSensitive(User $user, Model $record): bool
    {
        return $user->can('members.view_sensitive') && $this->sameBranchOrGlobal($user, $record);
    }
}
