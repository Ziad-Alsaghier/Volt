<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls\Pages;

use App\Filament\Resources\MemberCalls\MemberCallResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMemberCalls extends ListRecords
{
    protected static string $resource = MemberCallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('calls.actions.create')),
        ];
    }
}
