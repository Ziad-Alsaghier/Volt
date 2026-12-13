<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('app_authentication_secret')->nullable()->after('manager_pin_hash');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropIndex(['national_id']);
            $table->text('national_id')->nullable()->change();
            $table->string('national_id_hash', 64)->nullable()->index()->after('national_id');
        });

        Schema::create('addons', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedBigInteger('price_halalas');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('title', 160);
            $table->unsignedBigInteger('amount_halalas');
            $table->date('spent_at')->index();
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'spent_at']);
        });

        Schema::create('cash_registers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('opened_at')->index();
            $table->dateTime('closed_at')->nullable()->index();
            $table->unsignedBigInteger('opening_cash_halalas')->default(0);
            $table->unsignedBigInteger('expected_cash_halalas')->default(0);
            $table->unsignedBigInteger('counted_cash_halalas')->nullable();
            $table->bigInteger('variance_halalas')->default(0);
            $table->string('status', 20)->default('open')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->unsignedBigInteger('subtotal_halalas');
            $table->unsignedBigInteger('tax_halalas')->default(0);
            $table->unsignedBigInteger('total_halalas');
            $table->unsignedBigInteger('paid_halalas')->default(0);
            $table->string('status', 30)->default('paid')->index();
            $table->dateTime('issued_at')->index();
            $table->date('due_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('name');
            $table->string('channel', 30)->default('whatsapp');
            $table->json('subject')->nullable();
            $table->json('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('gym_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('day_of_week', 20)->index();
            $table->string('starts_at', 10);
            $table->string('ends_at', 10);
            $table->unsignedInteger('capacity')->default(20);
            $table->string('gender_restriction', 20)->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('class_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gym_class_id')->constrained('gym_classes')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->date('booked_for_date')->index();
            $table->string('status', 20)->default('confirmed')->index();
            $table->timestamps();

            $table->unique(['gym_class_id', 'member_id', 'booked_for_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_bookings');
        Schema::dropIfExists('gym_classes');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('addons');

        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn('national_id_hash');
            $table->string('national_id', 50)->nullable()->index()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']);
        });
    }
};
