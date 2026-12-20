<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CheckInResult;
use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Events\CheckInCompleted;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CheckInService
{
    public function __construct(
        private readonly OccupancyService $occupancy,
        private readonly SettingsService $settings,
    ) {}

    public function attempt(
        string $identifier,
        int $branchId,
        CheckInMethod $method = CheckInMethod::Qr,
        ?User $overrideBy = null,
        ?string $overrideReason = null,
    ): CheckInResult {
        $needle = trim($identifier);
        if ($needle === '') {
            return new CheckInResult(
                status: CheckInStatus::Denied,
                reasons: [DenialReason::NoSubscription],
                message: __('checkin.member_not_found'),
            );
        }
        $nationalIdHash = hash_hmac('sha256', $needle, (string) config('app.key'));

        $memberId = Member::query()
            ->where('member_code', $needle)
            ->orWhere('phone', $needle)
            ->orWhere('national_id_hash', $nationalIdHash)
            ->value('id');

        if ($memberId === null) {
            return new CheckInResult(
                status: CheckInStatus::Denied,
                reasons: [DenialReason::NoSubscription],
                message: __('checkin.member_not_found'),
            );
        }

        // Manager override bypasses denial ONLY when authorized manager/owner supplies a reason
        $isOverridden = $overrideBy !== null
            && filled($overrideReason)
            && ($overrideBy->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $overrideBy->can('checkins.override'));

        return DB::transaction(function () use ($memberId, $branchId, $method, $isOverridden, $overrideBy, $overrideReason): CheckInResult {
            // Serialize per branch for capacity check, then lock member & subscription rows
            $branch = Branch::query()->whereKey($branchId)->lockForUpdate()->first();
            $member = Member::query()->whereKey($memberId)->lockForUpdate()->first();

            if ($member === null) {
                return new CheckInResult(
                    status: CheckInStatus::Denied,
                    reasons: [DenialReason::NoSubscription],
                    message: __('checkin.member_not_found'),
                );
            }

            // Pick the subscription that actually governs entry today, not simply the newest row:
            // a member can hold a queued renewal next to an older plan that is still running.
            $candidates = Subscription::query()
                ->with(['plan.branches', 'installments'])
                ->where('member_id', $member->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            $subscription = $this->governingSubscription($candidates);

            $reasons = [];
            $warnings = [];

            // 1. Blocked check
            if ($member->status === MemberStatus::Blocked) {
                $reasons[] = DenialReason::Blocked;
            }

            // 2. Active subscription & plan rules
            if ($subscription === null) {
                $reasons[] = DenialReason::NoSubscription;
            } else {
                $endsAtPassed = $subscription->ends_at !== null && $subscription->ends_at->isPast();

                if ($endsAtPassed && $subscription->status !== SubscriptionStatus::Cancelled) {
                    // Stored status can lag behind the calendar; expiry is decided against ends_at.
                    $reasons[] = DenialReason::Expired;
                } elseif ($subscription->status === SubscriptionStatus::Frozen) {
                    $reasons[] = DenialReason::Frozen;
                } elseif ($subscription->status === SubscriptionStatus::PendingPayment) {
                    $reasons[] = DenialReason::OverdueInstallment;
                } elseif ($subscription->status === SubscriptionStatus::Expired || $subscription->status === SubscriptionStatus::Cancelled) {
                    $reasons[] = DenialReason::Expired;
                } elseif ($subscription->status === SubscriptionStatus::Queued || ($subscription->starts_at !== null && $subscription->starts_at->isFuture())) {
                    $reasons[] = DenialReason::NotStarted;
                }

                if ($subscription->sessions_total !== null && $subscription->remainingSessions() <= 0) {
                    $reasons[] = DenialReason::NoSessionsLeft;
                }

                // Branch access rule
                $allowedBranchIds = $subscription->plan?->branches->pluck('id')->all() ?? [];
                if ($allowedBranchIds !== [] && ! in_array($branchId, $allowedBranchIds, true)) {
                    $reasons[] = DenialReason::WrongBranch;
                }

                // Plan time-window rule (e.g. Ladies Morning 06:00 - 16:00)
                $window = $subscription->plan?->time_window;
                if (is_array($window) && isset($window['start'], $window['end'])) {
                    $nowTime = now()->format('H:i');
                    if ($nowTime < $window['start'] || $nowTime > $window['end']) {
                        $reasons[] = DenialReason::OutsideTimeWindow;
                    }
                }

                // Ladies-only hours rule
                $ladiesEnabled = (bool) $this->settings->get('checkin', 'ladies_only_enabled', config('volt-checkin.ladies_only_hours.enabled', false), $branchId);
                if ($ladiesEnabled && $member->gender !== Gender::Female) {
                    $ladiesStart = (string) $this->settings->get('checkin', 'ladies_only_start', config('volt-checkin.ladies_only_hours.start', '09:00'), $branchId);
                    $ladiesEnd = (string) $this->settings->get('checkin', 'ladies_only_end', config('volt-checkin.ladies_only_hours.end', '13:00'), $branchId);
                    $nowTime = now()->format('H:i');
                    if ($nowTime >= $ladiesStart && $nowTime <= $ladiesEnd) {
                        $reasons[] = DenialReason::LadiesOnlyHours;
                    }
                }

                // Overdue installment check
                $hasOverdue = $subscription->installments
                    ->where('status', PaymentStatus::Pending)
                    ->where('due_date', '<', now()->startOfDay())
                    ->isNotEmpty();
                if ($hasOverdue && ! in_array(DenialReason::OverdueInstallment, $reasons, true)) {
                    $reasons[] = DenialReason::OverdueInstallment;
                }

                // Non-blocking warnings (only on active/expiring-soon subscriptions)
                if (in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)
                    && ($subscription->status === SubscriptionStatus::ExpiringSoon || ($subscription->ends_at !== null && $subscription->daysRemaining() <= 7))) {
                    $warnings[] = __('checkin.warnings.expiring_soon', ['days' => $subscription->daysRemaining()]);
                }

                if ($subscription->balance_halalas > 0) {
                    $warnings[] = __('checkin.warnings.balance_due', ['amount' => number_format($subscription->balance_halalas / 100, 2)]);
                }

                if ($subscription->status === SubscriptionStatus::Grace) {
                    $warnings[] = __('checkin.warnings.grace_period');
                }
            }

            if ($member->birth_date !== null && $member->birth_date->isBirthday()) {
                $warnings[] = __('checkin.warnings.birthday');
            }

            // 3. Already inside check (inside transaction under member lock)
            $openCheckIn = CheckIn::query()
                ->where('member_id', $member->id)
                ->where('branch_id', $branchId)
                ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '>=', now()->subHours(12))
                ->exists();

            if ($openCheckIn) {
                $reasons[] = DenialReason::AlreadyInside;
            }

            // 4. Cooldown check after recent check-out
            $cooldownMinutes = (int) $this->settings->get('checkin', 'cooldown_minutes', config('volt-checkin.cooldown_minutes', 30), $branchId);
            if (! $openCheckIn && $cooldownMinutes > 0) {
                $recentCheckOut = CheckIn::query()
                    ->where('member_id', $member->id)
                    ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
                    ->whereNotNull('checked_out_at')
                    ->where('checked_out_at', '>=', now()->subMinutes($cooldownMinutes))
                    ->exists();

                if ($recentCheckOut) {
                    $reasons[] = DenialReason::Cooldown;
                }
            }

            // 5. Branch capacity check (live DB count under branch lock, bypassing 30s cache)
            $capacity = (int) ($branch?->capacity ?? config('volt-checkin.default_branch_capacity', 120));
            $liveOccupancy = CheckIn::query()
                ->where('branch_id', $branchId)
                ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '>=', now()->subHours(12))
                ->count();

            if ($liveOccupancy >= $capacity) {
                $reasons[] = DenialReason::BranchAtCapacity;
            }

            $status = match (true) {
                $reasons !== [] && ! $isOverridden => CheckInStatus::Denied,
                $warnings !== [] || $isOverridden => CheckInStatus::Warning,
                default => CheckInStatus::Allowed,
            };

            $checkIn = CheckIn::query()->create([
                'member_id' => $member->id,
                'subscription_id' => $subscription?->id,
                'branch_id' => $branchId,
                'checked_in_at' => now(),
                'method' => $method,
                'status' => $status,
                'denial_reason' => $reasons[0] ?? null,
                'overridden_by' => $isOverridden ? $overrideBy->id : null,
                'override_reason' => $isOverridden ? $overrideReason : null,
            ]);

            if ($status !== CheckInStatus::Denied) {
                if ($subscription !== null && $subscription->sessions_total !== null && $subscription->remainingSessions() > 0) {
                    $subscription->increment('sessions_used');
                }
                $this->occupancy->bust($branchId);
            }

            event(new CheckInCompleted($checkIn, $isOverridden));

            $quickActions = array_values(array_unique(array_map(
                static fn (DenialReason $r): string => $r->quickFixAction(),
                $reasons,
            )));

            return new CheckInResult(
                status: $status,
                member: $member,
                subscription: $subscription,
                checkIn: $checkIn,
                reasons: $reasons,
                warnings: $warnings,
                quickActions: $quickActions,
                message: $status === CheckInStatus::Denied
                    ? ($reasons[0]->getLabel())
                    : __('checkin.welcome', ['name' => $member->getTranslation('name', app()->getLocale())]),
            );
        }, attempts: 3);
    }

    public function checkOut(CheckIn $checkIn): CheckIn
    {
        return DB::transaction(function () use ($checkIn): CheckIn {
            $locked = CheckIn::query()->whereKey($checkIn->id)->lockForUpdate()->firstOrFail();

            if ($locked->checked_out_at !== null) {
                return $locked;
            }

            $minutes = max(1, (int) $locked->checked_in_at->diffInMinutes(now()));

            $locked->update([
                'checked_out_at' => now(),
                'duration_minutes' => $minutes,
            ]);

            $this->occupancy->bust($locked->branch_id);

            return $locked->refresh();
        }, attempts: 3);
    }

    public function verifyManagerPin(User $user, string $pin): bool
    {
        if (! ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->can('checkins.override'))) {
            return false;
        }

        if (filled($user->manager_pin_hash)) {
            return Hash::check($pin, $user->manager_pin_hash);
        }

        // Never fall back to a static PIN in production
        if (app()->isProduction()) {
            return false;
        }

        return hash_equals((string) config('volt-checkin.default_manager_pin', '2468'), $pin);
    }

    /**
     * The subscription that governs entry: a running plan first, then a plan that is
     * frozen or awaiting payment (a real denial), then anything still inside its dates,
     * and only then the newest row.
     *
     * @param  Collection<int, Subscription>  $candidates
     */
    private function governingSubscription(Collection $candidates): ?Subscription
    {
        $now = now();

        $inRange = static fn (Subscription $s): bool => ($s->starts_at === null || $s->starts_at->lessThanOrEqualTo($now))
            && ($s->ends_at === null || $s->ends_at->greaterThanOrEqualTo($now));

        $blocking = [SubscriptionStatus::Frozen, SubscriptionStatus::PendingPayment];

        return $candidates->first(static fn (Subscription $s): bool => $s->status === SubscriptionStatus::Active && $inRange($s))
            ?? $candidates->first(static fn (Subscription $s): bool => in_array($s->status, $blocking, true) && $inRange($s))
            ?? $candidates->first(static fn (Subscription $s): bool => $inRange($s))
            ?? $candidates->first();
    }
}
