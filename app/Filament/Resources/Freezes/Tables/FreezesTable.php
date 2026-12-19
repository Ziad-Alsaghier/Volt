<?php

declare(strict_types=1);

namespace App\Filament\Resources\Freezes\Tables;

use App\Enums\FreezeStatus;
use App\Models\Freeze;
use App\Services\FreezeService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FreezesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'subscription', 'branch', 'media']))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50])
            ->columns([
                TextColumn::make('member.member_code')->label(__('members.fields.member_code'))->searchable()->fontFamily('mono'),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (Freeze $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('starts_at')->label(__('subscriptions.fields.starts_at'))->date()->sortable(),
                TextColumn::make('ends_at')->label(__('subscriptions.fields.ends_at'))->date()->sortable(),
                TextColumn::make('days')->label(__('freeze.fields.days'))->numeric(),
                TextColumn::make('reason')->label(__('freeze.fields.reason'))->badge(),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                IconColumn::make('fee_waived')->label(__('freeze.fields.fee_waived'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')->options(FreezeStatus::class),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('freeze.actions.approve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->authorize(fn (Freeze $record): bool => auth()->user()?->can('update', $record) === true)
                    ->requiresConfirmation()
                    ->visible(fn (Freeze $record): bool => $record->status === FreezeStatus::Pending)
                    ->action(function (Freeze $record, FreezeService $service): void {
                        try {
                            $service->approve($record);
                            Notification::make()->title(__('freeze.notifications.approved'))->success()->send();
                        } catch (\InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label(__('freeze.actions.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->authorize(fn (Freeze $record): bool => auth()->user()?->can('update', $record) === true)
                    ->requiresConfirmation()
                    ->visible(fn (Freeze $record): bool => $record->status === FreezeStatus::Pending)
                    ->action(function (Freeze $record, FreezeService $service): void {
                        $service->reject($record);
                        Notification::make()->title(__('freeze.notifications.rejected'))->warning()->send();
                    }),
                Action::make('unfreeze')
                    ->label(__('freeze.actions.unfreeze'))
                    ->icon('heroicon-o-bolt')
                    ->color('info')
                    ->authorize(fn (Freeze $record): bool => auth()->user()?->can('update', $record) === true)
                    ->requiresConfirmation()
                    ->visible(fn (Freeze $record): bool => $record->status === FreezeStatus::Active)
                    ->action(function (Freeze $record, FreezeService $service): void {
                        $service->unfreeze($record);
                        Notification::make()->title(__('freeze.notifications.unfrozen'))->success()->send();
                    }),
                EditAction::make(),
            ]);
    }
}
