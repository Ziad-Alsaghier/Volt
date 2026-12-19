<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\RoleGovernanceService;
use App\Support\VoltPermissionRegistry;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleComparisonMatrix extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.role-comparison-matrix';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('roles.matrix.nav_label');
    }

    public function getTitle(): string
    {
        return __('roles.matrix.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.compare') || $user->can('roles.view'));
    }

    /** @return list<array<string, mixed>> */
    public function getDepartmentsProperty(): array
    {
        return VoltPermissionRegistry::departments();
    }

    public function getTotalPermissionsCountProperty(): int
    {
        return count(VoltPermissionRegistry::allPermissionNames());
    }

    /** @return list<array<string, mixed>> */
    public function getRolesDataProperty(): array
    {
        $isAr = app()->getLocale() === 'ar';
        $governance = app(RoleGovernanceService::class);
        $user = auth()->user();

        return Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('id')
            ->get()
            ->map(static function (Role $role) use ($isAr, $governance, $user): array {
                $meta = VoltPermissionRegistry::getRoleMeta((string) $role->name);
                $isImmutable = $governance->isImmutableRole($role);
                $canEdit = ! $isImmutable && $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('roles.update'));

                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'title' => $isAr ? $meta['title_ar'] : $meta['title_en'],
                    'scope' => $isAr ? $meta['scope_ar'] : $meta['scope_en'],
                    'risk_level' => $meta['risk_level'],
                    'users_count' => (int) $role->users_count,
                    'is_immutable' => $isImmutable,
                    'can_edit' => $canEdit,
                    'edit_url' => $canEdit ? RoleResource::getUrl('edit', ['record' => $role]) : null,
                    'permissions' => $role->permissions->pluck('name')->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
