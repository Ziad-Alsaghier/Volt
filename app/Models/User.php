<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Gender;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use App\Traits\HasMediaCollections;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasMedia
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use HasMediaCollections;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'phone',
        'gender',
        'height_cm',
        'weight_kg',
        'body_fat_pct',
        'muscle_mass_kg',
        'chest_cm',
        'waist_cm',
        'hips_cm',
        'neck_cm',
        'shoulder_cm',
        'thigh_cm',
        'calf_cm',
        'password',
        'manager_pin_hash',
        'preferred_locale',
        'is_active',
        'email_verified_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'manager_pin_hash',
        'remember_token',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'gender' => Gender::class,
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'body_fat_pct' => 'float',
            'muscle_mass_kg' => 'float',
            'chest_cm' => 'float',
            'waist_cm' => 'float',
            'hips_cm' => 'float',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->hasRole('Super Admin') || $this->roles()->exists());
    }

    public function isSupportAdmin(): bool
    {
        $supportEmail = config('zetech.support_admin.email');

        return filled($supportEmail) && strcasecmp($this->email, (string) $supportEmail) === 0;
    }

    /**
     * Staff who can own a member as their sales person.
     *
     * @var list<string>
     */
    public const SALES_ROLES = ['Sales', 'Sales Manager', 'Owner', 'Super Admin'];

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isOwner(): bool
    {
        return $this->hasRole('Owner');
    }

    public function isOwnerOrSuperAdmin(): bool
    {
        return $this->hasAnyRole(['Super Admin', 'Owner']);
    }

    /**
     * Master cross-branch check: respects both executive roles and explicit `branches.view_all` permission.
     */
    public function canViewAllBranches(): bool
    {
        return $this->isOwnerOrSuperAdmin() || $this->can('branches.view_all');
    }

    /**
     * Resolve effective visibility scope for a module: 'all' | 'branch' | 'own' | 'none'.
     * Fail-closed: if user has no explicit scope permission, defaults to 'none' (or 'branch' only when explicitly granted).
     */
    public function resolveModuleScope(string $module): string
    {
        if ($this->isOwnerOrSuperAdmin() || $this->can("{$module}.view_all")) {
            return 'all';
        }

        if ($this->can("{$module}.view_branch")) {
            return 'branch';
        }

        if ($this->can("{$module}.view_own")) {
            return 'own';
        }

        // Backwards compatibility for legacy roles that only have `.view`
        if ($this->can("{$module}.view")) {
            return $this->canViewAllBranches() ? 'all' : 'branch';
        }

        return 'none';
    }

    /**
     * Users carrying a sales role, for owner pickers and filters.
     */
    public function scopeSalesStaff(Builder $query): Builder
    {
        return $query->excludeSupport()
            ->whereHas('roles', static fn (Builder $roles): Builder => $roles->whereIn('name', self::SALES_ROLES));
    }

    public function scopeExcludeSupport(Builder $query): Builder
    {
        $supportEmail = config('zetech.support_admin.email');

        if (blank($supportEmail)) {
            return $query;
        }

        return $query->where('email', '!=', $supportEmail);
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return array<string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  array<string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
