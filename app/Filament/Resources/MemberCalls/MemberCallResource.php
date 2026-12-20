<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls;

use App\Filament\Resources\MemberCalls\Pages\CreateMemberCall;
use App\Filament\Resources\MemberCalls\Pages\EditMemberCall;
use App\Filament\Resources\MemberCalls\Pages\ListMemberCalls;
use App\Filament\Resources\MemberCalls\Schemas\MemberCallForm;
use App\Filament\Resources\MemberCalls\Tables\MemberCallsTable;
use App\Models\MemberCall;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MemberCallResource extends Resource
{
    protected static ?string $model = MemberCall::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.members');
    }

    public static function getModelLabel(): string
    {
        return __('calls.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('calls.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return MemberCallForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MemberCallsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberCalls::route('/'),
            'create' => CreateMemberCall::route('/create'),
            'edit' => EditMemberCall::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'member_calls', ['logged_by_id', 'staff_id']);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return VoltDataScope::apply(
            parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]),
            'member_calls',
            ['logged_by_id', 'staff_id'],
        );
    }
}
