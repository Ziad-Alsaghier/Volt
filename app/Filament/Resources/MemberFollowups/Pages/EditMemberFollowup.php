<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups\Pages;

use App\Filament\Resources\MemberFollowups\MemberFollowupResource;
use App\Services\MemberFollowupService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMemberFollowup extends EditRecord
{
    protected static string $resource = MemberFollowupResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(MemberFollowupService::class)->updateDetails($record, $data, auth()->user());
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
