<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\VoltCharacter3D;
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
                TextColumn::make('gender')
                    ->label(__('character3d.stats.gender'))
                    ->badge()
                    ->color(fn ($state): string => ($state?->value ?? $state) === 'female' ? 'info' : 'gray')
                    ->formatStateUsing(fn ($state): string => ($state?->value ?? $state) === 'female' ? __('character3d.gender.female') : __('character3d.gender.male')),
                TextColumn::make('roles.name')->badge(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                Action::make('view_3d')
                    ->label('3D')
                    ->icon('heroicon-o-cube-transparent')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->tooltip(__('character3d.open_modal'))
                    ->action(function (User $record, $livewire): void {
                        $livewire->dispatch('open-volt-3d', payload: VoltCharacter3D::forUser($record));
                    }),
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) === true)
                        ->visible(fn (User $record): bool => $record->id !== auth()->id())
                        ->action(fn (User $record) => $record->update(['is_active' => ! $record->is_active])),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
