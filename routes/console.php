<?php

declare(strict_types=1);

use App\Enums\CheckInStatus;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\Subscription;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Schedule;

// 1. Activate scheduled freezes & auto-unfreeze completed freezes every minute
Schedule::call(function (FreezeService $freezeService): void {
    Freeze::query()
        ->where('status', FreezeStatus::Scheduled)
        ->whereDate('starts_at', '<=', today())
        ->each(function (Freeze $freeze): void {
            $freeze->update(['status' => FreezeStatus::Active]);
            $freeze->subscription()->update(['status' => SubscriptionStatus::Frozen]);
            $freeze->member()->update(['status' => MemberStatus::Frozen]);
        });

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

// 3. Sync subscription expiring-soon / grace / expired statuses daily
Schedule::call(function (SubscriptionService $subscriptionService): void {
    Subscription::query()
        ->with('plan')
        ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon, SubscriptionStatus::Grace])
        ->each(fn (Subscription $sub) => $subscriptionService->syncStatus($sub));
})->name('volt:sync-subscriptions')->dailyAt('00:05')->withoutOverlapping();
