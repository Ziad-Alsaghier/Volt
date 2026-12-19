<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Tables;

use App\Events\InvoicePaid;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'branch'])->latest('issued_at'))
            ->columns([
                TextColumn::make('invoice_no')->searchable()->fontFamily('mono'),
                TextColumn::make('member.name')
                    ->formatStateUsing(fn (Invoice $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('total_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))->sortable(),
                TextColumn::make('paid_halalas')->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
                TextColumn::make('status')->badge(),
                TextColumn::make('issued_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('mark_paid')
                    ->label(__('enums.payment_status.paid'))
                    ->icon('heroicon-o-check-circle')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->authorize(fn (Invoice $record): bool => auth()->user()?->can('update', $record) === true)
                    ->requiresConfirmation()
                    ->visible(fn (Invoice $record): bool => $record->paid_halalas < $record->total_halalas)
                    ->action(function (Invoice $record): void {
                        DB::transaction(function () use ($record): void {
                            $locked = Invoice::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                            if ($locked->status === 'paid' || $locked->paid_halalas >= $locked->total_halalas) {
                                return;
                            }
                            $locked->update([
                                'paid_halalas' => $locked->total_halalas,
                                'status' => 'paid',
                            ]);

                            event(new InvoicePaid($locked));
                        }, attempts: 3);
                        Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                    }),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
