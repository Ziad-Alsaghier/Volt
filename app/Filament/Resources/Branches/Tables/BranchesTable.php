<?php

declare(strict_types=1);

namespace App\Filament\Resources\Branches\Tables;

use App\Models\Branch;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->fontFamily('mono'),
                TextColumn::make('name')
                    ->formatStateUsing(fn (Branch $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('city')->searchable(),
                TextColumn::make('capacity')->numeric()->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->action(fn (Branch $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
