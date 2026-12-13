<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->json('name');
            $table->string('code', 20)->unique();
            $table->string('city', 100);
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('capacity')->default(120);
            $table->json('working_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('manager_pin_hash')->nullable()->after('password');
            $table->string('preferred_locale', 5)->default('ar')->after('manager_pin_hash');
            $table->boolean('is_active')->default(true)->after('preferred_locale');
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->string('group', 60)->index();
            $table->string('key', 100)->index();
            $table->json('value')->nullable();
            $table->string('type', 30)->default('string');
            $table->timestamps();

            $table->unique(['branch_id', 'group', 'key']);
        });

        Schema::create('member_sources', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('member_code', 30)->unique();
            $table->json('name');
            $table->string('phone', 30)->index();
            $table->boolean('whatsapp_enabled')->default(true);
            $table->string('email')->nullable()->index();
            $table->string('national_id', 50)->nullable()->index();
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->default('male');
            $table->string('address')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->text('health_notes')->nullable();
            $table->foreignId('source_id')->nullable()->constrained('member_sources')->nullOnDelete();
            $table->foreignId('assigned_trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('lead')->index();
            $table->string('blocked_reason')->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status', 'created_at']);
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('type', 30)->default('time_based');
            $table->unsignedInteger('duration_value')->default(1);
            $table->string('duration_unit', 20)->default('months');
            $table->unsignedInteger('sessions_count')->nullable();
            $table->unsignedBigInteger('price_halalas');
            $table->unsignedBigInteger('joining_fee_halalas')->default(0);
            $table->decimal('tax_rate', 5, 2)->default(15.00);
            $table->string('start_rule', 30)->default('on_purchase');
            $table->unsignedInteger('grace_days')->default(3);
            $table->unsignedInteger('capacity')->nullable();
            $table->string('gender_restriction', 20)->default('all');
            $table->json('time_window')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->json('freeze_policy')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('color', 20)->default('#E01B1B');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_plan', function (Blueprint $table): void {
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->primary(['branch_id', 'plan_id']);
        });

        Schema::create('features', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('type', 30)->default('boolean');
            $table->string('unit', 40)->nullable();
            $table->string('icon', 60)->default('heroicon-o-check-circle');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('feature_plan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('features')->cascadeOnDelete();
            $table->unsignedInteger('limit_value')->nullable();
            $table->string('reset_period', 30)->default('per_plan');
            $table->string('overage_behavior', 30)->default('block');
            $table->json('time_window')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'feature_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable()->index();
            $table->dateTime('original_ends_at')->nullable();
            $table->string('status', 30)->default('pending_payment')->index();
            $table->unsignedBigInteger('price_snapshot_halalas');
            $table->unsignedBigInteger('discount_halalas')->default(0);
            $table->unsignedBigInteger('tax_halalas')->default(0);
            $table->unsignedBigInteger('total_halalas');
            $table->unsignedBigInteger('paid_halalas')->default(0);
            $table->unsignedBigInteger('balance_halalas')->default(0);
            $table->unsignedInteger('sessions_total')->nullable();
            $table->unsignedInteger('sessions_used')->default(0);
            $table->boolean('auto_renew')->default(false);
            $table->foreignId('queued_after_subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status', 'ends_at']);
            $table->index(['member_id', 'status']);
        });

        Schema::create('freezes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->date('starts_at')->index();
            $table->date('ends_at')->index();
            $table->unsignedInteger('days');
            $table->string('reason', 40);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->unsignedBigInteger('fee_halalas')->default(0);
            $table->boolean('fee_waived')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('unfrozen_at')->nullable();
            $table->unsignedInteger('early_unfreeze_days_returned')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status', 'starts_at']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('receipt_no', 40)->unique();
            $table->unsignedBigInteger('amount_halalas');
            $table->string('method', 30)->default('mada');
            $table->string('status', 30)->default('paid')->index();
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('paid_at')->index();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status', 'paid_at']);
        });

        Schema::create('payment_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->date('due_date')->index();
            $table->unsignedBigInteger('amount_halalas');
            $table->dateTime('paid_at')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('check_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->dateTime('checked_in_at')->index();
            $table->dateTime('checked_out_at')->nullable()->index();
            $table->string('method', 20)->default('qr');
            $table->string('status', 20)->index();
            $table->string('denial_reason', 40)->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('override_reason')->nullable();
            $table->string('locker_no', 20)->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'checked_in_at']);
            $table->index(['branch_id', 'checked_out_at', 'status']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('event', 40)->index();
            $table->string('auditable_type')->index();
            $table->unsignedBigInteger('auditable_id')->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('check_ins');
        Schema::dropIfExists('payment_installments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('freezes');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('feature_plan');
        Schema::dropIfExists('features');
        Schema::dropIfExists('branch_plan');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('members');
        Schema::dropIfExists('member_sources');
        Schema::dropIfExists('settings');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['phone', 'manager_pin_hash', 'preferred_locale', 'is_active', 'deleted_at']);
        });

        Schema::dropIfExists('branches');
    }
};
