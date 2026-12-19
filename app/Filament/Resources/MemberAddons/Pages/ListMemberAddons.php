<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberAddons\Pages;

use App\Filament\Resources\MemberAddons\MemberAddonResource;
use Filament\Resources\Pages\ListRecords;

class ListMemberAddons extends ListRecords
{
    protected static string $resource = MemberAddonResource::class;
}
