<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Docs/02 §6: token tamu = Str::uuid() (36 char) + ruang aman → VARCHAR(64).
     * Skema Fase 1 sempat memakai VARCHAR(12) (Str::random) sehingga UUID terpotong.
     */
    public function up(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table) {
            // Index unique `invitation_guests_token_unique` yang ada dipertahankan.
            $table->string('token', 64)->change();
        });
    }

    public function down(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->string('token', 12)->change();
        });
    }
};
