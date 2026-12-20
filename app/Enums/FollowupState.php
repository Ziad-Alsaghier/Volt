<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum FollowupState: string implements HasColor, HasIcon, HasLabel
{
    case Open = 'open';
    case Done = 'done';
    case Snoozed = 'snoozed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __('followups.states.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Open => 'primary',
            self::Done => 'success',
            self::Snoozed => 'info',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Open => 'heroicon-o-clock',
            self::Done => 'heroicon-o-check-badge',
            self::Snoozed => 'heroicon-o-moon',
            self::Cancelled => 'heroicon-o-x-circle',
        };
    }

    /**
     * A follow-up is still work to do while it is open or snoozed; done and cancelled are closed.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::Snoozed], true);
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return array_values(array_map(
            static fn (self $state): string => $state->value,
            array_filter(self::cases(), static fn (self $state): bool => $state->isActive()),
        ));
    }
}
