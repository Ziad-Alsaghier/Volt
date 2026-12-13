<?php

namespace App\Filament\Resources\GuestInvitations\Pages;

use App\Filament\Resources\GuestInvitations\GuestInvitationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGuestInvitations extends ListRecords
{
    protected static string $resource = GuestInvitationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
