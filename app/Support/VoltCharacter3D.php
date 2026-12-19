<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;

final class VoltCharacter3D
{
    /**
     * Build a structured 3D character payload for a Member.
     *
     * @return array<string, mixed>
     */
    public static function forMember(Member $member): array
    {
        $member->loadMissing('latestSubscription.plan', 'branch');
        $sub = $member->latestSubscription;
        $status = $sub?->status?->value ?? ($member->status instanceof MemberStatus ? $member->status->value : (string) $member->status);
        $palette = self::paletteForStatus($status);
        $gender = self::normalizeGender($member->gender);
        $locale = app()->getLocale();

        $daysLeft = null;
        if ($sub?->ends_at !== null) {
            $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($sub->ends_at->startOfDay(), false));
        }

        return [
            'id' => 'member-'.$member->id,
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
            'modelUrl' => self::optionalGlbUrl($gender),
            'stats' => [
                ['label' => __('character3d.stats.code'), 'value' => (string) $member->member_code],
                ['label' => __('character3d.stats.plan'), 'value' => (string) ($sub?->plan?->getTranslation('name', $locale) ?? '—')],
                ['label' => __('character3d.stats.days_left'), 'value' => $daysLeft !== null ? (string) $daysLeft : '—'],
                ['label' => __('character3d.stats.status'), 'value' => self::statusLabel($status)],
            ],
        ];
    }

    /**
     * Build a structured 3D character payload for a Subscription (reacts to subscription status).
     *
     * @return array<string, mixed>
     */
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
        $daysLeft = $subscription->ends_at !== null
            ? max(0, (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false))
            : null;

        return [
            'id' => 'subscription-'.$subscription->id,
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
            'modelUrl' => self::optionalGlbUrl($gender),
            'stats' => [
                ['label' => __('character3d.stats.member'), 'value' => (string) ($member?->getTranslation('name', $locale) ?? '—')],
                ['label' => __('character3d.stats.plan'), 'value' => (string) ($subscription->plan?->getTranslation('name', $locale) ?? '—')],
                ['label' => __('character3d.stats.days_left'), 'value' => $daysLeft !== null ? (string) $daysLeft : '—'],
                ['label' => __('character3d.stats.status'), 'value' => self::statusLabel($status)],
            ],
        ];
    }

    /**
     * Build a structured 3D character payload for a Staff User / Trainer.
     *
     * @return array<string, mixed>
     */
    public static function forUser(User $user): array
    {
        $user->loadMissing('roles', 'branch');
        $locale = app()->getLocale();
        $gender = self::normalizeGender($user->gender);
        $primaryRole = (string) ($user->roles->first()?->name ?? 'Staff');
        $isTrainer = strtolower($primaryRole) === 'trainer';
        $kitVariant = $isTrainer ? 'trainer' : 'staff';
        $accent = $isTrainer ? '#00A6E0' : ($user->is_active ? '#E01B1B' : '#64748B');

        return [
            'id' => 'user-'.$user->id,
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
            'secondaryHex' => $isTrainer ? '#18181B' : '#F4F4F5',
            'glowHex' => $accent,
            'planName' => $primaryRole,
            'branchName' => (string) ($user->branch?->getTranslation('name', $locale) ?? ($locale === 'ar' ? 'كل الفروع' : 'All Branches')),
            'daysLeft' => null,
            'logoUrl' => asset('images/logo.jpeg'),
            'modelUrl' => self::optionalGlbUrl($gender),
            'stats' => [
                ['label' => __('character3d.stats.role'), 'value' => $primaryRole],
                ['label' => __('character3d.stats.branch'), 'value' => (string) ($user->branch?->getTranslation('name', $locale) ?? '—')],
                ['label' => __('character3d.stats.gender'), 'value' => $gender === 'female' ? __('character3d.gender.female') : __('character3d.gender.male')],
                ['label' => __('character3d.stats.status'), 'value' => $user->is_active ? ($locale === 'ar' ? 'نشط' : 'Active') : ($locale === 'ar' ? 'معطّل' : 'Inactive')],
            ],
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

    private static function optionalGlbUrl(string $gender): ?string
    {
        $relative = "models/volt-{$gender}.glb";
        if (is_file(public_path($relative))) {
            return asset($relative);
        }

        return null;
    }
}
