<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Member;
use App\Models\MemberAddonUsage;
use App\Services\MemberAddonService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * A real race, not a simulated one: two separate PHP processes deduct the last
 * session of the same member add-on at the same time. Exactly one may succeed and
 * exactly one usage row may exist.
 *
 * Needs row locking, so it skips where lockForUpdate is a no-op (SQLite). Rows must
 * be committed for the child processes to see them, hence DatabaseMigrations rather
 * than the transaction-wrapped RefreshDatabase.
 */
class VoltAddonConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped(
                'Two-process deduction needs real row locking; lockForUpdate is a no-op on ['.$driver.'].'
            );
        }

        // Committed rows, not a test transaction: the child processes have to see them.
        $this->artisan('migrate:fresh')->run();
    }

    public function test_only_one_process_can_take_the_last_session(): void
    {
        $this->seed(DatabaseSeeder::class);

        $member = Member::query()->where('member_code', 'VG-2204')->firstOrFail();
        $addon = Addon::query()->firstOrFail();

        $memberAddon = app(MemberAddonService::class)->assign($member, $addon, ['sessions_total' => 1]);

        $script = base_path('tests/Support/deduct_addon_session.php');
        $processes = [];

        foreach ([0, 1] as $ignored) {
            $process = new Process([PHP_BINARY, $script, (string) $memberAddon->id]);
            $process->setTimeout(60);
            $process->start();
            $processes[] = $process;
        }

        foreach ($processes as $process) {
            $process->wait();
        }

        $exitCodes = array_map(static fn (Process $p): int => (int) $p->getExitCode(), $processes);
        sort($exitCodes);

        $this->assertSame(
            [0, 1],
            $exitCodes,
            'Exactly one deduction may succeed. Output: '.implode(' | ', array_map(
                static fn (Process $p): string => trim($p->getErrorOutput().' '.$p->getOutput()),
                $processes
            ))
        );

        $this->assertSame(1, (int) $memberAddon->fresh()->sessions_used);
        $this->assertSame(
            1,
            MemberAddonUsage::query()->where('member_addon_id', $memberAddon->id)->count(),
            'A double deduction must not leave two usage rows.'
        );
    }
}
