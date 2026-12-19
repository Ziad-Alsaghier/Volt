<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\VoltNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDomainAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 30];

    public int $timeout = 30;

    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public readonly ?int $branchId,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly string $level = 'info',
        public readonly array $roles = ['Super Admin', 'Owner', 'Branch Manager'],
    ) {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(VoltNotifier $notifier): void
    {
        $notifier->notifyBranchStaff(
            branchId: $this->branchId,
            title: $this->title,
            body: $this->body,
            level: $this->level,
            roles: $this->roles,
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('ProcessDomainAlertJob failed', [
            'branch_id' => $this->branchId,
            'title' => $this->title,
            'level' => $this->level,
            'error' => $exception->getMessage(),
        ]);
    }
}
