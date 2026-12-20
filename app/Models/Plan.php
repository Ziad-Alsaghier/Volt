<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DurationUnit;
use App\Enums\Gender;
use App\Enums\PlanType;
use App\Enums\StartRule;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Plan extends Model
{
    use Auditable;
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name', 'description', 'gift_text'];

    /** @var list<string> */
    protected $fillable = [
        'ulid',
        'name',
        'description',
        'type',
        'duration_value',
        'duration_unit',
        'sessions_count',
        'invitations_count',
        'price_halalas',
        'compare_at_price_halalas',
        'joining_fee_halalas',
        'tax_rate',
        'start_rule',
        'grace_days',
        'capacity',
        'gender_restriction',
        'category',
        'badge_label',
        'is_featured',
        'gift_text',
        'time_window',
        'is_visible',
        'is_active',
        'freeze_policy',
        'sort_order',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'type' => PlanType::class,
            'duration_value' => 'integer',
            'duration_unit' => DurationUnit::class,
            'sessions_count' => 'integer',
            'invitations_count' => 'integer',
            'price_halalas' => 'integer',
            'compare_at_price_halalas' => 'integer',
            'joining_fee_halalas' => 'integer',
            'tax_rate' => 'decimal:2',
            'start_rule' => StartRule::class,
            'grace_days' => 'integer',
            'capacity' => 'integer',
            'gender_restriction' => Gender::class,
            'is_featured' => 'boolean',
            'time_window' => 'array',
            'is_visible' => 'boolean',
            'is_active' => 'boolean',
            'freeze_policy' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $plan): void {
            if (blank($plan->ulid)) {
                $plan->ulid = (string) Str::ulid();
            }
        });
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_plan');
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'feature_plan')
            ->withPivot(['limit_value', 'reset_period', 'overage_behavior', 'time_window'])
            ->withCasts(['time_window' => 'array'])
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getPriceSarAttribute(): float
    {
        return round($this->price_halalas / 100, 2);
    }
}
