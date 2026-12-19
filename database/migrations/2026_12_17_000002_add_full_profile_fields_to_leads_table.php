<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->text('national_id')->nullable()->after('email');
            $table->string('national_id_hash', 64)->nullable()->index()->after('national_id');
            $table->date('birth_date')->nullable()->after('gender');
            $table->text('address')->nullable()->after('birth_date');
            $table->string('emergency_contact_name', 120)->nullable()->after('address');
            $table->string('emergency_contact_phone', 32)->nullable()->after('emergency_contact_name');
            $table->text('health_notes')->nullable()->after('emergency_contact_phone');
            $table->string('fitness_goal', 120)->nullable()->after('health_notes');
            $table->unsignedBigInteger('budget_halalas')->nullable()->after('fitness_goal');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['national_id_hash']);
            $table->dropColumn([
                'national_id',
                'national_id_hash',
                'birth_date',
                'address',
                'emergency_contact_name',
                'emergency_contact_phone',
                'health_notes',
                'fitness_goal',
                'budget_halalas',
            ]);
        });
    }
};
