<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SafeRedirect
{
    public static function to(Request $request, ?string $target, string $fallback = '/'): RedirectResponse
    {
        $candidate = trim((string) $target);

        if ($candidate !== '' && str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//') && ! str_starts_with($candidate, '/\\')) {
            return redirect()->to($candidate);
        }

        $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $requestHost = strtolower($request->getHost());

        $allowedHosts = array_filter(array_unique([$appHost, $requestHost]));

        if (in_array($scheme, ['https', 'http'], true) && $host !== '' && in_array($host, $allowedHosts, true)) {
            $path = (string) (parse_url($candidate, PHP_URL_PATH) ?? '/');
            $query = parse_url($candidate, PHP_URL_QUERY);

            return redirect()->to($query ? "{$path}?{$query}" : $path);
        }

        return redirect()->to($fallback);
    }
}
