<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\DashboardAnalyticsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class WarmDashboardCacheJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [5, 15];

    public int $timeout = 45;

    public function __construct(
        public readonly ?int $branchId = null,
    ) {
        $this->onQueue('default');
        $this->afterCommit();
    }

    public function handle(DashboardAnalyticsService $analytics): void
    {
        $originalLocale = app()->getLocale();

        try {
            foreach ((array) config('volt.supported_locales', ['ar', 'en']) as $locale) {
                app()->setLocale((string) $locale);
                $analytics->build('month', $this->branchId);
                $analytics->build('today', $this->branchId);
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('WarmDashboardCacheJob failed', [
            'branch_id' => $this->branchId,
            'error' => $exception->getMessage(),
        ]);
    }
}
