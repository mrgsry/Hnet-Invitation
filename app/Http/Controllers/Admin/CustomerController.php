<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Daftar customer + ringkasan pemakaian (docs/04 §6).
     */
    public function index(Request $request): View
    {
        $search = (string) $request->input('q', '');

        $customers = User::query()
            ->where('role', 'customer')
            ->when($search !== '', function ($query) use ($search): void {
                $term = str_replace('%', '\%', $search);
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->withCount(['invitations', 'orders as paid_orders_count' => fn ($query) => $query->whereNotNull('paid_at')])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    /**
     * Detail read-only: undangan + order milik customer (docs/04 §6).
     */
    public function show(User $user): View
    {
        return view('admin.customers.show', [
            'customer' => $user->loadCount(['invitations', 'orders']),
            'invitations' => $user->invitations()->with('template')->latest('id')->paginate(10, pageName: 'page-invitations'),
            'orders' => $user->orders()->with('template')->latest('id')->paginate(10, pageName: 'page-orders'),
        ]);
    }

    /**
     * Blokir/buka akses login (docs/04 §6). Undangan published milik customer
     * nonaktif tetap berjalan sampai expired (grandfathered) — tak disentuh.
     */
    public function toggle(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->withErrors('Akun admin tidak bisa diblokir.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $message = $user->is_active
            ? "Akun {$user->name} dibuka kembali."
            : "Akun {$user->name} diblokir — undangan tayang tetap berjalan sampai expired.";

        return back()->with('status', $message);
    }
}
