<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FollowupState;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Services\Crm\ProfileSyncService;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use App\Traits\HasMediaCollections;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

class Member extends Model implements HasMedia
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use HasMediaCollections;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'branch_id',
        'member_code',
        'name',
        'phone',
        'whatsapp_enabled',
        'email',
        'national_id',
        'national_id_hash',
        'birth_date',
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
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'health_notes',
        'source_id',
        'lead_id',
        'assigned_trainer_id',
        'sales_owner_id',
        'status',
        'blocked_reason',
        'notes',
        'meta',
    ];

    /** @var list<string> */
    protected $hidden = [
        'national_id_hash',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_enabled' => 'boolean',
            'birth_date' => 'date',
            'gender' => Gender::class,
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'body_fat_pct' => 'float',
            'muscle_mass_kg' => 'float',
            'chest_cm' => 'float',
            'waist_cm' => 'float',
            'hips_cm' => 'float',
            'status' => MemberStatus::class,
            'national_id' => 'encrypted',
            'health_notes' => 'encrypted',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $member): void {
            if (blank($member->ulid)) {
                $member->ulid = (string) Str::ulid();
            }

            if (blank($member->member_code)) {
                $member->member_code = 'VG-'.strtoupper(Str::random(6));
            }
        });

        static::saving(function (self $member): void {
            if ($member->isDirty('national_id')) {
                $member->national_id_hash = ProfileSyncService::hashNationalId($member->national_id);
            }
        });

        static::saved(function (self $member): void {
            app(ProfileSyncService::class)->syncFromMember($member);
        });
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MemberSource::class, 'source_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_trainer_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany('id');
    }

    public function freezes(): HasMany
    {
        return $this->hasMany(Freeze::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function classBookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function guestInvitations(): HasMany
    {
        return $this->hasMany(GuestInvitation::class);
    }

    public function memberAddons(): HasMany
    {
        return $this->hasMany(MemberAddon::class);
    }

    public function richNotes(): HasMany
    {
        return $this->hasMany(MemberNote::class)->latest('is_pinned')->latest('id');
    }

    /**
     * The sales person who owns this member. Follow-ups default to them.
     */
    public function salesOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_owner_id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(MemberCall::class)->latest('called_at')->latest('id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(MemberFollowup::class)->orderBy('due_at');
    }

    public function ownerHistories(): HasMany
    {
        return $this->hasMany(MemberOwnerHistory::class)->latest('created_at')->latest('id');
    }

    /**
     * The soonest open or snoozed follow-up: what the desk sees as "next follow-up".
     */
    public function nextFollowup(): HasOne
    {
        return $this->hasOne(MemberFollowup::class)->ofMany(
            ['due_at' => 'min'],
            fn (Builder $query): Builder => $query->whereIn('state', FollowupState::activeValues()),
        );
    }
}
