<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Tables;

use App\Services\RoleGovernanceService;
use App\Support\VoltPermissionRegistry;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';
        $totalPermissions = count(VoltPermissionRegistry::allPermissionNames());

        return $table
            ->columns([
                ViewColumn::make('name')
                    ->label($isAr ? 'الدور الوظيفي ونطاقه' : 'Role & Scope')
                    ->view('filament.tables.columns.role-info-badge')
                    ->searchable(['name'])
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label($isAr ? 'الموظفون' : 'Staff')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label($isAr ? 'الصلاحيات' : 'Permissions')
                    ->counts('permissions')
                    ->formatStateUsing(static fn (int|string $state): string => "{$state} / {$totalPermissions}")
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label($isAr ? 'آخر تحديث' : 'Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize(fn (Role $record): bool => auth()->user()?->can('view', $record) === true),
                EditAction::make()
                    ->hidden(fn (Role $record): bool => app(RoleGovernanceService::class)->isImmutableRole($record))
                    ->authorize(fn (Role $record): bool => auth()->user()?->can('update', $record) === true),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => app(RoleGovernanceService::class)->isImmutableRole($record))
                    ->authorize(fn (Role $record): bool => auth()->user()?->can('delete', $record) === true)
                    ->before(function (DeleteAction $action, Role $record): void {
                        $reason = app(RoleGovernanceService::class)->getDeleteBlockReason($record);
                        if ($reason !== null) {
                            Notification::make()
                                ->title(app()->getLocale() === 'ar' ? 'تعذر حذف الدور' : 'Cannot Delete Role')
                                ->body($reason)
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    }),
            ])
            ->defaultSort('id');
    }
}
