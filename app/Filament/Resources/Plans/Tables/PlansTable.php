<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plans\Tables;

use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Plan;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('members.fields.name'))
                    ->formatStateUsing(fn (Plan $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('type')->label(__('plans.fields.type'))->badge(),
                TextColumn::make('duration_value')
                    ->label(__('plans.fields.duration_value'))
                    ->formatStateUsing(fn (Plan $record): string => $record->duration_value.' '.$record->duration_unit->getLabel()),
                TextColumn::make('invitations_count')
                    ->label(__('invitations.plural'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('freeze_policy')
                    ->label(__('freeze.plural'))
                    ->formatStateUsing(function (Plan $record): string {
                        $policy = $record->freeze_policy;
                        if (is_array($policy) && ($policy['allowed'] ?? true) === false) {
                            return '—';
                        }
                        $days = $policy['max_total_days'] ?? config('volt-freeze.max_total_days', 30);
                        $count = $policy['max_count'] ?? config('volt-freeze.max_count', 2);

                        return "{$days}d / {$count}x";
                    })
                    ->badge()
                    ->color('info'),
                TextColumn::make('features_count')
                    ->label(__('plans.feature_plural'))
                    ->counts('features')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('price_halalas')
                    ->label(__('plans.fields.price'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))
                    ->sortable(),
                TextColumn::make('subscriptions_count')
                    ->label(__('subscriptions.plural'))
                    ->counts('subscriptions'),
                IconColumn::make('is_active')->label(__('plans.fields.is_active'))->boolean(),
            ])
            ->recordActions([
                Action::make('subscribe')
                    ->label(__('plans.showcase.subscribe'))
                    ->icon('heroicon-o-plus-circle')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->url(fn (Plan $record): string => SubscriptionResource::getUrl('create', ['plan_id' => $record->id])),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(__('plans.fields.is_active'))
                        ->icon('heroicon-o-power')
                        ->action(fn (Plan $record) => $record->update(['is_active' => ! $record->is_active])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
