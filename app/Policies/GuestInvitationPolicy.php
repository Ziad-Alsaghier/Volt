<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class GuestInvitationPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'invitations';
    }

    public function redeem(User $user, Model $record): bool
    {
        return $user->can('invitations.redeem') && $this->sameBranchOrGlobal($user, $record);
    }
}
