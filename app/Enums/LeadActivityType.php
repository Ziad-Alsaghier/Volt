<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadActivityType: string implements HasColor, HasLabel
{
    case Note = 'note';
    case Call = 'call';
    case Message = 'message';
    case Meeting = 'meeting';
    case Tour = 'tour';
    case Trial = 'trial';
    case Offer = 'offer';
    case StageChange = 'stage_change';
    case Assignment = 'assignment';
    case System = 'system';

    public function getLabel(): string
    {
        return __('crm.enums.activity_type.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Call, self::Meeting, self::Tour => 'info',
            self::Offer, self::Trial => 'success',
            self::StageChange, self::Assignment => 'warning',
            default => 'gray',
        };
    }
}
