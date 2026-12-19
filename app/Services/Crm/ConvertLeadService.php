<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Enums\LeadActivityType;
use App\Enums\MemberStatus;
use App\Enums\OfferStatus;
use App\Enums\PaymentMethod;
use App\Enums\StageType;
use App\Events\LeadConverted;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Member;
use App\Models\Offer;
use App\Models\PipelineStage;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ConvertLeadService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly StageTransitionService $transitionService,
    ) {}

    /**
     * Convert an open Lead into a Member + Active Subscription in a single atomic transaction.
     *
     * @return array{member: Member, subscription: Subscription, lead: Lead}
     */
    public function convert(
        Lead $lead,
        Plan $plan,
        PaymentMethod $paymentMethod = PaymentMethod::Mada,
        int $discountHalalas = 0,
        ?Offer $offer = null,
        ?User $actor = null,
    ): array {
        return DB::transaction(function () use ($lead, $plan, $paymentMethod, $discountHalalas, $offer, $actor): array {
            // 0. Lock Lead FIRST to prevent double conversion races
            $lead = Lead::query()
                ->with(['stage', 'pipeline.stages'])
                ->whereKey($lead->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lead->isOpen() || $lead->converted_member_id !== null) {
                throw new InvalidArgumentException(__('crm.errors.lead_not_open_for_conversion'));
            }

            $wonStage = $lead->pipeline->stages->firstWhere('type', StageType::Won);
            if (! $wonStage instanceof PipelineStage) {
                throw new InvalidArgumentException(__('crm.errors.pipeline_missing_won_stage'));
            }

            $lockedOffer = null;
            if ($offer !== null) {
                $lockedOffer = Offer::query()->whereKey($offer->id)->lockForUpdate()->firstOrFail();
                if ((int) $lockedOffer->lead_id !== (int) $lead->id) {
                    throw new InvalidArgumentException(__('crm.errors.offer_lead_mismatch'));
                }
                if (in_array($lockedOffer->status, [OfferStatus::Accepted, OfferStatus::Rejected, OfferStatus::Expired], true)) {
                    throw new InvalidArgumentException(__('crm.errors.offer_not_convertible'));
                }
            }

            // 1. Find existing member by phone or national_id_hash, or create a new one with full profile parity
            $nationalIdHash = ProfileSyncService::hashNationalId($lead->national_id);
            $member = Member::query()
                ->where('phone', $lead->phone_e164)
                ->when($nationalIdHash, fn ($q) => $q->orWhere('national_id_hash', $nationalIdHash))
                ->lockForUpdate()
                ->first();

            $profilePayload = [
                'branch_id' => $lead->branch_id,
                'name' => $lead->getTranslations('name'),
                'phone' => $lead->phone_e164,
                'email' => $lead->email,
                'national_id' => $lead->national_id,
                'birth_date' => $lead->birth_date,
                'gender' => $lead->gender,
                'address' => $lead->address,
                'emergency_contact_name' => $lead->emergency_contact_name,
                'emergency_contact_phone' => $lead->emergency_contact_phone,
                'health_notes' => $lead->health_notes,
                'status' => MemberStatus::Active,
                'notes' => $lead->notes,
            ];

            if (! $member) {
                $member = Member::query()->create($profilePayload);
            } else {
                $member->fill(array_filter($profilePayload, fn ($v): bool => filled($v)));
                $member->save();
            }

            $member->forceFill(['lead_id' => $lead->id])->saveQuietly();

            // 2. Determine discount from Offer if supplied
            $effectiveDiscount = $lockedOffer ? (int) $lockedOffer->discount_halalas : max(0, $discountHalalas);

            // 3. Create Subscription via existing SubscriptionService
            $subscription = $this->subscriptionService->create(
                member: $member,
                plan: $plan,
                options: [
                    'discount_halalas' => $effectiveDiscount,
                    'payment_method' => $paymentMethod,
                    'created_by' => $actor?->id,
                ],
            );

            $subscription->forceFill([
                'lead_id' => $lead->id,
                'offer_id' => $lockedOffer?->id,
                'sales_owner_id' => $lead->owner_id ?? $actor?->id,
            ])->save();

            if ($lockedOffer !== null) {
                $lockedOffer->update(['status' => OfferStatus::Accepted]);
            }

            // 4. Mark Lead converted and move to Won stage
            $lead->update([
                'converted_member_id' => $member->id,
                'converted_at' => now(),
            ]);

            $this->transitionService->move(
                lead: $lead,
                targetStage: $wonStage,
                actor: $actor,
                allowConversionBypass: true,
            );

            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'type' => LeadActivityType::System,
                'summary' => __('crm.activities.lead_converted', [
                    'member' => $member->member_code,
                    'plan' => $plan->getTranslation('name', app()->getLocale()),
                ]),
                'user_id' => $actor?->id,
                'occurred_at' => now(),
            ]);

            event(new LeadConverted($lead, $member, $subscription));

            return [
                'member' => $member->fresh(),
                'subscription' => $subscription->fresh(),
                'lead' => $lead->fresh(['stage', 'convertedMember']),
            ];
        }, attempts: 3);
    }
}
