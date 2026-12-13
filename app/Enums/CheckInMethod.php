<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CheckInMethod: string implements HasLabel
{
    case Qr = 'qr';
    case Code = 'code';
    case Phone = 'phone';
    case Rfid = 'rfid';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return __('enums.checkin_method.'.$this->value);
    }
}
