<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use App\Traits\HasMediaCollections;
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
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'health_notes',
        'source_id',
        'assigned_trainer_id',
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
                $next = (int) (self::withTrashed()->max('id') ?? 0) + 1001;
                $member->member_code = 'VG-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            }
        });

        static::saving(function (self $member): void {
            if ($member->isDirty('national_id')) {
                $member->national_id_hash = filled($member->national_id)
                    ? hash_hmac('sha256', trim((string) $member->national_id), (string) config('app.key'))
                    : null;
            }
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
}
