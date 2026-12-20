<?php

declare(strict_types=1);

return [
    'support_admin' => [
        'email' => env('SUPPORT_ADMIN_EMAIL'),
        'password' => env('SUPPORT_ADMIN_PASSWORD'),
        'name' => env('SUPPORT_ADMIN_NAME', 'Zetech Support'),
    ],

    /*
    | The 3D member figure is hidden until the licensed base mesh renders to the
    | owner's standard. Flip VOLT_3D_CHARACTER=true to bring it back.
    */
    'character_3d' => [
        'enabled' => (bool) env('VOLT_3D_CHARACTER', false),
    ],
];
