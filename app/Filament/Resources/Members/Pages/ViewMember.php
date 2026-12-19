<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\Pages;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\Plan;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use InvalidArgumentException;

class ViewMember extends ViewRecord
{
    protected static string $resource = MemberResource::class;

    protected string $view = 'filament.resources.members.view-member';

    public function getTitle(): string
    {
        /** @var Member $member */
        $member = $this->getRecord();

        return (string) $member->getTranslation('name', app()->getLocale());
    }

    public function getHeading(): string
    {
        return '';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('check_in')
                ->label(__('checkin.actions.check_in'))
                ->icon('heroicon-o-bolt')
                ->color('primary')
                ->action(function (CheckInService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord();
                    $result = $service->attempt($member->member_code, $member->branch_id, CheckInMethod::Manual);

                    if ($result->status === CheckInStatus::Denied) {
                        Notification::make()->title($result->message)->danger()->send();
                    } elseif ($result->status === CheckInStatus::Warning) {
                        Notification::make()->title($result->message)->warning()->send();
                    } else {
                        Notification::make()->title($result->message)->success()->send();
                    }
                    $this->refreshFormData([]);
                }),

            Action::make('renew_subscription')
                ->label(__('members.profile.actions.renew'))
                ->icon('heroicon-o-credit-card')
                ->color('success')
                ->schema([
                    Select::make('plan_id')
                        ->label(__('plans.singular'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->get()->mapWithKeys(
                            fn (Plan $p): array => [$p->id => $p->getTranslation('name', app()->getLocale()).' — '.number_format($p->price_halalas / 100, 2).' '.config('volt.currency_symbol', 'ج.م')]
                        )->all())
                        ->required(),
                    Select::make('payment_method')
                        ->label(__('payments.fields.method'))
                        ->options(PaymentMethod::class)
                        ->default(PaymentMethod::Mada->value)
                        ->required(),
                    TextInput::make('discount_sar')
                        ->label(__('members.profile.fields.discount_sar'))
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                ])
                ->action(function (array $data, SubscriptionService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord();
                    $plan = Plan::query()->findOrFail((int) $data['plan_id']);

                    try {
                        $service->create($member, $plan, [
                            'payment_method' => PaymentMethod::from((string) $data['payment_method']),
                            'discount_halalas' => (int) round(((float) ($data['discount_sar'] ?? 0)) * 100),
                        ]);

                        Notification::make()->title(__('members.profile.notifications.renewed'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('request_freeze')
                ->label(__('freeze.actions.quick_freeze'))
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->visible(fn (): bool => $this->getRecord()->status !== MemberStatus::Frozen)
                ->schema([
                    DatePicker::make('starts_at')->label(__('subscriptions.fields.starts_at'))->default(today())->required(),
                    DatePicker::make('ends_at')->label(__('subscriptions.fields.ends_at'))->default(today()->addDays(7))->required(),
                    Select::make('reason')
                        ->label(__('freeze.fields.reason'))
                        ->options([
                            'travel' => __('freeze.reasons.travel'),
                            'medical' => __('freeze.reasons.medical'),
                            'injury' => __('freeze.reasons.injury'),
                            'military' => __('freeze.reasons.military'),
                            'other' => __('freeze.reasons.other'),
                        ])
                        ->default('travel')
                        ->required(),
                    Textarea::make('notes')->label(__('members.fields.notes')),
                ])
                ->action(function (array $data, FreezeService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord()->load('latestSubscription');
                    if ($member->latestSubscription === null) {
                        Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

                        return;
                    }

                    try {
                        $service->request(
                            subscription: $member->latestSubscription,
                            startsAt: CarbonImmutable::parse($data['starts_at']),
                            endsAt: CarbonImmutable::parse($data['ends_at']),
                            reason: (string) $data['reason'],
                            notes: $data['notes'] ?? null,
                        );
                        Notification::make()->title(__('modules.portal.freeze_requested'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('unfreeze_now')
                ->label(__('freeze.actions.unfreeze'))
                ->icon('heroicon-o-sun')
                ->color('info')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->status === MemberStatus::Frozen)
                ->action(function (FreezeService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord();
                    $freeze = Freeze::query()
                        ->where('member_id', $member->id)
                        ->where('status', FreezeStatus::Active)
                        ->latest('id')
                        ->first();

                    if ($freeze !== null) {
                        $service->unfreeze($freeze);
                        Notification::make()->title(__('freeze.notifications.unfrozen'))->success()->send();
                    }
                }),

            Action::make('redeem_invitation')
                ->label(__('invitations.actions.redeem_now'))
                ->icon('heroicon-o-ticket')
                ->color('info')
                ->schema([
                    TextInput::make('guest_name')->label(__('invitations.fields.guest_name'))->required()->maxLength(150),
                    TextInput::make('guest_phone')->label(__('invitations.fields.guest_phone'))->tel()->required()->maxLength(30),
                ])
                ->action(function (array $data, InvitationService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord()->load('latestSubscription');
                    if ($member->latestSubscription === null) {
                        Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

                        return;
                    }

                    try {
                        $service->issue(
                            subscription: $member->latestSubscription,
                            guestName: (string) $data['guest_name'],
                            guestPhone: (string) $data['guest_phone'],
                            redeemImmediately: true,
                        );
                        Notification::make()->title(__('invitations.notifications.redeemed'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('record_payment')
                ->label(__('members.profile.actions.record_payment'))
                ->icon('heroicon-o-banknotes')
                ->color('gray')
                ->schema([
                    TextInput::make('amount_sar')->label(__('members.profile.fields.amount_sar'))->numeric()->required()->minValue(1),
                    Select::make('method')->label(__('payments.fields.method'))->options(PaymentMethod::class)->default(PaymentMethod::Mada->value)->required(),
                    TextInput::make('reference')->label(__('payments.fields.reference'))->maxLength(100),
                ])
                ->action(function (array $data, PaymentService $paymentService): void {
                    /** @var Member $member */
                    $member = $this->getRecord()->load('latestSubscription');
                    $sub = $member->latestSubscription;
                    $amountHalalas = (int) round(((float) $data['amount_sar']) * 100);

                    if ($sub === null) {
                        Notification::make()->title(__('enums.denial_reason.no_subscription'))->danger()->send();

                        return;
                    }

                    try {
                        $paymentService->record(
                            subscription: $sub,
                            amountHalalas: $amountHalalas,
                            method: PaymentMethod::from((string) $data['method']),
                            reference: $data['reference'] ?? null,
                            receivedBy: auth()->user(),
                        );

                        Notification::make()->title(__('members.profile.notifications.payment_recorded'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('toggle_block')
                ->label(fn (): string => $this->getRecord()->status === MemberStatus::Blocked
                    ? __('members.profile.actions.unblock')
                    : __('members.profile.actions.block'))
                ->icon(fn (): string => $this->getRecord()->status === MemberStatus::Blocked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                ->color(fn (): string => $this->getRecord()->status === MemberStatus::Blocked ? 'success' : 'danger')
                ->schema(fn (): array => $this->getRecord()->status === MemberStatus::Blocked ? [] : [
                    TextInput::make('blocked_reason')
                        ->label(__('members.profile.fields.block_reason'))
                        ->required()
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    /** @var Member $member */
                    $member = $this->getRecord();
                    if ($member->status === MemberStatus::Blocked) {
                        $member->update(['blocked_reason' => null]);
                        app(SubscriptionService::class)->resyncMemberStatus($member->id, forceUnblock: true);
                        Notification::make()->title(__('members.profile.notifications.unblocked'))->success()->send();
                    } else {
                        $member->update(['status' => MemberStatus::Blocked, 'blocked_reason' => $data['blocked_reason']]);
                        Notification::make()->title(__('members.profile.notifications.blocked'))->warning()->send();
                    }
                }),

            EditAction::make(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfileSummary(): array
    {
        /** @var Member $member */
        $member = $this->getRecord()->load([
            'branch',
            'source',
            'trainer',
            'latestSubscription.plan.features',
            'freezes' => fn ($q) => $q->latest('id')->limit(5),
            'payments',
            'checkIns',
            'memberAddons' => fn ($q) => $q->with(['addon', 'trainer'])->latest('id'),
            'richNotes' => fn ($q) => $q->with(['author', 'memberAddon'])->latest('is_pinned')->latest('id')->limit(6),
        ]);

        $sub = $member->latestSubscription;
        $daysLeft = $sub?->daysRemaining() ?? 0;
        $totalDays = ($sub?->starts_at && $sub?->ends_at)
            ? max(1, (int) $sub->starts_at->diffInDays($sub->ends_at))
            : 30;
        $daysPct = min(100, max(0, (int) round(($daysLeft / $totalDays) * 100)));

        $qrOptions = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => 4,
            'outputBase64' => false,
            'addQuietzone' => true,
            'svgViewBoxSize' => 120,
        ]);
        $qrSvg = (new QRCode($qrOptions))->render($member->member_code);

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $member->phone);

        return [
            'member' => $member,
            'sub' => $sub,
            'plan' => $sub?->plan,
            'activeFreeze' => $member->freezes->firstWhere('status', FreezeStatus::Active),
            'pendingFreeze' => $member->freezes->firstWhere('status', FreezeStatus::Pending),
            'daysLeft' => $daysLeft,
            'daysPct' => $daysPct,
            'ringOffset' => round(125.6 - (125.6 * ($daysPct / 100)), 1),
            'totalPaidSar' => number_format(((int) $member->payments->where('status', PaymentStatus::Paid)->sum('amount_halalas')) / 100, 2),
            'balanceSar' => number_format(((int) ($sub?->balance_halalas ?? 0)) / 100, 2),
            'totalVisits' => $member->checkIns->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])->count(),
            'remainingInvites' => $sub?->remainingInvitations() ?? 0,
            'totalInvites' => $sub?->invitations_total ?? 0,
            'memberAddons' => $member->memberAddons,
            'richNotes' => $member->richNotes,
            'qrSvg' => $qrSvg,
            'whatsappUrl' => $cleanPhone !== '' ? "https://wa.me/{$cleanPhone}" : null,
        ];
    }
}
