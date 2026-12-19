<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Events\PaymentRecorded;
use App\Events\PaymentRefunded;
use App\Models\MemberAddon;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function recordForAddon(
        MemberAddon $memberAddon,
        int $amountHalalas,
        PaymentMethod $method,
        ?string $reference = null,
        ?User $receivedBy = null,
        ?string $notes = null,
    ): Payment {
        if ($amountHalalas <= 0) {
            throw new InvalidArgumentException(__('payments.errors.invalid_amount'));
        }

        return DB::transaction(function () use ($memberAddon, $amountHalalas, $method, $reference, $receivedBy, $notes): Payment {
            $locked = MemberAddon::query()->whereKey($memberAddon->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MemberAddonStatus::Cancelled) {
                throw new InvalidArgumentException(__('addons.errors.addon_cancelled'));
            }

            if ($locked->balance_halalas <= 0) {
                throw new InvalidArgumentException(__('payments.errors.no_balance_due'));
            }

            if ($amountHalalas > $locked->balance_halalas) {
                throw new InvalidArgumentException(__('payments.errors.exceeds_balance', [
                    'balance' => number_format($locked->balance_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م'),
                ]));
            }

            $payment = Payment::query()->create([
                'subscription_id' => $locked->subscription_id,
                'member_addon_id' => $locked->id,
                'member_id' => $locked->member_id,
                'branch_id' => $locked->branch_id,
                'amount_halalas' => $amountHalalas,
                'method' => $method,
                'status' => PaymentStatus::Paid,
                'reference' => filled($reference) ? trim($reference) : null,
                'notes' => $notes,
                'paid_at' => now(),
                'received_by' => $receivedBy?->id ?? auth()->id(),
            ]);

            $this->recalculateAddonBalance($locked);

            event(new PaymentRecorded($payment));

            return $payment->fresh();
        }, attempts: 3);
    }

    public function record(
        Subscription $subscription,
        int $amountHalalas,
        PaymentMethod $method,
        ?string $reference = null,
        ?User $receivedBy = null,
        ?string $notes = null,
    ): Payment {
        if ($amountHalalas <= 0) {
            throw new InvalidArgumentException(__('payments.errors.invalid_amount'));
        }

        return DB::transaction(function () use ($subscription, $amountHalalas, $method, $reference, $receivedBy, $notes): Payment {
            $locked = Subscription::query()->with('member')->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SubscriptionStatus::Cancelled) {
                throw new InvalidArgumentException(__('payments.errors.subscription_cancelled'));
            }

            if ($locked->balance_halalas <= 0) {
                throw new InvalidArgumentException(__('payments.errors.no_balance_due'));
            }

            if ($amountHalalas > $locked->balance_halalas) {
                throw new InvalidArgumentException(__('payments.errors.exceeds_balance', [
                    'balance' => number_format($locked->balance_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م'),
                ]));
            }

            $payment = Payment::query()->create([
                'subscription_id' => $locked->id,
                'member_id' => $locked->member_id,
                'branch_id' => $locked->branch_id,
                'amount_halalas' => $amountHalalas,
                'method' => $method,
                'status' => PaymentStatus::Paid,
                'reference' => filled($reference) ? trim($reference) : null,
                'notes' => $notes,
                'paid_at' => now(),
                'received_by' => $receivedBy?->id ?? auth()->id(),
            ]);

            $this->recalculateSubscriptionBalance($locked);

            event(new PaymentRecorded($payment));

            return $payment->fresh();
        }, attempts: 3);
    }

    public function markPaid(Payment $payment, ?User $receivedBy = null): Payment
    {
        return DB::transaction(function () use ($payment, $receivedBy): Payment {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Paid) {
                return $lockedPayment;
            }

            if ($lockedPayment->status === PaymentStatus::Refunded) {
                throw new InvalidArgumentException(__('payments.errors.already_refunded'));
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $lockedPayment->paid_at ?? now(),
                'received_by' => $lockedPayment->received_by ?? $receivedBy?->id ?? auth()->id(),
            ]);

            if ($lockedPayment->member_addon_id !== null) {
                $lockedAddon = MemberAddon::query()->whereKey($lockedPayment->member_addon_id)->lockForUpdate()->first();
                if ($lockedAddon !== null) {
                    $this->recalculateAddonBalance($lockedAddon);
                }
            } elseif ($lockedPayment->subscription_id !== null) {
                $lockedSub = Subscription::query()->whereKey($lockedPayment->subscription_id)->lockForUpdate()->first();
                if ($lockedSub !== null) {
                    $this->recalculateSubscriptionBalance($lockedSub);
                }
            }

            event(new PaymentRecorded($lockedPayment));

            return $lockedPayment->fresh();
        }, attempts: 3);
    }

    public function refund(Payment $payment, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $reason): Payment {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Paid) {
                throw new InvalidArgumentException(__('payments.errors.cannot_refund_unpaid'));
            }

            $notes = filled($reason)
                ? trim(($lockedPayment->notes ?? '')."\nRefunded: {$reason}")
                : $lockedPayment->notes;

            $lockedPayment->update([
                'status' => PaymentStatus::Refunded,
                'notes' => $notes,
            ]);

            if ($lockedPayment->member_addon_id !== null) {
                $lockedAddon = MemberAddon::query()->whereKey($lockedPayment->member_addon_id)->lockForUpdate()->first();
                if ($lockedAddon !== null) {
                    $this->recalculateAddonBalance($lockedAddon);
                }
            } elseif ($lockedPayment->subscription_id !== null) {
                $lockedSub = Subscription::query()->whereKey($lockedPayment->subscription_id)->lockForUpdate()->first();
                if ($lockedSub !== null) {
                    $this->recalculateSubscriptionBalance($lockedSub);
                }
            }

            event(new PaymentRefunded($lockedPayment));

            return $lockedPayment->fresh();
        }, attempts: 3);
    }

    private function recalculateSubscriptionBalance(Subscription $subscription): void
    {
        $totalPaid = (int) Payment::query()
            ->where('subscription_id', $subscription->id)
            ->whereNull('member_addon_id')
            ->where('status', PaymentStatus::Paid)
            ->sum('amount_halalas');

        $balance = max(0, $subscription->total_halalas - $totalPaid);
        $updates = [
            'paid_halalas' => $totalPaid,
            'balance_halalas' => $balance,
        ];

        // Auto-activate PendingPayment subscription once payment is received
        if ($subscription->status === SubscriptionStatus::PendingPayment && $totalPaid > 0) {
            $updates['status'] = ($subscription->starts_at !== null && $subscription->starts_at->isFuture())
                ? SubscriptionStatus::Queued
                : SubscriptionStatus::Active;

            if ($updates['status'] === SubscriptionStatus::Active) {
                $subscription->member()
                    ->whereNotIn('status', [MemberStatus::Blocked->value, MemberStatus::Archived->value])
                    ->update(['status' => MemberStatus::Active]);
            }
        }

        $subscription->update($updates);
    }

    private function recalculateAddonBalance(MemberAddon $addon): void
    {
        $totalPaid = (int) Payment::query()
            ->where('member_addon_id', $addon->id)
            ->where('status', PaymentStatus::Paid)
            ->sum('amount_halalas');

        $balance = max(0, $addon->total_halalas - $totalPaid);
        $updates = [
            'paid_halalas' => $totalPaid,
            'balance_halalas' => $balance,
        ];

        if ($addon->status === MemberAddonStatus::PendingPayment && $totalPaid > 0) {
            $updates['status'] = ($addon->ends_at !== null && $addon->ends_at->isPast())
                ? MemberAddonStatus::Expired
                : MemberAddonStatus::Active;
        }

        $addon->update($updates);
    }
}
