<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls\Schemas;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\Member;
use App\Models\User;
use App\Support\VoltLexicalEditor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MemberCallForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')
                ->label(__('calls.fields.member'))
                ->relationship('member', 'member_code')
                ->getOptionLabelFromRecordUsing(
                    fn (Member $record): string => $record->member_code.' — '.$record->getTranslation('name', app()->getLocale())
                )
                ->searchable(['member_code', 'phone'])
                ->preload()
                ->required()
                ->default(fn (): ?int => request()->integer('member') ?: null)
                ->disabledOn('edit'),
            Select::make('staff_id')
                ->label(__('calls.fields.staff'))
                ->relationship('staff', 'name', fn ($query) => $query->excludeSupport())
                ->searchable()
                ->preload()
                ->default(fn (): ?int => auth()->id()),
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
            TextInput::make('subject')
                ->label(__('calls.fields.subject'))
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),
            VoltLexicalEditor::make('notes')
                ->label(__('calls.fields.notes')),
            Toggle::make('create_followup')
                ->label(__('calls.actions.follow_up'))
                ->helperText(__('followups.hints.create_with_call'))
                ->live()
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
            TextInput::make('followup_subject')
                ->label(__('followups.fields.subject'))
                ->maxLength(160)
                ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
        ]);
    }
}
