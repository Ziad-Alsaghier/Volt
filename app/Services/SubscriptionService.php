<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DurationUnit;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StartRule;
use App\Enums\SubscriptionStatus;
use App\Events\PaymentRecorded;
use App\Events\SubscriptionCancelled;
use App\Events\SubscriptionCreated;
use App\Events\SubscriptionExtended;
use App\Events\SubscriptionStatusChanged;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubscriptionService
{
    public function calculateEndDate(Plan $plan, CarbonImmutable $startsAt): CarbonImmutable
    {
        return match ($plan->duration_unit) {
            DurationUnit::Days => $startsAt->addDays($plan->duration_value),
            DurationUnit::Weeks => $startsAt->addWeeks($plan->duration_value),
            DurationUnit::Months => $startsAt->addMonths($plan->duration_value),
            DurationUnit::Years => $startsAt->addYears($plan->duration_value),
        };
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function create(Member $member, Plan $plan, array $options = []): Subscription
    {
        return DB::transaction(function () use ($member, $plan, $options): Subscription {
            $member = Member::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();

            $grossHalalas = $plan->price_halalas + $plan->joining_fee_halalas;
            $rawDiscount = (int) ($options['discount_halalas'] ?? 0);
            if ($rawDiscount < 0 || $rawDiscount > $grossHalalas) {
                throw new InvalidArgumentException(__('subscriptions.errors.invalid_discount'));
            }

            $discountHalalas = $rawDiscount;
            $subtotal = max(0, $grossHalalas - $discountHalalas);
            $taxRate = (float) ($options['tax_rate'] ?? $plan->tax_rate ?? config('volt.vat_rate', 15.0));
            $taxHalalas = (int) round($subtotal * ($taxRate / 100));
            $totalHalalas = $subtotal + $taxHalalas;
            $paidHalalas = max(0, min($totalHalalas, (int) ($options['paid_halalas'] ?? $totalHalalas)));
            $balanceHalalas = max(0, $totalHalalas - $paidHalalas);

            $startRule = $options['start_rule'] ?? $plan->start_rule;
            $startsAt = isset($options['starts_at'])
                ? CarbonImmutable::parse($options['starts_at'])
                : ($startRule === StartRule::OnFirstCheckIn ? null : CarbonImmutable::now());

            $endsAt = $startsAt !== null ? $this->calculateEndDate($plan, $startsAt) : null;

            $status = match (true) {
                $paidHalalas === 0 && $totalHalalas > 0 => SubscriptionStatus::PendingPayment,
                $startsAt !== null && $startsAt->isFuture() => SubscriptionStatus::Queued,
                default => SubscriptionStatus::Active,
            };

            $subscription = Subscription::query()->create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'branch_id' => (int) ($options['branch_id'] ?? $member->branch_id),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'original_ends_at' => $endsAt,
                'status' => $status,
                'price_snapshot_halalas' => $plan->price_halalas,
                'discount_halalas' => $discountHalalas,
                'tax_halalas' => $taxHalalas,
                'total_halalas' => $totalHalalas,
                'paid_halalas' => $paidHalalas,
                'balance_halalas' => $balanceHalalas,
                'sessions_total' => $plan->sessions_count,
                'sessions_used' => 0,
                'invitations_total' => (int) $plan->invitations_count,
                'invitations_used' => 0,
                'auto_renew' => (bool) ($options['auto_renew'] ?? false),
                'created_by' => $options['created_by'] ?? auth()->id(),
            ]);

            if ($paidHalalas > 0) {
                $initialPayment = Payment::query()->create([
                    'subscription_id' => $subscription->id,
                    'member_id' => $member->id,
                    'branch_id' => $subscription->branch_id,
                    'amount_halalas' => $paidHalalas,
                    'method' => $options['payment_method'] ?? PaymentMethod::Mada,
                    'status' => PaymentStatus::Paid,
                    'reference' => $options['payment_reference'] ?? null,
                    'paid_at' => now(),
                    'received_by' => $options['created_by'] ?? auth()->id(),
                ]);

                event(new PaymentRecorded($initialPayment));
            }

            if ($status === SubscriptionStatus::Active && $member->status !== MemberStatus::Blocked) {
                $member->update(['status' => MemberStatus::Active]);
            }

            event(new SubscriptionCreated($subscription));

            return $subscription;
        }, attempts: 3);
    }

    public function cancel(Subscription $subscription, string $reason): Subscription
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException(__('subscriptions.errors.cancel_reason_required'));
        }

        return DB::transaction(function () use ($subscription, $cleanReason): Subscription {
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SubscriptionStatus::Cancelled) {
                return $locked;
            }

            $locked->update([
                'status' => SubscriptionStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_reason' => $cleanReason,
            ]);

            // Cancel any pending, scheduled, or active freezes attached to this subscription
            Freeze::query()
                ->where('subscription_id', $locked->id)
                ->whereIn('status', [FreezeStatus::Pending, FreezeStatus::Scheduled, FreezeStatus::Active])
                ->update(['status' => FreezeStatus::Cancelled]);

            $this->resyncMemberStatus($locked->member_id);

            event(new SubscriptionCancelled($locked, $cleanReason));

            return $locked->refresh();
        }, attempts: 3);
    }

    public function extend(Subscription $subscription, int $days): Subscription
    {
        if ($days < 1 || $days > 365) {
            throw new InvalidArgumentException(__('subscriptions.errors.invalid_extend_days'));
        }

        return DB::transaction(function () use ($subscription, $days): Subscription {
            $locked = Subscription::query()->with('plan')->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SubscriptionStatus::Cancelled) {
                throw new InvalidArgumentException(__('subscriptions.errors.cannot_extend_cancelled'));
            }

            $base = ($locked->ends_at !== null && $locked->ends_at->isFuture())
                ? $locked->ends_at->copy()
                : now();

            $locked->update([
                'ends_at' => $base->addDays($days),
            ]);

            event(new SubscriptionExtended($locked, $days));

            return $this->syncStatus($locked->fresh('plan'));
        }, attempts: 3);
    }

    public function syncStatus(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription): Subscription {
            $locked = Subscription::query()->with('plan')->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [SubscriptionStatus::Cancelled, SubscriptionStatus::Frozen, SubscriptionStatus::PendingPayment], true)) {
                return $locked;
            }

            $now = now();

            if ($locked->status === SubscriptionStatus::Queued) {
                if ($locked->starts_at !== null && $locked->starts_at->lte($now)) {
                    $previous = $locked->status;
                    $locked->update(['status' => SubscriptionStatus::Active]);
                    event(new SubscriptionStatusChanged($locked, $previous, SubscriptionStatus::Active));
                    $this->resyncMemberStatus($locked->member_id);
                } else {
                    return $locked;
                }
            }

            $expiringDays = (int) config('volt-subscription.expiring_soon_days', 7);
            $graceDays = (int) ($locked->plan?->grace_days ?? config('volt-subscription.grace_period_days', 3));

            if ($locked->ends_at === null) {
                return $locked;
            }

            $newStatus = match (true) {
                $locked->ends_at->copy()->addDays($graceDays)->isPast() => SubscriptionStatus::Expired,
                $locked->ends_at->isPast() => SubscriptionStatus::Grace,
                $locked->ends_at->lte($now->copy()->addDays($expiringDays)) => SubscriptionStatus::ExpiringSoon,
                default => SubscriptionStatus::Active,
            };

            if ($locked->status !== $newStatus) {
                $previousStatus = $locked->status;
                $locked->update(['status' => $newStatus]);
                event(new SubscriptionStatusChanged($locked, $previousStatus, $newStatus));
            }

            $this->resyncMemberStatus($locked->member_id);

            return $locked->refresh();
        }, attempts: 3);
    }

    public function resyncMemberStatus(int $memberId, bool $forceUnblock = false): void
    {
        $member = Member::query()->whereKey($memberId)->lockForUpdate()->first();
        if ($member === null || $member->status === MemberStatus::Archived) {
            return;
        }

        if (! $forceUnblock && $member->status === MemberStatus::Blocked) {
            return;
        }

        $statuses = Subscription::query()
            ->where('member_id', $memberId)
            ->pluck('status')
            ->all();

        $nextStatus = match (true) {
            in_array(SubscriptionStatus::Active, $statuses, true) => MemberStatus::Active,
            in_array(SubscriptionStatus::ExpiringSoon, $statuses, true),
            in_array(SubscriptionStatus::Grace, $statuses, true) => MemberStatus::ExpiringSoon,
            in_array(SubscriptionStatus::Frozen, $statuses, true) => MemberStatus::Frozen,
            default => MemberStatus::Expired,
        };

        if ($member->status !== $nextStatus) {
            $member->update(['status' => $nextStatus]);
        }
    }
}
