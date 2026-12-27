<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();

        $paidStatuses = ['active', 'review'];

        $stats = [
            // Pendapatan bulan ini: order dibayar dengan paid_at bulan ini (docs/04 §1).
            'revenue_month' => Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereNotNull('paid_at')
                ->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
                ->sum('amount'),
            'orders_waiting_verification' => Order::where('status', 'waiting_verification')->count(),
            'invitations_published' => Invitation::where('status', 'published')->count(),
            'customers_month' => User::where('role', 'customer')
                ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
                ->count(),
            'works_active' => Order::where('setup_mode', 'assisted')
                ->whereIn('status', $paidStatuses)
                ->where('work_status', '!=', 'done')
                ->count(),
        ];

        // Tabel "Perlu Verifikasi": order terbaru menunggu cek pembayaran.
        $verificationQueue = Order::query()
            ->with(['user', 'template'])
            ->where('status', 'waiting_verification')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        // Undangan terbaru (semua status) untuk baris kedua dashboard.
        $latestInvitations = Invitation::query()
            ->with(['user', 'template'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // Pengerjaan aktif: order assisted dibayar yang belum selesai.
        $activeWorks = Order::query()
            ->with(['user', 'template'])
            ->where('setup_mode', 'assisted')
            ->whereIn('status', $paidStatuses)
            ->where('work_status', '!=', 'done')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        // Grafik batang CSS: pendapatan (dibayar) 6 bulan terakhir — docs/04 §1.
        $monthly = Order::query()
            ->selectRaw('DATE_FORMAT(paid_at, "%Y-%m") as month, SUM(amount) as total')
            ->whereIn('status', $paidStatuses)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $now->copy()->subMonths(5)->startOfMonth())
            ->groupBy('month')
            ->pluck('total', 'month');

        $chart = collect(range(5, 0))->map(function (int $back) use ($monthly, $now) {
            $month = $now->copy()->subMonths($back);

            return [
                'label' => $month->translatedFormat('M'),
                'total' => (float) ($monthly->get($month->format('Y-m'), 0)),
            ];
        })->all();

        return view('admin.dashboard', [
            'stats' => $stats,
            'verificationQueue' => $verificationQueue,
            'latestInvitations' => $latestInvitations,
            'activeWorks' => $activeWorks,
            'chart' => $chart,
            'chartMax' => max(1.0, (float) collect($chart)->max('total')),
        ]);
    }
}
