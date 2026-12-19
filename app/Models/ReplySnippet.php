<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class ReplySnippet extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['body'];

    /** @var list<string> */
    protected $fillable = ['title', 'category', 'body', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
