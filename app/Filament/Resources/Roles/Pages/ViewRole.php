<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Services\RoleGovernanceService;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    public function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema, readOnly: true);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;
        $data['permission_keys'] = $role->permissions()->pluck('name')->values()->all();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->hidden(fn (): bool => app(RoleGovernanceService::class)->isImmutableRole($this->record))
                ->authorize(fn (): bool => auth()->user()?->can('update', $this->record) === true),
        ];
    }
}
