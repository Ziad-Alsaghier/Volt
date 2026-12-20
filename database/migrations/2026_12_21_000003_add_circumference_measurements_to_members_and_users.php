<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The 3D figure is built from these circumferences and breadths. They are
     * optional: when a member has none, the figure falls back to anthropometric
     * ratios of the measurements that are present.
     */
    private const COLUMNS = ['neck_cm', 'shoulder_cm', 'thigh_cm', 'calf_cm'];

    public function up(): void
    {
        foreach (['members', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (self::COLUMNS as $column) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        $table->decimal($column, 5, 1)->nullable();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['members', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $columns = array_values(array_filter(
                    self::COLUMNS,
                    static fn (string $column): bool => Schema::hasColumn($tableName, $column),
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
