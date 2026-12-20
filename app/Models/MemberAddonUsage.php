<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberAddonUsage extends Model
{
    use HasBranchScope;
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'member_addon_id',
        'member_id',
        'branch_id',
        'gym_class_id',
        'performed_by',
        'quantity',
        'used_at',
        'notes',
        'metrics',
        'reversed_at',
        'reversed_by',
        'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'used_at' => 'datetime',
            'metrics' => 'array',
            'reversed_at' => 'datetime',
        ];
    }

    public function memberAddon(): BelongsTo
    {
        return $this->belongsTo(MemberAddon::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function isReversed(): bool
    {
        return $this->reversed_at !== null;
    }
}
