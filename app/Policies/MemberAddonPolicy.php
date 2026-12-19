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

    public function deduct(User $user, Model $record): bool
    {
        return ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager', 'Receptionist', 'Trainer']) || $user->can('member_addons.deduct'))
            && $this->sameBranchOrGlobal($user, $record);
    }

    public function reverse(User $user, Model $record): bool
    {
        return ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->can('member_addons.reverse'))
            && $this->sameBranchOrGlobal($user, $record);
    }

    /**
     * Receptionist may return a session deducted TODAY without a manager PIN.
     * Any older deduction requires a manager/owner role (or manager PIN verification).
     */
    public function reverseUsageWithoutPin(User $user, Model $record, MemberAddonUsage $usage): bool
    {
        if (! $this->sameBranchOrGlobal($user, $record)) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->can('member_addons.reverse')) {
            return true;
        }

        return ($user->hasRole('Receptionist') || $user->can('member_addons.deduct'))
            && $usage->used_at !== null
            && $usage->used_at->isToday();
    }

    /**
     * Whether the user is allowed to attempt a session return (either directly or via manager PIN).
     */
    public function canInitiateReturn(User $user, Model $record): bool
    {
        return $this->reverse($user, $record) || $this->deduct($user, $record);
    }
}
