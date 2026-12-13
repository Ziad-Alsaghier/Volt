<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FeatureType: string implements HasLabel
{
    case Boolean = 'boolean';
    case Quantity = 'quantity';
    case TimeWindow = 'time_window';

    public function getLabel(): string
    {
        return __('enums.feature_type.'.$this->value);
    }
}
