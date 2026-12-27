<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status broadcast WA per tamu (docs/02 §6, docs/07 §5): is_sent + sent_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->boolean('is_sent')->default(false)->after('view_count');
            $table->timestamp('sent_at')->nullable()->after('is_sent');

            $table->index(['invitation_id', 'is_sent']);
        });
    }

    public function down(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->dropIndex(['invitation_id', 'is_sent']);
            $table->dropColumn(['is_sent', 'sent_at']);
        });
    }
};
