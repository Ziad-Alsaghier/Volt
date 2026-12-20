<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups;

use App\Filament\Resources\MemberFollowups\Pages\CreateMemberFollowup;
use App\Filament\Resources\MemberFollowups\Pages\EditMemberFollowup;
use App\Filament\Resources\MemberFollowups\Pages\ListMemberFollowups;
use App\Filament\Resources\MemberFollowups\Schemas\MemberFollowupForm;
use App\Filament\Resources\MemberFollowups\Tables\MemberFollowupsTable;
use App\Models\MemberFollowup;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MemberFollowupResource extends Resource
{
    protected static ?string $model = MemberFollowup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.members');
    }

    public static function getModelLabel(): string
    {
        return __('followups.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('followups.due_screen');
    }

    public static function getNavigationLabel(): string
    {
        return __('followups.due_screen');
    }

    /**
     * Overdue items are the number the desk needs at a glance.
     */
    public static function getNavigationBadge(): ?string
    {
        if (auth()->user()?->can('member_followups.view') !== true
            && auth()->user()?->can('member_followups.view_own') !== true
            && auth()->user()?->can('member_followups.view_branch') !== true) {
            return null;
        }

        $overdue = static::scopedQuery()->overdue()->count();

        return $overdue > 0 ? (string) $overdue : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function scopedQuery(): Builder
    {
        return VoltDataScope::apply(MemberFollowup::query(), 'member_followups', ['owner_id', 'created_by']);
    }

    public static function form(Schema $schema): Schema
    {
        return MemberFollowupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MemberFollowupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberFollowups::route('/'),
            'create' => CreateMemberFollowup::route('/create'),
            'edit' => EditMemberFollowup::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'member_followups', ['owner_id', 'created_by']);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return VoltDataScope::apply(
            parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]),
            'member_followups',
            ['owner_id', 'created_by'],
        );
    }
}
