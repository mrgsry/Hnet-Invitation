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
        $stats = [
            'orders_total' => Order::count(),
            'orders_pending' => Order::where('status', 'pending')->count(),
            'orders_assisted' => Order::where('setup_mode', 'assisted')->count(),
            'invitations_published' => Invitation::where('status', 'published')->count(),
            'customers' => User::where('role', 'customer')->count(),
        ];

        return view('admin.dashboard', ['stats' => $stats]);
    }
}
