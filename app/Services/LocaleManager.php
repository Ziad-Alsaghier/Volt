<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;

class LocaleManager
{
    public function current(): string
    {
        return app()->getLocale();
    }

    public function isRtl(): bool
    {
        return $this->current() === 'ar';
    }

    public function direction(): string
    {
        return $this->isRtl() ? 'rtl' : 'ltr';
    }

    public function apply(string $locale): void
    {
        $supported = config('volt.supported_locales', ['ar', 'en']);
        $resolved = in_array($locale, $supported, true) ? $locale : config('volt.default_locale', 'ar');

        app()->setLocale($resolved);
        Carbon::setLocale($resolved);
    }
}
