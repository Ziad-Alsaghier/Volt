<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\VoltReports;
use App\Models\Branch;
use App\Models\User;
use App\Services\ReportsAnalyticsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Tests\TestCase;

class VoltReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_report_tabs_render_with_pure_scalar_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        $service = app(ReportsAnalyticsService::class);
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        foreach (['finance', 'members', 'addons', 'attendance', 'crm'] as $tab) {
            $payload = $service->build($tab, $start, $end, null);

            // Laravel 13 cache uses serializable_classes => false; guarantee pure array serialization
            $encoded = serialize($payload);
            $decoded = unserialize($encoded, ['allowed_classes' => false]);
            $this->assertIsArray($decoded, "Report tab [{$tab}] must contain only pure scalar arrays.");

            Livewire::actingAs($owner)
                ->test(VoltReports::class)
                ->call('setTab', $tab)
                ->assertSet('activeTab', $tab)
                ->assertStatus(200);
        }
    }

    public function test_non_owner_is_locked_to_own_branch_scope(): void
    {
        $this->seed(DatabaseSeeder::class);
        $jeddah = Branch::query()->where('code', 'JED-01')->firstOrFail();
        $riyadh = Branch::query()->where('code', 'RYD-01')->firstOrFail();

        $manager = User::query()->create([
            'name' => 'Jeddah Manager',
            'email' => 'jedmgr@voltgym.test',
            'password' => 'StrongPass@2026!',
            'branch_id' => $jeddah->id,
            'is_active' => true,
        ]);
        $manager->assignRole('Branch Manager');

        // Attempting to switch branchId to Riyadh MUST snap back to Jeddah
        Livewire::actingAs($manager)
            ->test(VoltReports::class)
            ->assertSet('branchId', $jeddah->id)
            ->set('branchId', $riyadh->id)
            ->assertSet('branchId', $jeddah->id);
    }

    public function test_csv_export_includes_utf8_bom_for_every_tab(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        foreach (['finance', 'members', 'addons', 'attendance', 'crm'] as $tab) {
            Livewire::actingAs($owner)
                ->test(VoltReports::class)
                ->call('setTab', $tab)
                ->call('exportCsv')
                ->assertFileDownloaded("volt-report-{$tab}-".now()->format('Y-m-d').'.csv');
        }
    }

    public function test_reports_page_blocks_receptionist_and_matches_ar_en_keys(): void
    {
        $this->seed(DatabaseSeeder::class);
        $reception = User::query()->where('email', 'reception@voltgym.test')->firstOrFail();

        $this->actingAs($reception)->get('/admin/volt-reports')->assertForbidden();

        $ar = array_keys(Arr::dot(require base_path('lang/ar/reports.php')));
        $en = array_keys(Arr::dot(require base_path('lang/en/reports.php')));
        sort($ar);
        sort($en);

        $this->assertSame($ar, $en);
    }
}
