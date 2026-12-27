<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Services\InvitationRenderer;

class TemplateController extends Controller
{
    public function __construct(private InvitationRenderer $renderer) {}

    /**
     * Detail template: /template/{slug} — 2 kolom, fitur, harga, CTA order,
     * iframe preview live (lazy) — docs/05 §3.
     */
    public function show(Template $template)
    {
        abort_unless($template->is_active, 404);

        $template->load('category');

        // CTA "Buat Undangan Sekarang": belum login → register?redirect=…,
        // sudah login → langsung form order — docs/05 §3.
        $orderUrl = auth()->check()
            ? url('/app/pesan/'.$template->slug)
            : url('/register?redirect='.urlencode('/app/pesan/'.$template->slug));

        return view('public.template-detail', [
            'template' => $template,
            'orderUrl' => $orderUrl,
        ]);
    }

    /**
     * Preview katalog: /preview/{template} — memakai undangan demo seeder,
     * noindex, view tidak dihitung (isPreview), docs/05 §4.
     */
    public function preview(Template $template)
    {
        abort_unless($template->is_active, 404);

        $invitation = $this->renderer->demoFor($template);

        abort_unless($invitation !== null, 404);

        return $this->renderer->render($invitation, null, isPreview: true);
    }
}
