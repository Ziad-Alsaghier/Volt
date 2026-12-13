<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ResetPeriod: string implements HasLabel
{
    case PerPlan = 'per_plan';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Never = 'never';

    public function getLabel(): string
    {
        return __('enums.reset_period.'.$this->value);
    }
}
