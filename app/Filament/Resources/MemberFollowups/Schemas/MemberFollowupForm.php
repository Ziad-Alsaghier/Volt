<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups\Schemas;

use App\Models\Member;
use App\Models\User;
use App\Support\VoltLexicalEditor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MemberFollowupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')
                ->label(__('followups.fields.member'))
                ->relationship('member', 'member_code')
                ->getOptionLabelFromRecordUsing(
                    fn (Member $record): string => $record->member_code.' — '.$record->getTranslation('name', app()->getLocale())
                )
                ->searchable(['member_code', 'phone'])
                ->preload()
                ->required()
                ->default(fn (): ?int => request()->integer('member') ?: null)
                ->disabledOn('edit'),
            TextInput::make('subject')
                ->label(__('followups.fields.subject'))
                ->required()
                ->maxLength(160),
            DateTimePicker::make('due_at')
                ->label(__('followups.fields.due_at'))
                ->seconds(false)
                ->default(fn (): string => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'))
                ->required(),
            Select::make('owner_id')
                ->label(__('followups.fields.owner'))
                ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder(__('followups.fields.unassigned'))
                ->helperText(__('members.fields.sales_owner'))
                ->searchable(),
            VoltLexicalEditor::make('notes')
                ->label(__('followups.fields.notes')),
        ]);
    }
}
