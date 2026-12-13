<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('phone')->tel()->maxLength(30),
            Select::make('branch_id')->relationship('branch', 'code')->searchable()->preload(),
            Select::make('roles')
                ->relationship('roles', 'name')
                ->multiple()
                ->preload()
                ->disabled(fn (): bool => ! auth()->user()?->hasAnyRole(['Super Admin', 'Owner']))
                ->dehydrated(fn (): bool => (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Owner'])),
            TextInput::make('password')
                ->password()
                ->revealable()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
