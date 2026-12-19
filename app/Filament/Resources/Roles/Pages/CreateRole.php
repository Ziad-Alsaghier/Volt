<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\RoleGovernanceService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @var list<string> */
    protected array $selectedPermissionKeys = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawKeys = array_values(array_filter(
            (array) ($data['permission_keys'] ?? []),
            static fn (mixed $v): bool => is_string($v) && $v !== '',
        ));

        $actor = auth()->user();
        $governance = app(RoleGovernanceService::class);

        if ($actor !== null) {
            $escalated = $governance->findEscalatedPermissions($actor, $rawKeys);
            if ($escalated !== []) {
                Notification::make()
                    ->title(app()->getLocale() === 'ar' ? 'تم منع تصعيد الصلاحيات' : 'Privilege Escalation Blocked')
                    ->body(app()->getLocale() === 'ar'
                        ? 'تم استبعاد صلاحيات لا تملكها من الدور الجديد.'
                        : 'Permissions you do not hold were stripped from the new role.')
                    ->warning()
                    ->send();
            }

            $this->selectedPermissionKeys = $governance->filterGrantablePermissions($actor, $rawKeys);
        }

        return [
            ...Arr::only($data, ['name']),
            'guard_name' => 'web',
        ];
    }

    protected function afterCreate(): void
    {
        /** @var Role $role */
        $role = $this->record;
        app(RoleGovernanceService::class)->syncRolePermissions($role, $this->selectedPermissionKeys);
    }
}
