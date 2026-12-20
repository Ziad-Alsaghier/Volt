<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\Tables;

use App\Enums\CheckInMethod;
use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\SubscriptionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['branch', 'latestSubscription.plan', 'media', 'salesOwner', 'nextFollowup']))
            ->columns([
                SpatieMediaLibraryImageColumn::make('avatar')
                    ->label('')
                    ->collection('avatar')
                    ->circular(),
                TextColumn::make('member_code')
                    ->label(__('members.fields.member_code'))
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),
                TextColumn::make('name')
                    ->label(__('members.fields.name'))
                    ->formatStateUsing(fn (Member $record): string => (string) $record->getTranslation('name', app()->getLocale()))
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('members.fields.phone'))
                    ->searchable(),
                TextColumn::make('branch.code')
                    ->label(__('members.fields.branch'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('members.fields.status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('latestSubscription.ends_at')
                    ->label(__('subscriptions.fields.ends_at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('salesOwner.name')
                    ->label(__('members.fields.sales_owner'))
                    ->placeholder(__('followups.fields.unassigned'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('nextFollowup.due_at')
                    ->label(__('followups.fields.next_due'))
                    ->date('Y-m-d')
                    ->placeholder(__('followups.fields.no_due'))
                    ->sortable()
                    ->color(fn (Member $record): string => $record->nextFollowup?->isOverdue() === true ? 'danger' : 'gray')
                    ->weight(fn (Member $record): string => $record->nextFollowup?->isOverdue() === true ? 'bold' : 'normal')
                    ->description(fn (Member $record): ?string => $record->nextFollowup?->isOverdue() === true
                        ? __('followups.buckets.overdue')
                        : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('members.fields.status'))
                    ->options(MemberStatus::class),
                SelectFilter::make('branch_id')
                    ->label(__('members.fields.branch'))
                    ->relationship('branch', 'code'),
                SelectFilter::make('sales_owner_id')
                    ->label(__('members.fields.sales_owner'))
                    ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->button()->size('xs')->color('info'),
                Action::make('quick_checkin')
                    ->label(__('checkin.actions.check_in'))
                    ->icon('heroicon-o-bolt')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->visible(fn (Member $record): bool => $record->status !== MemberStatus::Blocked)
                    ->action(function (Member $record, CheckInService $service): void {
                        $result = $service->attempt($record->member_code, (int) $record->branch_id, CheckInMethod::Manual, auth()->user());
                        $notif = Notification::make()->title($result->message);
                        $result->status->value === 'denied' ? $notif->danger()->send() : $notif->success()->send();
                    }),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('toggle_block')
                        ->label(fn (Member $record): string => $record->status === MemberStatus::Blocked ? __('members.profile.actions.unblock') : __('members.profile.actions.block'))
                        ->icon(fn (Member $record): string => $record->status === MemberStatus::Blocked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                        ->color(fn (Member $record): string => $record->status === MemberStatus::Blocked ? 'success' : 'danger')
                        ->authorize(fn (Member $record): bool => auth()->user()?->can('update', $record) === true)
                        ->requiresConfirmation()
                        ->action(function (Member $record, SubscriptionService $subService): void {
                            if ($record->status === MemberStatus::Blocked) {
                                $record->update(['blocked_reason' => null]);
                                $subService->resyncMemberStatus($record->id, forceUnblock: true);
                                Notification::make()->title(__('members.profile.notifications.unblocked'))->success()->send();
                            } else {
                                $record->update([
                                    'status' => MemberStatus::Blocked,
                                    'blocked_reason' => 'Blocked from members table',
                                ]);
                                Notification::make()->title(__('members.profile.notifications.blocked'))->warning()->send();
                            }
                        }),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
