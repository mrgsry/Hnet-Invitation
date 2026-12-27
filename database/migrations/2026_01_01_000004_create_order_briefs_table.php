<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_briefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('child_name');
            $table->string('child_nickname')->nullable();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->string('event_time_label')->nullable();
            $table->string('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('address_detail')->nullable();
            $table->string('dress_code')->nullable();
            $table->longText('quote')->nullable();
            $table->json('agenda')->nullable();
            $table->json('features')->nullable();
            $table->json('gallery')->nullable();
            $table->json('backgrounds')->nullable();
            $table->string('music_path')->nullable();
            $table->string('wa_number', 20)->nullable();
            $table->string('host_name')->nullable();
            $table->text('share_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_briefs');
    }
};
