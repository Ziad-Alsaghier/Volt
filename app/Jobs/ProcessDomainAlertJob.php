<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\VoltNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessDomainAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 30];

    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public readonly ?int $branchId,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly string $level = 'info',
        public readonly array $roles = ['Super Admin', 'Owner', 'Branch Manager'],
    ) {}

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
}
