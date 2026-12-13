<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->unsignedInteger('invitations_count')->default(0)->after('sessions_count');
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->unsignedInteger('invitations_total')->default(0)->after('sessions_used');
            $table->unsignedInteger('invitations_used')->default(0)->after('invitations_total');
        });

        Schema::create('guest_invitations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code', 30)->unique();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('guest_name', 150);
            $table->string('guest_phone', 30)->index();
            $table->text('guest_national_id')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('expires_at')->nullable()->index();
            $table->dateTime('redeemed_at')->nullable()->index();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_invitations');

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['invitations_total', 'invitations_used']);
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('invitations_count');
        });
    }
};
