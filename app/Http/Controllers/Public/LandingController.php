<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Template;

class LandingController extends Controller
{
    /**
     * Landing page — urutan section sesuai docs/05 §1.
     */
    public function __invoke()
    {
        $featuredTemplates = Template::query()
            ->with('category')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(3)
            ->get();

        // CTA "Coba Gratis" mengarah ke template trial pertama (fallback: katalog).
        $trialTemplate = Template::query()
            ->where('is_active', true)
            ->where('is_free_trial', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $portfolios = $this->portfolioInvitations();

        $heroTemplate = $featuredTemplates->first();

        return view('public.landing', [
            'featuredTemplates' => $featuredTemplates,
            'trialTemplate' => $trialTemplate,
            'portfolios' => $portfolios,
            'heroTemplate' => $heroTemplate,
        ]);
    }

    private function portfolioInvitations()
    {
        return Invitation::query()
            ->with('template.category')
            ->where('status', 'published')
            ->where('is_portfolio', true)
            ->orderByDesc('id')
            ->take(6)
            ->get();
    }
}
