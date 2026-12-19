<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class LeadSource extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @var list<string> */
    protected $fillable = ['name', 'category', 'base_score', 'is_active'];

    protected function casts(): array
    {
        return [
            'base_score' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
