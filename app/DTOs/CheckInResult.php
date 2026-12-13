<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Subscription;

final readonly class CheckInResult
{
    /**
     * @param  list<DenialReason>  $reasons
     * @param  list<string>  $warnings
     * @param  list<string>  $quickActions
     */
    public function __construct(
        public CheckInStatus $status,
        public ?Member $member = null,
        public ?Subscription $subscription = null,
        public ?CheckIn $checkIn = null,
        public array $reasons = [],
        public array $warnings = [],
        public array $quickActions = [],
        public ?string $message = null,
    ) {}

    public function isAllowed(): bool
    {
        return $this->status === CheckInStatus::Allowed || $this->status === CheckInStatus::Warning;
    }
}
