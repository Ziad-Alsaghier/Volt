<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\CarbonImmutable;

final readonly class FreezeImpact
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public bool $eligible,
        public bool $allowed,
        public int $requestedDays,
        public int $usedDays,
        public int $maxTotalDays,
        public int $remainingDaysAfter,
        public int $usedCount,
        public int $maxCount,
        public int $remainingCountAfter,
        public int $feeHalalas,
        public bool $feeWaived,
        public ?CarbonImmutable $currentEndsAt,
        public ?CarbonImmutable $projectedEndsAt,
        public bool $requiresApproval,
        public bool $requiresAttachment,
        public array $errors = [],
    ) {}
}
