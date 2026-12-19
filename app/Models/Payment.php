<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Payment extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'subscription_id',
        'member_addon_id',
        'member_id',
        'branch_id',
        'receipt_no',
        'amount_halalas',
        'method',
        'status',
        'reference',
        'notes',
        'paid_at',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_halalas' => 'integer',
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            if (blank($payment->ulid)) {
                $payment->ulid = (string) Str::ulid();
            }

            if (blank($payment->receipt_no)) {
                $payment->receipt_no = 'RCP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }
        });
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function memberAddon(): BelongsTo
    {
        return $this->belongsTo(MemberAddon::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
