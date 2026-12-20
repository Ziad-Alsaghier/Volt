<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PlanType;
use App\Enums\SubscriptionStatus;
use App\Filament\Resources\Members\Pages\EditMember;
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

    public function test_gender_specific_studio_assets_exist_and_no_downloaded_avatar_ships(): void
    {
        $this->assertFileExists(public_path('images/characters/volt-male.png'));
        $this->assertFileExists(public_path('images/characters/volt-female.png'));

        // The figure is a licensed anatomical base mesh bundled with the app.
        $this->assertFileExists(public_path('models/volt-athlete-male.glb'));
        $this->assertFileExists(public_path('models/volt-athlete-female.glb'));
        $this->assertFileExists(base_path('LICENSES-3D.md'));

        // The unlicensed avatars that shipped before must stay gone.
        $this->assertFileDoesNotExist(public_path('models/volt-male.glb'));
        $this->assertFileDoesNotExist(public_path('models/volt-female.glb'));
    }

    public function test_body_measurements_are_editable_with_the_studio_disabled(): void
    {
        config(['zetech.character_3d.enabled' => false]);

        $owner = User::factory()->create(['branch_id' => $this->branch->id, 'gender' => Gender::Male]);
        $owner->assignRole('Owner');
        $this->actingAs($owner);

        $member = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M810',
            'name' => ['ar' => 'ناصر', 'en' => 'Nasser'],
            'phone' => '+201055555555',
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
        ]);

        Livewire::test(EditMember::class, ['record' => $member->id])
            ->fillForm([
                'height_cm' => 181.5,
                'weight_kg' => 86,
                'body_fat_pct' => 15,
                'muscle_mass_kg' => 41,
                'neck_cm' => 40,
                'shoulder_cm' => 49,
                'chest_cm' => 106,
                'waist_cm' => 83,
                'hips_cm' => 99,
                'thigh_cm' => 61,
                'calf_cm' => 40,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $member->refresh();

        $this->assertEqualsWithDelta(181.5, (float) $member->height_cm, 0.01);
        $this->assertEqualsWithDelta(86.0, (float) $member->weight_kg, 0.01);
        $this->assertEqualsWithDelta(40.0, (float) $member->neck_cm, 0.01);
        $this->assertEqualsWithDelta(49.0, (float) $member->shoulder_cm, 0.01);
        $this->assertEqualsWithDelta(61.0, (float) $member->thigh_cm, 0.01);
        $this->assertEqualsWithDelta(40.0, (float) $member->calf_cm, 0.01);
    }

    public function test_character_studio_renders_nothing_when_disabled(): void
    {
        config(['zetech.character_3d.enabled' => false]);

        $owner = User::factory()->create(['branch_id' => $this->branch->id, 'gender' => Gender::Male]);
        $owner->assignRole('Owner');
        $this->actingAs($owner);

        $member = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M800',
            'name' => ['ar' => 'هدى', 'en' => 'Huda'],
            'phone' => '+201066666666',
            'gender' => Gender::Female,
            'status' => MemberStatus::Active,
        ]);

        $html = view('components.volt-3d-card', ['payload' => VoltCharacter3D::forMember($member)])->render();

        $this->assertSame('', trim($html));
    }

    public function test_users_table_has_gender_and_body_measurement_columns(): void
    {
        $columns = [
            'gender', 'height_cm', 'weight_kg', 'body_fat_pct', 'muscle_mass_kg',
            'chest_cm', 'waist_cm', 'hips_cm', 'neck_cm', 'shoulder_cm', 'thigh_cm', 'calf_cm',
        ];

        foreach ($columns as $col) {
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
        $this->assertArrayNotHasKey('modelUrl', $payload);
        $this->assertStringContainsString('volt-athlete-female.glb', $payload['figureUrl']);
        $this->assertStringContainsString('volt-female.png', $payload['studioUrl']);

        // Circumferences the figure needs are always present, derived when unset.
        foreach (['neck_cm', 'shoulder_cm', 'chest_cm', 'waist_cm', 'hips_cm', 'thigh_cm', 'calf_cm'] as $key) {
            $this->assertArrayHasKey($key, $payload['measurements']);
            $this->assertGreaterThan(0, $payload['measurements'][$key]);
        }
    }

    public function test_figure_payload_is_driven_by_measurements_and_gender(): void
    {
        $slim = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M700',
            'name' => ['ar' => 'سالم', 'en' => 'Salem'],
            'phone' => '+201077777777',
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
            'height_cm' => 168,
            'weight_kg' => 61,
            'chest_cm' => 88,
            'waist_cm' => 70,
            'hips_cm' => 90,
            'thigh_cm' => 50,
            'calf_cm' => 33,
            'neck_cm' => 35,
            'shoulder_cm' => 40,
        ]);

        $heavy = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M701',
            'name' => ['ar' => 'ماجد', 'en' => 'Majed'],
            'phone' => '+201077777778',
            'gender' => Gender::Male,
            'status' => MemberStatus::Active,
            'height_cm' => 192,
            'weight_kg' => 104,
            'chest_cm' => 118,
            'waist_cm' => 98,
            'hips_cm' => 108,
            'thigh_cm' => 70,
            'calf_cm' => 44,
            'neck_cm' => 43,
            'shoulder_cm' => 53,
        ]);

        $female = Member::query()->create([
            'branch_id' => $this->branch->id,
            'member_code' => 'VG-M702',
            'name' => ['ar' => 'ليلى', 'en' => 'Layla'],
            'phone' => '+201077777779',
            'gender' => Gender::Female,
            'status' => MemberStatus::Active,
            'height_cm' => 172,
            'weight_kg' => 66,
        ]);

        $slimPayload = VoltCharacter3D::forMember($slim);
        $heavyPayload = VoltCharacter3D::forMember($heavy);
        $femalePayload = VoltCharacter3D::forMember($female);

        $this->assertSame(50.0, $slimPayload['measurements']['thigh_cm']);
        $this->assertSame(70.0, $heavyPayload['measurements']['thigh_cm']);
        $this->assertNotSame($slimPayload['measurements'], $heavyPayload['measurements']);
        $this->assertSame('male', $slimPayload['gender']);
        $this->assertSame('female', $femalePayload['gender']);
        // A female member keeps her own height but gets female reference
        // proportions for anything she has not measured, never the male ones.
        $this->assertSame(172.0, $femalePayload['measurements']['height_cm']);
        $this->assertSame(96.0, $femalePayload['measurements']['hips_cm']);
        $this->assertLessThan($slimPayload['measurements']['shoulder_cm'], $femalePayload['measurements']['shoulder_cm']);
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
            'neck_cm' => 40,
            'shoulder_cm' => 49,
            'thigh_cm' => 62,
            'calf_cm' => 40,
        ])->assertOk()->assertJsonPath('ok', true);

        $member->refresh();
        $this->assertSame(185.0, $member->height_cm);
        $this->assertSame(88.0, $member->weight_kg);
        $this->assertSame(14.5, $member->body_fat_pct);
        $this->assertSame(42.0, $member->muscle_mass_kg);
        $this->assertEqualsWithDelta(40.0, (float) $member->neck_cm, 0.01);
        $this->assertEqualsWithDelta(49.0, (float) $member->shoulder_cm, 0.01);
        $this->assertEqualsWithDelta(62.0, (float) $member->thigh_cm, 0.01);
        $this->assertEqualsWithDelta(40.0, (float) $member->calf_cm, 0.01);
        $this->assertEqualsWithDelta(25.7, $response->json('payload.measurements.bmi'), 0.1);
        $this->assertSame(62.0, (float) $response->json('payload.measurements.thigh_cm'));
    }

    public function test_3d_studio_renders_on_member_subscription_and_users_pages(): void
    {
        config(['zetech.character_3d.enabled' => true]);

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
