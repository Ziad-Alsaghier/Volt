<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('member_addon_id')->nullable()->constrained('member_addons')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40)->default('general')->index();
            $table->string('title', 160);
            $table->longText('content');
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'type', 'is_pinned']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_notes');
    }
};
