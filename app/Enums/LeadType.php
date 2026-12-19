<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadType: string implements HasColor, HasLabel
{
    case Individual = 'individual';
    case Corporate = 'corporate';

    public function getLabel(): string
    {
        return __('crm.enums.lead_type.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Individual => 'info',
            self::Corporate => 'warning',
        };
    }
}
