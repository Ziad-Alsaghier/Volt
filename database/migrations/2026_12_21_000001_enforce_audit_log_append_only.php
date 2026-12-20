<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The audit log was append-only only at Eloquent level (AuditLog::updating/deleting).
 * A query-builder write bypassed it completely. These triggers move the guarantee
 * into the database itself, so no code path - tinker, a job, a rogue migration -
 * can rewrite or erase an audit row.
 */
return new class extends Migration
{
    private const MESSAGE = 'audit_logs is append-only: updates and deletes are rejected';

    public function up(): void
    {
        match ($this->driver()) {
            'mysql', 'mariadb' => $this->createMySqlTriggers(),
            'sqlite' => $this->createSqliteTriggers(),
            'pgsql' => $this->createPostgresTriggers(),
            default => throw new RuntimeException(
                'Audit-log immutability has no trigger implementation for the ['.$this->driver().'] driver. '
                .'Add one before running this migration on that engine.'
            ),
        };
    }

    public function down(): void
    {
        foreach ($this->triggerNames() as $trigger) {
            match ($this->driver()) {
                'sqlite', 'mysql', 'mariadb' => DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}"),
                'pgsql' => DB::unprepared("DROP TRIGGER IF EXISTS {$trigger} ON audit_logs"),
                default => null,
            };
        }

        if ($this->driver() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS audit_logs_append_only()');
        }
    }

    /**
     * @return list<string>
     */
    private function triggerNames(): array
    {
        return ['audit_logs_prevent_update', 'audit_logs_prevent_delete'];
    }

    private function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    private function createMySqlTriggers(): void
    {
        foreach ($this->triggerNames() as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }

        DB::unprepared(
            'CREATE TRIGGER audit_logs_prevent_update BEFORE UPDATE ON audit_logs FOR EACH ROW '
            ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '".self::MESSAGE."'"
        );

        DB::unprepared(
            'CREATE TRIGGER audit_logs_prevent_delete BEFORE DELETE ON audit_logs FOR EACH ROW '
            ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '".self::MESSAGE."'"
        );
    }

    private function createSqliteTriggers(): void
    {
        DB::unprepared(
            'CREATE TRIGGER IF NOT EXISTS audit_logs_prevent_update BEFORE UPDATE ON audit_logs '
            ."BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END"
        );

        DB::unprepared(
            'CREATE TRIGGER IF NOT EXISTS audit_logs_prevent_delete BEFORE DELETE ON audit_logs '
            ."BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END"
        );
    }

    private function createPostgresTriggers(): void
    {
        DB::unprepared(
            'CREATE OR REPLACE FUNCTION audit_logs_append_only() RETURNS trigger AS $$ '
            ."BEGIN RAISE EXCEPTION '".self::MESSAGE."'; END; $$ LANGUAGE plpgsql"
        );

        foreach ($this->triggerNames() as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger} ON audit_logs");
        }

        DB::unprepared(
            'CREATE TRIGGER audit_logs_prevent_update BEFORE UPDATE ON audit_logs '
            .'FOR EACH ROW EXECUTE FUNCTION audit_logs_append_only()'
        );

        DB::unprepared(
            'CREATE TRIGGER audit_logs_prevent_delete BEFORE DELETE ON audit_logs '
            .'FOR EACH ROW EXECUTE FUNCTION audit_logs_append_only()'
        );
    }
};
