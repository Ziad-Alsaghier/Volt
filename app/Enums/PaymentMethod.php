<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasIcon, HasLabel
{
    case Cash = 'cash';
    case Mada = 'mada';
    case Card = 'card';
    case ApplePay = 'apple_pay';
    case BankTransfer = 'bank_transfer';
    case Wallet = 'wallet';

    public function getLabel(): string
    {
        return __('enums.payment_method.'.$this->value);
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Cash => 'heroicon-o-banknotes',
            self::Mada, self::Card => 'heroicon-o-credit-card',
            self::ApplePay, self::Wallet => 'heroicon-o-device-phone-mobile',
            self::BankTransfer => 'heroicon-o-building-library',
        };
    }
}
