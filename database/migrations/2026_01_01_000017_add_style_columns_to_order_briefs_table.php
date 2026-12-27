<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preferensi copywriting & catatan foto brief (docs/02 §7, docs/07 §2):
 * gaya bahasa + contoh kalimat + instruksi foto per slot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_briefs', function (Blueprint $table) {
            $table->text('style_notes')->nullable()->after('share_message');
            $table->text('photo_note')->nullable()->after('style_notes');
        });
    }

    public function down(): void
    {
        Schema::table('order_briefs', function (Blueprint $table) {
            $table->dropColumn(['style_notes', 'photo_note']);
        });
    }
};
