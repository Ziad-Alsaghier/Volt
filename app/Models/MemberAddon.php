<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonCategory;
use App\Enums\MemberAddonStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use App\Traits\HasMediaCollections;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;

class MemberAddon extends Model implements HasMedia
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use HasMediaCollections;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'code',
        'member_id',
        'addon_id',
        'subscription_id',
        'branch_id',
        'trainer_id',
        'category',
        'status',
        'starts_at',
        'ends_at',
        'sessions_total',
        'sessions_used',
        'price_snapshot_halalas',
        'discount_halalas',
        'tax_halalas',
        'total_halalas',
        'paid_halalas',
        'balance_halalas',
        'details',
        'notes',
        'cancelled_at',
        'cancelled_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => AddonCategory::class,
            'status' => MemberAddonStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sessions_total' => 'integer',
            'sessions_used' => 'integer',
            'price_snapshot_halalas' => 'integer',
            'discount_halalas' => 'integer',
            'tax_halalas' => 'integer',
            'total_halalas' => 'integer',
            'paid_halalas' => 'integer',
            'balance_halalas' => 'integer',
            'details' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            if (blank($record->ulid)) {
                $record->ulid = (string) Str::ulid();
            }

            if (blank($record->code)) {
                $record->code = 'ADD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MemberAddonUsage::class)->latest('used_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function richNotes(): HasMany
    {
        return $this->hasMany(MemberNote::class)->latest('is_pinned')->latest('id');
    }

    public function remainingSessions(): ?int
    {
        if ($this->sessions_total === null) {
            return null;
        }

        return max(0, $this->sessions_total - $this->sessions_used);
    }

    public function usagePercent(): int
    {
        if ($this->sessions_total === null || $this->sessions_total <= 0) {
            return 0;
        }

        return (int) min(100, max(0, round(($this->sessions_used / $this->sessions_total) * 100)));
    }

    public function daysRemaining(): int
    {
        if ($this->ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }

    public function isDeductible(): bool
    {
        if ($this->status !== MemberAddonStatus::Active) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        $remaining = $this->remainingSessions();

        return $remaining === null || $remaining > 0;
    }
}
