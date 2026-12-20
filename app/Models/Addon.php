<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonCategory;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Addon extends Model
{
    use Auditable;
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'category',
        'price_halalas',
        'sessions_count',
        'duration_days',
        'session_duration_minutes',
        'default_trainer_id',
        'color',
        'metadata',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => AddonCategory::class,
            'price_halalas' => 'integer',
            'sessions_count' => 'integer',
            'duration_days' => 'integer',
            'session_duration_minutes' => 'integer',
            'metadata' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function defaultTrainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_trainer_id');
    }

    public function memberAddons(): HasMany
    {
        return $this->hasMany(MemberAddon::class);
    }

    public function getPriceEgpAttribute(): float
    {
        return round($this->price_halalas / 100, 2);
    }
}
