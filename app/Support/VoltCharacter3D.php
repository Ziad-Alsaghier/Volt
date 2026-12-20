<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class VoltCharacter3D
{
    /** @return array<string, mixed> */
    public static function forMember(Member $member): array
    {
        $member->loadMissing('latestSubscription.plan', 'branch');
        $sub = $member->latestSubscription;
        $status = $sub?->status?->value ?? ($member->status instanceof MemberStatus ? $member->status->value : (string) $member->status);
        $palette = self::paletteForStatus($status);
        $gender = self::normalizeGender($member->gender);
        $locale = app()->getLocale();
        $measurements = self::buildMeasurements($member, $gender);

        $daysLeft = null;
        if ($sub?->ends_at !== null) {
            $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($sub->ends_at->startOfDay(), false));
        }

        $actor = auth()->user();
        $canEdit = $actor !== null && Gate::forUser($actor)->allows('update', $member);

        return [
            'id' => 'member-'.$member->id,
            'entityType' => 'member',
            'entityId' => (int) $member->id,
            'canEdit' => $canEdit,
            'saveUrl' => route('volt.3d.measurements'),
            'kind' => 'member',
            'name' => (string) $member->getTranslation('name', $locale),
            'code' => (string) $member->member_code,
            'gender' => $gender,
            'kitVariant' => 'member',
            'backLabel' => $gender === 'female' ? 'VOLT ATHLETE' : 'VOLT MEMBER',
            'roleLabel' => $locale === 'ar' ? 'عضو VOLT GYM' : 'VOLT GYM Member',
            'status' => $status,
            'statusLabel' => self::statusLabel($status),
            'accentHex' => $palette['accent'],
            'secondaryHex' => $palette['secondary'],
            'glowHex' => $palette['glow'],
            'planName' => $sub?->plan?->getTranslation('name', $locale) ?? '—',
            'branchName' => $member->branch?->getTranslation('name', $locale) ?? '—',
            'daysLeft' => $daysLeft,
            'logoUrl' => asset('images/logo.jpeg'),
            'studioUrl' => self::studioImageUrl($gender),
            'figureUrl' => self::figureUrl($gender),
            'measurements' => $measurements,
            'stats' => [
                ['label' => __('character3d.stats.code'), 'value' => (string) $member->member_code],
                ['label' => __('character3d.measurements.height_short'), 'value' => $measurements['height_cm'].' cm'],
                ['label' => __('character3d.measurements.weight_short'), 'value' => $measurements['weight_kg'].' kg'],
                ['label' => 'BMI', 'value' => $measurements['bmi'].' · '.$measurements['bmiLabel']],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function forSubscription(Subscription $subscription): array
    {
        $subscription->loadMissing('member', 'plan', 'branch');
        $member = $subscription->member;
        $status = $subscription->status instanceof SubscriptionStatus
            ? $subscription->status->value
            : (string) $subscription->status;
        $palette = self::paletteForStatus($status);
        $gender = self::normalizeGender($member?->gender);
        $locale = app()->getLocale();
        $measurements = $member !== null ? self::buildMeasurements($member, $gender) : self::defaultMeasurements($gender);

        $daysLeft = $subscription->ends_at !== null
            ? max(0, (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false))
            : null;

        $actor = auth()->user();
        $canEdit = $member !== null && $actor !== null && Gate::forUser($actor)->allows('update', $member);

        return [
            'id' => 'subscription-'.$subscription->id,
            'entityType' => 'member',
            'entityId' => (int) ($member?->id ?? 0),
            'canEdit' => $canEdit,
            'saveUrl' => route('volt.3d.measurements'),
            'kind' => 'subscription',
            'name' => (string) ($member?->getTranslation('name', $locale) ?? 'VOLT Member'),
            'code' => (string) ($member?->member_code ?? ('SUB-'.$subscription->id)),
            'gender' => $gender,
            'kitVariant' => 'member',
            'backLabel' => strtoupper(str_replace('_', ' ', $status)),
            'roleLabel' => (string) ($subscription->plan?->getTranslation('name', $locale) ?? __('subscriptions.singular')),
            'status' => $status,
            'statusLabel' => self::statusLabel($status),
            'accentHex' => $palette['accent'],
            'secondaryHex' => $palette['secondary'],
            'glowHex' => $palette['glow'],
            'planName' => (string) ($subscription->plan?->getTranslation('name', $locale) ?? '—'),
            'branchName' => (string) ($subscription->branch?->getTranslation('name', $locale) ?? '—'),
            'daysLeft' => $daysLeft,
            'logoUrl' => asset('images/logo.jpeg'),
            'studioUrl' => self::studioImageUrl($gender),
            'figureUrl' => self::figureUrl($gender),
            'measurements' => $measurements,
            'stats' => [
                ['label' => __('character3d.stats.plan'), 'value' => (string) ($subscription->plan?->getTranslation('name', $locale) ?? '—')],
                ['label' => __('character3d.measurements.height_short'), 'value' => $measurements['height_cm'].' cm'],
                ['label' => __('character3d.measurements.weight_short'), 'value' => $measurements['weight_kg'].' kg'],
                ['label' => 'BMI', 'value' => $measurements['bmi'].' · '.$measurements['bmiLabel']],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function forUser(User $user): array
    {
        $user->loadMissing('roles', 'branch');
        $locale = app()->getLocale();
        $gender = self::normalizeGender($user->gender);
        $primaryRole = (string) ($user->roles->first()?->name ?? 'Staff');
        $isTrainer = strtolower($primaryRole) === 'trainer';
        $kitVariant = $isTrainer ? 'trainer' : 'staff';
        $accent = $isTrainer ? '#00A6E0' : ($user->is_active ? '#E01B1B' : '#64748B');
        $measurements = self::buildMeasurements($user, $gender);

        $actor = auth()->user();
        $canEdit = $actor !== null && Gate::forUser($actor)->allows('update', $user);

        return [
            'id' => 'user-'.$user->id,
            'entityType' => 'user',
            'entityId' => (int) $user->id,
            'canEdit' => $canEdit,
            'saveUrl' => route('volt.3d.measurements'),
            'kind' => 'staff',
            'name' => (string) $user->name,
            'code' => 'STF-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'gender' => $gender,
            'kitVariant' => $kitVariant,
            'backLabel' => $isTrainer ? 'VOLT COACH' : 'VOLT STAFF',
            'roleLabel' => $primaryRole,
            'status' => $user->is_active ? 'active' : 'inactive',
            'statusLabel' => $user->is_active
                ? ($locale === 'ar' ? 'نشط' : 'Active')
                : ($locale === 'ar' ? 'معطّل' : 'Inactive'),
            'accentHex' => $accent,
            'secondaryHex' => $isTrainer ? '#38BDF8' : '#FF3B30',
            'glowHex' => $accent,
            'planName' => $primaryRole,
            'branchName' => (string) ($user->branch?->getTranslation('name', $locale) ?? ($locale === 'ar' ? 'كل الفروع' : 'All Branches')),
            'daysLeft' => null,
            'logoUrl' => asset('images/logo.jpeg'),
            'studioUrl' => self::studioImageUrl($gender),
            'figureUrl' => self::figureUrl($gender),
            'measurements' => $measurements,
            'stats' => [
                ['label' => __('character3d.stats.role'), 'value' => $primaryRole],
                ['label' => __('character3d.measurements.height_short'), 'value' => $measurements['height_cm'].' cm'],
                ['label' => __('character3d.measurements.weight_short'), 'value' => $measurements['weight_kg'].' kg'],
                ['label' => 'BMI', 'value' => $measurements['bmi'].' · '.$measurements['bmiLabel']],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function buildMeasurements(Member|User $entity, string $gender): array
    {
        $defaults = self::defaultMeasurements($gender);

        $height = ($entity->height_cm ?? 0) > 0 ? (float) $entity->height_cm : $defaults['height_cm'];
        $weight = ($entity->weight_kg ?? 0) > 0 ? (float) $entity->weight_kg : $defaults['weight_kg'];
        $bodyFat = ($entity->body_fat_pct ?? 0) > 0 ? (float) $entity->body_fat_pct : $defaults['body_fat_pct'];
        $muscle = ($entity->muscle_mass_kg ?? 0) > 0 ? (float) $entity->muscle_mass_kg : $defaults['muscle_mass_kg'];
        $chest = ($entity->chest_cm ?? 0) > 0 ? (float) $entity->chest_cm : $defaults['chest_cm'];
        $waist = ($entity->waist_cm ?? 0) > 0 ? (float) $entity->waist_cm : $defaults['waist_cm'];
        $hips = ($entity->hips_cm ?? 0) > 0 ? (float) $entity->hips_cm : $defaults['hips_cm'];
        $neck = ($entity->neck_cm ?? 0) > 0 ? (float) $entity->neck_cm : $defaults['neck_cm'];
        $shoulder = ($entity->shoulder_cm ?? 0) > 0 ? (float) $entity->shoulder_cm : $defaults['shoulder_cm'];
        $thigh = ($entity->thigh_cm ?? 0) > 0 ? (float) $entity->thigh_cm : $defaults['thigh_cm'];
        $calf = ($entity->calf_cm ?? 0) > 0 ? (float) $entity->calf_cm : $defaults['calf_cm'];

        $hM = max(1.2, $height / 100);
        $bmi = round($weight / ($hM * $hM), 1);
        $isAr = app()->getLocale() === 'ar';

        [$bmiCategory, $bmiLabel] = match (true) {
            $bmi < 18.5 => ['underweight', $isAr ? 'نحيف' : 'Underweight'],
            $bmi < 25.0 => ['normal', $isAr ? 'مثالي' : 'Fit / Normal'],
            $bmi < 30.0 => ['overweight', $isAr ? 'وزن زائد' : 'Overweight'],
            default => ['obese', $isAr ? 'سمنة' : 'High Mass'],
        };

        return [
            'height_cm' => round($height, 1),
            'weight_kg' => round($weight, 1),
            'body_fat_pct' => round($bodyFat, 1),
            'muscle_mass_kg' => round($muscle, 1),
            'chest_cm' => round($chest, 1),
            'waist_cm' => round($waist, 1),
            'hips_cm' => round($hips, 1),
            'neck_cm' => round($neck, 1),
            'shoulder_cm' => round($shoulder, 1),
            'thigh_cm' => round($thigh, 1),
            'calf_cm' => round($calf, 1),
            'bmi' => $bmi,
            'bmiCategory' => $bmiCategory,
            'bmiLabel' => $bmiLabel,
            'hasCustomData' => ($entity->height_cm !== null || $entity->weight_kg !== null),
        ];
    }

    /** @return array<string, mixed> */
    private static function defaultMeasurements(string $gender): array
    {
        if ($gender === 'female') {
            return [
                'height_cm' => 165.0,
                'weight_kg' => 62.0,
                'body_fat_pct' => 22.0,
                'muscle_mass_kg' => 25.0,
                'chest_cm' => 90.0,
                'waist_cm' => 68.0,
                'hips_cm' => 96.0,
                'neck_cm' => 33.8,
                'shoulder_cm' => 39.2,
                'thigh_cm' => 57.6,
                'calf_cm' => 34.6,
                'bmi' => 22.8,
                'bmiCategory' => 'normal',
                'bmiLabel' => app()->getLocale() === 'ar' ? 'مثالي' : 'Fit / Normal',
                'hasCustomData' => false,
            ];
        }

        return [
            'height_cm' => 178.0,
            'weight_kg' => 78.0,
            'body_fat_pct' => 15.0,
            'muscle_mass_kg' => 36.0,
            'chest_cm' => 102.0,
            'waist_cm' => 82.0,
            'hips_cm' => 98.0,
            'neck_cm' => 38.3,
            'shoulder_cm' => 45.9,
            'thigh_cm' => 56.8,
            'calf_cm' => 38.1,
            'bmi' => 24.6,
            'bmiCategory' => 'normal',
            'bmiLabel' => app()->getLocale() === 'ar' ? 'مثالي' : 'Fit / Normal',
            'hasCustomData' => false,
        ];
    }

    /** @return array{accent: string, secondary: string, glow: string} */
    public static function paletteForStatus(string $status): array
    {
        return match (strtolower($status)) {
            'frozen' => ['accent' => '#00A6E0', 'secondary' => '#38BDF8', 'glow' => '#00A6E0'],
            'expiring_soon', 'grace' => ['accent' => '#F59E0B', 'secondary' => '#FCD34D', 'glow' => '#F59E0B'],
            'expired', 'cancelled' => ['accent' => '#64748B', 'secondary' => '#94A3B8', 'glow' => '#475569'],
            'blocked' => ['accent' => '#991B1B', 'secondary' => '#EF4444', 'glow' => '#EF4444'],
            default => ['accent' => '#E01B1B', 'secondary' => '#FF3B30', 'glow' => '#E01B1B'],
        };
    }

    private static function normalizeGender(mixed $gender): string
    {
        if ($gender instanceof Gender) {
            return $gender === Gender::Female ? 'female' : 'male';
        }

        return strtolower((string) $gender) === 'female' ? 'female' : 'male';
    }

    private static function statusLabel(string $status): string
    {
        $isAr = app()->getLocale() === 'ar';

        return match (strtolower($status)) {
            'active' => $isAr ? 'نشط' : 'Active',
            'frozen' => $isAr ? 'مجمّد' : 'Frozen',
            'expiring_soon' => $isAr ? 'قريب الانتهاء' : 'Expiring Soon',
            'grace' => $isAr ? 'فترة سماح' : 'Grace',
            'expired' => $isAr ? 'منتهي' : 'Expired',
            'cancelled' => $isAr ? 'ملغي' : 'Cancelled',
            'blocked' => $isAr ? 'محظور' : 'Blocked',
            'lead' => $isAr ? 'عميل محتمل' : 'Lead',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private static function figureUrl(string $gender): string
    {
        return asset('models/volt-athlete-'.($gender === 'female' ? 'female' : 'male').'.glb');
    }

    private static function studioImageUrl(string $gender): string
    {
        $png = "images/characters/volt-{$gender}.png";
        if (is_file(public_path($png))) {
            return asset($png);
        }

        return asset("images/characters/volt-{$gender}-studio.jpg");
    }
}
