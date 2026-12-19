<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CheckInPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'checkins';
    }

    public function override(User $user, ?Model $record = null): bool
    {
        if (! $user->can('checkins.override') && ! $user->can('front_desk.override')) {
            return false;
        }

        if ($record !== null) {
            return $this->sameBranchOrGlobal($user, $record);
        }

        return true;
    }
}
