<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OverageBehavior: string implements HasLabel
{
    case Block = 'block';
    case Charge = 'charge';
    case Warn = 'warn';

    public function getLabel(): string
    {
        return __('enums.overage_behavior.'.$this->value);
    }
}
