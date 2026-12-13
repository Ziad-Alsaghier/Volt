<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\DenialReason;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    use HasBranchScope;
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'subscription_id',
        'branch_id',
        'checked_in_at',
        'checked_out_at',
        'method',
        'status',
        'denial_reason',
        'overridden_by',
        'override_reason',
        'locker_no',
        'duration_minutes',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'method' => CheckInMethod::class,
            'status' => CheckInStatus::class,
            'denial_reason' => DenialReason::class,
            'duration_minutes' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }
}
