<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassBooking extends Model
{
    /** @var list<string> */
    protected $fillable = ['gym_class_id', 'member_id', 'booked_for_date', 'status'];

    protected function casts(): array
    {
        return ['booked_for_date' => 'date'];
    }

    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
