<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    /**
     * Katalog template — filter kategori/pencarian/urutan + paginate(12),
     * docs/05 §2. Template is_active=false tidak pernah tampil.
     */
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get();

        $templates = Template::query()
            ->with('category')
            ->where('is_active', true)
            ->when(
                $request->filled('kategori'),
                fn ($query) => $query->whereHas(
                    'category',
                    fn ($category) => $category->where('slug', $request->string('kategori'))
                )
            )
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $term = str_replace('%', '\%', $request->string('q'));

                    return $query->where(function ($search) use ($term) {
                        $search->where('name', 'like', "%{$term}%")
                            ->orWhere('description', 'like', "%{$term}%");
                    });
                }
            )
            ->when(
                $request->input('urut') === 'populer',
                fn ($query) => $query
                    ->withCount(['orders as paid_orders_count' => fn ($order) => $order->where('status', 'paid')])
                    ->orderByDesc('paid_orders_count')
                    ->orderBy('sort_order')
                    ->orderBy('id')
            )
            ->when(
                $request->input('urut') === 'termurah',
                // Konstanta SQL (tanpa input pengguna) — aman dari injeksi.
                fn ($query) => $query->orderByRaw('coalesce(discount_price, price) asc')->orderBy('sort_order')->orderBy('id')
            )
            ->when(
                $request->input('urut') === 'termahal',
                fn ($query) => $query->orderByRaw('coalesce(discount_price, price) desc')->orderBy('sort_order')->orderBy('id')
            )
            ->when(
                ! in_array($request->input('urut'), ['populer', 'termurah', 'termahal'], true),
                fn ($query) => $query->orderByDesc('created_at')->orderBy('sort_order')->orderBy('id')
            )
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('public.catalog', [
            'templates' => $templates,
            'categories' => $categories,
            'activeCategory' => $request->string('kategori')->toString(),
            'searchTerm' => $request->string('q')->toString(),
            'sortOption' => $request->input('urut', 'terbaru'),
        ]);
    }
}
