<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum PlanType: string implements HasColor, HasIcon, HasLabel
{
    case TimeBased = 'time_based';
    case VisitBased = 'visit_based';
    case Hybrid = 'hybrid';
    case DayPass = 'day_pass';
    case TrialPass = 'trial_pass';
    case Group = 'group';
    case PersonalTraining = 'pt_package';

    public function getLabel(): string
    {
        return __('enums.plan_type.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::TimeBased => 'primary',
            self::VisitBased => 'info',
            self::Hybrid => 'warning',
            self::DayPass, self::TrialPass => 'gray',
            self::Group, self::PersonalTraining => 'success',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::TimeBased => 'heroicon-o-calendar-days',
            self::VisitBased => 'heroicon-o-ticket',
            self::Hybrid => 'heroicon-o-squares-2x2',
            self::DayPass => 'heroicon-o-sun',
            self::TrialPass => 'heroicon-o-sparkles',
            self::Group => 'heroicon-o-user-group',
            self::PersonalTraining => 'heroicon-o-trophy',
        };
    }
}
