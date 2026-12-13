<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class GuestInvitation extends Model
{
    use Auditable;
    use HasBranchScope;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'code',
        'subscription_id',
        'member_id',
        'branch_id',
        'guest_name',
        'guest_phone',
        'guest_national_id',
        'status',
        'expires_at',
        'redeemed_at',
        'redeemed_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'guest_national_id' => 'encrypted',
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $invitation): void {
            if (blank($invitation->ulid)) {
                $invitation->ulid = (string) Str::ulid();
            }

            if (blank($invitation->code)) {
                $invitation->code = 'INV-'.strtoupper(Str::random(6));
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

    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }
}
