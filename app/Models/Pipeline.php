<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Pipeline extends Model
{
    use Auditable;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'type',
        'color',
        'icon',
        'is_default',
        'is_active',
        'forecast_enabled',
        'version',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'forecast_enabled' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(PipelineStage::class)->orderBy('sort_order');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(StageTransition::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PipelineVersion::class)->latest('version');
    }
}
