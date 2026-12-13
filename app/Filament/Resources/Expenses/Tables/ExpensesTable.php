<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expenses\Tables;

use App\Models\Expense;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['branch', 'category'])->latest('spent_at'))
            ->columns([
                TextColumn::make('spent_at')->date()->sortable(),
                TextColumn::make('branch.code')->badge(),
                TextColumn::make('category.name')
                    ->formatStateUsing(fn (Expense $record): string => (string) $record->category?->getTranslation('name', app()->getLocale())),
                TextColumn::make('title')->searchable(),
                TextColumn::make('amount_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))->sortable(),
                TextColumn::make('payment_method')->badge(),
            ])
            ->recordActions([
                EditAction::make()->button()->size('xs')->color('gray'),
                ActionGroup::make([
                    DeleteAction::make(),
                ]),
            ]);
    }
}
