<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\RoleGovernanceService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var list<string> */
    protected array $selectedPermissionKeys = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Role $role */
        $role = $this->record;
        if (app(RoleGovernanceService::class)->isImmutableRole($role)) {
            Notification::make()
                ->title(app()->getLocale() === 'ar'
                    ? 'دور Super Admin محمي ولا يمكن تعديله'
                    : 'The Super Admin role is immutable and cannot be modified.')
                ->warning()
                ->send();

            $this->redirect(RoleResource::getUrl('view', ['record' => $role]));
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;
        $data['permission_keys'] = $role->permissions()->pluck('name')->values()->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rawKeys = array_values(array_filter(
            (array) ($data['permission_keys'] ?? []),
            static fn (mixed $v): bool => is_string($v) && $v !== '',
        ));

        $actor = auth()->user();
        $governance = app(RoleGovernanceService::class);

        if ($actor !== null) {
            /** @var Role $role */
            $role = $this->record;
            $existing = $role->permissions()->pluck('name')->values()->all();

            // Non-owners cannot grant permissions they lack, nor strip permissions they don't hold
            $grantable = $governance->filterGrantablePermissions($actor, $rawKeys);
            $preservedUnowned = $actor->isOwnerOrSuperAdmin()
                ? []
                : array_values(array_filter($existing, static fn (string $p): bool => ! $actor->can($p)));

            $this->selectedPermissionKeys = array_values(array_unique([...$grantable, ...$preservedUnowned]));
        }

        return Arr::only($data, ['name']);
    }

    protected function afterSave(): void
    {
        /** @var Role $role */
        $role = $this->record;
        app(RoleGovernanceService::class)->syncRolePermissions($role, $this->selectedPermissionKeys);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->hidden(fn (): bool => app(RoleGovernanceService::class)->isImmutableRole($this->record))
                ->before(function (DeleteAction $action): void {
                    $reason = app(RoleGovernanceService::class)->getDeleteBlockReason($this->record);
                    if ($reason !== null) {
                        Notification::make()
                            ->title(app()->getLocale() === 'ar' ? 'تعذر حذف الدور' : 'Cannot Delete Role')
                            ->body($reason)
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
