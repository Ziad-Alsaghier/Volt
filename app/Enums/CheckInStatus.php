<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CheckInStatus: string implements HasColor, HasIcon, HasLabel
{
    case Allowed = 'allowed';
    case Warning = 'warning';
    case Denied = 'denied';

    public function getLabel(): string
    {
        return __('enums.checkin_status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Allowed => 'success',
            self::Warning => 'warning',
            self::Denied => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Allowed => 'heroicon-o-check-circle',
            self::Warning => 'heroicon-o-exclamation-triangle',
            self::Denied => 'heroicon-o-x-circle',
        };
    }
}
