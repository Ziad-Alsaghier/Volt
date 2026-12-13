<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum InvitationStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case Redeemed = 'redeemed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __('invitations.status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Redeemed => 'success',
            self::Expired => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pending => 'heroicon-o-ticket',
            self::Redeemed => 'heroicon-o-check-circle',
            self::Expired => 'heroicon-o-clock',
            self::Cancelled => 'heroicon-o-x-circle',
        };
    }
}
