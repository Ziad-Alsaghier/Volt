<?php

declare(strict_types=1);

return [
    'support_admin' => [
        'email' => env('SUPPORT_ADMIN_EMAIL'),
        'password' => env('SUPPORT_ADMIN_PASSWORD'),
        'name' => env('SUPPORT_ADMIN_NAME', 'Zetech Support'),
    ],

    /*
    | The 3D member figure: a rigged Quaternius character (CC0, see
    | LICENSES-3D.md) deformed by the member's measurements. Set
    | VOLT_3D_CHARACTER=false to hide the studio on every member page.
    */
    'character_3d' => [
        'enabled' => (bool) env('VOLT_3D_CHARACTER', true),
    ],
];
