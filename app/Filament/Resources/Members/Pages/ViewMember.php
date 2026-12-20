<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\Pages;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\FollowupState;
use App\Enums\FreezeStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Freeze;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\Plan;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\MemberCallService;
use App\Services\MemberOwnershipService;
use App\Services\MemberTimelineService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Support\VoltLexicalEditor;
use Carbon\CarbonImmutable;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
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

            Action::make('log_call')
                ->label(__('members.profile.actions.log_call'))
                ->icon('heroicon-o-phone')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->can('create', MemberCall::class) === true)
                ->schema([
                    Select::make('direction')
                        ->label(__('calls.fields.direction'))
                        ->options(CallDirection::class)
                        ->default(CallDirection::Outgoing->value)
                        ->required(),
                    Select::make('outcome')
                        ->label(__('calls.fields.outcome'))
                        ->options(CallOutcome::class)
                        ->default(CallOutcome::Answered->value)
                        ->required(),
                    DateTimePicker::make('called_at')
                        ->label(__('calls.fields.called_at'))
                        ->seconds(false)
                        ->default(fn (): string => now()->format('Y-m-d H:i:s'))
                        ->required(),
                    TextInput::make('duration_seconds')
                        ->label(__('calls.fields.duration_seconds'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(86400)
                        ->default(0),
                    Select::make('staff_id')
                        ->label(__('calls.fields.staff'))
                        ->options(fn (): array => User::query()->excludeSupport()->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => auth()->id())
                        ->searchable(),
                    TextInput::make('subject')
                        ->label(__('calls.fields.subject'))
                        ->required()
                        ->maxLength(160)
                        ->columnSpanFull(),
                    VoltLexicalEditor::make('notes')
                        ->label(__('calls.fields.notes')),
                    Toggle::make('create_followup')
                        ->label(__('calls.actions.follow_up'))
                        ->live()
                        ->default(false)
                        ->columnSpanFull(),
                    DateTimePicker::make('followup_due_at')
                        ->label(__('followups.fields.due_at'))
                        ->seconds(false)
                        ->default(fn (): string => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'))
                        ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
                    Select::make('followup_owner_id')
                        ->label(__('followups.fields.owner'))
                        ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                        ->placeholder(__('followups.fields.unassigned'))
                        ->searchable()
                        ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
                    TextInput::make('followup_subject')
                        ->label(__('followups.fields.subject'))
                        ->maxLength(160)
                        ->visible(fn (Get $get): bool => (bool) $get('create_followup')),
                ])
                ->action(function (array $data, MemberCallService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord();

                    abort_unless(auth()->user()?->can('create', MemberCall::class) === true, 403);

                    $service->log($member, $data, auth()->user());

                    Notification::make()
                        ->title(! empty($data['create_followup'])
                            ? __('calls.messages.with_followup')
                            : __('calls.messages.logged'))
                        ->success()
                        ->send();

                    $this->record->refresh();
                }),

            Action::make('assign_sales_owner')
                ->label(__('members.profile.actions.assign_owner'))
                ->icon('heroicon-o-arrows-right-left')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('assignSalesOwner', $this->getRecord()) === true)
                ->schema([
                    Select::make('owner_id')
                        ->label(__('members.profile.fields.owner'))
                        ->options(fn (): array => User::query()->salesStaff()->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => $this->getRecord()->sales_owner_id)
                        ->placeholder(__('followups.fields.unassigned'))
                        ->searchable(),
                    TextInput::make('reason')
                        ->label(__('members.profile.fields.owner_reason'))
                        ->maxLength(255),
                ])
                ->action(function (array $data, MemberOwnershipService $service): void {
                    /** @var Member $member */
                    $member = $this->getRecord();

                    abort_unless(auth()->user()?->can('assignSalesOwner', $member) === true, 403);

                    $newOwner = filled($data['owner_id'] ?? null)
                        ? User::query()->find((int) $data['owner_id'])
                        : null;

                    $service->assign($member, $newOwner, $data['reason'] ?? null, auth()->user());

                    Notification::make()->title(__('members.profile.notifications.owner_assigned'))->success()->send();

                    $this->record->refresh();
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
            'salesOwner',
            'calls' => fn ($q) => $q->with(['staff:id,name', 'loggedBy:id,name'])->latest('called_at')->latest('id')->limit(5),
            'followups' => fn ($q) => $q->with(['owner:id,name'])->whereIn('state', FollowupState::activeValues())->orderBy('due_at')->limit(10),
            'ownerHistories' => fn ($q) => $q->with(['fromUser:id,name', 'toUser:id,name', 'changedBy:id,name'])->latest('created_at')->limit(5),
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
            'salesOwner' => $member->salesOwner,
            'lastCall' => $member->calls->first(),
            'openFollowups' => $member->followups,
            'nextFollowup' => $member->followups->first(),
            'overdueCount' => $member->followups->filter(fn ($f): bool => $f->isOverdue())->count(),
            'timeline' => app(MemberTimelineService::class)->forMember($member, 20),
        ];
    }
}
