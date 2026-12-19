<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Events\GuestInvitationRedeemed;
use App\Models\GuestInvitation;
use App\Models\Member;
use App\Models\Subscription;
use App\Services\Crm\LeadService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvitationService
{
    public function __construct(
        private readonly LeadService $leadService,
    ) {}

    public function issue(
        Subscription $subscription,
        string $guestName,
        string $guestPhone,
        ?string $notes = null,
        bool $redeemImmediately = false,
    ): GuestInvitation {
        return DB::transaction(function () use ($subscription, $guestName, $guestPhone, $notes, $redeemImmediately): GuestInvitation {
            $subscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $member = Member::query()->whereKey($subscription->member_id)->lockForUpdate()->first();

            if ($member?->status === MemberStatus::Blocked) {
                throw new InvalidArgumentException(__('invitations.errors.member_blocked'));
            }

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)) {
                throw new InvalidArgumentException(__('invitations.errors.subscription_inactive'));
            }

            if ($subscription->ends_at !== null && $subscription->ends_at->isPast()) {
                throw new InvalidArgumentException(__('invitations.errors.subscription_inactive'));
            }

            if ($subscription->remainingInvitations() <= 0) {
                throw new InvalidArgumentException(__('invitations.errors.quota_exhausted'));
            }

            $cleanName = trim($guestName);
            if ($cleanName === '') {
                throw new InvalidArgumentException(__('invitations.errors.invalid_guest_name'));
            }

            $cleanPhone = $this->leadService->normalizePhone($guestPhone);
            $alreadyInvitedToday = GuestInvitation::query()
                ->where('guest_phone', $cleanPhone)
                ->whereDate('created_at', today())
                ->whereIn('status', [InvitationStatus::Pending, InvitationStatus::Redeemed])
                ->exists();

            if ($alreadyInvitedToday) {
                throw new InvalidArgumentException(__('invitations.errors.duplicate_guest_today'));
            }

            $invitation = GuestInvitation::query()->create([
                'subscription_id' => $subscription->id,
                'member_id' => $subscription->member_id,
                'branch_id' => $subscription->branch_id,
                'guest_name' => $cleanName,
                'guest_phone' => $cleanPhone,
                'status' => $redeemImmediately ? InvitationStatus::Redeemed : InvitationStatus::Pending,
                'expires_at' => $subscription->ends_at,
                'redeemed_at' => $redeemImmediately ? now() : null,
                'redeemed_by' => $redeemImmediately ? auth()->id() : null,
                'notes' => $notes,
            ]);

            if ($redeemImmediately) {
                $subscription->increment('invitations_used');
                event(new GuestInvitationRedeemed($invitation));
            }

            return $invitation;
        }, attempts: 3);
    }

    public function redeem(GuestInvitation $invitation): GuestInvitation
    {
        return DB::transaction(function () use ($invitation): GuestInvitation {
            $invitation = GuestInvitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::query()->whereKey($invitation->subscription_id)->lockForUpdate()->firstOrFail();
            $member = Member::query()->whereKey($subscription->member_id)->lockForUpdate()->first();

            if ($member?->status === MemberStatus::Blocked) {
                throw new InvalidArgumentException(__('invitations.errors.member_blocked'));
            }

            if ($invitation->status !== InvitationStatus::Pending) {
                throw new InvalidArgumentException(__('invitations.errors.already_used'));
            }

            if ($invitation->expires_at !== null && $invitation->expires_at->isPast()) {
                throw new InvalidArgumentException(__('invitations.errors.invitation_expired'));
            }

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)
                || ($subscription->ends_at !== null && $subscription->ends_at->isPast())) {
                throw new InvalidArgumentException(__('invitations.errors.subscription_inactive'));
            }

            if ($subscription->remainingInvitations() <= 0) {
                throw new InvalidArgumentException(__('invitations.errors.quota_exhausted'));
            }

            $invitation->update([
                'status' => InvitationStatus::Redeemed,
                'redeemed_at' => now(),
                'redeemed_by' => auth()->id(),
            ]);

            $subscription->increment('invitations_used');
            event(new GuestInvitationRedeemed($invitation));

            return $invitation->refresh();
        }, attempts: 3);
    }
}
