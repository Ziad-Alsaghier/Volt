<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\MemberAddonStatus;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Services\MemberAddonService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class AddonUsageHistory extends Component
{
    #[Locked]
    public int $memberAddonId;

    public string $filter = 'all';

    #[Locked]
    public ?int $returningUsageId = null;

    public string $returnReason = '';

    public string $managerPin = '';

    public bool $requiresManagerPin = false;

    public function mount(int $memberAddonId): void
    {
        $this->memberAddonId = $memberAddonId;
    }

    #[On('addon-usage-updated')]
    public function refreshHistory(): void
    {
        // Re-renders component cleanly when parent deducts or updates addon
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'active', 'reversed'], true)) {
            $this->filter = $filter;
        }
    }

    public function openReturnModal(int $usageId): void
    {
        $user = auth()->user();
        $addon = $this->resolveAddon();
        abort_unless($user !== null && Gate::forUser($user)->allows('canInitiateReturn', $addon), 403);

        $usage = MemberAddonUsage::query()
            ->where('member_addon_id', $addon->id)
            ->findOrFail($usageId);

        if ($usage->isReversed()) {
            Notification::make()->title(__('addons.errors.usage_already_reversed'))->warning()->send();

            return;
        }

        if ($addon->status === MemberAddonStatus::Cancelled) {
            Notification::make()->title(__('addons.errors.addon_cancelled'))->danger()->send();

            return;
        }

        $this->returningUsageId = $usage->id;
        $this->returnReason = '';
        $this->managerPin = '';
        $this->requiresManagerPin = ! Gate::forUser($user)->allows('reverseUsageWithoutPin', [$addon, $usage]);
        $this->resetValidation();
    }

    public function closeReturnModal(): void
    {
        $this->returningUsageId = null;
        $this->returnReason = '';
        $this->managerPin = '';
        $this->requiresManagerPin = false;
        $this->resetValidation();
    }

    public function confirmReturn(MemberAddonService $service): void
    {
        if ($this->returningUsageId === null) {
            return;
        }

        $user = auth()->user();
        $addon = $this->resolveAddon();
        abort_unless($user !== null && Gate::forUser($user)->allows('canInitiateReturn', $addon), 403);

        $usage = MemberAddonUsage::query()
            ->where('member_addon_id', $addon->id)
            ->findOrFail($this->returningUsageId);

        $this->validate([
            'returnReason' => ['required', 'string', 'min:3', 'max:220'],
        ], [
            'returnReason.required' => __('addons.errors.reversal_reason_required'),
            'returnReason.min' => __('addons.errors.reversal_reason_required'),
        ]);

        $needsPin = ! Gate::forUser($user)->allows('reverseUsageWithoutPin', [$addon, $usage]);
        $approvedBy = null;

        if ($needsPin) {
            $pinKey = 'addon-return-pin:'.$user->id.'|'.request()->ip();
            if (RateLimiter::tooManyAttempts($pinKey, 5)) {
                Notification::make()->title(__('checkin.throttled'))->danger()->send();

                return;
            }
            RateLimiter::hit($pinKey, 60);

            $approvedBy = $service->verifyBranchManagerPin($addon->branch_id, $this->managerPin);
            if ($approvedBy === null) {
                $this->addError('managerPin', __('addons.errors.invalid_manager_pin'));
                Notification::make()->title(__('addons.errors.invalid_manager_pin'))->danger()->send();

                return;
            }

            RateLimiter::clear($pinKey);
        }

        try {
            $service->reverseUsage($usage, $this->returnReason, $user, $approvedBy);
            $this->closeReturnModal();
            $this->dispatch('addon-usage-updated', memberAddonId: $addon->id);
            Notification::make()->title(__('addons.messages.reversed'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function render(): View
    {
        $addon = $this->resolveAddon()->load([
            'member',
            'addon',
            'usages' => fn ($q) => $q->with(['performer', 'reverser', 'gymClass'])->latest('used_at')->latest('id'),
        ]);

        $allUsages = $addon->usages;
        $activeCount = $allUsages->whereNull('reversed_at')->count();
        $reversedCount = $allUsages->whereNotNull('reversed_at')->count();

        $filteredUsages = match ($this->filter) {
            'active' => $allUsages->whereNull('reversed_at'),
            'reversed' => $allUsages->whereNotNull('reversed_at'),
            default => $allUsages,
        };

        $returningUsage = $this->returningUsageId !== null
            ? $allUsages->firstWhere('id', $this->returningUsageId)
            : null;

        $user = auth()->user();
        $canInitiateReturn = $user !== null
            && $addon->status !== MemberAddonStatus::Cancelled
            && Gate::forUser($user)->allows('canInitiateReturn', $addon);

        return view('livewire.addon-usage-history', [
            'addon' => $addon,
            'usages' => $filteredUsages,
            'totalCount' => $allUsages->count(),
            'activeCount' => $activeCount,
            'reversedCount' => $reversedCount,
            'returningUsage' => $returningUsage,
            'canInitiateReturn' => $canInitiateReturn,
        ]);
    }

    private function resolveAddon(): MemberAddon
    {
        $addon = MemberAddon::query()->findOrFail($this->memberAddonId);
        abort_unless(auth()->user() !== null && Gate::forUser(auth()->user())->allows('view', $addon), 403);

        return $addon;
    }
}
