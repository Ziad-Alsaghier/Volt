<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\MemberAddon;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberAddonChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly MemberAddon $memberAddon,
        public readonly string $action,
        public readonly ?int $remainingSessions = null,
        public readonly ?string $note = null,
    ) {}
}
