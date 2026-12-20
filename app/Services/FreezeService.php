<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\FreezeImpact;
use App\Enums\FreezeStatus;
use App\Enums\SubscriptionStatus;
use App\Events\FreezeStateChanged;
use App\Models\Freeze;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FreezeService
{
    public function __construct(
        private readonly FreezePolicyResolver $policyResolver,
        private readonly SubscriptionService $subscriptionService,
        private readonly MemberAddonService $memberAddonService,
    ) {}

    public function previewImpact(
        Subscription $subscription,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        string $reason = 'travel',
    ): FreezeImpact {
        $subscription->loadMissing('plan');
        $policy = $this->policyResolver->resolve($subscription->plan, $subscription->branch_id);
        $errors = [];

        if (! $policy['allowed']) {
            $errors[] = __('freeze.errors.not_allowed');
        }

        if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)) {
            $errors[] = __('freeze.errors.subscription_not_freezable');
        }

        $days = (int) $startsAt->startOfDay()->diffInDays($endsAt->startOfDay(), false);
        if ($days <= 0) {
            $errors[] = __('freeze.errors.invalid_range');
            $days = 0;
        }

        $noticeDays = (int) $policy['notice_days'];
        if ($noticeDays > 0 && $startsAt->startOfDay()->lt(CarbonImmutable::today()->addDays($noticeDays))) {
            $errors[] = __('freeze.errors.notice_required', ['days' => $noticeDays]);
        }

        if ($days > 0 && $days < (int) $policy['min_days']) {
            $errors[] = __('freeze.errors.below_min_days', ['min' => $policy['min_days']]);
        }

        if ($days > (int) $policy['max_days_per_freeze']) {
            $errors[] = __('freeze.errors.above_max_days', ['max' => $policy['max_days_per_freeze']]);
        }

        $existingFreezes = Freeze::query()
            ->where('subscription_id', $subscription->id)
            ->whereIn('status', [FreezeStatus::Pending, FreezeStatus::Scheduled, FreezeStatus::Active, FreezeStatus::Completed])
            ->orderByDesc('ends_at')
            ->get();

        // Overlap guard against pending/scheduled/active freezes
        if ($days > 0) {
            $reqStart = $startsAt->startOfDay();
            $reqEnd = $endsAt->startOfDay();
            $hasOverlap = $existingFreezes
                ->whereIn('status', [FreezeStatus::Pending, FreezeStatus::Scheduled, FreezeStatus::Active])
                ->contains(static function (Freeze $existing) use ($reqStart, $reqEnd): bool {
                    $exStart = CarbonImmutable::instance($existing->starts_at)->startOfDay();
                    $exEnd = CarbonImmutable::instance($existing->ends_at)->startOfDay();

                    return $exStart->lte($reqEnd) && $exEnd->gte($reqStart);
                });

            if ($hasOverlap) {
                $errors[] = __('freeze.errors.overlapping_freeze');
            }
        }

        $gapDays = (int) $policy['gap_between_freezes_days'];
        $lastFreeze = $existingFreezes->first();
        if ($lastFreeze !== null && $gapDays > 0 && $startsAt->startOfDay()->lt(CarbonImmutable::instance($lastFreeze->ends_at)->addDays($gapDays))) {
            $errors[] = __('freeze.errors.gap_required', ['days' => $gapDays]);
        }

        $usedDays = (int) $existingFreezes->sum(fn (Freeze $f): int => max(0, $f->days - $f->early_unfreeze_days_returned));
        $maxTotalDays = (int) $policy['max_total_days'];

        if (($usedDays + $days) > $maxTotalDays) {
            $errors[] = __('freeze.errors.exceeds_total_quota', ['remaining' => max(0, $maxTotalDays - $usedDays)]);
        }

        $usedCount = $existingFreezes->count();
        $maxCount = (int) $policy['max_count'];

        if ($usedCount >= $maxCount) {
            $errors[] = __('freeze.errors.exceeds_max_count', ['max' => $maxCount]);
        }

        $waiveReasons = (array) $policy['waive_fee_reasons'];
        $feeWaived = in_array($reason, $waiveReasons, true);
        $feeHalalas = $feeWaived ? 0 : (int) $policy['fee_amount'];

        $currentEndsAt = $subscription->ends_at !== null ? CarbonImmutable::instance($subscription->ends_at) : null;
        $projectedEndsAt = $currentEndsAt?->addDays($days);

        return new FreezeImpact(
            eligible: $errors === [],
            allowed: (bool) $policy['allowed'],
            requestedDays: $days,
            usedDays: $usedDays,
            maxTotalDays: $maxTotalDays,
            remainingDaysAfter: max(0, $maxTotalDays - ($usedDays + $days)),
            usedCount: $usedCount,
            maxCount: $maxCount,
            remainingCountAfter: max(0, $maxCount - ($usedCount + 1)),
            feeHalalas: $feeHalalas,
            feeWaived: $feeWaived,
            currentEndsAt: $currentEndsAt,
            projectedEndsAt: $projectedEndsAt,
            requiresApproval: (bool) $policy['requires_approval'],
            requiresAttachment: in_array($reason, (array) $policy['require_attachment_for'], true),
            errors: $errors,
        );
    }

    public function request(
        Subscription $subscription,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        string $reason,
        ?string $notes = null,
    ): Freeze {
        return DB::transaction(function () use ($subscription, $startsAt, $endsAt, $reason, $notes): Freeze {
            $subscription = Subscription::query()->with('plan')->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $impact = $this->previewImpact($subscription, $startsAt, $endsAt, $reason);

            if (! $impact->eligible) {
                throw new InvalidArgumentException(implode(' ', $impact->errors));
            }

            $status = $impact->requiresApproval
                ? FreezeStatus::Pending
                : ($startsAt->isFuture() ? FreezeStatus::Scheduled : FreezeStatus::Active);

            $freeze = Freeze::query()->create([
                'subscription_id' => $subscription->id,
                'member_id' => $subscription->member_id,
                'branch_id' => $subscription->branch_id,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'days' => $impact->requestedDays,
                'reason' => $reason,
                'notes' => $notes,
                'status' => $status,
                'fee_halalas' => $impact->feeHalalas,
                'fee_waived' => $impact->feeWaived,
            ]);

            if ($status === FreezeStatus::Active) {
                $this->activateLocked($freeze, $subscription);
                event(new FreezeStateChanged($freeze, 'activated'));
            } else {
                event(new FreezeStateChanged($freeze, 'requested'));
            }

            return $freeze;
        }, attempts: 3);
    }

    public function approve(Freeze $freeze): Freeze
    {
        return DB::transaction(function () use ($freeze): Freeze {
            $freeze = Freeze::query()->whereKey($freeze->id)->lockForUpdate()->firstOrFail();

            if ($freeze->status !== FreezeStatus::Pending) {
                return $freeze;
            }

            $subscription = Subscription::query()->whereKey($freeze->subscription_id)->lockForUpdate()->firstOrFail();

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)) {
                throw new InvalidArgumentException(__('freeze.errors.subscription_not_freezable'));
            }

            $startsTodayOrEarlier = $freeze->starts_at->startOfDay()->lte(now()->startOfDay());

            $freeze->update([
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'status' => $startsTodayOrEarlier ? FreezeStatus::Active : FreezeStatus::Scheduled,
            ]);

            if ($startsTodayOrEarlier) {
                $this->activateLocked($freeze, $subscription);
                event(new FreezeStateChanged($freeze, 'activated'));
            } else {
                event(new FreezeStateChanged($freeze, 'approved'));
            }

            return $freeze->refresh();
        }, attempts: 3);
    }

    public function activateScheduled(Freeze $freeze): Freeze
    {
        return DB::transaction(function () use ($freeze): Freeze {
            $freeze = Freeze::query()->whereKey($freeze->id)->lockForUpdate()->firstOrFail();

            if ($freeze->status !== FreezeStatus::Scheduled || $freeze->starts_at->startOfDay()->gt(now()->startOfDay())) {
                return $freeze;
            }

            $subscription = Subscription::query()->whereKey($freeze->subscription_id)->lockForUpdate()->firstOrFail();

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)) {
                return $freeze;
            }

            $freeze->update(['status' => FreezeStatus::Active]);
            $this->activateLocked($freeze, $subscription);
            event(new FreezeStateChanged($freeze, 'activated'));

            return $freeze->refresh();
        }, attempts: 3);
    }

    public function unfreeze(Freeze $freeze): Freeze
    {
        return DB::transaction(function () use ($freeze): Freeze {
            $freeze = Freeze::query()->whereKey($freeze->id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::query()->with('plan')->whereKey($freeze->subscription_id)->lockForUpdate()->firstOrFail();

            if ($freeze->status !== FreezeStatus::Active) {
                return $freeze;
            }

            // A freeze that starts and ends on the same day costs nothing: max(1, ...) used to charge a full day.
            $actualDays = max(0, (int) $freeze->starts_at->startOfDay()->diffInDays(now()->startOfDay(), false));
            $daysUsed = min($freeze->days, $actualDays);
            $unusedDays = max(0, $freeze->days - $daysUsed);

            $freeze->update([
                'status' => FreezeStatus::Completed,
                'unfrozen_at' => now(),
                'early_unfreeze_days_returned' => $unusedDays,
            ]);

            $newEndsAt = $subscription->ends_at?->copy()->addDays($daysUsed);
            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'ends_at' => $newEndsAt,
            ]);

            $this->subscriptionService->syncStatus($subscription->fresh('plan'));
            $this->memberAddonService->unfreezeForSubscription($subscription, $daysUsed);
            event(new FreezeStateChanged($freeze, 'unfrozen'));

            return $freeze->refresh();
        }, attempts: 3);
    }

    public function reject(Freeze $freeze, ?string $reasonNote = null): Freeze
    {
        return DB::transaction(function () use ($freeze, $reasonNote): Freeze {
            $freeze = Freeze::query()->whereKey($freeze->id)->lockForUpdate()->firstOrFail();

            if ($freeze->status !== FreezeStatus::Pending) {
                return $freeze;
            }

            $freeze->update([
                'status' => FreezeStatus::Rejected,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'notes' => filled($reasonNote) ? trim(($freeze->notes ?? '')."\nRejected: {$reasonNote}") : $freeze->notes,
            ]);

            event(new FreezeStateChanged($freeze, 'rejected'));

            return $freeze->refresh();
        }, attempts: 3);
    }

    private function activateLocked(Freeze $freeze, Subscription $subscription): void
    {
        $subscription->update(['status' => SubscriptionStatus::Frozen]);
        $this->subscriptionService->resyncMemberStatus($subscription->member_id);
        $this->memberAddonService->freezeForSubscription($subscription);
    }
}
