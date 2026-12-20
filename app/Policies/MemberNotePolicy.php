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

    /**
     * A note is editable by the person who wrote it, or by a manager holding
     * member_notes.manage_all. Holding member_notes.update alone is not enough.
     */
    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->isAuthorOrManager($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && $this->isAuthorOrManager($user, $record);
    }

    public function isAuthorOrManager(User $user, Model $record): bool
    {
        if ($user->can('member_notes.manage_all')) {
            return true;
        }

        $authorId = $record->getAttribute('author_id');

        return $authorId !== null && (int) $authorId === (int) $user->id;
    }
}
