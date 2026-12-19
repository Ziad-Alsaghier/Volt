<?php

declare(strict_types=1);

namespace App\Policies;

class PipelinePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'pipelines';
    }
}
