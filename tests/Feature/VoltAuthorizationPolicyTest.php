<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ExpenseCategory;
use App\Models\LeadOwnerHistory;
use App\Models\LeadSource;
use App\Models\Member;
use App\Models\MemberAddonUsage;
use App\Models\PaymentInstallment;
use App\Models\PipelineStage;
use App\Models\PipelineVersion;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\VoltPermissionsAndModulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Guards the deny-by-default policy layer: every Eloquent model must resolve to a
 * policy, and the models the audit flagged as unprotected must refuse the writes
 * that used to fall through to "no policy at all".
 */
class VoltAuthorizationPolicyTest extends TestCase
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

    /**
     * @param  list<string>  $permissions
     */
    private function staff(array $permissions, ?Branch $branch = null): User
    {
        $user = User::factory()->create(['branch_id' => ($branch ?? $this->branchA)->id]);

        foreach ($permissions as $permission) {
            $user->givePermissionTo($permission);
        }

        return $user->fresh();
    }

    public function test_every_eloquent_model_resolves_to_a_registered_policy(): void
    {
        $models = glob(app_path('Models/*.php'));

        $this->assertNotEmpty($models);

        foreach ($models as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');

            if (! class_exists($class)) {
                continue;
            }

            $this->assertNotNull(
                Gate::getPolicyFor($class),
                "Model [{$class}] has no policy registered; it would fall through to an undefined gate."
            );
        }
    }

    public function test_member_addon_usage_ledger_cannot_be_edited_or_deleted(): void
    {
        $receptionist = $this->staff(['member_addons.view', 'member_addons.deduct']);

        $usage = new MemberAddonUsage(['branch_id' => $this->branchA->id]);
        $usage->setRelation('member', new Member(['branch_id' => $this->branchA->id]));

        $gate = Gate::forUser($receptionist);

        $this->assertTrue($gate->allows('viewAny', MemberAddonUsage::class));
        $this->assertTrue($gate->allows('create', MemberAddonUsage::class));
        $this->assertFalse($gate->allows('update', $usage));
        $this->assertFalse($gate->allows('delete', $usage));
        $this->assertFalse($gate->allows('restore', $usage));
        $this->assertFalse($gate->allows('reverse', $usage));

        $supervisor = $this->staff(['member_addons.view', 'member_addons.reverse']);

        $this->assertTrue(Gate::forUser($supervisor)->allows('reverse', $usage));
    }

    public function test_staff_without_member_addon_permissions_cannot_touch_the_ledger(): void
    {
        $outsider = $this->staff(['members.view']);

        $usage = new MemberAddonUsage(['branch_id' => $this->branchA->id]);
        $usage->setRelation('member', new Member(['branch_id' => $this->branchA->id]));

        $gate = Gate::forUser($outsider);

        $this->assertFalse($gate->allows('viewAny', MemberAddonUsage::class));
        $this->assertFalse($gate->allows('create', MemberAddonUsage::class));
        $this->assertFalse($gate->allows('view', $usage));
    }

    public function test_payment_installments_require_payments_permissions(): void
    {
        $installment = new PaymentInstallment(['amount_halalas' => 50000]);
        $installment->setRelation('member', new Member(['branch_id' => $this->branchA->id]));

        $viewer = $this->staff(['payments.view']);
        $this->assertTrue(Gate::forUser($viewer)->allows('viewAny', PaymentInstallment::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', PaymentInstallment::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $installment));

        $accountant = $this->staff(['payments.view', 'payments.create', 'payments.mark_paid']);
        $this->assertTrue(Gate::forUser($accountant)->allows('create', PaymentInstallment::class));
        $this->assertTrue(Gate::forUser($accountant)->allows('markPaid', $installment));
        $this->assertFalse(Gate::forUser($accountant)->allows('delete', $installment));
    }

    public function test_settings_are_writable_only_with_settings_update_and_respect_branch_scope(): void
    {
        $setting = new Setting(['branch_id' => $this->branchA->id, 'group' => 'general', 'key' => 'currency']);

        $reader = $this->staff(['settings.view']);
        $this->assertTrue(Gate::forUser($reader)->allows('viewAny', Setting::class));
        $this->assertFalse(Gate::forUser($reader)->allows('update', $setting));

        $otherBranchWriter = $this->staff(['settings.view', 'settings.update'], $this->branchB);
        $this->assertFalse(Gate::forUser($otherBranchWriter)->allows('update', $setting));

        $writer = $this->staff(['settings.view', 'settings.update']);
        $this->assertTrue(Gate::forUser($writer)->allows('update', $setting));
    }

    public function test_pipeline_configuration_requires_manage_stages(): void
    {
        $stage = new PipelineStage(['name' => ['ar' => 'مرحلة', 'en' => 'Stage']]);

        $viewer = $this->staff(['pipelines.view']);
        $this->assertTrue(Gate::forUser($viewer)->allows('viewAny', PipelineStage::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', PipelineStage::class));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $stage));

        $admin = $this->staff(['pipelines.view', 'pipelines.manage_stages']);
        $this->assertTrue(Gate::forUser($admin)->allows('create', PipelineStage::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $stage));
    }

    public function test_append_only_history_models_are_never_writable_through_the_gate(): void
    {
        $editor = $this->staff(['leads.view', 'leads.update', 'pipelines.view', 'pipelines.update']);

        $history = new LeadOwnerHistory(['reason' => 'reassignment']);
        $version = new PipelineVersion(['version' => 2]);

        $gate = Gate::forUser($editor);

        $this->assertFalse($gate->allows('create', LeadOwnerHistory::class));
        $this->assertFalse($gate->allows('update', $history));
        $this->assertFalse($gate->allows('delete', $history));

        $this->assertFalse($gate->allows('create', PipelineVersion::class));
        $this->assertFalse($gate->allows('update', $version));
        $this->assertFalse($gate->allows('delete', $version));
    }

    public function test_reference_data_policies_follow_their_module_permissions(): void
    {
        $sales = $this->staff(['leads.view', 'leads.create']);
        $this->assertTrue(Gate::forUser($sales)->allows('viewAny', LeadSource::class));
        $this->assertTrue(Gate::forUser($sales)->allows('create', LeadSource::class));
        $this->assertFalse(Gate::forUser($sales)->allows('delete', new LeadSource(['name' => ['ar' => 'مصدر', 'en' => 'Source']])));

        $receptionist = $this->staff(['members.view']);
        $this->assertFalse(Gate::forUser($receptionist)->allows('viewAny', ExpenseCategory::class));
        $this->assertFalse(Gate::forUser($receptionist)->allows('create', ExpenseCategory::class));
    }
}
