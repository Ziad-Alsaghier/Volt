<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expenses\Schemas;

use App\Enums\PaymentMethod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')->relationship('branch', 'code')->required(),
            Select::make('category_id')
                ->relationship('category', 'id')
                ->getOptionLabelFromRecordUsing(fn ($record): string => (string) $record->getTranslation('name', app()->getLocale()))
                ->required(),
            TextInput::make('title')->required()->maxLength(160),
            TextInput::make('amount_halalas')->numeric()->required()->helperText('100 = 1.00 SAR'),
            DatePicker::make('spent_at')->default(today())->required(),
            Select::make('payment_method')->options(PaymentMethod::class)->default(PaymentMethod::Cash->value)->required(),
            TextInput::make('reference')->maxLength(100),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
