<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\DTOs\CheckInResult;
use App\DTOs\FreezeImpact;
use App\Enums\AddonCategory;
use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\GuestInvitation;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\MemberAddonService;
use App\Services\OccupancyService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use UnitEnum;

/**
 * @property-read Member|null $scannedMember
 */
class FrontDesk extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.front-desk';

    public string $identifier = '';

    public string $activeTab = 'overview';

    // Manager Override
    public string $overridePin = '';

    public string $overrideReason = '';

    // Guest Invitation
    public string $guestName = '';

    public string $guestPhone = '';

    // Freeze with Live Impact Preview
    public string $freezeStartsAt = '';

    public string $freezeEndsAt = '';

    public string $freezeReason = 'travel';

    public string $freezeNotes = '';

    // Renew Subscription & Collect Payment
    public ?int $renewPlanId = null;

    public string $renewPaymentMethod = 'mada';

    public float $renewDiscountSar = 0.0;

    public float $collectAmountSar = 0.0;

    public string $collectMethod = 'mada';

    public string $collectReference = '';

    // Block / Unblock
    public string $blockReason = '';

    // Add-on Deduct Confirmation Modal & Full History Tab
    #[Locked]
    public ?int $deductAddonId = null;

    #[Locked]
    public ?int $selectedHistoryAddonId = null;

    public int $deductQuantity = 1;

    public ?int $deductClassId = null;

    public string $deductNotes = '';

    public ?float $deductWeightKg = null;

    public ?float $deductBodyFatPct = null;

    public ?int $deductCalories = null;

    #[Locked]
    public int $branchId = 1;

    #[Locked]
    public ?int $scannedMemberId = null;

    /** @var array<string, mixed>|null */
    public ?array $lastResult = null;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.front_desk');
    }

    public static function getNavigationLabel(): string
    {
        return __('checkin.front_desk');
    }

    public function getTitle(): string
    {
        return __('checkin.front_desk');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('front_desk.view') || $user->can('checkins.create'));
    }

    public function mount(): void
    {
        $this->branchId = (int) (auth()->user()?->branch_id ?? Branch::query()->value('id') ?? 1);
        $this->freezeStartsAt = today()->toDateString();
        $this->freezeEndsAt = today()->addDays(7)->toDateString();
        $this->renewPlanId = Plan::query()->where('is_active', true)->orderBy('sort_order')->value('id');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'addons', 'invitation', 'freeze', 'renew_pay', 'status'], true)) {
            $this->activeTab = $tab;
        }
    }

    #[On('addon-usage-updated')]
    public function refreshAfterAddonChange(): void
    {
        // Re-renders scannedMember property with fresh balance
    }

    public function scan(CheckInService $checkInService): void
    {
        $this->authorize('create', CheckIn::class);

        $key = 'front-desk-scan:'.(auth()->id() ?? request()->ip());
        if (RateLimiter::tooManyAttempts($key, 60)) {
            Notification::make()->title(__('checkin.throttled'))->danger()->send();

            return;
        }
        RateLimiter::hit($key, 60);

        $trimmed = trim($this->identifier);
        if ($trimmed === '') {
            return;
        }

        $result = $checkInService->attempt($trimmed, $this->branchId, CheckInMethod::Qr);
        $this->storeResult($result);
        $this->activeTab = 'overview';
        $this->identifier = '';
    }

    public function checkOutScannedMember(CheckInService $checkInService): void
    {
        if ($this->scannedMemberId === null) {
            return;
        }

        $open = CheckIn::query()
            ->where('member_id', $this->scannedMemberId)
            ->where('branch_id', $this->branchId)
            ->whereNull('checked_out_at')
            ->latest('checked_in_at')
            ->first();

        if ($open !== null) {
            $this->authorize('update', $open);
            $checkInService->checkOut($open);
            $this->lastResult = null;
            Notification::make()->title(__('checkin.notifications.checked_out'))->success()->send();
        }
    }

    public function redeemGuestInvitation(InvitationService $invitationService): void
    {
        $member = $this->scannedMember;
        $subscription = $member?->latestSubscription;

        if ($subscription === null) {
            Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

            return;
        }

        $this->authorize('create', GuestInvitation::class);

        $this->validate([
            'guestName' => ['required', 'string', 'min:2', 'max:150'],
            'guestPhone' => ['required', 'string', 'min:7', 'max:30'],
        ]);

        try {
            $invitationService->issue(
                subscription: $subscription,
                guestName: $this->guestName,
                guestPhone: $this->guestPhone,
                redeemImmediately: true,
            );
            $this->guestName = '';
            $this->guestPhone = '';
            Notification::make()->title(__('invitations.notifications.redeemed'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function quickFreeze(FreezeService $freezeService): void
    {
        $member = $this->scannedMember;
        $subscription = $member?->latestSubscription;

        if ($subscription === null) {
            Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

            return;
        }

        $this->authorize('create', Freeze::class);

        $this->validate([
            'freezeStartsAt' => ['required', 'date'],
            'freezeEndsAt' => ['required', 'date', 'after:freezeStartsAt'],
            'freezeReason' => ['required', 'string', 'in:travel,medical,injury,military,other'],
            'freezeNotes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $freezeService->request(
                subscription: $subscription,
                startsAt: CarbonImmutable::parse($this->freezeStartsAt),
                endsAt: CarbonImmutable::parse($this->freezeEndsAt),
                reason: $this->freezeReason,
                notes: $this->freezeNotes !== '' ? $this->freezeNotes : null,
            );
            $this->freezeNotes = '';
            Notification::make()->title(__('modules.portal.freeze_requested'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function approveFreeze(int $freezeId, FreezeService $freezeService): void
    {
        $freeze = Freeze::query()->whereKey($freezeId)->where('branch_id', $this->branchId)->firstOrFail();
        $this->authorize('update', $freeze);

        $freezeService->approve($freeze);
        Notification::make()->title(__('freeze.notifications.approved'))->success()->send();
    }

    public function quickUnfreeze(int $freezeId, FreezeService $freezeService): void
    {
        $freeze = Freeze::query()->whereKey($freezeId)->where('branch_id', $this->branchId)->firstOrFail();
        $this->authorize('update', $freeze);

        $freezeService->unfreeze($freeze);
        Notification::make()->title(__('freeze.notifications.unfrozen'))->success()->send();
    }

    public function renewSubscription(SubscriptionService $subscriptionService): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $this->authorize('create', Subscription::class);

        $this->validate([
            'renewPlanId' => ['required', 'integer', 'exists:plans,id'],
            'renewPaymentMethod' => ['required', 'string'],
            'renewDiscountSar' => ['numeric', 'min:0', 'max:1000000'],
        ]);

        try {
            $plan = Plan::query()->findOrFail((int) $this->renewPlanId);
            $subscriptionService->create($member, $plan, [
                'payment_method' => PaymentMethod::from($this->renewPaymentMethod),
                'discount_halalas' => (int) round($this->renewDiscountSar * 100),
            ]);

            $this->renewDiscountSar = 0.0;
            Notification::make()->title(__('members.profile.notifications.renewed'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function collectPayment(PaymentService $paymentService): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $this->authorize('create', Payment::class);

        $this->validate([
            'collectAmountSar' => ['required', 'numeric', 'min:0.01'],
            'collectMethod' => ['required', 'string'],
            'collectReference' => ['nullable', 'string', 'max:100'],
        ]);

        $sub = $member->latestSubscription;
        if ($sub === null) {
            Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

            return;
        }

        try {
            $paymentService->record(
                subscription: $sub,
                amountHalalas: (int) round($this->collectAmountSar * 100),
                method: PaymentMethod::from($this->collectMethod),
                reference: $this->collectReference !== '' ? $this->collectReference : null,
                receivedBy: auth()->user(),
            );

            $this->collectAmountSar = 0.0;
            $this->collectReference = '';
            Notification::make()->title(__('members.profile.notifications.payment_recorded'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function toggleBlock(): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $this->authorize('update', $member);

        if ($member->status === MemberStatus::Blocked) {
            $member->update(['blocked_reason' => null]);
            app(SubscriptionService::class)->resyncMemberStatus($member->id, forceUnblock: true);
            Notification::make()->title(__('members.profile.notifications.unblocked'))->success()->send();

            return;
        }

        $this->validate(['blockReason' => ['required', 'string', 'min:3', 'max:255']]);
        $member->update(['status' => MemberStatus::Blocked, 'blocked_reason' => $this->blockReason]);
        $this->blockReason = '';
        Notification::make()->title(__('members.profile.notifications.blocked'))->warning()->send();
    }

    public function overrideEntry(CheckInService $checkInService): void
    {
        $user = auth()->user();
        if ($user === null || ! ($user->isOwnerOrSuperAdmin() || $user->can('checkins.override') || $user->can('front_desk.override'))) {
            Notification::make()->title(__('checkin.override_forbidden'))->danger()->send();

            return;
        }

        $pinKey = 'front-desk-pin:'.$user->id.'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($pinKey, 5)) {
            Notification::make()->title(__('checkin.throttled'))->danger()->send();

            return;
        }
        RateLimiter::hit($pinKey, 60);

        if (! $checkInService->verifyManagerPin($user, $this->overridePin)) {
            Notification::make()->title(__('checkin.invalid_pin'))->danger()->send();

            return;
        }

        if (blank($this->overrideReason) || blank($this->lastResult['member_code'] ?? null)) {
            Notification::make()->title(__('checkin.override_reason_required'))->warning()->send();

            return;
        }

        RateLimiter::clear($pinKey);

        $result = $checkInService->attempt(
            identifier: (string) $this->lastResult['member_code'],
            branchId: $this->branchId,
            method: CheckInMethod::Manual,
            overrideBy: $user,
            overrideReason: $this->overrideReason,
        );

        $this->storeResult($result);
        $this->overridePin = '';
        $this->overrideReason = '';
    }

    public function checkOut(int $checkInId, CheckInService $checkInService): void
    {
        $user = auth()->user();
        $query = CheckIn::query()->whereKey($checkInId);

        if ($user !== null && ! $user->canViewAllBranches()) {
            $query->where('branch_id', $this->branchId);
        }

        $checkIn = $query->firstOrFail();
        $this->authorize('update', $checkIn);

        $checkInService->checkOut($checkIn);

        Notification::make()->title(__('checkin.notifications.checked_out'))->success()->send();
    }

    public function openDeductModal(int $memberAddonId): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $memberAddon = MemberAddon::query()
            ->where('member_id', $member->id)
            ->where('branch_id', $this->branchId)
            ->findOrFail($memberAddonId);

        $this->authorize('deduct', $memberAddon);

        if (! $memberAddon->isDeductible()) {
            Notification::make()->title(__('addons.errors.no_sessions_remaining'))->danger()->send();

            return;
        }

        $this->deductAddonId = $memberAddon->id;
        $this->deductQuantity = 1;
        $this->deductClassId = null;
        $this->deductNotes = '';
        $this->deductWeightKg = null;
        $this->deductBodyFatPct = null;
        $this->deductCalories = null;
        $this->resetValidation(['deductQuantity', 'deductClassId', 'deductNotes', 'deductWeightKg', 'deductBodyFatPct', 'deductCalories']);
    }

    public function closeDeductModal(): void
    {
        $this->deductAddonId = null;
        $this->deductQuantity = 1;
        $this->deductClassId = null;
        $this->deductNotes = '';
        $this->deductWeightKg = null;
        $this->deductBodyFatPct = null;
        $this->deductCalories = null;
        $this->resetValidation(['deductQuantity', 'deductClassId', 'deductNotes', 'deductWeightKg', 'deductBodyFatPct', 'deductCalories']);
    }

    public function confirmDeductAddon(MemberAddonService $service): void
    {
        if ($this->deductAddonId === null) {
            return;
        }

        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $memberAddon = MemberAddon::query()
            ->where('member_id', $member->id)
            ->where('branch_id', $this->branchId)
            ->findOrFail($this->deductAddonId);

        $this->authorize('deduct', $memberAddon);

        $maxQty = $memberAddon->remainingSessions() ?? 50;
        $this->validate([
            'deductQuantity' => ['required', 'integer', 'min:1', 'max:'.max(1, min(50, $maxQty))],
            'deductClassId' => ['nullable', 'integer', 'exists:gym_classes,id'],
            'deductNotes' => ['nullable', 'string', 'max:500'],
            'deductWeightKg' => ['nullable', 'numeric', 'min:20', 'max:350'],
            'deductBodyFatPct' => ['nullable', 'numeric', 'min:2', 'max:75'],
            'deductCalories' => ['nullable', 'integer', 'min:500', 'max:10000'],
        ]);

        $metrics = [];
        if ($memberAddon->category === AddonCategory::Nutrition) {
            if ($this->deductWeightKg !== null) {
                $metrics['current_weight_kg'] = $this->deductWeightKg;
            }
            if ($this->deductBodyFatPct !== null) {
                $metrics['body_fat_pct'] = $this->deductBodyFatPct;
            }
            if ($this->deductCalories !== null) {
                $metrics['daily_calories'] = $this->deductCalories;
            }
        }

        try {
            $service->deduct($memberAddon, $this->deductQuantity, [
                'gym_class_id' => $memberAddon->category === AddonCategory::Classes ? $this->deductClassId : null,
                'notes' => $this->deductNotes !== '' ? $this->deductNotes : 'Front Desk confirmed deduct',
                'metrics' => $metrics,
            ]);
            $deductedAddonId = $memberAddon->id;
            $this->closeDeductModal();
            $this->dispatch('addon-usage-updated', memberAddonId: $deductedAddonId);
            Notification::make()->title(__('addons.messages.deducted'))->success()->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function openAddonHistory(int $memberAddonId): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $addon = MemberAddon::query()
            ->where('member_id', $member->id)
            ->where('branch_id', $this->branchId)
            ->findOrFail($memberAddonId);

        $this->authorize('view', $addon);
        $this->selectedHistoryAddonId = $addon->id;
        $this->activeTab = 'addons';
    }

    public function getDeductAddonProperty(): ?MemberAddon
    {
        if ($this->deductAddonId === null) {
            return null;
        }

        return MemberAddon::query()
            ->with(['addon', 'member', 'trainer'])
            ->where('branch_id', $this->branchId)
            ->find($this->deductAddonId);
    }

    /** @return Collection<int, GymClass> */
    public function getAvailableClassesProperty(): Collection
    {
        return GymClass::query()
            ->where('branch_id', $this->branchId)
            ->where('is_active', true)
            ->orderBy('starts_at')
            ->get();
    }

    public function getScannedMemberProperty(): ?Member
    {
        if ($this->scannedMemberId === null) {
            return null;
        }

        return Member::query()
            ->with([
                'branch',
                'latestSubscription.plan.features',
                'freezes' => fn ($q) => $q->latest('id')->limit(5),
                'guestInvitations' => fn ($q) => $q->latest('id')->limit(5),
                'checkIns' => fn ($q) => $q->latest('checked_in_at')->limit(5),
                'payments' => fn ($q) => $q->latest('paid_at')->limit(5),
                'memberAddons' => fn ($q) => $q->with(['addon', 'trainer'])->withCount('usages')->latest('id'),
                'richNotes' => fn ($q) => $q->where('type', 'reception_alert')->where('is_pinned', true)->latest('id')->limit(3),
            ])
            ->find($this->scannedMemberId);
    }

    public function getFreezePreviewProperty(): ?FreezeImpact
    {
        $sub = $this->scannedMember?->latestSubscription;
        if ($sub === null || blank($this->freezeStartsAt) || blank($this->freezeEndsAt)) {
            return null;
        }

        try {
            return app(FreezeService::class)->previewImpact(
                subscription: $sub,
                startsAt: CarbonImmutable::parse($this->freezeStartsAt),
                endsAt: CarbonImmutable::parse($this->freezeEndsAt),
                reason: $this->freezeReason,
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return Collection<int, Plan> */
    public function getAvailablePlansProperty(): Collection
    {
        return Plan::query()->where('is_active', true)->orderBy('sort_order')->get();
    }

    /** @return array{current: int, capacity: int, percent: float} */
    public function getOccupancyProperty(): array
    {
        return app(OccupancyService::class)->snapshot($this->branchId);
    }

    /** @return Collection<int, CheckIn> */
    public function getCurrentlyInsideProperty(): Collection
    {
        return CheckIn::query()
            ->with(['member'])
            ->where('branch_id', $this->branchId)
            ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
            ->whereNull('checked_out_at')
            ->latest('checked_in_at')
            ->limit(25)
            ->get();
    }

    private function storeResult(CheckInResult $result): void
    {
        $this->scannedMemberId = $result->member?->id;

        $this->lastResult = [
            'status' => $result->status->value,
            'message' => $result->message,
            'member_name' => $result->member?->getTranslation('name', app()->getLocale()),
            'member_code' => $result->member?->member_code,
            'plan_name' => $result->subscription?->plan?->getTranslation('name', app()->getLocale()),
            'days_left' => $result->subscription?->daysRemaining(),
            'warnings' => $result->warnings,
            'reasons' => array_map(static fn ($r): string => $r->value, $result->reasons),
            'quick_actions' => $result->quickActions,
        ];
    }
}
