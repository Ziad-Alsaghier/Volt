<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuestInvitationsRelationManager extends RelationManager
{
    protected static string $relationship = 'guestInvitations';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('invitations.fields.code'))->fontFamily('mono')->badge()->color('info'),
                TextColumn::make('guest_name')->label(__('invitations.fields.guest_name')),
                TextColumn::make('guest_phone')->label(__('invitations.fields.guest_phone')),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('redeemed_at')->label(__('invitations.fields.redeemed_at'))->dateTime()->placeholder('—'),
            ]);
    }
}
