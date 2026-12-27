<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('child_name');
            $table->string('child_nickname')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->string('address')->nullable();
            $table->longText('quote')->nullable();
            $table->json('agenda')->nullable();
            $table->json('features')->nullable();
            $table->json('gallery')->nullable();
            $table->json('backgrounds')->nullable();
            $table->string('music_path')->nullable();
            $table->string('wa_number', 20)->nullable();
            $table->string('host_name')->nullable();
            $table->text('share_message')->nullable();
            $table->boolean('is_portfolio')->default(false);
            $table->enum('status', ['draft', 'published', 'expired'])->default('draft');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
