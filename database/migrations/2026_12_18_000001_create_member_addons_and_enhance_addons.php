<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addons', function (Blueprint $table): void {
            $table->string('category', 30)->default('general')->index()->after('description');
            $table->unsignedInteger('sessions_count')->nullable()->after('price_halalas');
            $table->unsignedInteger('duration_days')->default(30)->after('sessions_count');
            $table->unsignedInteger('session_duration_minutes')->nullable()->after('duration_days');
            $table->foreignId('default_trainer_id')->nullable()->after('session_duration_minutes')->constrained('users')->nullOnDelete();
            $table->string('color', 20)->nullable()->after('default_trainer_id');
            $table->json('metadata')->nullable()->after('color');
        });

        Schema::create('member_addons', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code', 40)->unique();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained('addons')->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 30)->index();
            $table->string('status', 30)->default('active')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable()->index();
            $table->unsignedInteger('sessions_total')->nullable();
            $table->unsignedInteger('sessions_used')->default(0);
            $table->unsignedBigInteger('price_snapshot_halalas')->default(0);
            $table->unsignedBigInteger('discount_halalas')->default(0);
            $table->unsignedBigInteger('tax_halalas')->default(0);
            $table->unsignedBigInteger('total_halalas')->default(0);
            $table->unsignedBigInteger('paid_halalas')->default(0);
            $table->unsignedBigInteger('balance_halalas')->default(0);
            $table->json('details')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancelled_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'status']);
            $table->index(['branch_id', 'category', 'status']);
        });

        Schema::create('member_addon_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_addon_id')->constrained('member_addons')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('gym_class_id')->nullable()->constrained('gym_classes')->nullOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->dateTime('used_at')->index();
            $table->text('notes')->nullable();
            $table->json('metrics')->nullable();
            $table->dateTime('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reversal_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['member_addon_id', 'reversed_at']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('member_addon_id')->nullable()->after('subscription_id')->constrained('member_addons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('member_addon_id');
        });

        Schema::dropIfExists('member_addon_usages');
        Schema::dropIfExists('member_addons');

        Schema::table('addons', function (Blueprint $table): void {
            // The index must go before the column, otherwise SQLite refuses the rollback.
            $table->dropIndex(['category']);
            $table->dropConstrainedForeignId('default_trainer_id');
            $table->dropColumn([
                'category',
                'sessions_count',
                'duration_days',
                'session_duration_minutes',
                'color',
                'metadata',
            ]);
        });
    }
};
