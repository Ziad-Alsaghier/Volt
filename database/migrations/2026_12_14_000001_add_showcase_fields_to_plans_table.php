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
            $table->unsignedBigInteger('compare_at_price_halalas')->nullable()->after('price_halalas');
            $table->string('category', 32)->default('mix')->after('gender_restriction');
            $table->string('badge_label', 40)->nullable()->after('category');
            $table->boolean('is_featured')->default(false)->after('badge_label');
            $table->json('gift_text')->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn([
                'compare_at_price_halalas',
                'category',
                'badge_label',
                'is_featured',
                'gift_text',
            ]);
        });
    }
};
