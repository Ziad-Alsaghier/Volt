<?php

declare(strict_types=1);

return [
    'support_admin' => [
        'email' => env('SUPPORT_ADMIN_EMAIL'),
        'password' => env('SUPPORT_ADMIN_PASSWORD'),
        'name' => env('SUPPORT_ADMIN_NAME', 'Zetech Support'),
    ],
];
