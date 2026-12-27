<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\OrderStoreRequest;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pemesanan & pembayaran (docs/07 §2): order + undangan draft, kode unik
 * 3 digit untuk pencocokan transfer, upload bukti, ubah mode sebelum bayar.
 */
class OrderController extends Controller
{
    public function create(Template $template): View
    {
        abort_unless($template->is_active, 404);

        $price = (float) ($template->discount_price ?? $template->price);
        $assistedFee = (float) SettingService::get('service.assisted_fee', '0');

        return view('customer.orders.create', [
            'template' => $template,
            'price' => $price,
            'assistedFee' => $template->is_free_trial ? 0.0 : $assistedFee,
            'expireHours' => (int) SettingService::get('payment.expire_hours', '24'),
        ]);
    }

    public function store(OrderStoreRequest $request, Template $template): RedirectResponse
    {
        abort_unless($template->is_active, 404);

        $user = $request->user();

        // Customer tidak bisa punya dua order aktif untuk template yang sama (docs/07 §2).
        $hasActive = Order::query()
            ->where('user_id', $user->getKey())
            ->where('template_id', $template->getKey())
            ->whereIn('status', ['pending', 'waiting_verification', 'in_progress', 'review', 'active'])
            ->exists();

        if ($hasActive) {
            return back()->withInput()->withErrors(
                'Anda sudah punya pesanan aktif untuk template ini. Selesaikan atau tunggu kadaluarsa pesanan lama terlebih dahulu.'
            );
        }

        $validated = $request->validated();
        $isTrial = (bool) $template->is_free_trial;

        // Mode assisted tidak tersedia untuk trial (gratis, tanpa pengerjaan tim).
        $mode = $isTrial ? 'self_service' : $validated['setup_mode'];
        $assistedFee = ($mode === 'assisted') ? (float) SettingService::get('service.assisted_fee', '0') : 0.0;
        $price = $isTrial ? 0.0 : (float) ($template->discount_price ?? $template->price);
        $amount = round($price + $assistedFee, 2);

        $order = DB::transaction(function () use ($user, $template, $validated, $mode, $amount, $assistedFee, $isTrial): Order {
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
                'expires_at' => $isTrial ? null : now()->addHours((int) SettingService::get('payment.expire_hours', '24')),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Undangan draft dibuat bersamaan order — editor terbuka sejak dibayar.
            Invitation::create([
                'user_id' => $user->getKey(),
                'template_id' => $template->getKey(),
                'order_id' => $order->getKey(),
                'title' => $validated['title'],
                'slug' => $this->generateSlug((string) $validated['title']),
                'status' => 'draft',
            ]);

            return $order;
        });

        return redirect()->route('customer.order.show', $order)->with(
            'status',
            $isTrial
                ? 'Undangan trial siap! Anda bisa langsung mengedit dan mempublikasikannya.'
                : 'Pesanan dibuat — transfer sesuai nominal unik di bawah, lalu unggah bukti pembayaran.'
        );
    }

    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->with('template')->latest()->paginate(10);

        return view('customer.orders.index', ['orders' => $orders]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);

        $order->load(['template', 'invitation', 'verifier']);

        return view('customer.orders.show', [
            'order' => $order,
            'bank' => [
                'name' => SettingService::get('payment.bank_name', '—'),
                'account' => SettingService::get('payment.account', '—'),
                'holder' => SettingService::get('payment.holder', '—'),
                'instruction' => SettingService::get('payment.instruction', ''),
            ],
        ]);
    }

    /**
     * Upload bukti transfer (jpg/png/pdf ≤ 2 MB) → status menunggu verifikasi.
     */
    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if ($order->status !== 'pending') {
            return back()->withErrors('Bukti hanya bisa diunggah saat pesanan masih menunggu pembayaran.');
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'proof.mimes' => 'Bukti transfer harus berupa JPG, PNG, atau PDF.',
        ]);

        $path = $request->file('proof')->store('orders/proofs', 'public');

        if (filled($order->payment_proof)) {
            Storage::disk('public')->delete((string) $order->payment_proof);
        }

        $order->forceFill(['payment_proof' => $path, 'status' => 'waiting_verification'])->save();

        return back()->with('status', 'Bukti terkirim — pembayaran Anda akan diverifikasi maksimal 1×24 jam.');
    }

    /**
     * Ubah mode layanan gratis selama belum dibayar (docs/07 §7).
     */
    public function updateMode(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        if ($order->status !== 'pending') {
            return back()->withErrors('Mode layanan hanya bisa diubah sebelum pembayaran. Setelah itu hubungi admin via WhatsApp.');
        }

        $validated = $request->validate([
            'setup_mode' => ['required', 'in:self_service,assisted'],
        ]);

        $assistedFee = ($validated['setup_mode'] === 'assisted')
            ? (float) SettingService::get('service.assisted_fee', '0')
            : 0.0;

        $template = $order->template;
        $amount = round(($template ? (float) ($template->discount_price ?? $template->price) : 0.0) + $assistedFee, 2);

        $order->forceFill([
            'setup_mode' => $validated['setup_mode'],
            'assisted_fee' => $assistedFee,
            'amount' => $amount,
            'unique_amount' => $this->generateUniqueAmount($amount),
        ])->save();

        return back()->with('status', 'Mode layanan diperbarui — nominal transfer menyesuaikan.');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);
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
     */
    private function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'undangan';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = $base.'-'.Str::lower(Str::random(6));

            if (! Invitation::query()->where('slug', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base.'-'.Str::lower(Str::random(6)).now()->format('s');
    }
}
