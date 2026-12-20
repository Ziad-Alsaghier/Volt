<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MemberFollowupPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_followups';
    }

    protected function ownerColumns(): array
    {
        return ['owner_id', 'created_by'];
    }

    public function close(User $user, Model $record): bool
    {
        return $user->can('member_followups.close')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function assign(User $user, Model $record): bool
    {
        return $user->can('member_followups.assign')
            && $this->sameBranchOrGlobal($user, $record)
            && $this->sameOwnerOrElevated($user, $record);
    }
}
