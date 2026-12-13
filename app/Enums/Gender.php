<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Gender: string implements HasLabel
{
    case Male = 'male';
    case Female = 'female';
    case All = 'all';

    public function getLabel(): string
    {
        return __('enums.gender.'.$this->value);
    }
}
