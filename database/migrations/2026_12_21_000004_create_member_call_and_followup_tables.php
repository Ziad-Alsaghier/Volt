<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The sales person who owns the member (hand-over / reassignment).
        Schema::table('members', function (Blueprint $table): void {
            $table->foreignId('sales_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['sales_owner_id', 'status']);
        });

        Schema::create('member_calls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('logged_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('direction', 16)->default('outgoing');
            $table->string('outcome', 32)->default('answered');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('subject', 160);
            $table->longText('notes')->nullable();
            $table->dateTime('called_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'called_at']);
            $table->index(['branch_id', 'called_at']);
            $table->index(['staff_id', 'called_at']);
            $table->index(['outcome', 'called_at']);
        });

        Schema::create('member_followups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('member_call_id')->nullable()->constrained('member_calls')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 160);
            $table->longText('notes')->nullable();
            $table->dateTime('due_at');
            $table->string('state', 16)->default('open');
            $table->text('outcome_note')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'state', 'due_at']);
            $table->index(['owner_id', 'state', 'due_at']);
            $table->index(['branch_id', 'state', 'due_at']);
        });

        // Append-only record of who owned the member, from whom, to whom and by whom.
        Schema::create('member_owner_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['member_id', 'created_at']);
        });

        // A note can hang off a call as well as off the member.
        Schema::table('member_notes', function (Blueprint $table): void {
            $table->foreignId('member_call_id')->nullable()->constrained('member_calls')->nullOnDelete();
            $table->index(['member_call_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('member_notes', function (Blueprint $table): void {
            $table->dropForeign(['member_call_id']);
            $table->dropIndex(['member_call_id', 'created_at']);
            $table->dropColumn('member_call_id');
        });

        Schema::dropIfExists('member_owner_histories');
        Schema::dropIfExists('member_followups');
        Schema::dropIfExists('member_calls');

        Schema::table('members', function (Blueprint $table): void {
            $table->dropForeign(['sales_owner_id']);
            $table->dropIndex(['sales_owner_id', 'status']);
            $table->dropColumn('sales_owner_id');
        });
    }
};
