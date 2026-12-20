<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Support\VoltLexicalEditor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('members.sections.identity'))
                ->columns(2)
                ->schema([
                    SpatieMediaLibraryFileUpload::make('avatar')
                        ->label(__('members.fields.avatar'))
                        ->collection('avatar')
                        ->disk(config('filesystems.default', 'local'))
                        ->visibility('private')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->avatar()
                        ->columnSpanFull(),
                    TextInput::make('name.ar')
                        ->label(__('members.fields.name_ar'))
                        ->required()
                        ->maxLength(150),
                    TextInput::make('name.en')
                        ->label(__('members.fields.name_en'))
                        ->required()
                        ->maxLength(150),
                    TextInput::make('member_code')
                        ->label(__('members.fields.member_code'))
                        ->disabledOn('edit')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->maxLength(30),
                    Select::make('branch_id')
                        ->label(__('members.fields.branch'))
                        ->relationship('branch', 'code')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('gender')
                        ->label(__('members.fields.gender'))
                        ->options([
                            Gender::Male->value => Gender::Male->getLabel(),
                            Gender::Female->value => Gender::Female->getLabel(),
                        ])
                        ->required(),
                    DatePicker::make('birth_date')
                        ->label(__('members.fields.birth_date')),
                    Select::make('status')
                        ->label(__('members.fields.status'))
                        ->options(MemberStatus::class)
                        ->default(MemberStatus::Lead->value)
                        ->required(),
                    TextInput::make('national_id')
                        ->label(__('members.fields.national_id'))
                        ->maxLength(50),
                ]),
            Section::make(__('members.sections.measurements'))
                ->description(__('members.sections.measurements_desc'))
                ->columns(3)
                ->schema([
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
                    TextInput::make('chest_cm')
                        ->label(__('character3d.measurements.chest_cm'))
                        ->numeric()->minValue(60)->maxValue(170)->step(0.5)->suffix('cm'),
                    TextInput::make('waist_cm')
                        ->label(__('character3d.measurements.waist_cm'))
                        ->numeric()->minValue(45)->maxValue(170)->step(0.5)->suffix('cm'),
                    TextInput::make('hips_cm')
                        ->label(__('character3d.measurements.hips_cm'))
                        ->numeric()->minValue(60)->maxValue(180)->step(0.5)->suffix('cm'),
                    TextInput::make('neck_cm')
                        ->label(__('character3d.measurements.neck_cm'))
                        ->numeric()->minValue(26)->maxValue(55)->step(0.5)->suffix('cm'),
                    TextInput::make('shoulder_cm')
                        ->label(__('character3d.measurements.shoulder_cm'))
                        ->numeric()->minValue(30)->maxValue(60)->step(0.5)->suffix('cm'),
                    TextInput::make('thigh_cm')
                        ->label(__('character3d.measurements.thigh_cm'))
                        ->numeric()->minValue(38)->maxValue(92)->step(0.5)->suffix('cm'),
                    TextInput::make('calf_cm')
                        ->label(__('character3d.measurements.calf_cm'))
                        ->numeric()->minValue(24)->maxValue(58)->step(0.5)->suffix('cm'),
                ]),
            Section::make(__('members.sections.contact'))
                ->columns(2)
                ->schema([
                    TextInput::make('phone')
                        ->label(__('members.fields.phone'))
                        ->tel()
                        ->required()
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label(__('members.fields.email'))
                        ->email()
                        ->maxLength(255),
                    Toggle::make('whatsapp_enabled')
                        ->label(__('members.fields.whatsapp_enabled'))
                        ->default(true),
                    TextInput::make('address')
                        ->label(__('members.fields.address'))
                        ->maxLength(255),
                    TextInput::make('emergency_contact_name')
                        ->label(__('members.fields.emergency_contact_name'))
                        ->maxLength(150),
                    TextInput::make('emergency_contact_phone')
                        ->label(__('members.fields.emergency_contact_phone'))
                        ->tel()
                        ->maxLength(30),
                    VoltLexicalEditor::make('health_notes', compact: true)
                        ->label(__('members.fields.health_notes')),
                    VoltLexicalEditor::make('notes', compact: true)
                        ->label(__('members.fields.notes')),
                ]),
        ]);
    }
}
