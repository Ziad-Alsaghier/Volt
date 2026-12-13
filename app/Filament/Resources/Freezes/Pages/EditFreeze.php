<?php

namespace App\Filament\Resources\Freezes\Pages;

use App\Filament\Resources\Freezes\FreezeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditFreeze extends EditRecord
{
    protected static string $resource = FreezeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
