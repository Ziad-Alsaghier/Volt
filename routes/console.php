<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// 1. Activate due scheduled freezes & auto-unfreeze completed active freezes every minute
Schedule::command('volt:sync-freezes')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// 2. Auto check-out stale open check-in sessions hourly
Schedule::command('volt:auto-checkout')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// 3. Check & sync queued / active / expiring-soon / grace subscriptions and add-ons daily
Schedule::command('volt:check-subscriptions --warning-days=3')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->runInBackground();

// 4. Send morning expiry reminders (idempotent via daily cache key)
Schedule::command('volt:check-subscriptions --warning-days=3')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->runInBackground();

// 5. Daily data integrity & queue health check
Schedule::command('volt:health-check')
    ->dailyAt('04:00')
    ->withoutOverlapping();
