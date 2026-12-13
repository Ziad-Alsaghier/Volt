<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Addon extends Model
{
    use Auditable;
    use HasTranslations;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    /** @var list<string> */
    protected $fillable = ['name', 'description', 'price_halalas', 'is_active'];

    protected function casts(): array
    {
        return [
            'price_halalas' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
