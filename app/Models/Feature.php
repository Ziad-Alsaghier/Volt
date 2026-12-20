<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FeatureType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Feature extends Model
{
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'type',
        'unit',
        'icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => FeatureType::class,
            'is_active' => 'boolean',
        ];
    }

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'feature_plan')
            ->withPivot(['limit_value', 'reset_period', 'overage_behavior', 'time_window'])
            ->withCasts(['time_window' => 'array'])
            ->withTimestamps();
    }
}
