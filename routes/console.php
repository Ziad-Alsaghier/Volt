<?php

declare(strict_types=1);

use App\Enums\CheckInStatus;
use App\Enums\FreezeStatus;
use App\Enums\MemberAddonStatus;
use App\Enums\SubscriptionStatus;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\MemberAddon;
use App\Models\Subscription;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\MemberAddonService;
use App\Services\SubscriptionService;
use App\Services\VoltNotifier;
use Illuminate\Support\Facades\Schedule;

// 1. Activate scheduled freezes & auto-unfreeze completed freezes every minute (atomic locked + events)
Schedule::call(function (FreezeService $freezeService): void {
    Freeze::query()
        ->where('status', FreezeStatus::Scheduled)
        ->whereDate('starts_at', '<=', today())
        ->each(fn (Freeze $freeze) => $freezeService->activateScheduled($freeze));

    Freeze::query()
        ->where('status', FreezeStatus::Active)
        ->whereDate('ends_at', '<=', today())
        ->each(fn (Freeze $freeze) => $freezeService->unfreeze($freeze));
})->name('volt:sync-freezes')->everyMinute()->withoutOverlapping();

// 2. Auto check-out members after configured hours
Schedule::call(function (CheckInService $checkInService): void {
    $hours = (int) config('volt-checkin.auto_checkout_hours', 3);

    CheckIn::query()
        ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
        ->whereNull('checked_out_at')
        ->where('checked_in_at', '<=', now()->subHours($hours))
        ->each(fn (CheckIn $checkIn) => $checkInService->checkOut($checkIn));
})->name('volt:auto-checkout')->hourly()->withoutOverlapping();

// 3. Sync queued / active / expiring-soon / grace / expired subscription & add-on statuses daily
Schedule::call(function (SubscriptionService $subscriptionService, MemberAddonService $memberAddonService): void {
    Subscription::query()
        ->with('plan')
        ->whereIn('status', [
            SubscriptionStatus::Queued,
            SubscriptionStatus::Active,
            SubscriptionStatus::ExpiringSoon,
            SubscriptionStatus::Grace,
        ])
        ->each(fn (Subscription $sub) => $subscriptionService->syncStatus($sub));

    MemberAddon::query()
        ->where('status', MemberAddonStatus::Active)
        ->each(fn (MemberAddon $addon) => $memberAddonService->syncStatus($addon));
})->name('volt:sync-subscriptions')->dailyAt('00:05')->withoutOverlapping();

// 4. Send in-app database notifications for subscriptions expiring within 3 days
Schedule::call(function (VoltNotifier $notifier): void {
    Subscription::query()
        ->with('member')
        ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon])
        ->whereBetween('ends_at', [now()->startOfDay(), now()->addDays(3)->endOfDay()])
        ->each(function (Subscription $sub) use ($notifier): void {
            $daysLeft = max(0, $sub->daysRemaining());
            $notifier->notifyBranchStaff(
                branchId: $sub->branch_id,
                title: __('alerts.subscription_expiring', [
                    'code' => $sub->member?->member_code ?? '#'.$sub->member_id,
                    'days' => $daysLeft,
                ]),
                level: 'warning',
            );
        });
})->name('volt:expiry-warnings')->dailyAt('08:00')->withoutOverlapping();
