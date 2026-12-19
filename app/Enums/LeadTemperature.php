<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum LeadTemperature: string implements HasColor, HasIcon, HasLabel
{
    case Cold = 'cold';
    case Warm = 'warm';
    case Hot = 'hot';

    public function getLabel(): string
    {
        return __('crm.enums.temperature.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Cold => 'info',
            self::Warm => 'warning',
            self::Hot => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Cold => 'heroicon-o-sparkles',
            self::Warm => 'heroicon-o-sun',
            self::Hot => 'heroicon-o-fire',
        };
    }
}
