<?php

declare(strict_types=1);

namespace App\Filament\Resources\GuestInvitations\Schemas;

use App\Enums\InvitationStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GuestInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')
                ->label(__('members.singular'))
                ->relationship('member', 'member_code')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('subscription_id')
                ->label(__('subscriptions.singular'))
                ->relationship('subscription', 'ulid')
                ->required(),
            Select::make('branch_id')
                ->label(__('members.fields.branch'))
                ->relationship('branch', 'code')
                ->required(),
            TextInput::make('guest_name')
                ->label(__('invitations.fields.guest_name'))
                ->required()
                ->maxLength(150),
            TextInput::make('guest_phone')
                ->label(__('invitations.fields.guest_phone'))
                ->tel()
                ->required()
                ->maxLength(30),
            Select::make('status')
                ->label(__('members.fields.status'))
                ->options(InvitationStatus::class)
                ->default(InvitationStatus::Pending->value)
                ->required(),
            DateTimePicker::make('expires_at')->label(__('invitations.fields.expires_at')),
            Textarea::make('notes')->label(__('members.fields.notes'))->columnSpanFull(),
        ]);
    }
}
