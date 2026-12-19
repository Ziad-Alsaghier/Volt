<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Models\Lead;
use App\Models\Member;

class ProfileSyncService
{
    private static bool $syncing = false;

    public static function hashNationalId(?string $nationalId): ?string
    {
        if (blank($nationalId)) {
            return null;
        }

        return hash_hmac('sha256', trim((string) $nationalId), (string) config('app.key'));
    }

    public function syncFromLead(Lead $lead): void
    {
        if (self::$syncing || ! $lead->converted_member_id) {
            return;
        }

        $member = Member::query()->find($lead->converted_member_id);
        if (! $member) {
            return;
        }

        self::$syncing = true;

        try {
            $member->fill([
                'name' => $lead->getTranslations('name'),
                'phone' => $lead->phone_e164,
                'email' => $lead->email,
                'national_id' => $lead->national_id,
                'national_id_hash' => self::hashNationalId($lead->national_id),
                'birth_date' => $lead->birth_date,
                'gender' => $lead->gender,
                'address' => $lead->address,
                'emergency_contact_name' => $lead->emergency_contact_name,
                'emergency_contact_phone' => $lead->emergency_contact_phone,
                'health_notes' => $lead->health_notes,
                'notes' => $lead->notes,
            ]);

            if ($member->isDirty()) {
                $member->saveQuietly();
            }
        } finally {
            self::$syncing = false;
        }
    }

    public function syncFromMember(Member $member): void
    {
        if (self::$syncing) {
            return;
        }

        $lead = $member->lead_id
            ? Lead::query()->find($member->lead_id)
            : Lead::query()->where('converted_member_id', $member->id)->first();

        if (! $lead) {
            return;
        }

        self::$syncing = true;

        try {
            $lead->fill([
                'name' => $member->getTranslations('name'),
                'phone_e164' => $member->phone,
                'email' => $member->email,
                'national_id' => $member->national_id,
                'national_id_hash' => self::hashNationalId($member->national_id),
                'birth_date' => $member->birth_date,
                'gender' => $member->gender,
                'address' => $member->address,
                'emergency_contact_name' => $member->emergency_contact_name,
                'emergency_contact_phone' => $member->emergency_contact_phone,
                'health_notes' => $member->health_notes,
                'notes' => $member->notes,
            ]);

            if ($lead->isDirty()) {
                $lead->saveQuietly();
            }
        } finally {
            self::$syncing = false;
        }
    }
}
