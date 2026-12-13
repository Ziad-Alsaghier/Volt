<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Partial = 'partial';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return __('enums.payment_status.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Partial => 'info',
            self::Refunded => 'gray',
            self::Failed => 'danger',
        };
    }
}
