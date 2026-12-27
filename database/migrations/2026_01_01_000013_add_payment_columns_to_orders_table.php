<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 — kolom pembayaran & audit verifikasi untuk halaman order admin.
 * docs/02 §7 meminta bukti transfer, nominal unik, catatan admin, dan waktu
 * bayar; skema awal hanya punya notes/verified_by/verified_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_proof')->nullable()->after('notes');
            $table->decimal('unique_amount', 10, 2)->nullable()->after('payment_proof');
            $table->text('admin_note')->nullable()->after('unique_amount');
            $table->timestamp('paid_at')->nullable()->after('admin_note');

            // Pendapatan bulan ini di dashboard memfilter paid_at (docs/04 §1).
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['paid_at']);
            $table->dropColumn(['payment_proof', 'unique_amount', 'admin_note', 'paid_at']);
        });
    }
};
