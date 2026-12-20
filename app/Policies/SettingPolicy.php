<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Settings may be global (branch_id null) or branch-scoped. Writing requires
 * `settings.update`; there is no separate delete permission for settings.
 */
class SettingPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'settings';
    }

    public function viewAny(User $user): bool
    {
        return $user->can('settings.view') || $user->can('settings.update');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.update');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('settings.update')
            && $this->sameBranchOrGlobal($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('settings.update')
            && $this->sameBranchOrGlobal($user, $record);
    }
}
