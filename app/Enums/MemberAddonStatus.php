<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum MemberAddonStatus: string implements HasColor, HasIcon, HasLabel
{
    case PendingPayment = 'pending_payment';
    case Active = 'active';
    case Frozen = 'frozen';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __('addons.statuses.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Active => 'success',
            self::Frozen => 'info',
            self::Completed => 'gray',
            self::Expired => 'danger',
            self::Cancelled => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::PendingPayment => 'heroicon-o-banknotes',
            self::Active => 'heroicon-o-check-circle',
            self::Frozen => 'heroicon-o-sparkles',
            self::Completed => 'heroicon-o-check-badge',
            self::Expired => 'heroicon-o-clock',
            self::Cancelled => 'heroicon-o-x-circle',
        };
    }
}
