<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buku tamu undangan (ucapan/doa + reservasi kehadiran) — dipakai tema
     * dengan fitur `komentar`/`reservasi` lewat POST /{slug}/ucapan.
     */
    public function up(): void
    {
        Schema::create('invitation_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->string('guest_name', 80);
            $table->enum('attendance', ['hadir', 'tidak_hadir', 'ragu'])->nullable();
            $table->text('message')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['invitation_id', 'is_approved', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_messages');
    }
};
