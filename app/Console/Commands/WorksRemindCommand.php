<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class WorksRemindCommand extends Command
{
    /**
     * WP-6.6 (docs/04 §5b, docs/07 §7): order assisted yang sudah selesai
     * disetel (status review) tapi belum dipublikasikan customer diingatkan
     * — penandaan sekali per order untuk diikuti admin via WA (tanpa API).
     */
    protected $signature = 'works:remind';

    protected $description = 'Menandai order assisted menunggu review customer lebih dari 24 jam';

    public function handle(): int
    {
        $orders = Order::query()
            ->where('setup_mode', 'assisted')
            ->where('status', 'review')
            ->where('work_status', 'done')
            ->whereNull('review_reminded_at')
            ->whereNotNull('paid_at')
            ->where('paid_at', '<', now()->subDay())
            ->whereHas('invitation', fn ($query) => $query->where('status', '!=', 'published'))
            ->with(['user', 'invitation'])
            ->get();

        foreach ($orders as $order) {
            $order->forceFill(['review_reminded_at' => now()])->save();

            $this->line(sprintf(
                '%s — %s (%s) diingatkan menyelesaikan review undangan.',
                $order->order_code,
                $order->user?->name ?? 'customer',
                $order->user?->phone ?? '-',
            ));
        }

        $this->info("works:remind — {$orders->count()} order ditandai untuk diingatkan.");

        return self::SUCCESS;
    }
}
