<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncSubscriptionStatusJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 30];

    public int $timeout = 30;

    public function __construct(
        public readonly int $subscriptionId,
    ) {
        $this->onQueue('critical');
        $this->afterCommit();
    }

    public function handle(SubscriptionService $subscriptionService): void
    {
        $subscription = Subscription::query()->with('plan')->find($this->subscriptionId);
        if ($subscription === null) {
            return;
        }

        $subscriptionService->syncStatus($subscription);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SyncSubscriptionStatusJob failed', [
            'subscription_id' => $this->subscriptionId,
            'error' => $exception->getMessage(),
        ]);
    }
}
