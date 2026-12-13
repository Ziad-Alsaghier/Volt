<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use Auditable;
    use HasBranchScope;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'invoice_no',
        'branch_id',
        'member_id',
        'subscription_id',
        'subtotal_halalas',
        'tax_halalas',
        'total_halalas',
        'paid_halalas',
        'status',
        'issued_at',
        'due_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_halalas' => 'integer',
            'tax_halalas' => 'integer',
            'total_halalas' => 'integer',
            'paid_halalas' => 'integer',
            'status' => PaymentStatus::class,
            'issued_at' => 'datetime',
            'due_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            if (blank($invoice->ulid)) {
                $invoice->ulid = (string) Str::ulid();
            }
            if (blank($invoice->invoice_no)) {
                $next = (int) (self::withTrashed()->max('id') ?? 0) + 1001;
                $invoice->invoice_no = 'INV-'.now()->format('Y').'-'.$next;
            }
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
