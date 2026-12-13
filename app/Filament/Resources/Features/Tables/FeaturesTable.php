<?php

declare(strict_types=1);

namespace App\Filament\Resources\Features\Tables;

use App\Models\Feature;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FeaturesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('members.fields.name'))
                    ->formatStateUsing(fn (Feature $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('type')->badge(),
                TextColumn::make('unit')->placeholder('—'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->action(fn (Feature $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
