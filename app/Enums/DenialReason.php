<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DenialReason: string implements HasLabel
{
    case Blocked = 'blocked';
    case NoSubscription = 'no_subscription';
    case NotStarted = 'not_started';
    case Expired = 'expired';
    case Frozen = 'frozen';
    case OutsideTimeWindow = 'outside_time_window';
    case LadiesOnlyHours = 'ladies_only_hours';
    case NoSessionsLeft = 'no_sessions_left';
    case WrongBranch = 'wrong_branch';
    case AlreadyInside = 'already_inside';
    case Cooldown = 'cooldown';
    case BranchAtCapacity = 'branch_at_capacity';
    case OverdueInstallment = 'overdue_installment';

    public function getLabel(): string
    {
        return __('enums.denial_reason.'.$this->value);
    }

    public function quickFixAction(): string
    {
        return match ($this) {
            self::Expired, self::NoSubscription, self::NoSessionsLeft => 'renew',
            self::Frozen => 'unfreeze',
            self::OverdueInstallment => 'pay',
            default => 'override',
        };
    }
}
