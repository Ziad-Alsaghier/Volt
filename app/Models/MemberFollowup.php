<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FollowupState;
use App\Support\SafeHtml;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberFollowup extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'branch_id',
        'member_call_id',
        'owner_id',
        'created_by',
        'subject',
        'notes',
        'due_at',
        'state',
        'outcome_note',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'state' => FollowupState::class,
            'due_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $followup): void {
            $followup->notes = SafeHtml::sanitize($followup->notes);
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(MemberCall::class, 'member_call_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn($query->getModel()->qualifyColumn('state'), FollowupState::activeValues());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->whereDate($query->getModel()->qualifyColumn('due_at'), '<', today()->toDateString());
    }

    public function scopeDueToday(Builder $query): Builder
    {
        return $query->active()->whereDate($query->getModel()->qualifyColumn('due_at'), today()->toDateString());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->active()->whereDate($query->getModel()->qualifyColumn('due_at'), '>', today()->toDateString());
    }

    public function isActive(): bool
    {
        return $this->state instanceof FollowupState && $this->state->isActive();
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->due_at !== null && $this->due_at->lt(today()->startOfDay());
    }

    /**
     * Human bucket used by the due-follow-ups screen: overdue | today | upcoming | closed.
     */
    public function bucket(): string
    {
        if (! $this->isActive()) {
            return 'closed';
        }

        if ($this->due_at === null) {
            return 'upcoming';
        }

        $due = $this->due_at->copy()->startOfDay();
        $today = today()->startOfDay();

        return match (true) {
            $due->lt($today) => 'overdue',
            $due->equalTo($today) => 'today',
            default => 'upcoming',
        };
    }
}
