<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AddonCategory;
use App\Enums\MemberAddonStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\MemberAddonChanged;
use App\Events\PaymentRecorded;
use App\Models\Addon;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Support\SafeHtml;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MemberAddonService
{
    /**
     * Assign/sell an Add-on (`Classes`, `Coaching`, `Nutrition`, `General`) to a member.
     *
     * @param  array<string, mixed>  $options
     */
    public function assign(Member $member, Addon $addon, array $options = []): MemberAddon
    {
        return DB::transaction(function () use ($member, $addon, $options): MemberAddon {
            $lockedMember = Member::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $lockedAddon = Addon::query()->whereKey($addon->id)->firstOrFail();

            if ($lockedMember->status === MemberStatus::Blocked) {
                throw new InvalidArgumentException(__('addons.errors.member_blocked'));
            }

            if (! $lockedAddon->is_active) {
                throw new InvalidArgumentException(__('addons.errors.addon_inactive'));
            }

            $priceHalalas = (int) ($options['price_halalas'] ?? $lockedAddon->price_halalas);
            if ($priceHalalas < 0) {
                throw new InvalidArgumentException(__('addons.errors.invalid_price'));
            }

            $discountHalalas = (int) ($options['discount_halalas'] ?? 0);
            if ($discountHalalas < 0 || $discountHalalas > $priceHalalas) {
                throw new InvalidArgumentException(__('addons.errors.invalid_discount'));
            }

            $subtotal = max(0, $priceHalalas - $discountHalalas);
            $taxRate = (float) ($options['tax_rate'] ?? config('volt.vat_rate', 15.0));
            $taxHalalas = (int) round($subtotal * ($taxRate / 100));
            $totalHalalas = $subtotal + $taxHalalas;

            $paidHalalas = array_key_exists('paid_halalas', $options)
                ? (int) $options['paid_halalas']
                : $totalHalalas;

            if ($paidHalalas < 0 || $paidHalalas > $totalHalalas) {
                throw new InvalidArgumentException(__('addons.errors.invalid_paid_amount'));
            }

            $balanceHalalas = max(0, $totalHalalas - $paidHalalas);

            $startsAt = isset($options['starts_at'])
                ? CarbonImmutable::parse($options['starts_at'])
                : CarbonImmutable::now();

            $durationDays = (int) ($options['duration_days'] ?? $lockedAddon->duration_days ?? 30);
            if ($durationDays < 1 || $durationDays > 730) {
                throw new InvalidArgumentException(__('addons.errors.invalid_duration'));
            }

            $endsAt = isset($options['ends_at'])
                ? CarbonImmutable::parse($options['ends_at'])
                : $startsAt->addDays($durationDays);

            if ($endsAt->lte($startsAt)) {
                throw new InvalidArgumentException(__('addons.errors.invalid_date_range'));
            }

            $sessionsTotal = array_key_exists('sessions_total', $options)
                ? ($options['sessions_total'] !== null ? (int) $options['sessions_total'] : null)
                : $lockedAddon->sessions_count;

            if ($sessionsTotal !== null && $sessionsTotal < 1) {
                throw new InvalidArgumentException(__('addons.errors.invalid_sessions_count'));
            }

            $subscriptionId = isset($options['subscription_id']) ? (int) $options['subscription_id'] : null;
            if ($subscriptionId !== null) {
                $ownsSub = Subscription::query()
                    ->whereKey($subscriptionId)
                    ->where('member_id', $lockedMember->id)
                    ->exists();
                if (! $ownsSub) {
                    throw new InvalidArgumentException(__('addons.errors.subscription_member_mismatch'));
                }
            }

            $status = ($paidHalalas === 0 && $totalHalalas > 0)
                ? MemberAddonStatus::PendingPayment
                : MemberAddonStatus::Active;

            $category = $lockedAddon->category instanceof AddonCategory
                ? $lockedAddon->category
                : AddonCategory::tryFrom((string) $lockedAddon->category) ?? AddonCategory::General;

            $details = array_filter(
                array_merge((array) ($lockedAddon->metadata ?? []), (array) ($options['details'] ?? [])),
                static fn (mixed $v): bool => $v !== null && $v !== '',
            );

            $memberAddon = MemberAddon::query()->create([
                'member_id' => $lockedMember->id,
                'addon_id' => $lockedAddon->id,
                'subscription_id' => $subscriptionId,
                'branch_id' => (int) ($options['branch_id'] ?? $lockedMember->branch_id),
                'trainer_id' => isset($options['trainer_id']) && filled($options['trainer_id'])
                    ? (int) $options['trainer_id']
                    : $lockedAddon->default_trainer_id,
                'category' => $category,
                'status' => $status,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'sessions_total' => $sessionsTotal,
                'price_snapshot_halalas' => $priceHalalas,
                'discount_halalas' => $discountHalalas,
                'tax_halalas' => $taxHalalas,
                'total_halalas' => $totalHalalas,
                'paid_halalas' => $paidHalalas,
                'balance_halalas' => $balanceHalalas,
                'details' => $details !== [] ? $details : null,
                'notes' => $options['notes'] ?? null,
                'created_by' => $options['created_by'] ?? auth()->id(),
            ]);

            if ($paidHalalas > 0) {
                $initialPayment = Payment::query()->create([
                    'subscription_id' => $subscriptionId,
                    'member_addon_id' => $memberAddon->id,
                    'member_id' => $lockedMember->id,
                    'branch_id' => $memberAddon->branch_id,
                    'amount_halalas' => $paidHalalas,
                    'method' => $options['payment_method'] ?? PaymentMethod::Mada,
                    'status' => PaymentStatus::Paid,
                    'reference' => $options['payment_reference'] ?? null,
                    'paid_at' => now(),
                    'received_by' => $options['created_by'] ?? auth()->id(),
                ]);

                event(new PaymentRecorded($initialPayment));
            }

            $eventAction = ($options['is_renewal'] ?? false) ? 'renewed' : 'purchased';
            event(new MemberAddonChanged($memberAddon, $eventAction, $memberAddon->remainingSessions()));

            return $memberAddon->fresh(['addon', 'trainer', 'member']);
        }, attempts: 3);
    }

    /**
     * Atomically deduct session(s) from an active MemberAddon with row locking and full audit record.
     *
     * @param  array<string, mixed>  $options
     */
    public function deduct(MemberAddon $memberAddon, int $quantity = 1, array $options = []): MemberAddonUsage
    {
        if ($quantity < 1 || $quantity > 50) {
            throw new InvalidArgumentException(__('addons.errors.invalid_deduct_quantity'));
        }

        $result = DB::transaction(function () use ($memberAddon, $quantity, $options): ?MemberAddonUsage {
            $locked = MemberAddon::query()->whereKey($memberAddon->id)->lockForUpdate()->firstOrFail();
            $member = Member::query()->whereKey($locked->member_id)->lockForUpdate()->firstOrFail();

            if ($member->status === MemberStatus::Blocked) {
                throw new InvalidArgumentException(__('addons.errors.member_blocked'));
            }

            if ($locked->status === MemberAddonStatus::PendingPayment) {
                throw new InvalidArgumentException(__('addons.errors.pending_payment'));
            }

            if ($locked->status === MemberAddonStatus::Frozen) {
                throw new InvalidArgumentException(__('addons.errors.addon_frozen'));
            }

            if ($locked->status === MemberAddonStatus::Cancelled) {
                throw new InvalidArgumentException(__('addons.errors.addon_cancelled'));
            }

            if ($locked->ends_at !== null && $locked->ends_at->isPast()) {
                // Commit Expired status cleanly instead of rolling it back by throwing inside the transaction
                $locked->update(['status' => MemberAddonStatus::Expired]);

                return null;
            }

            if ($locked->status === MemberAddonStatus::Expired) {
                throw new InvalidArgumentException(__('addons.errors.addon_expired'));
            }

            if ($locked->status === MemberAddonStatus::Completed) {
                throw new InvalidArgumentException(__('addons.errors.no_sessions_remaining'));
            }

            $remaining = $locked->remainingSessions();
            if ($remaining !== null && $remaining < $quantity) {
                throw new InvalidArgumentException(__('addons.errors.insufficient_sessions', ['remaining' => $remaining]));
            }

            $metrics = array_filter(
                (array) ($options['metrics'] ?? []),
                static fn (mixed $v): bool => $v !== null && $v !== '',
            );

            $usage = MemberAddonUsage::query()->create([
                'member_addon_id' => $locked->id,
                'member_id' => $locked->member_id,
                'branch_id' => $locked->branch_id,
                'gym_class_id' => isset($options['gym_class_id']) && filled($options['gym_class_id'])
                    ? (int) $options['gym_class_id']
                    : null,
                'performed_by' => $options['performed_by'] ?? auth()->id(),
                'quantity' => $quantity,
                'used_at' => isset($options['used_at']) ? CarbonImmutable::parse($options['used_at']) : now(),
                'notes' => filled($options['notes'] ?? null) ? SafeHtml::sanitize((string) $options['notes']) : null,
                'metrics' => $metrics !== [] ? $metrics : null,
            ]);

            $newUsed = $locked->sessions_used + $quantity;
            $updates = [];

            $newRemaining = $locked->sessions_total !== null
                ? max(0, $locked->sessions_total - $newUsed)
                : null;

            if ($newRemaining === 0) {
                $updates['status'] = MemberAddonStatus::Completed;
            }

            // Persist latest nutrition metrics snapshot on member_addon.details if provided
            if ($locked->category === AddonCategory::Nutrition && $metrics !== []) {
                $updates['details'] = array_merge((array) ($locked->details ?? []), $metrics);
            }

            $this->persistUsage($locked, $newUsed, $updates);

            event(new MemberAddonChanged($locked, 'deducted', $newRemaining));

            if ($newRemaining !== null && $newRemaining > 0 && $newRemaining <= 2) {
                event(new MemberAddonChanged($locked, 'low_balance', $newRemaining));
            }

            return $usage->fresh(['gymClass', 'performer', 'memberAddon']);
        }, attempts: 3);

        if ($result === null) {
            throw new InvalidArgumentException(__('addons.errors.addon_expired'));
        }

        return $result;
    }

    /**
     * Reverse an accidental session deduction and restore quota atomically.
     */
    public function reverseUsage(MemberAddonUsage $usage, string $reason, ?User $actor = null, ?User $approvedBy = null): MemberAddonUsage
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException(__('addons.errors.reversal_reason_required'));
        }

        return DB::transaction(function () use ($usage, $cleanReason, $actor, $approvedBy): MemberAddonUsage {
            $lockedUsage = MemberAddonUsage::query()->whereKey($usage->id)->lockForUpdate()->firstOrFail();

            if ($lockedUsage->reversed_at !== null) {
                throw new InvalidArgumentException(__('addons.errors.usage_already_reversed'));
            }

            $lockedAddon = MemberAddon::query()->whereKey($lockedUsage->member_addon_id)->lockForUpdate()->firstOrFail();

            if ($lockedAddon->status === MemberAddonStatus::Cancelled) {
                throw new InvalidArgumentException(__('addons.errors.addon_cancelled'));
            }

            $auditReason = $approvedBy !== null && $approvedBy->id !== ($actor?->id ?? auth()->id())
                ? "{$cleanReason} [PIN: {$approvedBy->name}]"
                : $cleanReason;

            $lockedUsage->update([
                'reversed_at' => now(),
                'reversed_by' => $actor?->id ?? auth()->id(),
                'reversal_reason' => mb_substr($auditReason, 0, 255),
            ]);

            $restoredUsed = max(0, $lockedAddon->sessions_used - $lockedUsage->quantity);
            $updates = [];

            // Reactivate Completed add-on when sessions are returned and expiry has not passed
            if ($lockedAddon->status === MemberAddonStatus::Completed
                && ($lockedAddon->ends_at === null || $lockedAddon->ends_at->isFuture())) {
                $updates['status'] = MemberAddonStatus::Active;
            }

            $this->persistUsage($lockedAddon, $restoredUsed, $updates);
            event(new MemberAddonChanged(
                memberAddon: $lockedAddon,
                action: 'reversed',
                remainingSessions: $lockedAddon->remainingSessions(),
                note: mb_substr($auditReason, 0, 255),
            ));

            return $lockedUsage->refresh();
        }, attempts: 3);
    }

    /**
     * Find an active manager/owner in the branch (or global) whose PIN matches.
     */
    public function verifyBranchManagerPin(int $branchId, string $pin): ?User
    {
        if (trim($pin) === '') {
            return null;
        }

        $checkInService = app(CheckInService::class);
        $managers = User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Owner', 'Branch Manager']))
            ->get();

        foreach ($managers as $manager) {
            if ($checkInService->verifyManagerPin($manager, $pin)) {
                return $manager;
            }
        }

        return null;
    }

    /**
     * Renew an existing MemberAddon, preserving trainer and type-specific profile details.
     *
     * @param  array<string, mixed>  $options
     */
    public function renew(MemberAddon $memberAddon, array $options = []): MemberAddon
    {
        $memberAddon->loadMissing(['member', 'addon']);

        $mergedOptions = array_merge([
            'subscription_id' => $options['subscription_id'] ?? $memberAddon->subscription_id,
            'branch_id' => $memberAddon->branch_id,
            'trainer_id' => $options['trainer_id'] ?? $memberAddon->trainer_id,
            'details' => array_merge((array) ($memberAddon->details ?? []), (array) ($options['details'] ?? [])),
            'is_renewal' => true,
        ], $options);

        // Start right after current active expiry if it is still in the future
        if (! isset($options['starts_at']) && $memberAddon->ends_at !== null && $memberAddon->ends_at->isFuture() && $memberAddon->status === MemberAddonStatus::Active) {
            $mergedOptions['starts_at'] = CarbonImmutable::instance($memberAddon->ends_at);
        }

        return $this->assign($memberAddon->member, $memberAddon->addon, $mergedOptions);
    }

    public function cancel(MemberAddon $memberAddon, string $reason): MemberAddon
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException(__('addons.errors.cancel_reason_required'));
        }

        return DB::transaction(function () use ($memberAddon, $cleanReason): MemberAddon {
            $locked = MemberAddon::query()->whereKey($memberAddon->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MemberAddonStatus::Cancelled) {
                return $locked;
            }

            $locked->update([
                'status' => MemberAddonStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_reason' => $cleanReason,
            ]);

            event(new MemberAddonChanged($locked, 'cancelled', $locked->remainingSessions()));

            return $locked->refresh();
        }, attempts: 3);
    }

    public function syncStatus(MemberAddon $memberAddon): MemberAddon
    {
        if (in_array($memberAddon->status, [
            MemberAddonStatus::Cancelled,
            MemberAddonStatus::PendingPayment,
            MemberAddonStatus::Frozen,
            MemberAddonStatus::Completed,
        ], true)) {
            return $memberAddon;
        }

        if ($memberAddon->ends_at !== null && $memberAddon->ends_at->isPast()) {
            $memberAddon->update(['status' => MemberAddonStatus::Expired]);
        }

        return $memberAddon->refresh();
    }

    public function freezeForSubscription(Subscription $subscription): void
    {
        MemberAddon::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', MemberAddonStatus::Active)
            ->lockForUpdate()
            ->get()
            ->each(function (MemberAddon $addon): void {
                $addon->update(['status' => MemberAddonStatus::Frozen]);
                event(new MemberAddonChanged($addon, 'frozen', $addon->remainingSessions()));
            });
    }

    public function unfreezeForSubscription(Subscription $subscription, int $daysFrozen): void
    {
        MemberAddon::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', MemberAddonStatus::Frozen)
            ->lockForUpdate()
            ->get()
            ->each(function (MemberAddon $addon) use ($daysFrozen): void {
                $newEndsAt = $addon->ends_at?->copy()->addDays(max(0, $daysFrozen));
                $addon->update([
                    'status' => MemberAddonStatus::Active,
                    'ends_at' => $newEndsAt,
                ]);
                $this->syncStatus($addon);
            });
    }

    /**
     * `sessions_used` is deliberately not mass-assignable: this service is its only
     * writer. Persist the ledger count explicitly, together with any status or
     * detail change, in the same UPDATE.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function persistUsage(MemberAddon $addon, int $sessionsUsed, array $attributes = []): void
    {
        $addon->fill($attributes);
        $addon->forceFill(['sessions_used' => $sessionsUsed])->save();
    }
}
