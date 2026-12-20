<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups\Tables;

use App\Enums\FollowupState;
use App\Models\MemberFollowup;
use App\Models\User;
use App\Services\MemberFollowupService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberFollowupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'owner', 'call']))
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('due_at')
                    ->label(__('followups.fields.due_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->color(fn (MemberFollowup $record): string => $record->isOverdue() ? 'danger' : 'gray')
                    ->weight(fn (MemberFollowup $record): string => $record->isOverdue() ? 'bold' : 'normal')
                    ->description(fn (MemberFollowup $record): ?string => $record->isOverdue()
                        ? __('followups.buckets.overdue')
                        : null),
                TextColumn::make('member.member_code')
                    ->label(__('members.fields.member_code'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->description(fn (MemberFollowup $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('subject')
                    ->label(__('followups.fields.subject'))
                    ->weight('semibold')
                    ->limit(45)
                    ->searchable(),
                TextColumn::make('owner.name')
                    ->label(__('followups.fields.owner'))
                    ->placeholder(__('followups.fields.unassigned'))
                    ->searchable(),
                TextColumn::make('state')
                    ->label(__('followups.fields.state'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('call.subject')
                    ->label(__('followups.fields.source_call'))
                    ->placeholder('—')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('outcome_note')
                    ->label(__('followups.fields.outcome_note'))
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('owner_id')
                    ->label(__('followups.fields.owner'))
                    ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('state')
                    ->label(__('followups.fields.state'))
                    ->options(FollowupState::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('complete_followup')
                    ->label(__('followups.actions.complete'))
                    ->icon('heroicon-o-check-badge')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->visible(fn (MemberFollowup $record): bool => $record->isActive())
                    ->authorize(fn (MemberFollowup $record): bool => auth()->user()?->can('close', $record) === true)
                    ->schema([
                        Textarea::make('outcome_note')
                            ->label(__('followups.fields.outcome_note'))
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (MemberFollowup $record, array $data, MemberFollowupService $service): void {
                        $service->complete($record, $data['outcome_note'] ?? null, auth()->user());
                        Notification::make()->title(__('followups.messages.completed'))->success()->send();
                    }),
                Action::make('snooze_followup')
                    ->label(__('followups.actions.snooze'))
                    ->icon('heroicon-o-moon')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->visible(fn (MemberFollowup $record): bool => $record->isActive())
                    ->authorize(fn (MemberFollowup $record): bool => auth()->user()?->can('close', $record) === true)
                    ->schema([
                        DateTimePicker::make('due_at')
                            ->label(__('followups.fields.due_at'))
                            ->seconds(false)
                            ->default(fn (MemberFollowup $record): string => ($record->due_at?->copy()->addDay() ?? now()->addDay())->format('Y-m-d H:i:s'))
                            ->required(),
                        Textarea::make('reason')
                            ->label(__('followups.fields.outcome_note'))
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->action(function (MemberFollowup $record, array $data, MemberFollowupService $service): void {
                        $service->snooze($record, $data['due_at'], $data['reason'] ?? null, auth()->user());
                        Notification::make()->title(__('followups.messages.snoozed'))->success()->send();
                    }),
                ActionGroup::make([
                    Action::make('reassign_followup')
                        ->label(__('followups.actions.reassign'))
                        ->icon('heroicon-o-arrows-right-left')
                        ->visible(fn (MemberFollowup $record): bool => $record->isActive())
                        ->authorize(fn (MemberFollowup $record): bool => auth()->user()?->can('assign', $record) === true)
                        ->schema([
                            Select::make('owner_id')
                                ->label(__('followups.fields.owner'))
                                ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                                ->default(fn (MemberFollowup $record): ?int => $record->owner_id)
                                ->searchable(),
                        ])
                        ->action(function (MemberFollowup $record, array $data, MemberFollowupService $service): void {
                            $service->reassign($record, User::query()->find((int) ($data['owner_id'] ?? 0)), auth()->user());
                            Notification::make()->title(__('followups.messages.reassigned'))->success()->send();
                        }),
                    Action::make('cancel_followup')
                        ->label(__('followups.actions.cancel'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (MemberFollowup $record): bool => $record->isActive())
                        ->authorize(fn (MemberFollowup $record): bool => auth()->user()?->can('close', $record) === true)
                        ->schema([
                            Textarea::make('reason')
                                ->label(__('followups.fields.outcome_note'))
                                ->rows(2)
                                ->maxLength(1000),
                        ])
                        ->action(function (MemberFollowup $record, array $data, MemberFollowupService $service): void {
                            $service->cancel($record, $data['reason'] ?? null, auth()->user());
                            Notification::make()->title(__('followups.messages.cancelled'))->success()->send();
                        }),
                    EditAction::make()
                        ->visible(fn (MemberFollowup $record): bool => $record->isActive()),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([]);
    }
}
