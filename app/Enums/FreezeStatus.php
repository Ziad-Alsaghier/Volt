<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum FreezeStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return __('enums.freeze_status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Scheduled => 'info',
            self::Active => 'info',
            self::Completed => 'success',
            self::Cancelled => 'gray',
            self::Rejected => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pending => 'heroicon-o-clock',
            self::Scheduled => 'heroicon-o-calendar',
            self::Active => 'heroicon-o-sparkles',
            self::Completed => 'heroicon-o-check-circle',
            self::Cancelled => 'heroicon-o-no-symbol',
            self::Rejected => 'heroicon-o-x-circle',
        };
    }
}
