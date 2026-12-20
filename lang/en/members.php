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
        'sales_owner' => 'Sales Owner',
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
            'assign_owner' => 'Hand Over to Sales',
            'log_call' => 'Log Call',
        ],
        'fields' => [
            'discount_sar' => 'Discount (SAR)',
            'amount_sar' => 'Amount Paid (SAR)',
            'block_reason' => 'Block Reason',
            'owner_reason' => 'Hand-over Reason',
            'owner' => 'Sales Owner',
        ],
        'notifications' => [
            'renewed' => 'Subscription created / renewed successfully.',
            'payment_recorded' => 'Payment recorded and balance updated.',
            'blocked' => 'Member has been blocked from entry.',
            'unblocked' => 'Member block lifted and account restored.',
            'owner_assigned' => 'Member handed over to the new sales owner.',
            'owner_invalid' => 'The selected user does not carry a sales role.',
            'owner_unchanged' => 'This member is already owned by that person.',
        ],
    ],
];
