<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Gender;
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
            Select::make('gender')
                ->label(__('character3d.stats.gender'))
                ->options(Gender::class)
                ->default(Gender::Male)
                ->required(),
            TextInput::make('height_cm')
                ->label(__('character3d.measurements.height_cm'))
                ->numeric()->minValue(120)->maxValue(230)->step(0.5)->suffix('cm'),
            TextInput::make('weight_kg')
                ->label(__('character3d.measurements.weight_kg'))
                ->numeric()->minValue(30)->maxValue(220)->step(0.5)->suffix('kg'),
            TextInput::make('body_fat_pct')
                ->label(__('character3d.measurements.body_fat_pct'))
                ->numeric()->minValue(3)->maxValue(60)->step(0.5)->suffix('%'),
            TextInput::make('muscle_mass_kg')
                ->label(__('character3d.measurements.muscle_mass_kg'))
                ->numeric()->minValue(15)->maxValue(120)->step(0.5)->suffix('kg'),
            Select::make('branch_id')->relationship('branch', 'code')->searchable()->preload(),
            Select::make('roles')
                ->relationship(
                    name: 'roles',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn ($query) => auth()->user()?->isSuperAdmin()
                        ? $query
                        : $query->where('name', '!=', 'Super Admin'),
                )
                ->multiple()
                ->preload()
                ->disabled(fn (): bool => ! (auth()->user()?->isOwnerOrSuperAdmin() || auth()->user()?->can('users.assign_roles')))
                ->dehydrated(fn (): bool => (bool) (auth()->user()?->isOwnerOrSuperAdmin() || auth()->user()?->can('users.assign_roles'))),
            TextInput::make('password')
                ->password()
                ->revealable()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
