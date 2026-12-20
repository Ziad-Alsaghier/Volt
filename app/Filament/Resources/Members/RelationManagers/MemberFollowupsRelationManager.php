<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use App\Enums\FollowupState;
use App\Models\Member;
use App\Models\MemberFollowup;
use App\Models\User;
use App\Services\MemberFollowupService;
use App\Support\VoltLexicalEditor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberFollowupsRelationManager extends RelationManager
{
    protected static string $relationship = 'followups';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('followups.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('subject')
                ->label(__('followups.fields.subject'))
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),
            DateTimePicker::make('due_at')
                ->label(__('followups.fields.due_at'))
                ->seconds(false)
                ->default(fn (): string => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'))
                ->required(),
            Select::make('owner_id')
                ->label(__('followups.fields.owner'))
                ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder(__('followups.fields.unassigned'))
                ->searchable(),
            VoltLexicalEditor::make('notes')
                ->label(__('followups.fields.notes')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['owner:id,name', 'call:id,subject']))
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('due_at')
                    ->label(__('followups.fields.due_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->color(fn (MemberFollowup $record): string => $record->isOverdue() ? 'danger' : 'gray')
                    ->weight(fn (MemberFollowup $record): string => $record->isOverdue() ? 'bold' : 'normal'),
                TextColumn::make('subject')
                    ->label(__('followups.fields.subject'))
                    ->weight('semibold')
                    ->limit(50),
                TextColumn::make('owner.name')
                    ->label(__('followups.fields.owner'))
                    ->placeholder(__('followups.fields.unassigned')),
                TextColumn::make('state')
                    ->label(__('followups.fields.state'))
                    ->badge(),
                TextColumn::make('outcome_note')
                    ->label(__('followups.fields.outcome_note'))
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label(__('followups.fields.state'))
                    ->options(FollowupState::class),
                SelectFilter::make('owner_id')
                    ->label(__('followups.fields.owner'))
                    ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('followups.actions.create'))
                    ->modalWidth('4xl')
                    ->using(function (array $data): MemberFollowup {
                        /** @var Member $member */
                        $member = $this->getOwnerRecord();

                        return app(MemberFollowupService::class)->create($member, $data, auth()->user());
                    })
                    ->successNotificationTitle(__('followups.messages.created')),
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
                        ->modalWidth('4xl')
                        ->visible(fn (MemberFollowup $record): bool => $record->isActive()),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
