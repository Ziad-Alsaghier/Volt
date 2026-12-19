<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Offer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OfferApproved
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Offer $offer) {}
}
