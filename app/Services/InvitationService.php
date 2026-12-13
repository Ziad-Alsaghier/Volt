<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Models\GuestInvitation;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvitationService
{
    public function issue(
        Subscription $subscription,
        string $guestName,
        string $guestPhone,
        ?string $notes = null,
        bool $redeemImmediately = false,
    ): GuestInvitation {
        return DB::transaction(function () use ($subscription, $guestName, $guestPhone, $notes, $redeemImmediately): GuestInvitation {
            $subscription = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::ExpiringSoon], true)) {
                throw new InvalidArgumentException(__('invitations.errors.subscription_inactive'));
            }

            if ($subscription->remainingInvitations() <= 0) {
                throw new InvalidArgumentException(__('invitations.errors.quota_exhausted'));
            }

            $cleanPhone = trim($guestPhone);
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
                'guest_name' => trim($guestName),
                'guest_phone' => $cleanPhone,
                'status' => $redeemImmediately ? InvitationStatus::Redeemed : InvitationStatus::Pending,
                'expires_at' => $subscription->ends_at,
                'redeemed_at' => $redeemImmediately ? now() : null,
                'redeemed_by' => $redeemImmediately ? auth()->id() : null,
                'notes' => $notes,
            ]);

            if ($redeemImmediately) {
                $subscription->increment('invitations_used');
            }

            return $invitation;
        }, attempts: 3);
    }

    public function redeem(GuestInvitation $invitation): GuestInvitation
    {
        return DB::transaction(function () use ($invitation): GuestInvitation {
            $invitation = GuestInvitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::query()->whereKey($invitation->subscription_id)->lockForUpdate()->firstOrFail();

            if ($invitation->status !== InvitationStatus::Pending) {
                throw new InvalidArgumentException(__('invitations.errors.already_used'));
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

            return $invitation->refresh();
        }, attempts: 3);
    }
}
