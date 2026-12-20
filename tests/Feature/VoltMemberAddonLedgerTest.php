<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\MemberAddonChanged;
use App\Models\Addon;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Services\MemberAddonService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * `sessions_used` is ledger state: only MemberAddonService may write it, and the
 * database itself refuses an overdraw even if something bypasses Eloquent.
 */
class VoltMemberAddonLedgerTest extends TestCase
{
    use RefreshDatabase;

    private MemberAddon $addon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->addon = MemberAddon::query()->where('code', 'ADD-DEMO-PT01')->firstOrFail();
    }

    public function test_sessions_used_is_not_mass_assignable(): void
    {
        $this->assertFalse($this->addon->isFillable('sessions_used'));

        $this->expectException(MassAssignmentException::class);

        $this->addon->fill(['sessions_used' => 5]);
    }

    public function test_database_refuses_to_push_sessions_used_past_the_total(): void
    {
        $total = (int) $this->addon->sessions_total;

        try {
            DB::table('member_addons')->where('id', $this->addon->id)->update(['sessions_used' => $total + 1]);
            $this->fail('The database should have rejected sessions_used above sessions_total.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('sessions_total', $exception->getMessage());
        }

        $this->assertSame(2, (int) $this->addon->fresh()->sessions_used);
    }

    public function test_database_still_allows_exactly_the_total(): void
    {
        $total = (int) $this->addon->sessions_total;

        DB::table('member_addons')->where('id', $this->addon->id)->update(['sessions_used' => $total]);

        $this->assertSame($total, (int) $this->addon->fresh()->sessions_used);
    }

    public function test_unlimited_addons_may_exceed_a_null_total(): void
    {
        DB::table('member_addons')->where('id', $this->addon->id)->update([
            'sessions_total' => null,
            'sessions_used' => 500,
        ]);

        $this->assertNull($this->addon->fresh()->sessions_total);
        $this->assertSame(500, (int) $this->addon->fresh()->sessions_used);
    }

    public function test_the_service_is_the_writer_and_still_persists_deductions(): void
    {
        Event::fake([MemberAddonChanged::class]);

        $service = app(MemberAddonService::class);
        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $addon = Addon::query()->findOrFail($this->addon->addon_id);

        $fresh = $service->assign($member, $addon, ['sessions_total' => 3]);
        $this->assertSame(0, $fresh->sessions_used);

        $service->deduct($fresh, 2, ['notes' => 'Two sessions in one visit']);

        $this->assertSame(2, $fresh->fresh()->sessions_used);
        $this->assertSame(1, $fresh->fresh()->remainingSessions());
    }
}
