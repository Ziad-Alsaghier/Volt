<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('navigation.resources.role'))
                ->schema([
                    TextInput::make('name')->required()->unique(ignoreRecord: true)->maxLength(80),
                    CheckboxList::make('permissions')
                        ->relationship('permissions', 'name')
                        ->columns(4)
                        ->searchable()
                        ->bulkToggleable()
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
