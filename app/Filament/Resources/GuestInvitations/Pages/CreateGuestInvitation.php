<?php

namespace App\Filament\Resources\GuestInvitations\Pages;

use App\Filament\Resources\GuestInvitations\GuestInvitationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGuestInvitation extends CreateRecord
{
    protected static string $resource = GuestInvitationResource::class;
}
