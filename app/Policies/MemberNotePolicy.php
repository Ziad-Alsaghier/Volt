<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MemberNotePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_notes';
    }

    protected function ownerColumns(): array
    {
        return ['author_id'];
    }

    public function pin(User $user, Model $record): bool
    {
        return $user->can('member_notes.pin') && $this->sameBranchOrGlobal($user, $record);
    }
}
