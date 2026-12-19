<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pipelines', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('type', 32)->default('individual');
            $table->string('color', 16)->default('#E01B1B');
            $table->string('icon', 64)->default('heroicon-o-funnel');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('forecast_enabled')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_default']);
        });

        Schema::create('pipeline_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('pipelines')->cascadeOnDelete();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('type', 16)->default('open'); // open, won, lost
            $table->unsignedTinyInteger('probability')->default(10);
            $table->string('color', 16)->default('#00A6E0');
            $table->unsignedSmallInteger('rotting_days')->nullable();
            $table->unsignedSmallInteger('wip_limit')->nullable();
            $table->string('wip_mode', 16)->default('soft'); // soft, hard
            $table->unsignedSmallInteger('sla_hours')->nullable();
            $table->json('gates')->nullable(); // ['require_offer' => bool, 'require_email' => bool, 'require_lost_reason' => bool]
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pipeline_id', 'sort_order']);
        });

        Schema::create('stage_transitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('pipelines')->cascadeOnDelete();
            $table->foreignId('from_stage_id')->constrained('pipeline_stages')->cascadeOnDelete();
            $table->foreignId('to_stage_id')->constrained('pipeline_stages')->cascadeOnDelete();
            $table->boolean('is_allowed')->default(true);
            $table->boolean('requires_note')->default(false);
            $table->timestamps();

            $table->unique(['pipeline_id', 'from_stage_id', 'to_stage_id'], 'stage_trans_unique');
        });

        Schema::create('pipeline_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('pipelines')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pipeline_id', 'version']);
        });

        Schema::create('lead_sources', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('category', 32)->default('organic');
            $table->unsignedTinyInteger('base_score')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lost_reasons', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reply_snippets', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->string('category', 32)->default('follow_up');
            $table->json('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('type', 24)->default('individual');
            $table->json('name');
            $table->string('phone_e164', 32)->index();
            $table->string('secondary_phone', 32)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('gender', 16)->default('all');
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('pipeline_id')->constrained('pipelines')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('pipeline_stages')->cascadeOnDelete();
            $table->timestamp('stage_entered_at')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->foreignId('interest_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->unsignedBigInteger('expected_value_halalas')->default(0);
            $table->string('priority', 16)->default('normal');
            $table->unsignedTinyInteger('score')->default(25);
            $table->string('temperature', 16)->default('warm');
            $table->foreignId('lost_reason_id')->nullable()->constrained('lost_reasons')->nullOnDelete();
            $table->text('lost_note')->nullable();
            $table->foreignId('converted_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->boolean('marketing_consent')->default(true);
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pipeline_id', 'stage_id']);
            $table->index(['owner_id', 'temperature']);
            $table->index(['branch_id', 'created_at']);
        });

        Schema::create('lead_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('type', 32)->default('note');
            $table->string('direction', 16)->nullable(); // in, out
            $table->string('channel_label', 40)->nullable(); // Manual label only (no integration)
            $table->string('outcome', 60)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('summary');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['lead_id', 'occurred_at']);
        });

        Schema::create('lead_owner_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['lead_id', 'created_at']);
        });

        Schema::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedBigInteger('price_halalas');
            $table->string('discount_type', 16)->default('percent'); // percent, fixed
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->unsignedBigInteger('discount_halalas')->default(0);
            $table->unsignedBigInteger('total_halalas');
            $table->date('valid_until')->nullable();
            $table->string('status', 32)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['lead_id', 'status']);
        });

        // Cross-links on core Member & Subscription tables
        Schema::table('members', function (Blueprint $table): void {
            $table->foreignId('lead_id')->nullable()->after('source_id')->constrained('leads')->nullOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('lead_id')->nullable()->after('branch_id')->constrained('leads')->nullOnDelete();
            $table->foreignId('offer_id')->nullable()->after('lead_id')->constrained('offers')->nullOnDelete();
            $table->foreignId('sales_owner_id')->nullable()->after('offer_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sales_owner_id');
            $table->dropConstrainedForeignId('offer_id');
            $table->dropConstrainedForeignId('lead_id');
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lead_id');
        });

        Schema::dropIfExists('offers');
        Schema::dropIfExists('lead_owner_histories');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('reply_snippets');
        Schema::dropIfExists('lost_reasons');
        Schema::dropIfExists('lead_sources');
        Schema::dropIfExists('pipeline_versions');
        Schema::dropIfExists('stage_transitions');
        Schema::dropIfExists('pipeline_stages');
        Schema::dropIfExists('pipelines');
    }
};
