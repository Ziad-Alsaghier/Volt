<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Enums\LeadActivityType;
use App\Enums\LeadTemperature;
use App\Enums\LeadType;
use App\Enums\StageType;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadOwnerHistory;
use App\Models\Member;
use App\Models\Pipeline;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeadService
{
    public function normalizePhone(string $raw): string
    {
        $clean = preg_replace('/[^\d+]/', '', trim($raw)) ?? '';

        if ($clean === '') {
            throw new InvalidArgumentException(__('crm.errors.invalid_phone'));
        }

        if (str_starts_with($clean, '00')) {
            $clean = '+'.substr($clean, 2);
        } elseif (str_starts_with($clean, '01') && strlen($clean) === 11) {
            // Egyptian mobile (01XXXXXXXXX -> +201XXXXXXXXX)
            $clean = '+20'.substr($clean, 1);
        } elseif (str_starts_with($clean, '05') && strlen($clean) === 10) {
            // Saudi mobile (05XXXXXXXX -> +9665XXXXXXXX)
            $clean = '+966'.substr($clean, 1);
        } elseif (! str_starts_with($clean, '+')) {
            $clean = config('volt-crm.default_country_code', '+20').ltrim($clean, '0');
        }

        if (! preg_match('/^\+\d{10,15}$/', $clean)) {
            throw new InvalidArgumentException(__('crm.errors.invalid_phone'));
        }

        return $clean;
    }

    public function findOpenDuplicateByPhone(string $phoneE164, ?int $ignoreLeadId = null): ?Lead
    {
        return Lead::query()
            ->where('phone_e164', $phoneE164)
            ->when($ignoreLeadId, fn ($q) => $q->whereKeyNot($ignoreLeadId))
            ->whereHas('stage', fn ($q) => $q->where('type', StageType::Open->value))
            ->first();
    }

    public function findOpenDuplicateByNationalId(?string $nationalId, ?int $ignoreLeadId = null): ?Lead
    {
        $hash = ProfileSyncService::hashNationalId($nationalId);
        if (! $hash) {
            return null;
        }

        return Lead::query()
            ->where('national_id_hash', $hash)
            ->when($ignoreLeadId, fn ($q) => $q->whereKeyNot($ignoreLeadId))
            ->whereHas('stage', fn ($q) => $q->where('type', StageType::Open->value))
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Lead
    {
        $phoneE164 = $this->normalizePhone((string) ($data['phone_e164'] ?? ''));

        if ($existing = $this->findOpenDuplicateByPhone($phoneE164)) {
            throw new InvalidArgumentException(__('crm.errors.duplicate_open_lead', ['code' => $existing->code]));
        }

        if (! empty($data['national_id']) && ($existingById = $this->findOpenDuplicateByNationalId((string) $data['national_id']))) {
            throw new InvalidArgumentException(__('crm.errors.duplicate_national_id', ['code' => $existingById->code]));
        }

        return DB::transaction(function () use ($data, $phoneE164, $actor): Lead {
            $type = $data['type'] ?? LeadType::Individual->value;
            $pipeline = isset($data['pipeline_id'])
                ? Pipeline::query()->with('stages')->findOrFail($data['pipeline_id'])
                : Pipeline::query()->with('stages')->where('type', $type)->where('is_default', true)->first()
                    ?? Pipeline::query()->with('stages')->firstOrFail();

            $stageId = $data['stage_id'] ?? $pipeline->stages->firstWhere('type', StageType::Open)?->id ?? $pipeline->stages->first()?->id;

            $expectedHalalas = (int) ($data['expected_value_halalas'] ?? 0);
            if ($expectedHalalas === 0 && ! empty($data['interest_plan_id'])) {
                $plan = Plan::query()->find($data['interest_plan_id']);
                $expectedHalalas = (int) ($plan?->price_halalas ?? 0);
            }

            $score = (int) ($data['score'] ?? 35);
            $temp = $this->temperatureFromScore($score);

            $lead = Lead::query()->create([
                ...$data,
                'phone_e164' => $phoneE164,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stageId,
                'stage_entered_at' => now(),
                'expected_value_halalas' => $expectedHalalas,
                'score' => $score,
                'temperature' => $data['temperature'] ?? $temp->value,
                'owner_id' => $data['owner_id'] ?? $actor?->id,
                'created_by' => $actor?->id,
                'last_activity_at' => now(),
            ]);

            $existingMember = Member::query()->where('phone', $phoneE164)->first();
            $summary = $existingMember
                ? __('crm.activities.lead_created_existing_member', ['code' => $existingMember->member_code])
                : __('crm.activities.lead_created');

            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'type' => LeadActivityType::System,
                'summary' => $summary,
                'user_id' => $actor?->id,
                'occurred_at' => now(),
            ]);

            return $lead->fresh(['pipeline', 'stage', 'owner']);
        }, attempts: 3);
    }

    public function logActivity(
        Lead $lead,
        LeadActivityType $type,
        string $summary,
        ?User $actor = null,
        ?string $direction = 'out',
        ?string $channelLabel = null,
        ?string $outcome = null,
        ?int $durationSeconds = null,
        int $scoreDelta = 0,
    ): LeadActivity {
        return DB::transaction(function () use ($lead, $type, $summary, $actor, $direction, $channelLabel, $outcome, $durationSeconds, $scoreDelta): LeadActivity {
            $activity = LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'type' => $type,
                'direction' => $direction,
                'channel_label' => $channelLabel,
                'outcome' => $outcome,
                'duration_seconds' => $durationSeconds,
                'summary' => $summary,
                'user_id' => $actor?->id,
                'occurred_at' => now(),
            ]);

            $newScore = max(0, min(100, (int) $lead->score + $scoreDelta));
            $updates = [
                'last_activity_at' => now(),
                'score' => $newScore,
                'temperature' => $this->temperatureFromScore($newScore),
            ];

            if ($lead->first_response_at === null && $direction === 'out' && in_array($type, [LeadActivityType::Call, LeadActivityType::Message, LeadActivityType::Meeting], true)) {
                $updates['first_response_at'] = now();
            }

            $lead->update($updates);

            return $activity;
        }, attempts: 3);
    }

    public function reassignOwner(Lead $lead, ?User $newOwner, ?User $actor = null, ?string $reason = null): Lead
    {
        return DB::transaction(function () use ($lead, $newOwner, $actor, $reason): Lead {
            $fromId = $lead->owner_id;
            $lead->update(['owner_id' => $newOwner?->id, 'last_activity_at' => now()]);

            LeadOwnerHistory::query()->create([
                'lead_id' => $lead->id,
                'from_user_id' => $fromId,
                'to_user_id' => $newOwner?->id,
                'reason' => $reason,
                'changed_by' => $actor?->id,
                'created_at' => now(),
            ]);

            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'type' => LeadActivityType::Assignment,
                'summary' => __('crm.activities.reassigned', ['owner' => $newOwner?->name ?? 'Pool']),
                'user_id' => $actor?->id,
                'occurred_at' => now(),
            ]);

            return $lead->fresh('owner');
        }, attempts: 3);
    }

    public function temperatureFromScore(int $score): LeadTemperature
    {
        $hot = (int) config('volt-crm.scoring.hot_threshold', 70);
        $warm = (int) config('volt-crm.scoring.warm_threshold', 40);

        return match (true) {
            $score >= $hot => LeadTemperature::Hot,
            $score >= $warm => LeadTemperature::Warm,
            default => LeadTemperature::Cold,
        };
    }
}
