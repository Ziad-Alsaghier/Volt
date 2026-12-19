<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\SubscriptionExpiringSoon;
use App\Models\Subscription;
use App\Services\VoltNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendExpiryWarningJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public int $timeout = 30;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly int $daysRemaining,
    ) {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(VoltNotifier $notifier): void
    {
        $subscription = Subscription::query()->with('member')->find($this->subscriptionId);
        if ($subscription === null) {
            return;
        }

        $idempotencyKey = sprintf('volt:expiry_warn:%d:%s', $this->subscriptionId, today()->toDateString());
        if (! Cache::add($idempotencyKey, 1, now()->endOfDay())) {
            return;
        }

        try {
            $notifier->notifyBranchStaff(
                branchId: $subscription->branch_id,
                title: __('alerts.subscription_expiring', [
                    'code' => $subscription->member?->member_code ?? '#'.$subscription->member_id,
                    'days' => max(0, $this->daysRemaining),
                ]),
                level: 'warning',
                roles: ['Super Admin', 'Owner', 'Branch Manager', 'Receptionist'],
            );

            event(new SubscriptionExpiringSoon($subscription, max(0, $this->daysRemaining)));
        } catch (Throwable $e) {
            // Release idempotency lock so queue retries can deliver the alert
            Cache::forget($idempotencyKey);
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendExpiryWarningJob failed', [
            'subscription_id' => $this->subscriptionId,
            'days_remaining' => $this->daysRemaining,
            'error' => $exception->getMessage(),
        ]);
    }
}
