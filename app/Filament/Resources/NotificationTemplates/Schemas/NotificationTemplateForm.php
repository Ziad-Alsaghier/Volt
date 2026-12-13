<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotificationTemplates\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class NotificationTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')->required()->unique(ignoreRecord: true)->maxLength(80),
            Select::make('channel')
                ->options(['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'])
                ->default('whatsapp')
                ->required(),
            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
            Textarea::make('body.ar')->label('النص بالعربية')->required()->columnSpanFull(),
            Textarea::make('body.en')->label('English Body')->required()->columnSpanFull(),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
