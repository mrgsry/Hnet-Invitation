<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    private const SPOTLIGHT_LIMIT = 4;

    /**
     * Katalog template — sorotan (Template::spotlightPool) + filter kategori/
     * pencarian/urutan + paginate(12), docs/05 §2. Template is_active=false
     * tidak pernah tampil.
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
                    ->withCount(['orders as paid_orders_count' => fn ($order) => $order->whereNotNull('paid_at')])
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

        // Sorotan hanya di tampilan default (tanpa filter) halaman pertama —
        // agar hasil filter/pencarian tidak tercampur desain unggulan.
        $hasFilter = $request->filled('kategori')
            || $request->filled('q')
            || in_array($request->input('urut'), ['populer', 'termurah', 'termahal'], true);

        $showSpotlight = ! $hasFilter && $templates->currentPage() === 1;

        $spotlights = $showSpotlight
            ? Template::spotlightPool(self::SPOTLIGHT_LIMIT)
            : collect();

        return view('public.catalog', [
            'templates' => $templates,
            'categories' => $categories,
            'activeCategory' => $request->string('kategori')->toString(),
            'searchTerm' => $request->string('q')->toString(),
            'sortOption' => $request->input('urut', 'terbaru'),
            'spotlights' => $spotlights,
            'totalActive' => Template::query()->where('is_active', true)->count(),
            'demoTemplateIds' => $this->demoTemplateIds($spotlights->pluck('id')->merge($templates->pluck('id'))),
        ]);
    }

    /**
     * ID template yang punya undangan demo published — syarat tombol
     * "Coba Langsung" (preview 404 bila tidak ada demo, docs/05 §2).
     */
    private function demoTemplateIds($templateIds): array
    {
        $ids = $templateIds->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return Invitation::query()
            ->where('status', 'published')
            ->whereIn('template_id', $ids)
            ->distinct()
            ->pluck('template_id')
            ->all();
    }
}
