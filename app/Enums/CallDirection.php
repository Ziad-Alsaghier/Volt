<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CallDirection: string implements HasColor, HasIcon, HasLabel
{
    case Incoming = 'incoming';
    case Outgoing = 'outgoing';

    public function getLabel(): string
    {
        return __('calls.directions.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Incoming => 'info',
            self::Outgoing => 'primary',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Incoming => 'heroicon-o-arrow-down-left',
            self::Outgoing => 'heroicon-o-arrow-up-right',
        };
    }
}
