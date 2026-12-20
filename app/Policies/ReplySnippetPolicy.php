<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Reply snippets are shared CRM content used when logging lead activity.
 */
class ReplySnippetPolicy extends BaseVoltPolicy
{
    protected function module(): string
    {
        return 'leads';
    }

    protected function enforcesBranchScope(): bool
    {
        return false;
    }
}
