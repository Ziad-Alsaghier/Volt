<?php

declare(strict_types=1);

namespace App\Filament\Resources\GymClasses\Tables;

use App\Models\GymClass;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GymClassesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['branch', 'trainer']))
            ->columns([
                TextColumn::make('name')
                    ->formatStateUsing(fn (GymClass $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('branch.code')->badge(),
                TextColumn::make('trainer.name')->placeholder('—'),
                TextColumn::make('day_of_week')->badge(),
                TextColumn::make('starts_at')->formatStateUsing(fn (GymClass $record): string => "{$record->starts_at} - {$record->ends_at}"),
                TextColumn::make('capacity')->numeric(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->action(fn (GymClass $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
