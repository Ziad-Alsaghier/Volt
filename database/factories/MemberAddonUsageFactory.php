<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberAddonUsage>
 */
class MemberAddonUsageFactory extends Factory
{
    protected $model = MemberAddonUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_addon_id' => MemberAddon::factory(),
            'member_id' => Member::factory(),
            'branch_id' => Branch::factory(),
            'quantity' => 1,
            'used_at' => now(),
        ];
    }

    public function forAddon(MemberAddon $addon): static
    {
        return $this->state(fn (): array => [
            'member_addon_id' => $addon->id,
            'member_id' => $addon->member_id,
            'branch_id' => $addon->branch_id,
        ]);
    }
}
