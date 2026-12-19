<?php

declare(strict_types=1);

return [
    'singular' => 'Guest Invitation',
    'plural' => 'Guest Invitations',
    'remaining' => 'remaining',
    'fields' => [
        'code' => 'Invite Code',
        'guest_name' => 'Guest Name',
        'guest_phone' => 'Guest Phone',
        'expires_at' => 'Expires At',
        'redeemed_at' => 'Redeemed At',
        'plan_invitations' => 'Included Guest Invitations',
    ],
    'status' => [
        'pending' => 'Pending',
        'redeemed' => 'Redeemed',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ],
    'actions' => [
        'redeem' => 'Redeem Guest Entry',
        'redeem_now' => 'Redeem Guest Invitation',
    ],
    'notifications' => [
        'redeemed' => 'Guest entry verified and 1 invitation deducted from subscription quota.',
    ],
    'messages' => [
        'redeemed' => 'Guest invitation issued and redeemed (:code).',
    ],
    'errors' => [
        'subscription_inactive' => 'Guest invitations can only be used with an active subscription.',
        'member_blocked' => 'Cannot issue or redeem an invitation for a blocked member.',
        'invalid_guest_name' => 'Please enter a valid guest name.',
        'invitation_expired' => 'This guest invitation has expired.',
        'quota_exhausted' => 'All guest invitations for this subscription have been used.',
        'duplicate_guest_today' => 'This guest phone has already been invited today.',
        'already_used' => 'This invitation has already been redeemed or is no longer valid.',
    ],
];
