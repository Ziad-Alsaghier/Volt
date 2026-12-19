<?php

declare(strict_types=1);

namespace App\Policies;

class MemberNotePolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'member_notes';
    }
}
