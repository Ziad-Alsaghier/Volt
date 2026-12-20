<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FollowupState;
use App\Models\Member;
use App\Models\MemberFollowup;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Every write to a follow-up goes through here so the state machine, the owner
 * default and the audit trail stay in one place - the panel is not the only caller.
 */
class MemberFollowupService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Member $member, array $data, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'create', MemberFollowup::class);

        $validated = Validator::make($data, [
            'subject' => ['required', 'string', 'max:160'],
            'due_at' => ['required', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'member_call_id' => ['nullable', 'integer', 'exists:member_calls,id'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'state' => ['nullable', Rule::enum(FollowupState::class)],
        ])->validate();

        $ownerId = $validated['owner_id'] ?? $member->sales_owner_id ?? $actor?->id;

        return DB::transaction(function () use ($member, $validated, $ownerId, $actor): MemberFollowup {
            $followup = MemberFollowup::query()->create([
                'member_id' => $member->id,
                'branch_id' => $member->branch_id,
                'member_call_id' => $validated['member_call_id'] ?? null,
                'owner_id' => $ownerId,
                'created_by' => $actor?->id,
                'subject' => $validated['subject'],
                'notes' => $validated['notes'] ?? null,
                'due_at' => Carbon::parse($validated['due_at']),
                'state' => $validated['state'] ?? FollowupState::Open->value,
            ]);

            return $followup->fresh(['owner', 'member', 'call']);
        }, attempts: 3);
    }

    /**
     * Editing the subject, due date, owner or notes of a live follow-up.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(MemberFollowup $followup, array $data, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'update', $followup);
        $this->guardActive($followup);

        $validated = Validator::make($data, [
            'subject' => ['required', 'string', 'max:160'],
            'due_at' => ['required', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ])->validate();

        $followup->update([
            'subject' => $validated['subject'],
            'due_at' => Carbon::parse($validated['due_at']),
            'owner_id' => $validated['owner_id'] ?? $followup->owner_id,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $followup->fresh(['owner', 'member']);
    }

    public function complete(MemberFollowup $followup, ?string $outcomeNote = null, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'close', $followup);
        $this->guardActive($followup);

        $note = filled($outcomeNote) ? (string) $outcomeNote : $followup->outcome_note;

        $followup->update([
            'state' => FollowupState::Done,
            'closed_at' => now(),
            'closed_by' => $actor?->id,
            'outcome_note' => $note,
        ]);

        return $followup->fresh(['owner', 'closedBy']);
    }

    public function snooze(MemberFollowup $followup, CarbonInterface|string $newDueAt, ?string $reason = null, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'close', $followup);
        $this->guardActive($followup);

        $validated = Validator::make(['due_at' => $newDueAt], [
            'due_at' => ['required', 'date'],
        ])->validate();

        $followup->update([
            'state' => FollowupState::Snoozed,
            'due_at' => Carbon::parse($validated['due_at']),
            'outcome_note' => filled($reason) ? (string) $reason : $followup->outcome_note,
        ]);

        return $followup->fresh(['owner']);
    }

    public function cancel(MemberFollowup $followup, ?string $reason = null, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'close', $followup);
        $this->guardActive($followup);

        $followup->update([
            'state' => FollowupState::Cancelled,
            'closed_at' => now(),
            'closed_by' => $actor?->id,
            'outcome_note' => filled($reason) ? (string) $reason : $followup->outcome_note,
        ]);

        return $followup->fresh(['owner', 'closedBy']);
    }

    public function reassign(MemberFollowup $followup, ?User $owner, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'assign', $followup);
        $this->guardActive($followup);

        $followup->update(['owner_id' => $owner?->id]);

        return $followup->fresh(['owner']);
    }

    /**
     * Re-opening is deliberately allowed for a done or cancelled follow-up: the member
     * called back and the desk needs the item live again.
     */
    public function reopen(MemberFollowup $followup, ?User $actor = null): MemberFollowup
    {
        $this->authorize($actor, 'update', $followup);

        if ($followup->isActive()) {
            return $followup;
        }

        $followup->update([
            'state' => FollowupState::Open,
            'closed_at' => null,
            'closed_by' => null,
        ]);

        return $followup->fresh(['owner']);
    }

    private function authorize(?User $actor, string $ability, mixed $target): void
    {
        $user = $actor ?? auth()->user();

        if ($user === null) {
            return;
        }

        abort_unless($user->can($ability, $target), 403);
    }

    /**
     * A closed follow-up is history: mutating it would rewrite what happened.
     */
    private function guardActive(MemberFollowup $followup): void
    {
        if (! $followup->isActive()) {
            throw ValidationException::withMessages([
                'state' => __('followups.messages.closed_guard'),
            ]);
        }
    }
}
