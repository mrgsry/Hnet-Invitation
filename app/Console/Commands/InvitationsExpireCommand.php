<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use Illuminate\Console\Command;

class InvitationsExpireCommand extends Command
{
    /**
     * Undangan published yang melewati expires_at ditandai expired
     * sehingga tidak lagi dapat diakses tamu.
     */
    protected $signature = 'invitations:expire';

    protected $description = 'Menandai undangan published yang melewati batas waktu menjadi expired';

    public function handle(): int
    {
        $expired = Invitation::query()
            ->where('status', 'published')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("invitations:expire — {$expired} undangan ditandai expired.");

        return self::SUCCESS;
    }
}
