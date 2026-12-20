<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CallOutcome: string implements HasColor, HasIcon, HasLabel
{
    case Answered = 'answered';
    case NoAnswer = 'no_answer';
    case Busy = 'busy';
    case CallbackRequested = 'callback_requested';
    case WrongNumber = 'wrong_number';

    public function getLabel(): string
    {
        return __('calls.outcomes.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Answered => 'success',
            self::NoAnswer => 'warning',
            self::Busy => 'warning',
            self::CallbackRequested => 'info',
            self::WrongNumber => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Answered => 'heroicon-o-check-circle',
            self::NoAnswer => 'heroicon-o-phone-x-mark',
            self::Busy => 'heroicon-o-no-symbol',
            self::CallbackRequested => 'heroicon-o-arrow-path',
            self::WrongNumber => 'heroicon-o-exclamation-triangle',
        };
    }

    /**
     * Outcomes that mean the member still needs to be reached, so a follow-up is the natural next step.
     */
    public function needsFollowUp(): bool
    {
        return in_array($this, [self::NoAnswer, self::Busy, self::CallbackRequested], true);
    }
}
