<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['branch', 'roles']))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('branch.code')->badge(),
                TextColumn::make('roles.name')->badge(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->visible(fn (User $record): bool => $record->id !== auth()->id())
                        ->action(fn (User $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
