<?php

declare(strict_types=1);

namespace App\Filament\Resources\GuestInvitations;

use App\Filament\Resources\GuestInvitations\Pages\CreateGuestInvitation;
use App\Filament\Resources\GuestInvitations\Pages\EditGuestInvitation;
use App\Filament\Resources\GuestInvitations\Pages\ListGuestInvitations;
use App\Filament\Resources\GuestInvitations\Schemas\GuestInvitationForm;
use App\Filament\Resources\GuestInvitations\Tables\GuestInvitationsTable;
use App\Models\GuestInvitation;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GuestInvitationResource extends Resource
{
    protected static ?string $model = GuestInvitation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.members');
    }

    public static function getModelLabel(): string
    {
        return __('invitations.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('invitations.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return GuestInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuestInvitationsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'invitations');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuestInvitations::route('/'),
            'create' => CreateGuestInvitation::route('/create'),
            'edit' => EditGuestInvitation::route('/{record}/edit'),
        ];
    }
}
