<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Freeze;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FreezeStateChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Freeze $freeze,
        public readonly string $transition,
    ) {}
}
