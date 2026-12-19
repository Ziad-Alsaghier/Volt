<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['members', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'height_cm')) {
                    $table->decimal('height_cm', 5, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'weight_kg')) {
                    $table->decimal('weight_kg', 5, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'body_fat_pct')) {
                    $table->decimal('body_fat_pct', 4, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'muscle_mass_kg')) {
                    $table->decimal('muscle_mass_kg', 5, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'chest_cm')) {
                    $table->decimal('chest_cm', 5, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'waist_cm')) {
                    $table->decimal('waist_cm', 5, 1)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'hips_cm')) {
                    $table->decimal('hips_cm', 5, 1)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['members', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $cols = array_values(array_filter(
                    ['height_cm', 'weight_kg', 'body_fat_pct', 'muscle_mass_kg', 'chest_cm', 'waist_cm', 'hips_cm'],
                    static fn (string $c): bool => Schema::hasColumn($tableName, $c),
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

