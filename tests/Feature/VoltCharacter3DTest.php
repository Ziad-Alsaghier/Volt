<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PlanType;
use App\Enums\SubscriptionStatus;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Filament\Resources\Subscriptions\Pages\ViewSubscription;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\VoltCharacter3D;
use Database\Seeders\VoltPermissionsAndModulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class VoltCharacter3DTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'code' => 'RYD-01',
            'name' => ['ar' => 'الرياض', 'en' => 'Riyadh'],
            'city' => 'Riyadh',
            'is_active' => true,
        ]);

        $this->seed(VoltPermissionsAndModulesSeeder::class);
    }

    public function test_realistic_human_glb_and_studio_assets_exist_locally(): void
    {
        $this->assertFileExists(public_path('models/volt-male.glb'));
        $this->assertFileExists(public_path('models/volt-female.glb'));
        $this->assertFileExists(public_path('images/characters/volt-male.png'));
        $this->assertFileExists(public_path('images/characters/volt-female.png'));
    }

    public function test_users_table_has_gender_and_body_measurement_columns(): void
    {
        foreach (['gender', 'height_cm', 'weight_kg', 'body_fat_pct', 'muscle_mass_kg', 'chest_cm', 'waist_cm', 'hips_cm'] as $col) {
            $this->assertTrue(Schema::hasColumn('users', $col), "Missing users.{$col}");
            $this->assertTrue(Schema::hasColumn('members', $col), "Missing members.{$col}");
        }

        $trainer = User::factory()->create([
            'branch_id' => $this->branch->id,
            'gender' => Gender::Female,
            'height_cm' => 168,
            'weight_kg' => 60,
        ]);
        $trainer->assignRole('Trainer');

        $payload = VoltCharacter3D::forUser($trainer);
        $this->assertSame('staff', $payload['kind']);
        $this->assertSame('female', $payload['gender']);
        $this->assertSame('trainer', $payload['kitVariant']);
        $this->assertSame('VOLT COACH', $payload['backLabel']);
        $this->assertSame('#00A6E0', $payload['accentHex']);
        $this->assertSame(168.0, $payload['measurements']['height_cm']);
        $this->assertSame(60.0, $payload['measurements']['weight_kg']);
        $this->assertEqualsWithDelta(21.3, $payload['measurements']['bmi'], 0.1);
        $this->assertNotNull($payload['modelUrl']);
        $this->assertStringContainsString('volt-female.png', $payload['studioUrl']);
    }

    public function test_save_measurements_endpoint_persists_and_enforces_authorization(): void
    {
        $owner = User::factory()->create(['branch_id' => $this->branch->id, 'gender' => Gender::Male]);
        $owner->assignRole('Owner');

        $trainer = User::factory()->create(['branch_id' => $this->branch->id, 'gender' => Gender::Male]);
        $trainer->assignRole('Trainer');

        $member = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M900',
            'name' => ['ar' => 'كريم حسن', 'en' => 'Karim Hassan'],
            'phone' => '+201099999999',
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
        ]);

        // Trainer cannot update unassigned member measurements (403)
        $this->actingAs($trainer)->postJson(route('volt.3d.measurements'), [
            'entity_type' => 'member',
            'entity_id' => $member->id,
            'height_cm' => 185,
            'weight_kg' => 88,
        ])->assertForbidden();

        // Owner updates member measurements successfully
        $response = $this->actingAs($owner)->postJson(route('volt.3d.measurements'), [
            'entity_type' => 'member',
            'entity_id' => $member->id,
            'height_cm' => 185,
            'weight_kg' => 88,
            'body_fat_pct' => 14.5,
            'muscle_mass_kg' => 42.0,
            'chest_cm' => 108,
            'waist_cm' => 84,
            'hips_cm' => 100,
        ])->assertOk()->assertJsonPath('ok', true);

        $member->refresh();
        $this->assertSame(185.0, $member->height_cm);
        $this->assertSame(88.0, $member->weight_kg);
        $this->assertSame(14.5, $member->body_fat_pct);
        $this->assertSame(42.0, $member->muscle_mass_kg);
        $this->assertEqualsWithDelta(25.7, $response->json('payload.measurements.bmi'), 0.1);
    }

    public function test_3d_studio_renders_on_member_subscription_and_users_pages(): void
    {
        $owner = User::factory()->create(['branch_id' => $this->branch->id, 'gender' => Gender::Male]);
        $owner->assignRole('Owner');
        $this->actingAs($owner);

        $plan = Plan::query()->create([
            'name' => ['ar' => 'باقة 6 شهور', 'en' => '6 Months Plan'],
            'type' => PlanType::TimeBased,
            'duration_value' => 180,
            'duration_unit' => 'days',
            'price_halalas' => 400000,
            'is_active' => true,
        ]);

        $member = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M001',
            'name' => ['ar' => 'محمد علي', 'en' => 'Mohamed Ali'],
            'phone' => '+201022222222',
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
            'height_cm' => 182,
            'weight_kg' => 80,
        ]);

        $sub = Subscription::query()->create([
            'branch_id' => $this->branch->id,
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->addDays(175),
            'price_snapshot_halalas' => 400000,
            'total_halalas' => 400000,
            'paid_halalas' => 400000,
            'balance_halalas' => 0,
        ]);

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->assertOk()
            ->assertSee('volt-male.png')
            ->assertSee('182cm');

        Livewire::test(ViewSubscription::class, ['record' => $sub->id])
            ->assertOk()
            ->assertSee('volt-male.png');

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertSee('3D');
    }

    public function test_character3d_translation_ar_en_parity(): void
    {
        $arKeys = array_keys(Arr::dot(require lang_path('ar/character3d.php')));
        $enKeys = array_keys(Arr::dot(require lang_path('en/character3d.php')));
        sort($arKeys);
        sort($enKeys);

        $this->assertSame($arKeys, $enKeys);
    }
}
