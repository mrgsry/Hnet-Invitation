<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('setup_mode', ['self_service', 'assisted'])->default('self_service');
            $table->enum('status', ['pending', 'waiting_verification', 'in_progress', 'review', 'active', 'expired', 'cancelled'])->default('pending');
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('assisted_fee', 10, 2)->default(0);
            $table->enum('work_status', ['todo', 'in_progress', 'done'])->default('todo');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
