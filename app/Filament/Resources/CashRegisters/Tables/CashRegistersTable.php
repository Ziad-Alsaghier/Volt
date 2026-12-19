<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashRegisters\Tables;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\CashRegisterClosed;
use App\Models\CashRegister;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CashRegistersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['branch', 'opener', 'closer'])->latest('opened_at'))
            ->columns([
                TextColumn::make('branch.code')->badge(),
                TextColumn::make('opener.name'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'open' ? 'success' : 'gray'),
                TextColumn::make('opening_cash_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
                TextColumn::make('expected_cash_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
                TextColumn::make('variance_halalas')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))
                    ->color(fn (int $state): string => $state === 0 ? 'success' : 'danger'),
                TextColumn::make('opened_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('close_shift')
                    ->label(__('modules.cash_register.close_shift'))
                    ->icon('heroicon-o-lock-closed')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->authorize(fn (CashRegister $record): bool => auth()->user()?->can('update', $record) === true)
                    ->visible(fn (CashRegister $record): bool => $record->status === 'open')
                    ->schema([
                        TextInput::make('counted_cash_halalas')
                            ->label(__('modules.cash_register.counted_cash'))
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                    ])
                    ->action(function (CashRegister $record, array $data): void {
                        $closed = DB::transaction(function () use ($record, $data): bool {
                            $locked = CashRegister::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            if ($locked->status !== 'open') {
                                return false;
                            }

                            $cashSales = (int) Payment::query()
                                ->where('branch_id', $locked->branch_id)
                                ->where('method', PaymentMethod::Cash)
                                ->where('status', PaymentStatus::Paid)
                                ->where('paid_at', '>=', $locked->opened_at)
                                ->sum('amount_halalas');

                            $expected = $locked->opening_cash_halalas + $cashSales;
                            $counted = max(0, (int) $data['counted_cash_halalas']);

                            $variance = $counted - $expected;
                            $locked->update([
                                'closed_by' => auth()->id(),
                                'closed_at' => now(),
                                'expected_cash_halalas' => $expected,
                                'counted_cash_halalas' => $counted,
                                'variance_halalas' => $variance,
                                'status' => 'closed',
                            ]);

                            event(new CashRegisterClosed($locked, $variance));

                            return true;
                        }, attempts: 3);

                        if ($closed) {
                            Notification::make()->title(__('modules.cash_register.shift_closed'))->success()->send();
                        }
                    }),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
