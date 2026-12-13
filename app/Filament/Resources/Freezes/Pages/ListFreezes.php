<?php

namespace App\Filament\Resources\Freezes\Pages;

use App\Filament\Resources\Freezes\FreezeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFreezes extends ListRecords
{
    protected static string $resource = FreezeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
