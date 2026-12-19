<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashRegisters\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CashRegisterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')->relationship('branch', 'code')->required(),
            Select::make('opened_by')
                ->relationship('opener', 'name', fn ($query) => $query->excludeSupport())
                ->default(fn () => auth()->id())
                ->disabled()
                ->dehydrated()
                ->required(),
            DateTimePicker::make('opened_at')->default(now())->required(),
            TextInput::make('opening_cash_halalas')->numeric()->default(0)->required()->helperText('100 = 1.00 SAR'),
            TextInput::make('expected_cash_halalas')->numeric()->default(0),
            TextInput::make('counted_cash_halalas')->numeric()->nullable(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
