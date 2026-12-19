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
        return ['assigned_trainer_id'];
    }

    public function block(User $user, Model $record): bool
    {
        return $user->can('members.block') && $this->sameBranchOrGlobal($user, $record);
    }

    public function unblock(User $user, Model $record): bool
    {
        return $user->can('members.unblock') && $this->sameBranchOrGlobal($user, $record);
    }

    public function viewSensitive(User $user, Model $record): bool
    {
        return $user->can('members.view_sensitive') && $this->sameBranchOrGlobal($user, $record);
    }
}
