<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\MemberOwnerHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handing a member over to a sales person. The change is recorded twice on purpose:
 * the append-only history row (shown in the member timeline) and the audit trail
 * written by the Auditable trait on the member update.
 */
class MemberOwnershipService
{
    public function assign(Member $member, ?User $newOwner, ?string $reason = null, ?User $actor = null): Member
    {
        $actingUser = $actor ?? auth()->user();

        if ($actingUser !== null) {
            abort_unless($actingUser->can('assignSalesOwner', $member), 403);
        }

        if ($newOwner !== null && ! $this->isSalesStaff($newOwner)) {
            throw ValidationException::withMessages([
                'owner_id' => __('members.profile.notifications.owner_invalid'),
            ]);
        }

        if ((int) $member->sales_owner_id === (int) $newOwner?->id) {
            return $member;
        }

        return DB::transaction(function () use ($member, $newOwner, $reason, $actor): Member {
            $fromId = $member->sales_owner_id;

            $member->update(['sales_owner_id' => $newOwner?->id]);

            MemberOwnerHistory::query()->create([
                'member_id' => $member->id,
                'from_user_id' => $fromId,
                'to_user_id' => $newOwner?->id,
                'reason' => filled($reason) ? (string) $reason : null,
                'changed_by' => $actor?->id,
                'created_at' => now(),
            ]);

            return $member->fresh(['salesOwner']);
        }, attempts: 3);
    }

    public function isSalesStaff(User $user): bool
    {
        return $user->hasAnyRole(User::SALES_ROLES);
    }
}
