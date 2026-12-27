<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * child_name nullable — undangan draft dibuat bersama order SEBELUM data anak
 * diisi editor (Fase 5, docs/07 §2); field kosong tidak boleh menggagalkan insert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('child_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('child_name')->change();
        });
    }
};
