<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Subscription extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'member_id',
        'plan_id',
        'branch_id',
        'lead_id',
        'offer_id',
        'sales_owner_id',
        'starts_at',
        'ends_at',
        'original_ends_at',
        'status',
        'price_snapshot_halalas',
        'discount_halalas',
        'tax_halalas',
        'total_halalas',
        'paid_halalas',
        'balance_halalas',
        'sessions_total',
        'sessions_used',
        'invitations_total',
        'invitations_used',
        'auto_renew',
        'queued_after_subscription_id',
        'cancelled_at',
        'cancelled_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'original_ends_at' => 'datetime',
            'status' => SubscriptionStatus::class,
            'price_snapshot_halalas' => 'integer',
            'discount_halalas' => 'integer',
            'tax_halalas' => 'integer',
            'total_halalas' => 'integer',
            'paid_halalas' => 'integer',
            'balance_halalas' => 'integer',
            'sessions_total' => 'integer',
            'sessions_used' => 'integer',
            'invitations_total' => 'integer',
            'invitations_used' => 'integer',
            'auto_renew' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscription): void {
            if (blank($subscription->ulid)) {
                $subscription->ulid = (string) Str::ulid();
            }
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function freezes(): HasMany
    {
        return $this->hasMany(Freeze::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(PaymentInstallment::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function guestInvitations(): HasMany
    {
        return $this->hasMany(GuestInvitation::class);
    }

    public function memberAddons(): HasMany
    {
        return $this->hasMany(MemberAddon::class);
    }

    public function remainingInvitations(): int
    {
        return max(0, $this->invitations_total - $this->invitations_used);
    }

    public function remainingSessions(): ?int
    {
        if ($this->sessions_total === null) {
            return null;
        }

        return max(0, $this->sessions_total - $this->sessions_used);
    }

    public function daysRemaining(): int
    {
        if ($this->ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }
}
