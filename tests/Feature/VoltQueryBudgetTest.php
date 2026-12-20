<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * N+1 guard on the admin list pages: a table of 25 rows must not issue a query per
 * row. Budgets are the measured count plus a small margin - they fail on a new
 * per-row query, not on ordinary framework chatter.
 */
class VoltQueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->branch = Branch::query()->firstOrFail();
        $this->owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        // Enough rows that a per-row query would be obvious.
        Member::factory()->count(30)->atBranch($this->branch)->create();
        Subscription::factory()->count(30)->active()->create([
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($this->owner);
    }

    /**
     * @param  class-string  $page
     */
    private function assertQueryBudget(string $page, int $budget): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::test($page)->assertOk();

        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            $budget,
            $queries,
            $page.' issued '.$queries.' queries for a 25-row page; budget is '.$budget.'. That usually means an N+1.'
        );
    }

    public function test_members_list_stays_within_its_query_budget(): void
    {
        // Measured: 10 queries for 25 rows.
        $this->assertQueryBudget(ListMembers::class, 13);
    }

    public function test_subscriptions_list_stays_within_its_query_budget(): void
    {
        // Measured: 8 queries for 25 rows.
        $this->assertQueryBudget(ListSubscriptions::class, 11);
    }

    public function test_payments_list_stays_within_its_query_budget(): void
    {
        // Measured: 7 queries for 25 rows.
        $this->assertQueryBudget(ListPayments::class, 10);
    }

    public function test_invoices_list_stays_within_its_query_budget(): void
    {
        // Measured: 7 queries for 25 rows.
        $this->assertQueryBudget(ListInvoices::class, 10);
    }

    public function test_leads_list_stays_within_its_query_budget(): void
    {
        // Measured: 11 queries for 25 rows.
        $this->assertQueryBudget(ListLeads::class, 14);
    }
}
