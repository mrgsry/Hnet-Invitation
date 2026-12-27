<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->string('folder_path', 120)->nullable()->after('slug');
            $table->text('description')->nullable()->after('thumbnail_path');
            $table->decimal('price', 12, 2)->default(0)->after('description');
            $table->decimal('discount_price', 12, 2)->nullable()->after('price');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->boolean('is_free_trial')->default(false)->after('is_featured');
            $table->smallInteger('sort_order')->default(0)->after('is_free_trial');

            // Dokumen 02 §4: katalog selalu memfilter is_active + urutkan sort_order.
            $table->index(['is_active', 'sort_order'], 'templates_active_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropIndex('templates_active_sort_idx');
            $table->dropColumn([
                'folder_path',
                'description',
                'price',
                'discount_price',
                'is_featured',
                'is_free_trial',
                'sort_order',
            ]);
        });
    }
};
