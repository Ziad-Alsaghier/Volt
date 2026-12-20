<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Logging a call is the receptionist's main flow: one submit records the call and,
 * when the member could not be reached, schedules the follow-up in the same step.
 */
class MemberCallService
{
    public function __construct(private readonly MemberFollowupService $followups) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function log(Member $member, array $data, ?User $actor = null): MemberCall
    {
        $this->authorize($actor, 'create', MemberCall::class);

        $validated = Validator::make($data, [
            'direction' => ['required', Rule::enum(CallDirection::class)],
            'outcome' => ['required', Rule::enum(CallOutcome::class)],
            'subject' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'called_at' => ['nullable', 'date'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'create_followup' => ['nullable', 'boolean'],
            'followup_due_at' => ['nullable', 'date'],
            'followup_owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'followup_subject' => ['nullable', 'string', 'max:160'],
        ])->validate();

        return DB::transaction(function () use ($member, $validated, $actor): MemberCall {
            $call = MemberCall::query()->create([
                'member_id' => $member->id,
                'branch_id' => $member->branch_id,
                'staff_id' => $validated['staff_id'] ?? $actor?->id,
                'logged_by_id' => $actor?->id,
                'direction' => $validated['direction'],
                'outcome' => $validated['outcome'],
                'duration_seconds' => (int) ($validated['duration_seconds'] ?? 0),
                'subject' => $validated['subject'],
                'notes' => $validated['notes'] ?? null,
                'called_at' => isset($validated['called_at']) && filled($validated['called_at'])
                    ? Carbon::parse($validated['called_at'])
                    : now(),
            ]);

            if (! empty($validated['create_followup'])) {
                $this->followups->create($member, [
                    'subject' => filled($validated['followup_subject'] ?? null)
                        ? $validated['followup_subject']
                        : $validated['subject'],
                    'due_at' => filled($validated['followup_due_at'] ?? null)
                        ? $validated['followup_due_at']
                        : today()->addDay()->setTime(10, 0),
                    'owner_id' => $validated['followup_owner_id'] ?? null,
                    'member_call_id' => $call->id,
                    'notes' => null,
                ], $actor);
            }

            return $call->fresh(['member', 'staff', 'loggedBy']);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MemberCall $call, array $data, ?User $actor = null): MemberCall
    {
        $this->authorize($actor, 'update', $call);

        $validated = Validator::make($data, [
            'direction' => ['required', Rule::enum(CallDirection::class)],
            'outcome' => ['required', Rule::enum(CallOutcome::class)],
            'subject' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'called_at' => ['nullable', 'date'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
        ])->validate();

        $call->update([
            'direction' => $validated['direction'],
            'outcome' => $validated['outcome'],
            'subject' => $validated['subject'],
            'notes' => $validated['notes'] ?? null,
            'duration_seconds' => (int) ($validated['duration_seconds'] ?? 0),
            'staff_id' => $validated['staff_id'] ?? $call->staff_id,
            'called_at' => isset($validated['called_at']) && filled($validated['called_at'])
                ? Carbon::parse($validated['called_at'])
                : $call->called_at,
        ]);

        return $call->fresh(['member', 'staff', 'loggedBy']);
    }

    /**
     * The service is the authority boundary: the panel's visible/hidden state is not
     * a control, so every write checks the policy for the acting user.
     */
    private function authorize(?User $actor, string $ability, mixed $target): void
    {
        $user = $actor ?? auth()->user();

        if ($user === null) {
            return;
        }

        abort_unless($user->can($ability, $target), 403);
    }
}
