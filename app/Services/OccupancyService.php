<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CheckInStatus;
use App\Models\Branch;
use App\Models\CheckIn;
use Illuminate\Support\Facades\Cache;

class OccupancyService
{
    public function currentCount(int $branchId): int
    {
        return (int) Cache::remember("volt_occupancy:{$branchId}", 30, function () use ($branchId): int {
            return CheckIn::query()
                ->where('branch_id', $branchId)
                ->whereIn('status', [CheckInStatus::Allowed, CheckInStatus::Warning])
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '>=', now()->subHours(12))
                ->count();
        });
    }

    /**
     * @return array{current: int, capacity: int, percent: float}
     */
    public function snapshot(int $branchId): array
    {
        $branch = Branch::query()->find($branchId);
        $capacity = max(1, (int) ($branch?->capacity ?? config('volt-checkin.default_branch_capacity', 120)));
        $current = $this->currentCount($branchId);

        return [
            'current' => $current,
            'capacity' => $capacity,
            'percent' => round(($current / $capacity) * 100, 1),
        ];
    }

    public function bust(int $branchId): void
    {
        Cache::forget("volt_occupancy:{$branchId}");
    }
}
