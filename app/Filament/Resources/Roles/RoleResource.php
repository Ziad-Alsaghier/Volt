<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Resources\Roles\Tables\RolesTable;
use App\Services\RoleGovernanceService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.governance');
    }

    public static function getModelLabel(): string
    {
        return __('navigation.resources.role');
    }

    public static function getPluralModelLabel(): string
    {
        return __('navigation.resources.roles');
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.view'));
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.create'));
    }

    public static function canEdit(Model $record): bool
    {
        if ($record instanceof Role && app(RoleGovernanceService::class)->isImmutableRole($record)) {
            return false;
        }

        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.update'));
    }

    public static function canDelete(Model $record): bool
    {
        if ($record instanceof Role && app(RoleGovernanceService::class)->isImmutableRole($record)) {
            return false;
        }

        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.delete'));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['users', 'permissions']);
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
