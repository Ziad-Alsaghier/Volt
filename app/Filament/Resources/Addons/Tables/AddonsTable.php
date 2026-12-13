<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addons\Tables;

use App\Models\Addon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->formatStateUsing(fn (Addon $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('price_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->action(fn (Addon $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
