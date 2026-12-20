<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AddonCategory;
use App\Enums\MemberAddonStatus;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\Member;
use App\Models\MemberAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberAddon>
 */
class MemberAddonFactory extends Factory
{
    protected $model = MemberAddon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'ADD-'.fake()->unique()->numerify('#####'),
            'member_id' => Member::factory(),
            'addon_id' => Addon::factory(),
            'branch_id' => Branch::factory(),
            'category' => AddonCategory::General,
            'status' => MemberAddonStatus::Active,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->addDays(27),
            'sessions_total' => 10,
            'price_snapshot_halalas' => 25000,
            'total_halalas' => 28750,
            'paid_halalas' => 28750,
            'balance_halalas' => 0,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => MemberAddonStatus::Active]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => MemberAddonStatus::Completed]);
    }

    public function unlimited(): static
    {
        return $this->state(fn (): array => ['sessions_total' => null]);
    }

    public function forMember(Member $member): static
    {
        return $this->state(fn (): array => [
            'member_id' => $member->id,
            'branch_id' => $member->branch_id,
        ]);
    }

    /**
     * sessions_used is guarded against mass assignment (the ledger service owns it),
     * so a factory that needs a used balance has to write it explicitly.
     */
    public function usedSessions(int $used): static
    {
        return $this->afterMaking(fn (MemberAddon $addon) => $addon->forceFill(['sessions_used' => $used]))
            ->afterCreating(fn (MemberAddon $addon) => $addon->forceFill(['sessions_used' => $used])->save());
    }
}
