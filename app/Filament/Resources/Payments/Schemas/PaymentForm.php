<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')->label(__('members.singular'))->relationship('member', 'member_code')->searchable()->preload()->required(),
            Select::make('branch_id')->label(__('members.fields.branch'))->relationship('branch', 'code')->required(),
            TextInput::make('amount_halalas')->label(__('payments.fields.amount'))->numeric()->required(),
            Select::make('method')->label(__('payments.fields.method'))->options(PaymentMethod::class)->default(PaymentMethod::Mada->value)->required(),
            Select::make('status')->label(__('members.fields.status'))->options(PaymentStatus::class)->default(PaymentStatus::Paid->value)->required(),
            TextInput::make('reference')->label(__('payments.fields.reference'))->maxLength(100),
            DateTimePicker::make('paid_at')->label(__('payments.fields.paid_at'))->default(now())->required(),
        ]);
    }
}
