<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadActivityType;
use App\Enums\OfferStatus;
use App\Enums\PaymentMethod;
use App\Events\OfferApproved;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Members\MemberResource;
use App\Models\Lead;
use App\Models\LostReason;
use App\Models\Offer;
use App\Models\PipelineStage;
use App\Models\Plan;
use App\Models\ReplySnippet;
use App\Models\User;
use App\Services\Crm\ConvertLeadService;
use App\Services\Crm\LeadService;
use App\Services\Crm\StageTransitionService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    protected string $view = 'filament.resources.leads.view-lead';

    public string $activeTab = 'details';

    public function getHeading(): string
    {
        return '';
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['details', 'timeline', 'offers', 'snippets', 'ownership'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function approveOffer(int $offerId): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('offers.approve')),
            403,
        );

        $offer = DB::transaction(function () use ($offerId, $user): ?Offer {
            $locked = Offer::query()->where('lead_id', $this->getLead()->id)->whereKey($offerId)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [OfferStatus::PendingApproval, OfferStatus::Draft], true)) {
                return null;
            }
            $locked->update([
                'status' => OfferStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);
            event(new OfferApproved($locked));

            return $locked;
        }, attempts: 3);

        if ($offer === null) {
            Notification::make()->title(__('crm.errors.offer_not_approvable'))->warning()->send();

            return;
        }
        $this->record->refresh();
        Notification::make()->title(__('crm.messages.offer_approved'))->success()->send();
    }

    public function markOfferSent(int $offerId): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->isOwnerOrSuperAdmin() || $user->can('leads.update')),
            403,
        );

        $offer = Offer::query()->where('lead_id', $this->getLead()->id)->findOrFail($offerId);
        if ($offer->status !== OfferStatus::Approved) {
            Notification::make()->title(__('crm.errors.offer_must_be_approved'))->warning()->send();

            return;
        }

        $offer->update(['status' => OfferStatus::Sent]);
        $this->record->refresh();
        Notification::make()->title(__('crm.messages.offer_sent'))->info()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('logActivity')
                ->label(__('crm.actions.log_activity'))
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('info')
                ->form([
                    Select::make('type')
                        ->label(__('crm.fields.activity_type'))
                        ->options([
                            LeadActivityType::Call->value => LeadActivityType::Call->getLabel(),
                            LeadActivityType::Message->value => LeadActivityType::Message->getLabel(),
                            LeadActivityType::Meeting->value => LeadActivityType::Meeting->getLabel(),
                            LeadActivityType::Tour->value => LeadActivityType::Tour->getLabel(),
                            LeadActivityType::Note->value => LeadActivityType::Note->getLabel(),
                        ])
                        ->default(LeadActivityType::Call->value)
                        ->required(),
                    Select::make('channel_label')
                        ->label(__('crm.fields.channel_label'))
                        ->options([
                            'Phone' => 'Phone',
                            'WhatsApp (Manual Log)' => 'WhatsApp (Manual Log)',
                            'In Person' => 'In Person',
                            'Email (Manual Log)' => 'Email (Manual Log)',
                        ])
                        ->default('Phone'),
                    Select::make('outcome')
                        ->label(__('crm.fields.outcome'))
                        ->options([
                            'reached' => __('crm.outcomes.reached'),
                            'no_answer' => __('crm.outcomes.no_answer'),
                            'interested' => __('crm.outcomes.interested'),
                            'callback' => __('crm.outcomes.callback'),
                        ]),
                    Textarea::make('summary')->label(__('crm.fields.summary'))->required()->rows(3),
                ])
                ->action(function (array $data, LeadService $service): void {
                    $service->logActivity(
                        lead: $this->getLead(),
                        type: LeadActivityType::from((string) $data['type']),
                        summary: (string) $data['summary'],
                        actor: auth()->user(),
                        direction: 'out',
                        channelLabel: $data['channel_label'] ?? null,
                        outcome: $data['outcome'] ?? null,
                        scoreDelta: ($data['outcome'] ?? null) === 'interested' ? 15 : 5,
                    );
                    $this->record->refresh();
                    Notification::make()->title(__('crm.messages.activity_logged'))->success()->send();
                }),

            Action::make('moveStage')
                ->label(__('crm.actions.move_stage'))
                ->icon('heroicon-o-arrow-right-circle')
                ->color('warning')
                ->visible(fn (): bool => $this->getLead()->isOpen())
                ->form([
                    Select::make('stage_id')
                        ->label(__('crm.fields.stage'))
                        ->options(fn (): array => PipelineStage::query()
                            ->where('pipeline_id', $this->getLead()->pipeline_id)
                            ->orderBy('sort_order')
                            ->get()
                            ->mapWithKeys(fn (PipelineStage $s): array => [$s->id => $s->getTranslation('name', app()->getLocale())])
                            ->all())
                        ->default(fn (): ?int => $this->getLead()->stage_id)
                        ->required(),
                    Select::make('lost_reason_id')
                        ->label(__('crm.fields.lost_reason'))
                        ->options(fn (): array => LostReason::query()->where('is_active', true)->get()->mapWithKeys(fn (LostReason $r): array => [$r->id => $r->getTranslation('name', app()->getLocale())])->all()),
                    Textarea::make('lost_note')->label(__('members.fields.notes'))->rows(2),
                ])
                ->action(function (array $data, StageTransitionService $service): void {
                    try {
                        $target = PipelineStage::query()->findOrFail((int) $data['stage_id']);
                        $service->move(
                            lead: $this->getLead(),
                            targetStage: $target,
                            actor: auth()->user(),
                            lostReasonId: isset($data['lost_reason_id']) ? (int) $data['lost_reason_id'] : null,
                            lostNote: $data['lost_note'] ?? null,
                        );
                        $this->record->refresh();
                        Notification::make()->title(__('crm.messages.stage_moved_success', ['stage' => $target->getTranslation('name', app()->getLocale())]))->success()->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('createOffer')
                ->label(__('crm.actions.create_offer'))
                ->icon('heroicon-o-document-currency-dollar')
                ->color('gray')
                ->visible(fn (): bool => $this->getLead()->isOpen())
                ->form([
                    Select::make('plan_id')
                        ->label(__('plans.singular'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Plan $p): array => [
                            $p->id => $p->getTranslation('name', app()->getLocale()).' — '.number_format($p->price_halalas / 100, 0).' '.config('volt.currency_symbol', 'ج.م'),
                        ])->all())
                        ->default(fn (): ?int => $this->getLead()->interest_plan_id)
                        ->required(),
                    TextInput::make('discount_percent')
                        ->label(__('crm.fields.discount_percent'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(50)
                        ->default(0)
                        ->suffix('%'),
                    DatePicker::make('valid_until')
                        ->label(__('crm.fields.valid_until'))
                        ->default(now()->addDays(7)->toDateString()),
                    Textarea::make('notes')->label(__('members.fields.notes'))->rows(2),
                ])
                ->action(function (array $data): void {
                    $lead = $this->getLead();
                    $plan = Plan::query()->findOrFail((int) $data['plan_id']);
                    $pct = max(0.0, min(50.0, (float) ($data['discount_percent'] ?? 0)));
                    $discountHalalas = (int) round($plan->price_halalas * ($pct / 100));
                    $totalHalalas = max(0, $plan->price_halalas - $discountHalalas);
                    $needsApproval = $pct > 5 && ! (auth()->user()?->isOwnerOrSuperAdmin() || auth()->user()?->can('offers.approve'));

                    Offer::query()->create([
                        'lead_id' => $lead->id,
                        'branch_id' => $lead->branch_id,
                        'plan_id' => $plan->id,
                        'price_halalas' => $plan->price_halalas,
                        'discount_type' => 'percent',
                        'discount_value' => $pct,
                        'discount_halalas' => $discountHalalas,
                        'total_halalas' => $totalHalalas,
                        'valid_until' => $data['valid_until'] ?? now()->addDays(7),
                        'status' => $needsApproval ? OfferStatus::PendingApproval : OfferStatus::Approved,
                        'notes' => $data['notes'] ?? null,
                        'created_by' => auth()->id(),
                        'approved_by' => $needsApproval ? null : auth()->id(),
                        'approved_at' => $needsApproval ? null : now(),
                    ]);

                    $this->record->refresh();
                    Notification::make()
                        ->title($needsApproval ? __('crm.messages.offer_pending_approval') : __('crm.messages.offer_created'))
                        ->success()
                        ->send();
                }),

            Action::make('reassign')
                ->label(__('crm.actions.reassign'))
                ->icon('heroicon-o-arrows-right-left')
                ->color('gray')
                ->form([
                    Select::make('owner_id')
                        ->label(__('crm.fields.owner'))
                        ->options(fn (): array => User::query()->excludeSupport()->pluck('name', 'id')->all())
                        ->default(fn (): ?int => $this->getLead()->owner_id)
                        ->required(),
                    TextInput::make('reason')->label(__('crm.fields.reason'))->maxLength(255),
                ])
                ->action(function (array $data, LeadService $service): void {
                    $service->reassignOwner($this->getLead(), User::query()->excludeSupport()->find((int) $data['owner_id']), auth()->user(), $data['reason'] ?? null);
                    $this->record->refresh();
                    Notification::make()->title(__('crm.messages.reassigned'))->success()->send();
                }),

            Action::make('convertToMember')
                ->label(__('crm.actions.convert_to_member'))
                ->icon('heroicon-o-sparkles')
                ->color('success')
                ->visible(fn (): bool => $this->getLead()->isOpen() && ! $this->getLead()->converted_member_id)
                ->form([
                    Select::make('plan_id')
                        ->label(__('plans.singular'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Plan $p): array => [
                            $p->id => $p->getTranslation('name', app()->getLocale()).' — '.number_format($p->price_halalas / 100, 0).' '.config('volt.currency_symbol', 'ج.م'),
                        ])->all())
                        ->default(fn (): ?int => $this->getLead()->interest_plan_id)
                        ->required(),
                    Select::make('payment_method')
                        ->label(__('payments.fields.method'))
                        ->options(PaymentMethod::class)
                        ->default(PaymentMethod::Mada->value)
                        ->required(),
                ])
                ->action(function (array $data, ConvertLeadService $service): void {
                    try {
                        $lead = $this->getLead();
                        $plan = Plan::query()->findOrFail((int) $data['plan_id']);
                        $acceptedOffer = $lead->offers()->whereIn('status', [OfferStatus::Approved->value, OfferStatus::Sent->value])->first();
                        $result = $service->convert(
                            lead: $lead,
                            plan: $plan,
                            paymentMethod: PaymentMethod::from((string) $data['payment_method']),
                            offer: $acceptedOffer,
                            actor: auth()->user(),
                        );
                        Notification::make()->title(__('crm.messages.converted_success'))->success()->send();
                        $this->redirect(MemberResource::getUrl('view', ['record' => $result['member']]));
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
        $lead = $this->getLead()->load([
            'branch',
            'pipeline.stages',
            'stage',
            'owner',
            'source',
            'interestPlan',
            'lostReason',
            'convertedMember',
            'activities.user',
            'offers.plan',
            'ownerHistories.fromUser',
            'ownerHistories.toUser',
        ]);

        return [
            'lead' => $lead,
            'currency' => config('volt.currency_symbol', 'ج.م'),
            'snippets' => ReplySnippet::query()->where('is_active', true)->get(),
            'memberUrl' => $lead->convertedMember ? MemberResource::getUrl('view', ['record' => $lead->convertedMember]) : null,
        ];
    }

    private function getLead(): Lead
    {
        /** @var Lead $record */
        $record = $this->getRecord();

        return $record;
    }
}
