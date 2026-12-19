<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AddonCategory: string implements HasColor, HasIcon, HasLabel
{
    case Classes = 'classes';
    case Coaching = 'coaching';
    case Nutrition = 'nutrition';
    case General = 'general';

    public function getLabel(): string
    {
        return __('addons.categories.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Classes => 'info',
            self::Coaching => 'primary',
            self::Nutrition => 'success',
            self::General => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Classes => 'heroicon-o-user-group',
            self::Coaching => 'heroicon-o-bolt',
            self::Nutrition => 'heroicon-o-heart',
            self::General => 'heroicon-o-puzzle-piece',
        };
    }
}
