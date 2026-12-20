<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The add-on session ledger. Rows are written only by MemberAddonService, so
 * there is no create/update/delete path here: a session is deducted through
 * `member_addons.deduct` and returned through `member_addons.reverse`.
 */
class MemberAddonUsagePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_addons';
    }

    protected function ownerColumns(): array
    {
        return ['member.assigned_trainer_id', 'performed_by'];
    }

    public function create(User $user): bool
    {
        return $user->can('member_addons.deduct');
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

    public function reverse(User $user, Model $record): bool
    {
        return $user->can('member_addons.reverse')
            && $this->sameBranchOrGlobal($user, $record);
    }
}
