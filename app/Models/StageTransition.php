<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageTransition extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'pipeline_id',
        'from_stage_id',
        'to_stage_id',
        'is_allowed',
        'requires_note',
    ];

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
            'requires_note' => 'boolean',
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }
}
