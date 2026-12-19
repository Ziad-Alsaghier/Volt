<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Lead;
use App\Models\Member;
use App\Models\Subscription;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeadConverted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Lead $lead,
        public readonly Member $member,
        public readonly Subscription $subscription,
    ) {}
}
