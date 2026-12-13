<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\PaymentStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')->relationship('branch', 'code')->required(),
            Select::make('member_id')->relationship('member', 'member_code')->searchable()->preload()->required(),
            TextInput::make('subtotal_halalas')->numeric()->required(),
            TextInput::make('tax_halalas')->numeric()->default(0),
            TextInput::make('total_halalas')->numeric()->required(),
            TextInput::make('paid_halalas')->numeric()->default(0),
            Select::make('status')->options(PaymentStatus::class)->default(PaymentStatus::Paid->value)->required(),
            DateTimePicker::make('issued_at')->default(now())->required(),
            DatePicker::make('due_at')->nullable(),
        ]);
    }
}
