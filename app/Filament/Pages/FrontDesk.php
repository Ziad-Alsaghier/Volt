<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\DTOs\CheckInResult;
use App\DTOs\FreezeImpact;
use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\OccupancyService;
use App\Services\SubscriptionService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use UnitEnum;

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

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager', 'Receptionist']) || $user->can('checkins.create'));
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
        if (in_array($tab, ['overview', 'invitation', 'freeze', 'renew_pay', 'status'], true)) {
            $this->activeTab = $tab;
        }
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
            'renewDiscountSar' => ['numeric', 'min:0'],
        ]);

        $plan = Plan::query()->findOrFail((int) $this->renewPlanId);
        $subscriptionService->create($member, $plan, [
            'payment_method' => PaymentMethod::from($this->renewPaymentMethod),
            'discount_halalas' => (int) round($this->renewDiscountSar * 100),
        ]);

        $this->renewDiscountSar = 0.0;
        Notification::make()->title(__('members.profile.notifications.renewed'))->success()->send();
    }

    public function collectPayment(): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $this->authorize('create', Payment::class);

        $this->validate([
            'collectAmountSar' => ['required', 'numeric', 'min:1'],
            'collectMethod' => ['required', 'string'],
            'collectReference' => ['nullable', 'string', 'max:100'],
        ]);

        $amountHalalas = (int) round($this->collectAmountSar * 100);

        DB::transaction(function () use ($member, $amountHalalas): void {
            $sub = $member->latestSubscription;
            Payment::query()->create([
                'subscription_id' => $sub?->id,
                'member_id' => $member->id,
                'branch_id' => $member->branch_id,
                'amount_halalas' => $amountHalalas,
                'method' => PaymentMethod::from($this->collectMethod),
                'status' => PaymentStatus::Paid,
                'reference' => $this->collectReference !== '' ? $this->collectReference : null,
                'paid_at' => now(),
                'received_by' => auth()->id(),
            ]);

            if ($sub !== null) {
                $newPaid = $sub->paid_halalas + $amountHalalas;
                $sub->update([
                    'paid_halalas' => $newPaid,
                    'balance_halalas' => max(0, $sub->total_halalas - $newPaid),
                ]);
            }
        }, attempts: 3);

        $this->collectAmountSar = 0.0;
        $this->collectReference = '';
        Notification::make()->title(__('members.profile.notifications.payment_recorded'))->success()->send();
    }

    public function toggleBlock(): void
    {
        $member = $this->scannedMember;
        if ($member === null) {
            return;
        }

        $this->authorize('update', $member);

        if ($member->status === MemberStatus::Blocked) {
            $member->update(['status' => MemberStatus::Active, 'blocked_reason' => null]);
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
        if ($user === null || ! ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->can('checkins.override'))) {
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

        if ($user !== null && ! $user->hasAnyRole(['Super Admin', 'Owner'])) {
            $query->where('branch_id', $this->branchId);
        }

        $checkIn = $query->firstOrFail();
        $this->authorize('update', $checkIn);

        $checkInService->checkOut($checkIn);

        Notification::make()->title(__('checkin.notifications.checked_out'))->success()->send();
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
