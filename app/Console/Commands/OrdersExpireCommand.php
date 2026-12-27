<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class OrdersExpireCommand extends Command
{
    /**
     * Pesanan berstatus pending yang melewati batas expires_at
     * ditandai expired (dibatalkan otomatis).
     */
    protected $signature = 'orders:expire';

    protected $description = 'Menandai pesanan pending yang melewati batas waktu menjadi expired';

    public function handle(): int
    {
        $expired = Order::query()
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("orders:expire — {$expired} pesanan ditandai expired.");

        return self::SUCCESS;
    }
}
