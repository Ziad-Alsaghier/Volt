<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\RoleComparisonMatrix;
use App\Filament\Pages\VoltReports;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\Member;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\ReportsAnalyticsService;
use App\Services\RoleGovernanceService;
use App\Support\VoltDataScope;
use App\Support\VoltPermissionRegistry;
use Database\Seeders\VoltPermissionsAndModulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class VoltStrictRbacTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;

    private Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::query()->create([
            'code' => 'RYD-01',
            'name' => ['ar' => 'الرياض', 'en' => 'Riyadh'],
            'city' => 'Riyadh',
            'is_active' => true,
        ]);
        $this->branchB = Branch::query()->create([
            'code' => 'JED-01',
            'name' => ['ar' => 'جدة', 'en' => 'Jeddah'],
            'city' => 'Jeddah',
            'is_active' => true,
        ]);

        $this->seed(VoltPermissionsAndModulesSeeder::class);
    }

    public function test_permission_registry_integrity_and_all_eight_roles_seeded(): void
    {
        $all = VoltPermissionRegistry::allPermissionNames();
        $this->assertGreaterThan(150, count($all));
        $this->assertSame(count($all), count(array_unique($all)));

        foreach (VoltPermissionRegistry::SYSTEM_ROLES as $roleName) {
            $role = Role::query()->where('name', $roleName)->first();
            $this->assertNotNull($role, "Missing system role: {$roleName}");
            $this->assertGreaterThan(0, $role->permissions()->count(), "Role has zero permissions: {$roleName}");
        }

        // Verify every registry key exists in DB
        $dbPerms = Permission::query()->pluck('name')->all();
        foreach ($all as $perm) {
            $this->assertContains($perm, $dbPerms, "Permission missing in DB: {$perm}");
        }
    }

    public function test_super_admin_is_immutable_and_assigned_roles_cannot_be_deleted(): void
    {
        $owner = User::factory()->create(['branch_id' => $this->branchA->id]);
        $owner->assignRole('Owner');

        $superRole = Role::query()->where('name', 'Super Admin')->firstOrFail();
        $salesRole = Role::query()->where('name', 'Sales')->firstOrFail();

        $this->assertFalse(Gate::forUser($owner)->allows('update', $superRole));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $superRole));

        $salesUser = User::factory()->create(['branch_id' => $this->branchA->id]);
        $salesUser->assignRole($salesRole);

        $governance = app(RoleGovernanceService::class);
        $this->assertFalse($governance->canDeleteRole($salesRole));
        $this->assertNotNull($governance->getDeleteBlockReason($salesRole));

        $emptyCustom = Role::create(['name' => 'Custom Temp', 'guard_name' => 'web']);
        $this->assertTrue($governance->canDeleteRole($emptyCustom));
    }

    public function test_anti_escalation_strips_permissions_actor_does_not_hold(): void
    {
        $branchManager = User::factory()->create(['branch_id' => $this->branchA->id]);
        $branchManager->assignRole('Branch Manager');

        $governance = app(RoleGovernanceService::class);
        $requested = ['members.view', 'payments.refund', 'branches.view_all', 'roles.delete'];

        $grantable = $governance->filterGrantablePermissions($branchManager, $requested);
        $escalated = $governance->findEscalatedPermissions($branchManager, $requested);

        $this->assertContains('members.view', $grantable);
        $this->assertNotContains('payments.refund', $grantable);
        $this->assertNotContains('branches.view_all', $grantable);
        $this->assertContains('payments.refund', $escalated);
        $this->assertContains('branches.view_all', $escalated);
    }

    public function test_own_branch_all_and_fail_closed_data_scopes(): void
    {
        $rep1 = User::factory()->create(['branch_id' => $this->branchA->id]);
        $rep1->assignRole('Sales');

        $rep2 = User::factory()->create(['branch_id' => $this->branchA->id]);
        $rep2->assignRole('Sales');

        $manager = User::factory()->create(['branch_id' => $this->branchA->id]);
        $manager->assignRole('Branch Manager');

        $branchless = User::factory()->create(['branch_id' => null]);
        $branchless->assignRole('Branch Manager');

        $owner = User::factory()->create(['branch_id' => $this->branchA->id]);
        $owner->assignRole('Owner');

        $pipeline = Pipeline::query()->create([
            'name' => ['ar' => 'مسار اختبار', 'en' => 'Test Pipeline'],
            'branch_id' => $this->branchA->id,
            'is_default' => true,
            'is_active' => true,
        ]);
        $stage = PipelineStage::query()->create([
            'pipeline_id' => $pipeline->id,
            'name' => ['ar' => 'جديد', 'en' => 'New'],
            'sort_order' => 1,
        ]);

        $leadOwn = Lead::query()->create(['code' => 'LD-OWN-1', 'branch_id' => $this->branchA->id, 'pipeline_id' => $pipeline->id, 'stage_id' => $stage->id, 'owner_id' => $rep1->id, 'created_by' => $rep1->id, 'name' => ['ar' => 'أحمد', 'en' => 'Ahmed'], 'phone_e164' => '+201000000001']);
        $leadPeer = Lead::query()->create(['code' => 'LD-PEER-1', 'branch_id' => $this->branchA->id, 'pipeline_id' => $pipeline->id, 'stage_id' => $stage->id, 'owner_id' => $rep2->id, 'created_by' => $rep2->id, 'name' => ['ar' => 'سعيد', 'en' => 'Saeed'], 'phone_e164' => '+201000000002']);
        $leadOtherBranch = Lead::query()->create(['code' => 'LD-OTHER-1', 'branch_id' => $this->branchB->id, 'pipeline_id' => $pipeline->id, 'stage_id' => $stage->id, 'owner_id' => $rep2->id, 'created_by' => $rep2->id, 'name' => ['ar' => 'علي', 'en' => 'Ali'], 'phone_e164' => '+201000000003']);

        // Sales Rep1: sees OWN lead only
        $repIds = VoltDataScope::apply(Lead::query(), 'leads', ['owner_id', 'created_by'], true, $rep1)->pluck('id')->all();
        $this->assertSame([$leadOwn->id], $repIds);
        $this->assertTrue(Gate::forUser($rep1)->allows('view', $leadOwn));
        $this->assertFalse(Gate::forUser($rep1)->allows('view', $leadPeer));
        $this->assertFalse(Gate::forUser($rep1)->allows('view', $leadOtherBranch));

        // Branch Manager (branchA): sees own branch only
        $mgrIds = VoltDataScope::apply(Lead::query(), 'leads', ['owner_id', 'created_by'], true, $manager)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$leadOwn->id, $leadPeer->id], $mgrIds);
        $this->assertFalse(Gate::forUser($manager)->allows('view', $leadOtherBranch));

        // Branchless manager: fail-closed (0 records)
        $this->assertCount(0, VoltDataScope::apply(Lead::query(), 'leads', ['owner_id', 'created_by'], true, $branchless)->get());

        // Owner: sees all branches
        $ownerIds = VoltDataScope::apply(Lead::query(), 'leads', ['owner_id', 'created_by'], true, $owner)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$leadOwn->id, $leadPeer->id, $leadOtherBranch->id], $ownerIds);

        // Trainer: sees only assigned members
        $trainer = User::factory()->create(['branch_id' => $this->branchA->id]);
        $trainer->assignRole('Trainer');
        $assignedMember = Member::query()->create(['member_code' => 'VG-T1', 'branch_id' => $this->branchA->id, 'assigned_trainer_id' => $trainer->id, 'name' => ['ar' => 'متدرب', 'en' => 'Trainee'], 'phone' => '+201000000010']);
        Member::query()->create(['member_code' => 'VG-T2', 'branch_id' => $this->branchA->id, 'assigned_trainer_id' => null, 'name' => ['ar' => 'آخر', 'en' => 'Other'], 'phone' => '+201000000011']);

        $trainerMemberIds = VoltDataScope::apply(Member::query(), 'members', ['assigned_trainer_id'], true, $trainer)->pluck('id')->all();
        $this->assertSame([$assignedMember->id], $trainerMemberIds);
    }

    public function test_reports_tab_print_and_export_permissions_enforced(): void
    {
        $reception = User::factory()->create(['branch_id' => $this->branchA->id]);
        $reception->assignRole('Receptionist');
        $this->actingAs($reception);
        $this->assertFalse(VoltReports::canAccess());

        $salesMgr = User::factory()->create(['branch_id' => $this->branchA->id]);
        $salesMgr->assignRole('Sales Manager');
        $this->actingAs($salesMgr);
        $this->assertTrue(VoltReports::canAccess());

        $page = new VoltReports;
        $this->assertEqualsCanonicalizing(['members', 'crm'], $page->allowedTabs);
        $this->assertTrue($page->canExport);
        $this->assertTrue($page->canPrint);

        // Remove export permission dynamically and confirm 403 on exportCsv
        $noExportRole = Role::create(['name' => 'Report Viewer', 'guard_name' => 'web']);
        $noExportRole->syncPermissions(['reports.view', 'reports.crm']);
        $viewer = User::factory()->create(['branch_id' => $this->branchA->id]);
        $viewer->assignRole($noExportRole);
        $this->actingAs($viewer);

        $this->expectException(HttpException::class);
        $page2 = new VoltReports;
        $page2->mount();
        $page2->exportCsv(app(ReportsAnalyticsService::class));
    }

    public function test_globe_style_rbac_ui_pages_render_for_owner(): void
    {
        $owner = User::factory()->create(['branch_id' => $this->branchA->id]);
        $owner->assignRole('Owner');
        $this->actingAs($owner);

        $salesRole = Role::query()->where('name', 'Sales')->firstOrFail();
        $superRole = Role::query()->where('name', 'Super Admin')->firstOrFail();

        Livewire::test(ListRoles::class)->assertOk();
        Livewire::test(CreateRole::class)->assertOk();
        Livewire::test(EditRole::class, ['record' => $salesRole->id])->assertOk();
        Livewire::test(ViewRole::class, ['record' => $superRole->id])->assertOk();
        Livewire::test(RoleComparisonMatrix::class)->assertOk();
    }

    public function test_roles_translation_files_have_ar_en_parity(): void
    {
        $arKeys = array_keys(Arr::dot(require lang_path('ar/roles.php')));
        $enKeys = array_keys(Arr::dot(require lang_path('en/roles.php')));
        sort($arKeys);
        sort($enKeys);

        $this->assertSame($arKeys, $enKeys);
    }
}
