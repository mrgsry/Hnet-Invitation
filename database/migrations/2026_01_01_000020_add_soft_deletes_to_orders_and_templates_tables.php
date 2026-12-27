<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP-7.1 — docs/08 §Data & Operasi: order & template memakai soft delete
 * agar histori pembayaran dan katalog tidak hilang permanen saat dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->softDeletes()->after('review_reminded_at');
        });

        Schema::table('templates', function (Blueprint $table): void {
            $table->softDeletes()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('templates', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
