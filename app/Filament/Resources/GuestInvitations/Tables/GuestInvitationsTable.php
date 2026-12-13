<?php

declare(strict_types=1);

namespace App\Filament\Resources\GuestInvitations\Tables;

use App\Enums\InvitationStatus;
use App\Models\GuestInvitation;
use App\Services\InvitationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class GuestInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'branch', 'redeemer'])->latest('id'))
            ->columns([
                TextColumn::make('code')->label(__('invitations.fields.code'))->searchable()->fontFamily('mono')->badge()->color('info'),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (GuestInvitation $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('guest_name')->label(__('invitations.fields.guest_name'))->searchable(),
                TextColumn::make('guest_phone')->label(__('invitations.fields.guest_phone'))->searchable(),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('redeemed_at')->label(__('invitations.fields.redeemed_at'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(InvitationStatus::class),
            ])
            ->recordActions([
                Action::make('redeem')
                    ->label(__('invitations.actions.redeem'))
                    ->icon('heroicon-o-check-circle')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (GuestInvitation $record): bool => $record->status === InvitationStatus::Pending)
                    ->action(function (GuestInvitation $record, InvitationService $service): void {
                        try {
                            $service->redeem($record);
                            Notification::make()->title(__('invitations.notifications.redeemed'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                ActionGroup::make([
                    Action::make('cancel')
                        ->label(__('subscriptions.actions.cancel'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (GuestInvitation $record): bool => $record->status === InvitationStatus::Pending)
                        ->action(fn (GuestInvitation $record) => $record->update(['status' => InvitationStatus::Cancelled])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
