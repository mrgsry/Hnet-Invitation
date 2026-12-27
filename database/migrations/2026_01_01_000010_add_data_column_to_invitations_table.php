<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom `data` (JSON) menyimpan merge per-key dari editor customer
     * (Fase 5) mengikuti struktur mirror `window.INVITATION` (docs/02 §8).
     * Renderer menggabungkannya dengan default tema dan kolom terstruktur.
     */
    public function up(): void
    {
        if (Schema::hasColumn('invitations', 'data')) {
            return;
        }

        Schema::table('invitations', function (Blueprint $table) {
            $table->json('data')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('invitations', 'data')) {
            return;
        }

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('data');
        });
    }
};
