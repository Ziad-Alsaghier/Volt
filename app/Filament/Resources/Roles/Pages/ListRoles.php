<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Pages\RoleComparisonMatrix;
use App\Filament\Resources\Roles\RoleResource;
use App\Support\VoltPermissionRegistry;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    public function content(Schema $schema): Schema
    {
        $isAr = app()->getLocale() === 'ar';
        $totalRoles = Role::query()->count();
        $systemRoles = Role::query()->whereIn('name', VoltPermissionRegistry::SYSTEM_ROLES)->count();
        $customRoles = Role::query()->whereNotIn('name', VoltPermissionRegistry::SYSTEM_ROLES)->count();
        $unusedRoles = Role::query()->doesntHave('users')->count();

        $cards = [
            [
                'label' => $isAr ? 'إجمالي الأدوار' : 'Total Roles',
                'value' => $totalRoles,
                'sub' => $isAr ? 'دور وظيفي' : 'roles',
                'icon' => 'heroicon-o-shield-check',
                'tone' => 'red',
            ],
            [
                'label' => $isAr ? 'الأدوار الأساسية' : 'System Roles',
                'value' => $systemRoles,
                'sub' => $isAr ? 'مدمجة بالنظام' : 'built-in',
                'icon' => 'heroicon-o-lock-closed',
                'tone' => 'cyan',
            ],
            [
                'label' => $isAr ? 'الأدوار المخصصة' : 'Custom Roles',
                'value' => $customRoles,
                'sub' => $isAr ? 'منشأة ومعدلة' : 'tailored',
                'icon' => 'heroicon-o-sparkles',
                'tone' => 'emerald',
            ],
            [
                'label' => $isAr ? 'أدوار بدون موظفين' : 'Unused Roles',
                'value' => $unusedRoles,
                'sub' => $isAr ? 'غير مرتبطة' : '0 staff',
                'icon' => 'heroicon-o-user-minus',
                'tone' => 'amber',
            ],
        ];

        return $schema
            ->components([
                View::make('filament.components.list-kpi-strip')
                    ->viewData(['cards' => $cards]),
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            ]);
    }

    protected function getHeaderActions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            Action::make('compare_matrix')
                ->label($isAr ? 'مصفوفة مقارنة الأدوار' : 'Compare Roles Matrix')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->outlined()
                ->visible(fn (): bool => RoleComparisonMatrix::canAccess())
                ->url(fn (): string => RoleComparisonMatrix::getUrl()),
            CreateAction::make()
                ->label($isAr ? 'إنشاء دور وظيفي جديد' : 'Create New Role')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function getTabs(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'all' => Tab::make($isAr ? 'جميع الأدوار' : 'All Roles')
                ->icon('heroicon-o-shield-check')
                ->badge(Role::query()->count())
                ->badgeColor('primary'),
            'assigned' => Tab::make($isAr ? 'أدوار لها موظفون' : 'With Staff')
                ->icon('heroicon-o-users')
                ->badge(Role::query()->has('users')->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->has('users')),
            'core' => Tab::make($isAr ? 'النظام الأساسية' : 'System Core')
                ->icon('heroicon-o-lock-closed')
                ->badge(Role::query()->whereIn('name', VoltPermissionRegistry::SYSTEM_ROLES)->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('name', VoltPermissionRegistry::SYSTEM_ROLES)),
            'custom' => Tab::make($isAr ? 'أدوار مخصصة' : 'Custom Roles')
                ->icon('heroicon-o-sparkles')
                ->badge(Role::query()->whereNotIn('name', VoltPermissionRegistry::SYSTEM_ROLES)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotIn('name', VoltPermissionRegistry::SYSTEM_ROLES)),
        ];
    }
}
