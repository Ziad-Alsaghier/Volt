<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'lead_id',
        'type',
        'direction',
        'channel_label',
        'outcome',
        'duration_seconds',
        'summary',
        'user_id',
        'occurred_at',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadActivityType::class,
            'duration_seconds' => 'integer',
            'occurred_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
