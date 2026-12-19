<?php

declare(strict_types=1);

return [
    'default_country_code' => '+20',
    'sla' => [
        'first_response_minutes' => 30,
        'stale_days' => 7,
    ],
    'scoring' => [
        'hot_threshold' => 70,
        'warm_threshold' => 40,
    ],
    'limits' => [
        'max_pipelines' => 15,
        'max_stages_per_pipeline' => 15,
        'daily_pool_claim_limit' => 5,
    ],
];
