<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StartRule: string implements HasLabel
{
    case OnPurchase = 'on_purchase';
    case OnFirstCheckIn = 'on_first_checkin';
    case CustomDate = 'custom_date';

    public function getLabel(): string
    {
        return __('enums.start_rule.'.$this->value);
    }
}
