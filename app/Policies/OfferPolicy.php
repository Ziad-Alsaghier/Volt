<?php

declare(strict_types=1);

namespace App\Policies;

class OfferPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'offers';
    }
}
