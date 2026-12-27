<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Models\Order;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private ChatService $chats) {}

    /**
     * Tab order (docs/04 §5) — pemetaan enum skema aktual:
     * waiting_verification (default) | dibayar (active/review) | cancelled | expired | pending.
     */
    private const TABS = [
        'perlu-verifikasi' => ['waiting_verification'],
        'dibayar' => ['active', 'review'],
        'ditolak' => ['cancelled'],
        'kadaluarsa' => ['expired'],
        'belum-bayar' => ['pending', 'in_progress'],
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->input('tab', 'perlu-verifikasi');

        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'perlu-verifikasi';
        }

        $search = (string) $request->input('q', '');

        $orders = Order::query()
            ->with(['user', 'template'])
            ->whereIn('status', self::TABS[$tab])
            ->when($search !== '', function ($query) use ($search): void {
                $term = str_replace('%', '\%', $search);
                $query->where(function ($inner) use ($term): void {
                    $inner->where('order_code', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%"));
                });
            })
            ->orderBy('expires_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'tabs' => array_keys(self::TABS),
            'activeTab' => $tab,
            'search' => $search,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'template', 'verifier', 'invitation']);

        return view('admin.orders.show', [
            'order' => $order,
            'chatConversation' => $this->chats->ensureFor($order),
            'bank' => [
                'name' => \App\Services\SettingService::get('payment.bank_name', '—'),
                'account' => \App\Services\SettingService::get('payment.account', '—'),
                'holder' => \App\Services\SettingService::get('payment.holder', '—'),
                'instruction' => \App\Services\SettingService::get('payment.instruction', ''),
            ],
        ]);
    }

    /**
     * Verifikasi pembayaran: nominal & pengirim sudah dicocokkan admin dengan
     * mutasi → order dibayar + undangan aktif-diedit (draft tetap draft,
     * tapi bisa disetel penuh) — docs/04 §5.
     */
    public function verify(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'waiting_verification') {
            return back()->withErrors('Order ini tidak sedang menunggu verifikasi.');
        }

        $order->forceFill([
            'status' => $order->setup_mode === 'assisted' ? 'review' : 'active',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'paid_at' => now(),
            'work_status' => $order->setup_mode === 'assisted' ? 'todo' : $order->work_status,
        ])->save();

        return back()->with('status', "Order {$order->order_code} terverifikasi — undangan siap disetel/dipakai.");
    }

    public function reject(RejectOrderRequest $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'waiting_verification') {
            return back()->withErrors('Order ini tidak sedang menunggu verifikasi.');
        }

        $order->forceFill([
            'status' => 'cancelled',
            'admin_note' => $request->validated('admin_note'),
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ])->save();

        return back()->with('status', "Order {$order->order_code} ditolak dengan catatan untuk customer.");
    }
}
