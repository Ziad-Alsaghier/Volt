<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MemberAddonUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MemberAddonPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_addons';
    }

    protected function ownerColumns(): array
    {
        return ['trainer_id', 'created_by'];
    }

    public function deduct(User $user, Model $record): bool
    {
        return ($user->isOwnerOrSuperAdmin() || $user->can('member_addons.deduct'))
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function reverse(User $user, Model $record): bool
    {
        return ($user->isOwnerOrSuperAdmin() || $user->can('member_addons.reverse'))
            && $this->sameBranchOrGlobal($user, $record);
    }

    public function renew(User $user, Model $record): bool
    {
        return ($user->isOwnerOrSuperAdmin() || $user->can('member_addons.renew'))
            && $this->sameBranchOrGlobal($user, $record);
    }

    public function cancel(User $user, Model $record): bool
    {
        return ($user->isOwnerOrSuperAdmin() || $user->can('member_addons.cancel'))
            && $this->sameBranchOrGlobal($user, $record);
    }

    /**
     * Receptionist may return a session deducted TODAY without a manager PIN.
     * Any older deduction requires explicit `member_addons.reverse` (or manager PIN verification).
     */
    public function reverseUsageWithoutPin(User $user, Model $record, MemberAddonUsage $usage): bool
    {
        if (! $this->sameBranchOrGlobal($user, $record)) {
            return false;
        }

        if ($user->isOwnerOrSuperAdmin() || $user->can('member_addons.reverse')) {
            return true;
        }

        return $user->can('member_addons.deduct')
            && $usage->used_at !== null
            && $usage->used_at->isToday();
    }

    public function canInitiateReturn(User $user, Model $record): bool
    {
        return $this->reverse($user, $record) || $this->deduct($user, $record);
    }
}
