<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Enums\NavGroup;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Filament\Resources\Leads\Tables\LeadsTable;
use App\Models\Lead;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavGroup::SalesCrm->getLabel();
    }

    public static function getModelLabel(): string
    {
        return __('crm.leads.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('crm.leads.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if ($user === null || (! $user->isOwnerOrSuperAdmin() && ! $user->can('leads.assign'))) {
            return null;
        }

        $query = VoltDataScope::apply(Lead::query()->whereNull('owner_id'), 'leads', ['owner_id', 'created_by']);
        $unassigned = $query->count();

        return $unassigned > 0 ? (string) $unassigned : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'leads', ['owner_id', 'created_by']);
    }

    public static function form(Schema $schema): Schema
    {
        return LeadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'view' => ViewLead::route('/{record}'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }
}
