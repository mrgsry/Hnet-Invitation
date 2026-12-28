<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;

class LandingController extends Controller
{
    private const SPOTLIGHT_LIMIT = 4;

    private const LATEST_LIMIT = 8;

    /**
     * Landing page — urutan section sesuai docs/05 §1.
     */
    public function __invoke()
    {
        // Sorotan = unggulan + isian template aktif lain (lihat Template::spotlightPool).
        $spotlightTemplates = Template::spotlightPool(self::SPOTLIGHT_LIMIT);

        $latestTemplates = Template::query()
            ->with('category')
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(self::LATEST_LIMIT)
            ->get();

        $categories = Category::query()
            ->orderBy('name')
            ->get();

        // CTA "Coba Gratis" mengarah ke template trial pertama (fallback: katalog).
        $trialTemplate = Template::query()
            ->where('is_active', true)
            ->where('is_free_trial', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $portfolios = $this->portfolioInvitations();

        $heroTemplate = $spotlightTemplates->firstWhere('is_featured', true) ?? $latestTemplates->first();

        $visibleTemplateIds = $spotlightTemplates->pluck('id')->merge($latestTemplates->pluck('id'));

        return view('public.landing', [
            'spotlightTemplates' => $spotlightTemplates,
            'latestTemplates' => $latestTemplates,
            'categories' => $categories,
            'trialTemplate' => $trialTemplate,
            'portfolios' => $portfolios,
            'heroTemplate' => $heroTemplate,
            'totalActive' => Template::query()->where('is_active', true)->count(),
            'publishedCount' => Invitation::query()->where('status', 'published')->count(),
            'demoTemplateIds' => $this->demoTemplateIds($visibleTemplateIds),
        ]);
    }

    private function portfolioInvitations()
    {
        return Invitation::query()
            ->with('template.category')
            ->where('status', 'published')
            ->where('is_portfolio', true)
            ->orderByDesc('id')
            ->take(10)
            ->get();
    }

    /**
     * ID template yang punya undangan demo published — syarat tombol
     * "Coba Langsung" (docs/05 §2).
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
