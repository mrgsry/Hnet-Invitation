<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $orders = $user->orders()->with('template')->latest()->get();
        $invitations = $user->invitations()->with('template')->latest()->get();

        return view('customer.dashboard', [
            'orders' => $orders,
            'invitations' => $invitations,
        ]);
    }
}
