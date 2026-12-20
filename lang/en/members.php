<?php

declare(strict_types=1);

return [
    'singular' => 'Member',
    'plural' => 'Members',
    'sections' => [
        'measurements' => 'Body Measurements',
        'measurements_desc' => 'Height, build and circumference measurements. The 3D figure, when enabled, is drawn from these values.',
        'identity' => 'Identity & Membership',
        'contact' => 'Contact & Emergency',
    ],
    'fields' => [
        'avatar' => 'Photo',
        'name' => 'Name',
        'name_ar' => 'Arabic Name',
        'name_en' => 'English Name',
        'member_code' => 'Member Code',
        'branch' => 'Branch',
        'gender' => 'Gender',
        'birth_date' => 'Birth Date',
        'status' => 'Status',
        'national_id' => 'National ID / Iqama',
        'phone' => 'Phone',
        'email' => 'Email',
        'whatsapp_enabled' => 'WhatsApp Notifications',
        'address' => 'Address',
        'emergency_contact_name' => 'Emergency Contact',
        'emergency_contact_phone' => 'Emergency Phone',
        'health_notes' => 'Health Notes',
        'notes' => 'Notes',
    ],
    'profile' => [
        'no_plan' => 'No Active Plan',
        'joined' => 'Joined',
        'actions' => [
            'edit' => 'Edit',
            'renew' => 'New / Renew Subscription',
            'record_payment' => 'Record Payment',
            'block' => 'Block Member',
            'unblock' => 'Unblock Member',
        ],
        'fields' => [
            'discount_sar' => 'Discount (SAR)',
            'amount_sar' => 'Amount Paid (SAR)',
            'block_reason' => 'Block Reason',
        ],
        'notifications' => [
            'renewed' => 'Subscription created / renewed successfully.',
            'payment_recorded' => 'Payment recorded and balance updated.',
            'blocked' => 'Member has been blocked from entry.',
            'unblocked' => 'Member block lifted and account restored.',
        ],
    ],
];
