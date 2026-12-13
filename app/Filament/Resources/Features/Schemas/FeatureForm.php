<?php

declare(strict_types=1);

namespace App\Filament\Resources\Features\Schemas;

use App\Enums\FeatureType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
            Select::make('type')->options(FeatureType::class)->default(FeatureType::Boolean->value)->required(),
            TextInput::make('unit')->maxLength(40),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
