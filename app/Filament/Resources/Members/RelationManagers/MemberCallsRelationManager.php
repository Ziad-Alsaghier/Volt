<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\User;
use App\Services\MemberCallService;
use App\Support\SafeHtml;
use App\Support\VoltLexicalEditor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MemberCallsRelationManager extends RelationManager
{
    protected static string $relationship = 'calls';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('calls.profile.history');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('direction')
                ->label(__('calls.fields.direction'))
                ->options(CallDirection::class)
                ->default(CallDirection::Outgoing->value)
                ->required(),
            Select::make('outcome')
                ->label(__('calls.fields.outcome'))
                ->options(CallOutcome::class)
                ->default(CallOutcome::Answered->value)
                ->required(),
            DateTimePicker::make('called_at')
                ->label(__('calls.fields.called_at'))
                ->seconds(false)
                ->default(fn (): string => now()->format('Y-m-d H:i:s'))
                ->required(),
            TextInput::make('duration_seconds')
                ->label(__('calls.fields.duration_seconds'))
                ->numeric()
                ->minValue(0)
                ->maxValue(86400)
                ->default(0),
            Select::make('staff_id')
                ->label(__('calls.fields.staff'))
                ->options(fn (): array => User::query()->excludeSupport()->orderBy('name')->pluck('name', 'id')->all())
                ->default(fn (): ?int => auth()->id())
                ->searchable(),
            TextInput::make('subject')
                ->label(__('calls.fields.subject'))
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),
            VoltLexicalEditor::make('notes')
                ->label(__('calls.fields.notes')),
            Toggle::make('create_followup')
                ->label(__('calls.actions.follow_up'))
                ->live()
                ->default(false)
                ->visible(fn (string $operation): bool => $operation === 'create')
                ->columnSpanFull(),
            DateTimePicker::make('followup_due_at')
                ->label(__('followups.fields.due_at'))
                ->seconds(false)
                ->default(fn (): string => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'))
                ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
            Select::make('followup_owner_id')
                ->label(__('followups.fields.owner'))
                ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder(__('followups.fields.unassigned'))
                ->searchable()
                ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['staff:id,name', 'loggedBy:id,name']))
            ->defaultSort('called_at', 'desc')
            ->columns([
                TextColumn::make('called_at')
                    ->label(__('calls.fields.called_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('direction')
                    ->label(__('calls.fields.direction'))
                    ->badge(),
                TextColumn::make('outcome')
                    ->label(__('calls.fields.outcome'))
                    ->badge(),
                TextColumn::make('subject')
                    ->label(__('calls.fields.subject'))
                    ->weight('semibold')
                    ->limit(45)
                    ->description(fn (MemberCall $record): string => SafeHtml::plainExcerpt($record->notes, 60)),
                TextColumn::make('duration_seconds')
                    ->label(__('calls.fields.duration'))
                    ->formatStateUsing(fn (MemberCall $record): string => $record->durationLabel())
                    ->alignCenter(),
                TextColumn::make('staff.name')
                    ->label(__('calls.fields.staff'))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('outcome')
                    ->label(__('calls.filters.outcome'))
                    ->options(CallOutcome::class),
                SelectFilter::make('direction')
                    ->label(__('calls.filters.direction'))
                    ->options(CallDirection::class),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('calls.actions.log'))
                    ->modalWidth('4xl')
                    ->using(function (array $data): MemberCall {
                        /** @var Member $member */
                        $member = $this->getOwnerRecord();

                        return app(MemberCallService::class)->log($member, $data, auth()->user());
                    })
                    ->successNotificationTitle(__('calls.messages.logged')),
            ])
            ->recordActions([
                Action::make('preview_call')
                    ->label(__('calls.actions.view'))
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->modalHeading(fn (MemberCall $record): string => $record->subject)
                    ->modalContent(fn (MemberCall $record): HtmlString => new HtmlString(
                        '<div class="volt-rich-content rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-black/30 p-4">'
                        .($record->safeNotes() !== '' ? $record->safeNotes() : '<span class="text-zinc-500">—</span>')
                        .'</div>'
                    ))
                    ->modalSubmitAction(false),
                ActionGroup::make([
                    EditAction::make()->modalWidth('4xl'),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
