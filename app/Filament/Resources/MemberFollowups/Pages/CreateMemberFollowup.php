<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups\Pages;

use App\Filament\Resources\MemberFollowups\MemberFollowupResource;
use App\Models\Member;
use App\Services\MemberFollowupService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMemberFollowup extends CreateRecord
{
    protected static string $resource = MemberFollowupResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $member = Member::query()->findOrFail((int) $data['member_id']);

        return app(MemberFollowupService::class)->create($member, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return MemberFollowupResource::getUrl('index');
    }
}
