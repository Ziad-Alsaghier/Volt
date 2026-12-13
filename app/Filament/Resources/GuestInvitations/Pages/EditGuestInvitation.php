<?php

namespace App\Filament\Resources\GuestInvitations\Pages;

use App\Filament\Resources\GuestInvitations\GuestInvitationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditGuestInvitation extends EditRecord
{
    protected static string $resource = GuestInvitationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
