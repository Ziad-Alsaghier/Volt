<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions\Pages;

use App\Enums\FreezeStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use InvalidArgumentException;

class ViewSubscription extends ViewRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected string $view = 'filament.resources.subscriptions.view-subscription';

    public function getHeading(): string
    {
        return '';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('collectPayment')
                ->label(__('members.profile.actions.record_payment'))
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn (): bool => $this->getSubscription()->balance_halalas > 0)
                ->form([
                    TextInput::make('amount_egp')
                        ->label(__('subscriptions.fields.paid_egp'))
                        ->numeric()
                        ->minValue(0.01)
                        ->step('0.01')
                        ->default(fn (): float => round($this->getSubscription()->balance_halalas / 100, 2))
                        ->required(),
                    Select::make('method')
                        ->label(__('payments.fields.method'))
                        ->options(PaymentMethod::class)
                        ->default(PaymentMethod::Mada->value)
                        ->required(),
                    TextInput::make('reference')
                        ->label(__('payments.fields.reference'))
                        ->maxLength(120),
                ])
                ->action(function (array $data): void {
                    try {
                        $sub = $this->getSubscription();
                        app(PaymentService::class)->record(
                            subscription: $sub,
                            amountHalalas: (int) round(((float) $data['amount_egp']) * 100),
                            method: PaymentMethod::from((string) $data['method']),
                            reference: $data['reference'] ?? null,
                            receivedBy: auth()->user(),
                        );
                        $this->record->refresh();
                        Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('issueInvitation')
                ->label(__('invitations.actions.redeem_now'))
                ->icon('heroicon-o-ticket')
                ->color('info')
                ->visible(fn (): bool => $this->getSubscription()->remainingInvitations() > 0)
                ->form([
                    TextInput::make('guest_name')->label(__('invitations.fields.guest_name'))->required()->maxLength(120),
                    TextInput::make('guest_phone')->label(__('invitations.fields.guest_phone'))->tel()->required()->maxLength(32),
                ])
                ->action(function (array $data): void {
                    try {
                        $invite = app(InvitationService::class)->issue(
                            subscription: $this->getSubscription(),
                            guestName: (string) $data['guest_name'],
                            guestPhone: (string) $data['guest_phone'],
                            redeemImmediately: true,
                        );
                        $this->record->refresh();
                        Notification::make()->title(__('invitations.messages.redeemed', ['code' => $invite->code]))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('requestFreeze')
                ->label(__('freeze.actions.quick_freeze'))
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->visible(fn (): bool => $this->getSubscription()->status === SubscriptionStatus::Active)
                ->form([
                    DatePicker::make('starts_at')->label(__('subscriptions.fields.starts_at'))->default(now()->toDateString())->required(),
                    DatePicker::make('ends_at')->label(__('subscriptions.fields.ends_at'))->default(now()->addDays(7)->toDateString())->required(),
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
                    Textarea::make('notes')->label(__('members.fields.notes'))->rows(2),
                ])
                ->action(function (array $data): void {
                    try {
                        app(FreezeService::class)->request(
                            subscription: $this->getSubscription(),
                            startsAt: CarbonImmutable::parse((string) $data['starts_at']),
                            endsAt: CarbonImmutable::parse((string) $data['ends_at']),
                            reason: (string) $data['reason'],
                            notes: $data['notes'] ?? null,
                        );
                        $this->record->refresh();
                        Notification::make()->title(__('freeze.messages.requested'))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('unfreezeActive')
                ->label(__('freeze.actions.unfreeze'))
                ->icon('heroicon-o-sun')
                ->color('warning')
                ->visible(fn (): bool => $this->getSubscription()->freezes()->where('status', FreezeStatus::Active)->exists())
                ->requiresConfirmation()
                ->action(function (): void {
                    $freeze = $this->getSubscription()->freezes()->where('status', FreezeStatus::Active)->first();
                    if ($freeze) {
                        app(FreezeService::class)->unfreeze($freeze);
                        $this->record->refresh();
                        Notification::make()->title(__('freeze.messages.unfrozen'))->success()->send();
                    }
                }),

            Action::make('extendDays')
                ->label(__('subscriptions.actions.extend'))
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->form([
                    TextInput::make('days')
                        ->label(__('subscriptions.fields.extend_days'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(365)
                        ->default(7)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $days = (int) $data['days'];
                        app(SubscriptionService::class)->extend($this->getSubscription(), $days);
                        $this->record->refresh();
                        Notification::make()->title(__('subscriptions.messages.extended', ['days' => $days]))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('renewSubscription')
                ->label(__('members.profile.actions.renew'))
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->form([
                    Select::make('plan_id')
                        ->label(__('plans.singular'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Plan $p): array => [
                            $p->id => $p->getTranslation('name', app()->getLocale()).' — '.number_format($p->price_halalas / 100, 0).' '.config('volt.currency_symbol', 'ج.م'),
                        ])->all())
                        ->default(fn (): ?int => $this->getSubscription()->plan_id)
                        ->required(),
                    Select::make('payment_method')
                        ->label(__('payments.fields.method'))
                        ->options(PaymentMethod::class)
                        ->default(PaymentMethod::Mada->value)
                        ->required(),
                    TextInput::make('discount_egp')
                        ->label(__('subscriptions.fields.discount_egp'))
                        ->numeric()
                        ->default(0),
                ])
                ->action(function (array $data): void {
                    try {
                        $sub = $this->getSubscription();
                        $plan = Plan::query()->findOrFail((int) $data['plan_id']);
                        $newSub = app(SubscriptionService::class)->create(
                            member: $sub->member,
                            plan: $plan,
                            options: [
                                'discount_halalas' => (int) round(((float) ($data['discount_egp'] ?? 0)) * 100),
                                'payment_method' => PaymentMethod::from((string) $data['payment_method']),
                                'created_by' => auth()->id(),
                            ],
                        );
                        Notification::make()->title(__('members.profile.messages.renewed'))->success()->send();
                        $this->redirect(SubscriptionResource::getUrl('view', ['record' => $newSub]));
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('cancelSubscription')
                ->label(__('subscriptions.actions.cancel'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => ! in_array($this->getSubscription()->status, [SubscriptionStatus::Cancelled, SubscriptionStatus::Expired], true))
                ->requiresConfirmation()
                ->form([
                    TextInput::make('cancel_reason')->label(__('subscriptions.fields.cancel_reason'))->required()->maxLength(255),
                ])
                ->action(function (array $data): void {
                    try {
                        app(SubscriptionService::class)->cancel($this->getSubscription(), (string) $data['cancel_reason']);
                        $this->record->refresh();
                        Notification::make()->title(__('subscriptions.messages.cancelled'))->warning()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            EditAction::make(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfileData(): array
    {
        $sub = $this->getSubscription()->load([
            'member.branch',
            'plan.features',
            'branch',
            'payments' => fn ($q) => $q->latest('paid_at'),
            'freezes' => fn ($q) => $q->latest(),
            'guestInvitations' => fn ($q) => $q->latest(),
        ]);

        $daysLeft = $sub->daysRemaining();
        $totalDays = ($sub->starts_at && $sub->ends_at) ? max(1, (int) $sub->starts_at->diffInDays($sub->ends_at)) : 30;
        $daysPct = (int) min(100, max(0, round(($daysLeft / $totalDays) * 100)));
        $ringOffset = round(125.6 - (125.6 * $daysPct / 100), 1);

        $freezePreview = app(FreezeService::class)->previewImpact(
            $sub,
            CarbonImmutable::today(),
            CarbonImmutable::today()->addDays(7),
            'travel',
        );

        $collectionPct = $sub->total_halalas > 0
            ? (int) min(100, round(($sub->paid_halalas / $sub->total_halalas) * 100))
            : 100;

        return [
            'sub' => $sub,
            'member' => $sub->member,
            'plan' => $sub->plan,
            'daysLeft' => $daysLeft,
            'daysPct' => $daysPct,
            'ringOffset' => $ringOffset,
            'freezePreview' => $freezePreview,
            'collectionPct' => $collectionPct,
            'currency' => config('volt.currency_symbol', 'ج.م'),
            'memberProfileUrl' => $sub->member ? MemberResource::getUrl('view', ['record' => $sub->member]) : null,
        ];
    }

    private function getSubscription(): Subscription
    {
        /** @var Subscription $record */
        $record = $this->getRecord();

        return $record;
    }
}
