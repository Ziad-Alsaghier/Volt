<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\CheckIn;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CheckInCompleted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly CheckIn $checkIn,
        public readonly bool $isOverridden = false,
    ) {}
}
