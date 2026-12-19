<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\CashRegister;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CashRegisterClosed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly CashRegister $cashRegister,
        public readonly int $varianceHalalas,
    ) {}
}
