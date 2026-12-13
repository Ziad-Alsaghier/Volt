<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckInMethod;
use App\Enums\CheckInStatus;
use App\Enums\InvitationStatus;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\FreezeService;
use App\Services\InvitationService;
use App\Services\SettingsService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class VoltSecurityAndModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_attached_to_responses(): void
    {
        $this->withoutVite();

        $response = $this->get('/portal/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_locale_route_blocks_open_redirect_to_external_host(): void
    {
        $response = $this->withHeader('Referer', 'https://evil-phish.example/steal')
            ->get(route('volt.locale', ['locale' => 'ar']));

        $response->assertRedirect('/admin');
    }

    public function test_audit_log_is_strictly_append_only_immutable(): void
    {
        $log = AuditLog::query()->create([
            'event' => 'created',
            'auditable_type' => Member::class,
            'auditable_id' => 1,
            'old_values' => [],
            'new_values' => ['status' => 'active'],
        ]);

        $this->expectException(RuntimeException::class);
        $log->update(['event' => 'tampered']);
    }

    public function test_member_pii_is_encrypted_at_rest_and_searchable_by_hash(): void
    {
        $this->seed(DatabaseSeeder::class);

        $member = Member::query()->where('member_code', 'VG-0755')->firstOrFail();
        $member->update([
            'national_id' => '1099887766',
            'health_notes' => 'Mild asthma',
        ]);

        // Raw DB column must NOT contain plaintext PII
        $rawNationalId = DB::table('members')->where('id', $member->id)->value('national_id');
        $this->assertNotSame('1099887766', $rawNationalId);
        $this->assertSame('1099887766', $member->fresh()->national_id);

        // CheckInService still locates member securely via national_id_hash
        $branch = Branch::query()->where('code', 'RYD-01')->firstOrFail();
        $result = app(CheckInService::class)->attempt('1099887766', $branch->id, CheckInMethod::Code);
        $this->assertSame($member->id, $result->member?->id);
        $this->assertNotSame(CheckInStatus::Denied, $result->status);
    }

    public function test_rbac_policies_prevent_privilege_escalation_and_cross_branch_idor(): void
    {
        $this->seed(DatabaseSeeder::class);

        $receptionist = User::query()->where('email', 'reception@voltgym.test')->firstOrFail();
        $manager = User::query()->where('email', 'manager@voltgym.test')->firstOrFail();
        $plan = Plan::query()->firstOrFail();
        $jeddah = Branch::query()->where('code', 'JED-01')->firstOrFail();

        // Receptionist cannot edit plans, view audit logs, or use Manager PIN override
        $this->assertFalse($receptionist->can('update', $plan));
        $this->assertFalse($receptionist->can('viewAny', AuditLog::class));
        $this->assertFalse(app(CheckInService::class)->verifyManagerPin($receptionist, '2468'));

        // Riyadh Branch Manager cannot view/update a member belonging to Jeddah branch (cross-branch IDOR)
        $jeddahMember = Member::query()->create([
            'branch_id' => $jeddah->id,
            'name' => ['ar' => 'عضو جدة', 'en' => 'Jeddah Member'],
            'phone' => '+966559990001',
        ]);

        $this->assertFalse($manager->can('view', $jeddahMember));
        $this->assertFalse($manager->can('update', $jeddahMember));
    }

    public function test_member_portal_login_and_dashboard_work_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $this->post(route('portal.login.submit'), [
            'member_code' => 'VG-2204',
            'phone' => '+966551002204',
        ])->assertRedirect(route('portal.dashboard'));

        $this->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('VG-2204');
    }

    public function test_guest_invitation_service_enforces_quota_and_redeems_atomically(): void
    {
        $this->seed(DatabaseSeeder::class);

        $zaid = Member::query()->with('latestSubscription')->where('member_code', 'VG-2204')->firstOrFail();
        $sub = $zaid->latestSubscription;
        $this->assertSame(9, $sub->invitations_total);
        $this->assertSame(9, $sub->remainingInvitations());

        $service = app(InvitationService::class);
        $invite = $service->issue($sub, 'Tariq Guest', '+966509998877', null, true);

        $this->assertSame(InvitationStatus::Redeemed, $invite->status);
        $this->assertSame(8, $sub->fresh()->remainingInvitations());

        // Exhaust remaining quota and ensure 10th invitation is rejected
        for ($i = 2; $i <= 9; $i++) {
            $service->issue($sub, "Guest {$i}", '+9665099988'.str_pad((string) (76 + $i), 2, '0', STR_PAD_LEFT), null, true);
        }

        $this->expectException(InvalidArgumentException::class);
        $service->issue($sub, 'Guest 10', '+966509998899', null, true);
    }

    public function test_package_freeze_policy_overrides_global_defaults_and_blocks_duplicate_guest(): void
    {
        $this->seed(DatabaseSeeder::class);

        $fahad = Member::query()->with('latestSubscription.plan')->where('member_code', 'VG-0932')->firstOrFail();
        $platinumPreview = app(FreezeService::class)->previewImpact(
            $fahad->latestSubscription,
            CarbonImmutable::today(),
            CarbonImmutable::today()->addDays(10),
            'travel',
        );

        // 1 Year Mix plan grants 90 freeze days (3 months) and 3 freezes (overriding global 30d/2x)
        $this->assertTrue($platinumPreview->eligible);
        $this->assertSame(90, $platinumPreview->maxTotalDays);
        $this->assertSame(3, $platinumPreview->maxCount);
        $this->assertSame(80, $platinumPreview->remainingDaysAfter);
        $this->assertSame(2, $platinumPreview->remainingCountAfter);

        // Duplicate guest phone on the same day must be rejected
        $invService = app(InvitationService::class);
        $invService->issue($fahad->latestSubscription, 'Same Guest', '+966500001111', null, true);

        $this->expectException(InvalidArgumentException::class);
        $invService->issue($fahad->latestSubscription, 'Same Guest Again', '+966500001111', null, true);
    }

    public function test_admin_electric_login_page_renders_with_logo_and_animation_stage(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('volt-electric-stage')
            ->assertSee('images/logo.jpeg')
            ->assertSee('logo-full-256');
    }

    public function test_member_360_profile_page_renders_with_qr_and_actions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();
        $zaid = Member::query()->where('member_code', 'VG-2204')->firstOrFail();

        $this->actingAs($owner)
            ->get("/admin/members/{$zaid->id}")
            ->assertOk()
            ->assertSee('VG-2204')
            ->assertSee('WhatsApp')
            ->assertSee('<svg', false);
    }

    public function test_modules_localization_files_have_identical_ar_and_en_keys(): void
    {
        foreach (['modules', 'navigation', 'checkin', 'freeze', 'invitations', 'members', 'dashboard', 'plans', 'subscriptions'] as $file) {
            $ar = array_keys(Arr::dot(require base_path("lang/ar/{$file}.php")));
            $en = array_keys(Arr::dot(require base_path("lang/en/{$file}.php")));
            sort($ar);
            sort($en);

            $this->assertSame($en, $ar, "Key mismatch in {$file}.php");
        }
    }

    public function test_dynamic_settings_sync_currency_and_config_system_wide(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('finance', 'currency', 'USD');
        $settings->set('finance', 'currency_symbol', '$');
        $settings->set('finance', 'vat_rate', 10.0, 'float');
        $settings->syncRuntimeConfig();

        $this->assertSame('USD', config('volt.currency'));
        $this->assertSame('$', config('volt.currency_symbol'));
        $this->assertEquals(10.0, (float) config('volt.vat_rate'));
    }
}
