<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls\Pages;

use App\Filament\Resources\MemberCalls\MemberCallResource;
use App\Models\Member;
use App\Services\MemberCallService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMemberCall extends CreateRecord
{
    protected static string $resource = MemberCallResource::class;

    /**
     * The call is written by the service, not by the page: one submit can also
     * schedule the follow-up, and the service is the only path that validates it.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $member = Member::query()->findOrFail((int) $data['member_id']);

        return app(MemberCallService::class)->log($member, $data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return MemberCallResource::getUrl('index');
    }
}
