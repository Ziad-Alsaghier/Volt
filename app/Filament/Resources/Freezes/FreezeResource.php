<?php

declare(strict_types=1);

namespace App\Filament\Resources\Freezes;

use App\Filament\Resources\Freezes\Pages\CreateFreeze;
use App\Filament\Resources\Freezes\Pages\EditFreeze;
use App\Filament\Resources\Freezes\Pages\ListFreezes;
use App\Filament\Resources\Freezes\Schemas\FreezeForm;
use App\Filament\Resources\Freezes\Tables\FreezesTable;
use App\Models\Freeze;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FreezeResource extends Resource
{
    protected static ?string $model = Freeze::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.members');
    }

    public static function getModelLabel(): string
    {
        return __('freeze.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('freeze.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return FreezeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FreezesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'freezes', ['approved_by']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFreezes::route('/'),
            'create' => CreateFreeze::route('/create'),
            'edit' => EditFreeze::route('/{record}/edit'),
        ];
    }
}
