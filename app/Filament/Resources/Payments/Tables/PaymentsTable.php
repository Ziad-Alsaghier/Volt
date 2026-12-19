<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'branch'])->latest('paid_at'))
            ->columns([
                TextColumn::make('receipt_no')->label(__('payments.fields.receipt_no'))->searchable()->fontFamily('mono'),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (Payment $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('amount_halalas')
                    ->label(__('payments.fields.amount'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))
                    ->sortable(),
                TextColumn::make('method')->label(__('payments.fields.method'))->badge(),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('paid_at')->label(__('payments.fields.paid_at'))->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('mark_paid')
                    ->label(__('enums.payment_status.paid'))
                    ->icon('heroicon-o-check-circle')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->authorize(fn (Payment $record): bool => auth()->user()?->can('update', $record) === true)
                    ->requiresConfirmation()
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Pending)
                    ->action(function (Payment $record, PaymentService $service): void {
                        try {
                            $service->markPaid($record, auth()->user());
                            Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                ActionGroup::make([
                    Action::make('view_member')
                        ->label(__('members.singular'))
                        ->icon('heroicon-o-user')
                        ->visible(fn (Payment $record): bool => $record->member_id !== null)
                        ->url(fn (Payment $record): string => MemberResource::getUrl('view', ['record' => $record->member_id])),
                    Action::make('refund')
                        ->label(__('enums.payment_status.refunded'))
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('danger')
                        ->authorize(fn (Payment $record): bool => auth()->user()?->can('update', $record) === true)
                        ->requiresConfirmation()
                        ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Paid)
                        ->action(function (Payment $record, PaymentService $service): void {
                            try {
                                $service->refund($record);
                                Notification::make()->title(__('payments.messages.refunded'))->warning()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
