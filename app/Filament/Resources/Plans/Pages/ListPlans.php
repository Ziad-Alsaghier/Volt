<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plans\Pages;

use App\Filament\Resources\Plans\PlanResource;
use App\Models\Plan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

class ListPlans extends ListRecords
{
    protected static string $resource = PlanResource::class;

    protected string $view = 'filament.resources.plans.list-plans';

    public string $category = 'all';

    public string $viewMode = 'cards';

    public function setCategory(string $category): void
    {
        if (in_array($category, ['all', 'ladies', 'mix'], true)) {
            $this->category = $category;
        }
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['cards', 'table'], true)) {
            $this->viewMode = $mode;
        }
    }

    /**
     * @return Collection<int, Plan>
     */
    #[Computed]
    public function showcasePlans(): Collection
    {
        return Plan::query()
            ->with('features')
            ->withCount('subscriptions')
            ->when($this->category !== 'all', fn ($q) => $q->where('category', $this->category))
            ->orderBy('sort_order')
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
