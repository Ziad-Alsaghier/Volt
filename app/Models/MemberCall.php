<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Support\SafeHtml;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberCall extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'branch_id',
        'staff_id',
        'logged_by_id',
        'direction',
        'outcome',
        'duration_seconds',
        'subject',
        'notes',
        'called_at',
    ];

    protected function casts(): array
    {
        return [
            'direction' => CallDirection::class,
            'outcome' => CallOutcome::class,
            'duration_seconds' => 'integer',
            'called_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $call): void {
            $call->notes = SafeHtml::sanitize($call->notes);
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function loggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by_id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(MemberFollowup::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(MemberNote::class);
    }

    public function safeNotes(): string
    {
        return SafeHtml::sanitize($this->notes) ?? '';
    }

    /**
     * Duration as m:ss for the tables and the timeline.
     */
    public function durationLabel(): string
    {
        $seconds = max(0, (int) $this->duration_seconds);

        if ($seconds === 0) {
            return '—';
        }

        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}
