<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum SubscriptionStatus: string implements HasColor, HasIcon, HasLabel
{
    case PendingPayment = 'pending_payment';
    case Queued = 'queued';
    case Active = 'active';
    case Frozen = 'frozen';
    case ExpiringSoon = 'expiring_soon';
    case Grace = 'grace';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __('enums.subscription_status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Queued => 'gray',
            self::Active => 'success',
            self::Frozen => 'info',
            self::ExpiringSoon => 'warning',
            self::Grace => 'warning',
            self::Expired => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::PendingPayment => 'heroicon-o-banknotes',
            self::Queued => 'heroicon-o-queue-list',
            self::Active => 'heroicon-o-bolt',
            self::Frozen => 'heroicon-o-sparkles',
            self::ExpiringSoon => 'heroicon-o-exclamation-triangle',
            self::Grace => 'heroicon-o-clock',
            self::Expired => 'heroicon-o-x-circle',
            self::Cancelled => 'heroicon-o-no-symbol',
        };
    }
}
