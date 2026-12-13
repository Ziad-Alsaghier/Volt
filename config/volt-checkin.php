<?php

declare(strict_types=1);

return [
    'allow_multiple_per_day' => true,
    'cooldown_minutes' => 30,
    'auto_checkout_hours' => 3,
    'require_checkout' => false,
    'default_branch_capacity' => 120,
    'ladies_only_hours' => [
        'enabled' => false,
        'start' => '09:00',
        'end' => '13:00',
    ],
    'override_requires_manager_pin' => true,
    'default_manager_pin' => env('VOLT_MANAGER_PIN', '2468'),
];
