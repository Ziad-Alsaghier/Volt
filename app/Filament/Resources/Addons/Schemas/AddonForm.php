<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addons\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AddonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
            TextInput::make('price_halalas')->label(__('plans.fields.price_halalas'))->numeric()->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
