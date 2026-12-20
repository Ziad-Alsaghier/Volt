<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lead activities are the CRM audit trail. Writing one requires
 * `leads.log_activity`; the record is owned by its author and the lead owner.
 */
class LeadActivityPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'leads';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }

    protected function ownerColumns(): array
    {
        return ['lead.owner_id', 'user_id'];
    }

    public function create(User $user): bool
    {
        return $user->can('leads.log_activity');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('leads.update')
            && $this->sameOwnerOrElevated($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('leads.delete')
            && $this->sameOwnerOrElevated($user, $record);
    }
}
