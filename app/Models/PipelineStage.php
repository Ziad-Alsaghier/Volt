<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StageType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class PipelineStage extends Model
{
    use Auditable;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @var list<string> */
    protected $fillable = [
        'pipeline_id',
        'name',
        'sort_order',
        'type',
        'probability',
        'color',
        'rotting_days',
        'wip_limit',
        'wip_mode',
        'sla_hours',
        'gates',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'type' => StageType::class,
            'probability' => 'integer',
            'rotting_days' => 'integer',
            'wip_limit' => 'integer',
            'sla_hours' => 'integer',
            'gates' => 'array',
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'stage_id');
    }
}
