<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\LeadTemperature;
use App\Enums\NavGroup;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\LostReason;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\Plan;
use App\Services\Crm\LeadService;
use App\Services\Crm\StageTransitionService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use UnitEnum;

class PipelineBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.pipeline-board';

    public ?int $pipelineId = null;

    public string $search = '';

    public string $temperature = '';

    // Quick Lead Modal fields
    public bool $showQuickLeadModal = false;

    public string $quickNameAr = '';

    public string $quickNameEn = '';

    public string $quickPhone = '';

    public string $quickNationalId = '';

    public string $quickEmail = '';

    public string $quickAddress = '';

    public string $quickFitnessGoal = '';

    public ?int $quickPlanId = null;

    // Lost Reason Modal (triggered when dropping a card into a Lost stage)
    public ?int $pendingLostLeadId = null;

    public ?int $pendingLostStageId = null;

    public ?int $selectedLostReasonId = null;

    public string $lostNote = '';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavGroup::SalesCrm->getLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('crm.pages.pipeline_board');
    }

    public function getTitle(): string
    {
        return __('crm.pages.pipeline_board');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('pipeline_board.view'));
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $default = Pipeline::query()->where('is_active', true)->orderByDesc('is_default')->first();
        $this->pipelineId = $default?->id;
    }

    public function selectPipeline(int $id): void
    {
        $this->pipelineId = $id;
    }

    /**
     * @return Collection<int, Pipeline>
     */
    #[Computed]
    public function pipelines(): Collection
    {
        return Pipeline::query()->where('is_active', true)->orderByDesc('is_default')->get();
    }

    #[Computed]
    public function activePipeline(): ?Pipeline
    {
        if (! $this->pipelineId) {
            return null;
        }

        return Pipeline::query()
            ->with(['stages' => fn ($q) => $q->orderBy('sort_order')])
            ->find($this->pipelineId);
    }

    /**
     * @return array<int, list<Lead>>
     */
    #[Computed]
    public function leadsByStage(): array
    {
        if (! $this->pipelineId) {
            return [];
        }

        $leads = Lead::query()
            ->with(['owner', 'stage', 'interestPlan', 'source'])
            ->where('pipeline_id', $this->pipelineId)
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)
                    ->orWhere('phone_e164', 'like', $term)
                    ->orWhere('name', 'like', $term));
            })
            ->when($this->temperature !== '', fn ($q) => $q->where('temperature', $this->temperature))
            ->latest('updated_at')
            ->get();

        $grouped = [];
        foreach ($leads as $lead) {
            $grouped[$lead->stage_id][] = $lead;
        }

        return $grouped;
    }

    public function moveCard(int $leadId, int $targetStageId): void
    {
        $lead = Lead::query()->with(['stage', 'offers'])->find($leadId);
        $target = PipelineStage::query()->find($targetStageId);

        if (! $lead || ! $target || $lead->stage_id === $target->id) {
            return;
        }

        // If moving to Lost stage, prompt for Lost Reason first
        if ($target->type->value === 'lost') {
            $this->pendingLostLeadId = $lead->id;
            $this->pendingLostStageId = $target->id;
            $this->selectedLostReasonId = LostReason::query()->where('is_active', true)->value('id');
            $this->lostNote = '';

            return;
        }

        try {
            app(StageTransitionService::class)->move($lead, $target, auth()->user());
            unset($this->leadsByStage);

            Notification::make()
                ->title(__('crm.messages.stage_moved_success', ['stage' => $target->getTranslation('name', app()->getLocale())]))
                ->success()
                ->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function confirmLostMove(): void
    {
        if (! $this->pendingLostLeadId || ! $this->pendingLostStageId) {
            return;
        }

        $lead = Lead::query()->find($this->pendingLostLeadId);
        $target = PipelineStage::query()->find($this->pendingLostStageId);

        if (! $lead || ! $target) {
            $this->cancelLostMove();

            return;
        }

        try {
            app(StageTransitionService::class)->move(
                lead: $lead,
                targetStage: $target,
                actor: auth()->user(),
                lostReasonId: $this->selectedLostReasonId,
                lostNote: $this->lostNote ?: null,
            );
            $this->cancelLostMove();
            unset($this->leadsByStage);

            Notification::make()->title(__('crm.messages.lead_marked_lost'))->warning()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function cancelLostMove(): void
    {
        $this->pendingLostLeadId = null;
        $this->pendingLostStageId = null;
        $this->selectedLostReasonId = null;
        $this->lostNote = '';
    }

    public function createQuickLead(): void
    {
        $this->validate([
            'quickNameAr' => ['required', 'string', 'max:120'],
            'quickPhone' => ['required', 'string', 'max:32'],
            'quickNationalId' => ['nullable', 'string', 'max:32'],
            'quickEmail' => ['nullable', 'email', 'max:160'],
            'quickAddress' => ['nullable', 'string', 'max:255'],
            'quickFitnessGoal' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $branchId = auth()->user()?->branch_id ?? Branch::query()->value('id');
            app(LeadService::class)->create([
                'name' => ['ar' => $this->quickNameAr, 'en' => $this->quickNameEn ?: $this->quickNameAr],
                'phone_e164' => $this->quickPhone,
                'national_id' => $this->quickNationalId ?: null,
                'email' => $this->quickEmail ?: null,
                'address' => $this->quickAddress ?: null,
                'fitness_goal' => $this->quickFitnessGoal ?: null,
                'branch_id' => $branchId,
                'pipeline_id' => $this->pipelineId,
                'interest_plan_id' => $this->quickPlanId,
            ], auth()->user());

            $this->reset(['showQuickLeadModal', 'quickNameAr', 'quickNameEn', 'quickPhone', 'quickNationalId', 'quickEmail', 'quickAddress', 'quickFitnessGoal', 'quickPlanId']);
            unset($this->leadsByStage);

            Notification::make()->title(__('crm.messages.lead_created'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    /**
     * @return Collection<int, Plan>
     */
    #[Computed]
    public function plans(): Collection
    {
        return Plan::query()->where('is_active', true)->orderBy('sort_order')->get();
    }

    /**
     * @return Collection<int, LostReason>
     */
    #[Computed]
    public function lostReasons(): Collection
    {
        return LostReason::query()->where('is_active', true)->get();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function temperatureOptions(): array
    {
        $out = [];
        foreach (LeadTemperature::cases() as $t) {
            $out[$t->value] = $t->getLabel();
        }

        return $out;
    }
}
