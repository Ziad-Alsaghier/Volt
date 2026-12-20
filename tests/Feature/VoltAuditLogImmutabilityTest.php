<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * The audit log must be append-only in the database, not only in Eloquent:
 * a query-builder UPDATE or DELETE has to be rejected by the engine itself.
 */
class VoltAuditLogImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private function auditLog(): AuditLog
    {
        return AuditLog::query()->create([
            'event' => 'member.created',
            'auditable_type' => Member::class,
            'auditable_id' => 1,
            'new_values' => ['name' => 'Audit Target'],
        ]);
    }

    public function test_model_level_update_and_delete_stay_blocked(): void
    {
        $log = $this->auditLog();

        try {
            $log->update(['event' => 'tampered']);
            $this->fail('Model update of an audit log should have been rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Model delete of an audit log should have been rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame('member.created', DB::table('audit_logs')->where('id', $log->id)->value('event'));
    }

    public function test_query_builder_update_is_rejected_by_the_database(): void
    {
        $log = $this->auditLog();

        try {
            DB::table('audit_logs')->where('id', $log->id)->update(['event' => 'tampered']);
            $this->fail('A raw query-builder update of an audit log should have been rejected by the database.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame('member.created', DB::table('audit_logs')->where('id', $log->id)->value('event'));
    }

    public function test_query_builder_delete_is_rejected_by_the_database(): void
    {
        $log = $this->auditLog();

        try {
            DB::table('audit_logs')->where('id', $log->id)->delete();
            $this->fail('A raw query-builder delete of an audit log should have been rejected by the database.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame(1, DB::table('audit_logs')->where('id', $log->id)->count());
    }

    public function test_bulk_wipe_of_the_audit_log_is_also_refused(): void
    {
        $this->auditLog();
        $this->auditLog();

        try {
            DB::table('audit_logs')->delete();
            $this->fail('A bulk delete of audit logs should have been rejected by the database.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame(2, DB::table('audit_logs')->count());
    }

    public function test_appending_new_audit_rows_still_works(): void
    {
        $first = $this->auditLog();
        $second = $this->auditLog();

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(2, DB::table('audit_logs')->count());
    }
}
