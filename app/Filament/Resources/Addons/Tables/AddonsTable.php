<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addons\Tables;

use App\Enums\AddonCategory;
use App\Models\Addon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AddonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('defaultTrainer')->withCount('memberAddons'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('addons.singular'))
                    ->formatStateUsing(fn (Addon $record): string => (string) $record->getTranslation('name', app()->getLocale()))
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('category')
                    ->label(__('addons.fields.category'))
                    ->badge(),
                TextColumn::make('sessions_count')
                    ->label(__('addons.fields.sessions_count'))
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? (string) $state : __('addons.fields.unlimited')),
                TextColumn::make('duration_days')
                    ->label(__('addons.fields.duration_days'))
                    ->suffix(' '.__('addons.fields.days_suffix')),
                TextColumn::make('defaultTrainer.name')
                    ->label(__('addons.fields.default_trainer'))
                    ->placeholder('—'),
                TextColumn::make('price_halalas')
                    ->label(__('addons.fields.price_egp'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))
                    ->sortable(),
                TextColumn::make('member_addons_count')
                    ->label(__('addons.fields.active_subscribers'))
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label(__('plans.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('addons.fields.category'))
                    ->options(AddonCategory::class),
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
