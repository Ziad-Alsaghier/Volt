<?php

declare(strict_types=1);

namespace App\Filament\Resources\GymClasses\Schemas;

use App\Enums\Gender;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GymClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')->relationship('branch', 'code')->required(),
            Select::make('trainer_id')->relationship('trainer', 'name', fn ($query) => $query->excludeSupport())->searchable()->preload(),
            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
            Select::make('day_of_week')
                ->options([
                    'sunday' => 'Sunday',
                    'monday' => 'Monday',
                    'tuesday' => 'Tuesday',
                    'wednesday' => 'Wednesday',
                    'thursday' => 'Thursday',
                    'friday' => 'Friday',
                    'saturday' => 'Saturday',
                ])
                ->required(),
            TextInput::make('starts_at')->placeholder('18:00')->required(),
            TextInput::make('ends_at')->placeholder('19:00')->required(),
            TextInput::make('capacity')->numeric()->default(20)->required(),
            Select::make('gender_restriction')->options(Gender::class)->default(Gender::All->value)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
