<?php

declare(strict_types=1);

namespace App\Filament\Resources\Freezes\Schemas;

use App\Enums\FreezeStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FreezeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')
                ->label(__('members.singular'))
                ->relationship('member', 'member_code')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('subscription_id')
                ->label(__('subscriptions.singular'))
                ->relationship('subscription', 'ulid')
                ->required(),
            Select::make('branch_id')
                ->label(__('members.fields.branch'))
                ->relationship('branch', 'code')
                ->required(),
            DatePicker::make('starts_at')->label(__('subscriptions.fields.starts_at'))->required(),
            DatePicker::make('ends_at')->label(__('subscriptions.fields.ends_at'))->required(),
            TextInput::make('days')->label(__('freeze.fields.days'))->numeric()->required(),
            Select::make('reason')
                ->label(__('freeze.fields.reason'))
                ->options([
                    'medical' => __('freeze.reasons.medical'),
                    'travel' => __('freeze.reasons.travel'),
                    'injury' => __('freeze.reasons.injury'),
                    'military' => __('freeze.reasons.military'),
                    'other' => __('freeze.reasons.other'),
                ])
                ->required(),
            Select::make('status')
                ->label(__('members.fields.status'))
                ->options(FreezeStatus::class)
                ->default(FreezeStatus::Pending->value)
                ->required(),
            TextInput::make('fee_halalas')->label(__('freeze.fields.fee'))->numeric()->default(0),
            Toggle::make('fee_waived')->label(__('freeze.fields.fee_waived'))->default(false),
            SpatieMediaLibraryFileUpload::make('attachments')
                ->label(__('freeze.fields.medical_proof'))
                ->collection('attachments')
                ->disk(config('filesystems.default', 'local'))
                ->visibility('private')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(10240)
                ->columnSpanFull(),
            Textarea::make('notes')->label(__('members.fields.notes'))->columnSpanFull(),
        ]);
    }
}
