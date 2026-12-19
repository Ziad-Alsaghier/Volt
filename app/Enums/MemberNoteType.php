<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum MemberNoteType: string implements HasColor, HasIcon, HasLabel
{
    case NutritionGuidelines = 'nutrition_guidelines';
    case WorkoutPlan = 'workout_plan';
    case HealthNote = 'health_note';
    case CoachFollowup = 'coach_followup';
    case ReceptionAlert = 'reception_alert';
    case General = 'general';

    public function getLabel(): string
    {
        return __('notes.types.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::NutritionGuidelines => 'success',
            self::WorkoutPlan => 'primary',
            self::HealthNote => 'warning',
            self::CoachFollowup => 'info',
            self::ReceptionAlert => 'danger',
            self::General => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::NutritionGuidelines => 'heroicon-o-heart',
            self::WorkoutPlan => 'heroicon-o-bolt',
            self::HealthNote => 'heroicon-o-exclamation-triangle',
            self::CoachFollowup => 'heroicon-o-clipboard-document-check',
            self::ReceptionAlert => 'heroicon-o-bell-alert',
            self::General => 'heroicon-o-document-text',
        };
    }
}
