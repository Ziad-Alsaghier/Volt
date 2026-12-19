<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Gender;
use App\Enums\LeadTemperature;
use App\Enums\LeadType;
use App\Enums\StageType;
use App\Services\Crm\ProfileSyncService;
use App\Traits\Auditable;
use App\Traits\HasBranchScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Lead extends Model
{
    use Auditable;
    use HasBranchScope;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @var list<string> */
    protected $fillable = [
        'code',
        'type',
        'name',
        'phone_e164',
        'secondary_phone',
        'email',
        'national_id',
        'national_id_hash',
        'gender',
        'birth_date',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'health_notes',
        'fitness_goal',
        'budget_halalas',
        'branch_id',
        'pipeline_id',
        'stage_id',
        'stage_entered_at',
        'owner_id',
        'source_id',
        'interest_plan_id',
        'expected_value_halalas',
        'priority',
        'score',
        'temperature',
        'lost_reason_id',
        'lost_note',
        'converted_member_id',
        'converted_at',
        'first_response_at',
        'last_activity_at',
        'next_follow_up_at',
        'marketing_consent',
        'notes',
        'meta',
        'created_by',
    ];

    /** @var list<string> */
    protected $hidden = [
        'national_id_hash',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'gender' => Gender::class,
            'birth_date' => 'date',
            'national_id' => 'encrypted',
            'health_notes' => 'encrypted',
            'budget_halalas' => 'integer',
            'temperature' => LeadTemperature::class,
            'expected_value_halalas' => 'integer',
            'score' => 'integer',
            'marketing_consent' => 'boolean',
            'stage_entered_at' => 'datetime',
            'converted_at' => 'datetime',
            'first_response_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $lead): void {
            if (blank($lead->code)) {
                $lead->code = 'LD-'.strtoupper(Str::random(6));
            }
            if ($lead->stage_entered_at === null) {
                $lead->stage_entered_at = now();
            }
        });

        static::saving(function (self $lead): void {
            if ($lead->isDirty('national_id')) {
                $lead->national_id_hash = ProfileSyncService::hashNationalId($lead->national_id);
            }
        });

        static::saved(function (self $lead): void {
            app(ProfileSyncService::class)->syncFromLead($lead);
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function interestPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'interest_plan_id');
    }

    public function lostReason(): BelongsTo
    {
        return $this->belongsTo(LostReason::class, 'lost_reason_id');
    }

    public function convertedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'converted_member_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('occurred_at');
    }

    public function ownerHistories(): HasMany
    {
        return $this->hasMany(LeadOwnerHistory::class)->latest('created_at');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class)->latest();
    }

    public function isRotting(): bool
    {
        $stage = $this->stage;
        if (! $stage || $stage->type !== StageType::Open || ! $stage->rotting_days || ! $this->stage_entered_at) {
            return false;
        }

        return $this->stage_entered_at->diffInDays(now()) > $stage->rotting_days;
    }

    public function isOpen(): bool
    {
        return $this->stage?->type === StageType::Open;
    }
}
