<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\OrderStoreRequest;
use App\Models\Order;
use App\Models\Template;
use App\Services\ChatService;
use App\Services\OrderService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pemesanan & pembayaran (docs/07 §2): order + undangan draft, kode unik
 * 3 digit untuk pencocokan transfer, upload bukti, ubah mode sebelum bayar.
 */
class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private ChatService $chats) {}

    public function create(Template $template): View
    {
        abort_unless($template->is_active, 404);

        $price = (float) ($template->discount_price ?? $template->price);
        $assistedFee = $template->is_free_trial ? 0.0 : $this->orders->assistedFee();

        return view('customer.orders.create', [
            'template' => $template,
            'price' => $price,
            'assistedFee' => $assistedFee,
            'expireHours' => $this->orders->expireHours(),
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

        $order = $this->orders->create(
            $user,
            $template,
            (string) $validated['title'],
            (string) $validated['setup_mode'],
            $validated['notes'] ?? null,
        );

        return redirect()->route('customer.order.show', $order)->with(
            'status',
            $template->is_free_trial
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

        return view('customer.orders.show', array_merge([
            'order' => $order,
            'bank' => [
                'name' => SettingService::get('payment.bank_name', '—'),
                'account' => SettingService::get('payment.account', '—'),
                'holder' => SettingService::get('payment.holder', '—'),
                'instruction' => SettingService::get('payment.instruction', ''),
            ],
        ], $this->chats->contextFor($order)));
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

        $this->orders->applyMode($order, $validated['setup_mode']);

        return back()->with('status', 'Mode layanan diperbarui — nominal transfer menyesuaikan.');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);
    }
}
