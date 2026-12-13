<?php

declare(strict_types=1);

namespace App\Filament\Resources\Branches\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
            TextInput::make('code')->label('Code')->required()->maxLength(20),
            TextInput::make('city')->label('City')->required()->maxLength(100),
            TextInput::make('phone')->label(__('members.fields.phone'))->tel(),
            TextInput::make('capacity')->label('Capacity')->numeric()->default(120)->required(),
            TextInput::make('address')->label(__('members.fields.address'))->columnSpanFull(),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
