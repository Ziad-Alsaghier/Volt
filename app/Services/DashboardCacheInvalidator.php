<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use Illuminate\Support\Facades\Cache;

class DashboardCacheInvalidator
{
    public function forgetAll(?int $branchId = null): void
    {
        $periods = ['today', '7d', '30d', 'month', 'year'];
        $locales = config('volt.supported_locales', ['ar', 'en']);
        $branchKeys = ['all'];

        if ($branchId !== null) {
            $branchKeys[] = (string) $branchId;
        } else {
            try {
                foreach (Branch::query()->pluck('id') as $id) {
                    $branchKeys[] = (string) $id;
                }
            } catch (\Throwable) {
                // Safe no-op during bootstrap
            }
        }

        foreach ($periods as $period) {
            foreach ($branchKeys as $bk) {
                foreach ($locales as $locale) {
                    Cache::forget("volt:dashboard:{$period}:{$bk}:{$locale}");
                }
            }
        }
    }
}
