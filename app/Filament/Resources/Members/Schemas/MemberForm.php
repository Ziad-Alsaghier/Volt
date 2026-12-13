<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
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
                    Textarea::make('health_notes')
                        ->label(__('members.fields.health_notes'))
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label(__('members.fields.notes'))
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
