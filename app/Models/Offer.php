<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OfferStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Offer extends Model
{
    use Auditable;
    use HasBranchScope;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'number',
        'lead_id',
        'branch_id',
        'plan_id',
        'price_halalas',
        'discount_type',
        'discount_value',
        'discount_halalas',
        'total_halalas',
        'valid_until',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'price_halalas' => 'integer',
            'discount_value' => 'decimal:2',
            'discount_halalas' => 'integer',
            'total_halalas' => 'integer',
            'valid_until' => 'date',
            'status' => OfferStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $offer): void {
            if (blank($offer->number)) {
                $offer->number = 'OFR-'.now()->format('Ym').'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
