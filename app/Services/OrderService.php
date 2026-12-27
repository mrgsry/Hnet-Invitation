<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembuatan & penomoran order (docs/07 §2, WP-6.1): kode invoice unik,
 * nominal unik 3 digit, slug undangan, expirasi pembayaran dari settings.
 */
class OrderService
{
    /**
     * Order baru + undangan draft dalam satu transaksi (docs/07 §2).
     * Trial gratis: tanpa biaya, tanpa pengerjaan tim, tanpa kadaluarsa.
     */
    public function create(User $user, Template $template, string $title, string $mode, ?string $notes = null): Order
    {
        $isTrial = (bool) $template->is_free_trial;

        $mode = $isTrial ? 'self_service' : $mode;
        $assistedFee = ($mode === 'assisted') ? $this->assistedFee() : 0.0;
        $amount = round(($isTrial ? 0.0 : $this->basePrice($template)) + $assistedFee, 2);

        return DB::transaction(function () use ($user, $template, $title, $mode, $amount, $assistedFee, $isTrial, $notes): Order {
            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $user->getKey(),
                'template_id' => $template->getKey(),
                'setup_mode' => $mode,
                'status' => $isTrial ? 'active' : 'pending',
                'amount' => $amount,
                'assisted_fee' => $assistedFee,
                'work_status' => 'todo',
                'unique_amount' => $isTrial ? null : $this->generateUniqueAmount($amount),
                'expires_at' => $isTrial ? null : now()->addHours($this->expireHours()),
                'notes' => $notes,
            ]);

            // Undangan draft dibuat bersamaan order — editor terbuka sejak dibayar.
            Invitation::create([
                'user_id' => $user->getKey(),
                'template_id' => $template->getKey(),
                'order_id' => $order->getKey(),
                'title' => $title,
                'slug' => $this->generateSlug($title),
                'status' => 'draft',
            ]);

            return $order;
        });
    }

    /**
     * Ubah mode layanan gratis sebelum dibayar (docs/07 §7) — nominal unik baru.
     */
    public function applyMode(Order $order, string $mode): void
    {
        $assistedFee = ($mode === 'assisted') ? $this->assistedFee() : 0.0;
        $amount = round(($order->template ? $this->basePrice($order->template) : 0.0) + $assistedFee, 2);

        $order->forceFill([
            'setup_mode' => $mode,
            'assisted_fee' => $assistedFee,
            'amount' => $amount,
            'unique_amount' => $this->generateUniqueAmount($amount),
        ])->save();
    }

    public function assistedFee(): float
    {
        return (float) SettingService::get('service.assisted_fee', '0');
    }

    public function expireHours(): int
    {
        return (int) SettingService::get('payment.expire_hours', '24');
    }

    private function basePrice(Template $template): float
    {
        return (float) ($template->discount_price ?? $template->price);
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }

    /**
     * Nominal + kode unik 3 digit untuk pencocokan transfer (docs/02 §11):
     * loop hingga belum dipakai order yang masih menunggu/menunggu verifikasi.
     */
    private function generateUniqueAmount(float $amount): float
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = round($amount + random_int(1, 998), 2);

            $taken = Order::query()
                ->whereIn('status', ['pending', 'waiting_verification'])
                ->where('unique_amount', $candidate)
                ->exists();

            if (! $taken) {
                return $candidate;
            }
        }

        return round($amount + random_int(1, 998), 2);
    }

    /**
     * Slug {nama}-{random6}, regenerasi hingga unik (docs/02 §11).
     * Slug tidak boleh menabrak path route milik aplikasi (docs/08 §Token & Enumeration).
     */
    private const RESERVED_SLUGS = [
        'login', 'register', 'logout', 'forgot-password', 'reset-password',
        'verify-email', 'password', 'profile', 'user', 'email',
        'app', 'admin', 'katalog', 'preview', 'pesan', 'order',
        'storage', 'templates', 'up',
    ];

    private function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'undangan';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = $base.'-'.Str::lower(Str::random(6));

            if (! in_array($candidate, self::RESERVED_SLUGS, true)
                && ! Invitation::query()->where('slug', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base.'-'.Str::lower(Str::random(6)).now()->format('s');
    }
}
