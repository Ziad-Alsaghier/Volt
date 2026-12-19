<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions\Tables;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'plan', 'branch']))
            ->columns([
                TextColumn::make('member.member_code')
                    ->label(__('members.fields.member_code'))
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (Subscription $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('plan.name')
                    ->label(__('plans.singular'))
                    ->formatStateUsing(fn (Subscription $record): string => (string) $record->plan?->getTranslation('name', app()->getLocale())),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('starts_at')->label(__('subscriptions.fields.starts_at'))->date()->sortable(),
                TextColumn::make('ends_at')->label(__('subscriptions.fields.ends_at'))->date()->sortable(),
                TextColumn::make('balance_halalas')
                    ->label(__('subscriptions.fields.balance'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م')),
            ])
            ->filters([
                SelectFilter::make('status')->options(SubscriptionStatus::class),
            ])
            ->recordActions([
                ViewAction::make()->button()->size('xs')->color('info'),
                Action::make('collect_payment')
                    ->label(__('members.profile.actions.record_payment'))
                    ->icon('heroicon-o-banknotes')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->visible(fn (Subscription $record): bool => $record->balance_halalas > 0)
                    ->form([
                        TextInput::make('amount_egp')
                            ->label(__('subscriptions.fields.paid_egp'))
                            ->numeric()
                            ->minValue(0.01)
                            ->step('0.01')
                            ->default(fn (Subscription $record): float => round($record->balance_halalas / 100, 2))
                            ->required(),
                        Select::make('method')
                            ->label(__('payments.fields.method'))
                            ->options(PaymentMethod::class)
                            ->default(PaymentMethod::Mada->value)
                            ->required(),
                    ])
                    ->action(function (Subscription $record, array $data, PaymentService $service): void {
                        try {
                            $service->record(
                                subscription: $record,
                                amountHalalas: (int) round(((float) $data['amount_egp']) * 100),
                                method: PaymentMethod::from((string) $data['method']),
                                receivedBy: auth()->user(),
                            );
                            Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
