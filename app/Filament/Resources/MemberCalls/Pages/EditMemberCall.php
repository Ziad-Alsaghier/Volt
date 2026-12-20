<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls\Pages;

use App\Filament\Resources\MemberCalls\MemberCallResource;
use App\Services\MemberCallService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMemberCall extends EditRecord
{
    protected static string $resource = MemberCallResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(MemberCallService::class)->update($record, $data, auth()->user());
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
