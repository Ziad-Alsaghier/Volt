<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use App\Models\Subscription;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['plan'])->latest('id'))
            ->columns([
                TextColumn::make('plan.name')
                    ->label(__('plans.singular'))
                    ->formatStateUsing(fn (Subscription $record): string => (string) $record->plan?->getTranslation('name', app()->getLocale())),
                TextColumn::make('status')->badge(),
                TextColumn::make('starts_at')->date(),
                TextColumn::make('ends_at')->date(),
                TextColumn::make('balance_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
            ]);
    }
}
