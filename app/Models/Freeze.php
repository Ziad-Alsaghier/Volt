<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FreezeStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use App\Traits\HasMediaCollections;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;

class Freeze extends Model implements HasMedia
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use HasMediaCollections;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'subscription_id',
        'member_id',
        'branch_id',
        'starts_at',
        'ends_at',
        'days',
        'reason',
        'notes',
        'status',
        'fee_halalas',
        'fee_waived',
        'approved_by',
        'approved_at',
        'unfrozen_at',
        'early_unfreeze_days_returned',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'days' => 'integer',
            'status' => FreezeStatus::class,
            'fee_halalas' => 'integer',
            'fee_waived' => 'boolean',
            'approved_at' => 'datetime',
            'unfrozen_at' => 'datetime',
            'early_unfreeze_days_returned' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $freeze): void {
            if (blank($freeze->ulid)) {
                $freeze->ulid = (string) Str::ulid();
            }
        });
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
