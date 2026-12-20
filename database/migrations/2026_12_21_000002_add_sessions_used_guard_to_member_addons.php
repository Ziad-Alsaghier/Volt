<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * `sessions_used` was mass-assignable with nothing at the database level to stop
 * an overdraw. The ledger service is now the only writer, and this migration adds
 * the engine-level guarantee: sessions_used can never exceed sessions_total while
 * sessions_total is set (unlimited add-ons keep sessions_total null).
 */
return new class extends Migration
{
    private const CONSTRAINT = 'chk_member_addons_sessions_used';

    private const MESSAGE = 'member_addons.sessions_used cannot exceed sessions_total';

    public function up(): void
    {
        $this->repairOverdrawnRows();

        match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb', 'pgsql' => DB::statement(
                'ALTER TABLE member_addons ADD CONSTRAINT '.self::CONSTRAINT
                .' CHECK (sessions_total IS NULL OR sessions_used <= sessions_total)'
            ),
            'sqlite' => $this->createSqliteTriggers(),
            default => throw new RuntimeException(
                'No sessions_used guard implementation for the ['.DB::connection()->getDriverName().'] driver.'
            ),
        };
    }

    public function down(): void
    {
        match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => DB::statement('ALTER TABLE member_addons DROP CONSTRAINT '.self::CONSTRAINT),
            'pgsql' => DB::statement('ALTER TABLE member_addons DROP CONSTRAINT IF EXISTS '.self::CONSTRAINT),
            'sqlite' => $this->dropSqliteTriggers(),
            default => null,
        };
    }

    /**
     * Historical rows that already exceed their limit would make the constraint
     * impossible to add, so clamp them to the limit and leave an audit trail.
     */
    private function repairOverdrawnRows(): void
    {
        $query = DB::table('member_addons')
            ->whereNotNull('sessions_total')
            ->whereColumn('sessions_used', '>', 'sessions_total');

        $overdrawn = (clone $query)->count();

        if ($overdrawn === 0) {
            return;
        }

        Log::warning('Clamping overdrawn member add-on session counters before adding the sessions_used guard.', [
            'rows' => $overdrawn,
        ]);

        $query->update(['sessions_used' => DB::raw('sessions_total')]);
    }

    private function createSqliteTriggers(): void
    {
        DB::unprepared(
            'CREATE TRIGGER IF NOT EXISTS member_addons_sessions_used_insert '
            .'BEFORE INSERT ON member_addons '
            .'WHEN NEW.sessions_total IS NOT NULL AND NEW.sessions_used > NEW.sessions_total '
            ."BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END"
        );

        DB::unprepared(
            'CREATE TRIGGER IF NOT EXISTS member_addons_sessions_used_update '
            .'BEFORE UPDATE OF sessions_used, sessions_total ON member_addons '
            .'WHEN NEW.sessions_total IS NOT NULL AND NEW.sessions_used > NEW.sessions_total '
            ."BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END"
        );
    }

    private function dropSqliteTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS member_addons_sessions_used_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS member_addons_sessions_used_update');
    }
};
