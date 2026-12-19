<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Enums\LeadActivityType;
use App\Enums\StageType;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\PipelineVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PipelineService
{
    public function setDefault(Pipeline $pipeline, ?User $actor = null): Pipeline
    {
        return DB::transaction(function () use ($pipeline, $actor): Pipeline {
            Pipeline::query()
                ->where('type', $pipeline->type->value)
                ->whereKeyNot($pipeline->id)
                ->update(['is_default' => false]);

            $pipeline->update(['is_default' => true]);
            $this->recordVersion($pipeline, $actor);

            return $pipeline->fresh();
        }, attempts: 3);
    }

    public function clonePipeline(Pipeline $source, ?User $actor = null): Pipeline
    {
        return DB::transaction(function () use ($source, $actor): Pipeline {
            $source->load('stages');

            $clone = Pipeline::query()->create([
                'name' => [
                    'ar' => $source->getTranslation('name', 'ar').' (نسخة)',
                    'en' => $source->getTranslation('name', 'en').' (Copy)',
                ],
                'description' => $source->getTranslations('description'),
                'type' => $source->type,
                'color' => $source->color,
                'icon' => $source->icon,
                'is_default' => false,
                'is_active' => true,
                'forecast_enabled' => $source->forecast_enabled,
                'branch_id' => $source->branch_id,
                'version' => 1,
            ]);

            foreach ($source->stages as $stage) {
                $clone->stages()->create([
                    'name' => $stage->getTranslations('name'),
                    'sort_order' => $stage->sort_order,
                    'type' => $stage->type,
                    'probability' => $stage->probability,
                    'color' => $stage->color,
                    'rotting_days' => $stage->rotting_days,
                    'wip_limit' => $stage->wip_limit,
                    'wip_mode' => $stage->wip_mode,
                    'sla_hours' => $stage->sla_hours,
                    'gates' => $stage->gates,
                ]);
            }

            $this->recordVersion($clone, $actor);

            return $clone->fresh('stages');
        }, attempts: 3);
    }

    public function deletePipeline(Pipeline $pipeline): void
    {
        if ($pipeline->is_default) {
            throw new InvalidArgumentException(__('crm.errors.cannot_delete_default_pipeline'));
        }

        if ($pipeline->leads()->withTrashed()->exists()) {
            throw new InvalidArgumentException(__('crm.errors.cannot_delete_pipeline_with_leads'));
        }

        $pipeline->delete();
    }

    public function deleteStageWithMigration(PipelineStage $stage, PipelineStage $destination, ?User $actor = null): int
    {
        if ($stage->id === $destination->id || $stage->pipeline_id !== $destination->pipeline_id) {
            throw new InvalidArgumentException(__('crm.errors.invalid_migration_stage'));
        }

        $openStagesCount = PipelineStage::query()
            ->where('pipeline_id', $stage->pipeline_id)
            ->where('type', StageType::Open->value)
            ->count();

        if ($stage->type === StageType::Open && $openStagesCount <= 1) {
            throw new InvalidArgumentException(__('crm.errors.cannot_delete_last_open_stage'));
        }

        return DB::transaction(function () use ($stage, $destination, $actor): int {
            $leads = Lead::query()->where('stage_id', $stage->id)->lockForUpdate()->get();
            $moved = 0;

            foreach ($leads as $lead) {
                $lead->update([
                    'stage_id' => $destination->id,
                    'stage_entered_at' => now(),
                ]);

                LeadActivity::query()->create([
                    'lead_id' => $lead->id,
                    'type' => LeadActivityType::StageChange,
                    'summary' => sprintf(
                        'Stage "%s" removed — migrated to "%s"',
                        $stage->getTranslation('name', 'en'),
                        $destination->getTranslation('name', 'en'),
                    ),
                    'user_id' => $actor?->id,
                    'occurred_at' => now(),
                ]);
                $moved++;
            }

            $pipeline = Pipeline::query()->findOrFail($stage->pipeline_id);
            $stage->delete();
            $this->recordVersion($pipeline, $actor);

            return $moved;
        }, attempts: 3);
    }

    public function recordVersion(Pipeline $pipeline, ?User $actor = null): PipelineVersion
    {
        $pipeline->load('stages');
        $nextVersion = ((int) $pipeline->version) + 1;
        $pipeline->updateQuietly(['version' => $nextVersion]);

        return PipelineVersion::query()->create([
            'pipeline_id' => $pipeline->id,
            'version' => $nextVersion,
            'snapshot' => [
                'name' => $pipeline->getTranslations('name'),
                'type' => $pipeline->type->value,
                'is_default' => $pipeline->is_default,
                'stages' => $pipeline->stages->map(fn (PipelineStage $s): array => [
                    'id' => $s->id,
                    'name' => $s->getTranslations('name'),
                    'sort_order' => $s->sort_order,
                    'type' => $s->type->value,
                    'probability' => $s->probability,
                    'rotting_days' => $s->rotting_days,
                    'wip_limit' => $s->wip_limit,
                    'gates' => $s->gates,
                ])->all(),
            ],
            'changed_by' => $actor?->id,
            'created_at' => now(),
        ]);
    }
}
