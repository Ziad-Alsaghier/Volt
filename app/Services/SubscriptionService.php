<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DurationUnit;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StartRule;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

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

            $discountHalalas = max(0, (int) ($options['discount_halalas'] ?? 0));
            $subtotal = max(0, ($plan->price_halalas + $plan->joining_fee_halalas) - $discountHalalas);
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
                'created_by' => auth()->id(),
            ]);

            if ($paidHalalas > 0) {
                Payment::query()->create([
                    'subscription_id' => $subscription->id,
                    'member_id' => $member->id,
                    'branch_id' => $subscription->branch_id,
                    'amount_halalas' => $paidHalalas,
                    'method' => $options['payment_method'] ?? PaymentMethod::Mada,
                    'status' => PaymentStatus::Paid,
                    'reference' => $options['payment_reference'] ?? null,
                    'paid_at' => now(),
                    'received_by' => auth()->id(),
                ]);
            }

            if ($status === SubscriptionStatus::Active) {
                $member->update(['status' => MemberStatus::Active]);
            }

            return $subscription;
        }, attempts: 3);
    }

    public function syncStatus(Subscription $subscription): Subscription
    {
        if (in_array($subscription->status, [SubscriptionStatus::Cancelled, SubscriptionStatus::Frozen, SubscriptionStatus::PendingPayment], true)) {
            return $subscription;
        }

        $now = now();
        $expiringDays = (int) config('volt-subscription.expiring_soon_days', 7);
        $graceDays = (int) ($subscription->plan?->grace_days ?? config('volt-subscription.grace_period_days', 3));

        if ($subscription->ends_at === null) {
            return $subscription;
        }

        $newStatus = match (true) {
            $subscription->ends_at->copy()->addDays($graceDays)->isPast() => SubscriptionStatus::Expired,
            $subscription->ends_at->isPast() => SubscriptionStatus::Grace,
            $subscription->ends_at->lte($now->copy()->addDays($expiringDays)) => SubscriptionStatus::ExpiringSoon,
            default => SubscriptionStatus::Active,
        };

        if ($subscription->status !== $newStatus) {
            $subscription->update(['status' => $newStatus]);
            $memberStatus = match ($newStatus) {
                SubscriptionStatus::Expired => MemberStatus::Expired,
                SubscriptionStatus::ExpiringSoon, SubscriptionStatus::Grace => MemberStatus::ExpiringSoon,
                default => MemberStatus::Active,
            };
            $subscription->member()->update(['status' => $memberStatus]);
        }

        return $subscription;
    }
}
