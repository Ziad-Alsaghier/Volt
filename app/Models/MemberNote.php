<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MemberNoteType;
use App\Support\SafeHtml;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberNote extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'member_addon_id',
        'member_call_id',
        'branch_id',
        'author_id',
        'type',
        'title',
        'content',
        'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'type' => MemberNoteType::class,
            'is_pinned' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $note): void {
            $note->content = SafeHtml::sanitize($note->content) ?? '';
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

    public function memberAddon(): BelongsTo
    {
        return $this->belongsTo(MemberAddon::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function safeContent(): string
    {
        return SafeHtml::sanitize($this->content) ?? '';
    }
}
