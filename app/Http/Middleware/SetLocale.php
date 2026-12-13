<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\LocaleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function __construct(
        private readonly LocaleManager $localeManager,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('volt_locale')
            ?? $request->user()?->preferred_locale
            ?? config('volt.default_locale', 'ar');

        $this->localeManager->apply((string) $locale);

        return $next($request);
    }
}
