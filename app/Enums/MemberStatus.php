<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum MemberStatus: string implements HasColor, HasIcon, HasLabel
{
    case Lead = 'lead';
    case Active = 'active';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';
    case Frozen = 'frozen';
    case Blocked = 'blocked';
    case Archived = 'archived';

    public function getLabel(): string
    {
        return __('enums.member_status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Lead => 'gray',
            self::Active => 'success',
            self::ExpiringSoon => 'warning',
            self::Expired => 'danger',
            self::Frozen => 'info',
            self::Blocked => 'danger',
            self::Archived => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Lead => 'heroicon-o-user-plus',
            self::Active => 'heroicon-o-check-circle',
            self::ExpiringSoon => 'heroicon-o-clock',
            self::Expired => 'heroicon-o-x-circle',
            self::Frozen => 'heroicon-o-sparkles',
            self::Blocked => 'heroicon-o-lock-closed',
            self::Archived => 'heroicon-o-archive-box',
        };
    }
}
