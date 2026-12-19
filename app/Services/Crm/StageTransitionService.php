<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Enums\LeadActivityType;
use App\Enums\StageType;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\PipelineStage;
use App\Models\StageTransition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StageTransitionService
{
    public function move(
        Lead $lead,
        PipelineStage $targetStage,
        ?User $actor = null,
        ?int $lostReasonId = null,
        ?string $lostNote = null,
        bool $forceMove = false,
        ?string $forceReason = null,
        bool $allowConversionBypass = false,
    ): Lead {
        $lead->loadMissing(['stage', 'offers']);

        if ($lead->pipeline_id !== $targetStage->pipeline_id) {
            throw new InvalidArgumentException(__('crm.errors.stage_pipeline_mismatch'));
        }

        if ($lead->stage_id === $targetStage->id) {
            return $lead;
        }

        $currentStage = $lead->stage;
        if ($currentStage && $currentStage->type === StageType::Won) {
            throw new InvalidArgumentException(__('crm.errors.won_lead_cannot_reopen'));
        }

        // Backward move permission check
        $isBackward = $currentStage && $targetStage->sort_order < $currentStage->sort_order && $targetStage->type === StageType::Open;
        if ($isBackward && ! $forceMove && $actor && ! $actor->hasAnyRole(['Super Admin', 'Owner', 'Head of Sales', 'Sales Manager', 'Team Lead']) && ! $actor->can('leads.move_backward')) {
            throw new InvalidArgumentException(__('crm.errors.backward_move_denied'));
        }

        // Force move requires authorization + reason
        if ($forceMove) {
            if ($actor && ! $actor->hasAnyRole(['Super Admin', 'Owner']) && ! $actor->can('pipelines.force_move')) {
                throw new InvalidArgumentException(__('crm.errors.force_move_denied'));
            }
            if (blank($forceReason)) {
                throw new InvalidArgumentException(__('crm.errors.force_move_reason_required'));
            }
        }

        if (! $forceMove && ! $allowConversionBypass) {
            // Transition matrix check (if explicitly disallowed)
            if ($currentStage) {
                $rule = StageTransition::query()
                    ->where('pipeline_id', $lead->pipeline_id)
                    ->where('from_stage_id', $currentStage->id)
                    ->where('to_stage_id', $targetStage->id)
                    ->first();

                if ($rule && ! $rule->is_allowed) {
                    throw new InvalidArgumentException(__('crm.errors.transition_not_allowed'));
                }
            }

            // Hard WIP Limit Gate
            if ($targetStage->wip_limit && $targetStage->wip_mode === 'hard') {
                $currentCount = Lead::query()->where('stage_id', $targetStage->id)->count();
                if ($currentCount >= $targetStage->wip_limit) {
                    throw new InvalidArgumentException(__('crm.errors.wip_limit_reached', ['limit' => $targetStage->wip_limit]));
                }
            }

            // Stage Gates (Required Offer, Required Email, Required Plan)
            $gates = is_array($targetStage->gates) ? $targetStage->gates : [];
            if (($gates['require_offer'] ?? false) && $lead->offers()->count() === 0) {
                throw new InvalidArgumentException(__('crm.errors.gate_offer_required'));
            }
            if (($gates['require_email'] ?? false) && blank($lead->email)) {
                throw new InvalidArgumentException(__('crm.errors.gate_email_required'));
            }
            if (($gates['require_plan'] ?? false) && ! $lead->interest_plan_id) {
                throw new InvalidArgumentException(__('crm.errors.gate_plan_required'));
            }

            // Lost stage requires Lost Reason
            if ($targetStage->type === StageType::Lost && ! ($lostReasonId ?: $lead->lost_reason_id)) {
                throw new InvalidArgumentException(__('crm.errors.lost_reason_required'));
            }

            // Won stage must go through ConvertLeadService
            if ($targetStage->type === StageType::Won && ! $lead->converted_member_id) {
                throw new InvalidArgumentException(__('crm.errors.won_requires_conversion'));
            }
        }

        return DB::transaction(function () use ($lead, $currentStage, $targetStage, $actor, $lostReasonId, $lostNote, $forceMove, $forceReason): Lead {
            $lockedLead = Lead::query()->lockForUpdate()->findOrFail($lead->id);

            $updates = [
                'stage_id' => $targetStage->id,
                'stage_entered_at' => now(),
                'last_activity_at' => now(),
            ];

            if ($targetStage->type === StageType::Lost) {
                $updates['lost_reason_id'] = $lostReasonId ?: $lockedLead->lost_reason_id;
                $updates['lost_note'] = $lostNote ?: $lockedLead->lost_note;
            } elseif ($targetStage->type === StageType::Open) {
                $updates['lost_reason_id'] = null;
                $updates['lost_note'] = null;
            }

            $lockedLead->update($updates);

            $fromLabel = $currentStage?->getTranslation('name', app()->getLocale()) ?? '—';
            $toLabel = $targetStage->getTranslation('name', app()->getLocale());

            LeadActivity::query()->create([
                'lead_id' => $lockedLead->id,
                'type' => LeadActivityType::StageChange,
                'summary' => $forceMove
                    ? __('crm.activities.force_moved', ['from' => $fromLabel, 'to' => $toLabel, 'reason' => $forceReason])
                    : __('crm.activities.stage_moved', ['from' => $fromLabel, 'to' => $toLabel]),
                'user_id' => $actor?->id,
                'occurred_at' => now(),
                'payload' => [
                    'from_stage_id' => $currentStage?->id,
                    'to_stage_id' => $targetStage->id,
                    'force_move' => $forceMove,
                    'force_reason' => $forceReason,
                ],
            ]);

            return $lockedLead->fresh(['stage', 'pipeline']);
        }, attempts: 3);
    }
}
