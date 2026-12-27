<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvitationDataRequest;
use App\Models\Invitation;
use App\Services\InvitationDataWriter;
use App\Services\InvitationSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Admin menyetel data undangan langsung (jalur "dibantu admin") — struktur
 * form mengikuti settings_schema tema; validasi identik editor customer.
 */
class InvitationDataController extends Controller
{
    public function edit(Invitation $invitation): View
    {
        $invitation->load(['user', 'template']);

        return view('admin.invitations.edit', [
            'invitation' => $invitation,
            'groups' => $invitation->template
                ? InvitationSchema::groups($invitation->template)
                : [],
        ]);
    }

    /**
     * Pratinjau undangan untuk canvas live editor — render isPreview:
     * noindex, tanpa meta OG, view tidak dihitung (docs/06 §6).
     */
    public function preview(Invitation $invitation): Response
    {
        if ($invitation->template === null) {
            abort(404);
        }

        $view = app(\App\Services\InvitationRenderer::class)->render($invitation->load('template'), null, true);

        // Pratinjau tidak boleh di-cache HTTP: perubahan galeri/latar/musik
        // harus tampil begitu editor dibuka kembali (iframe src tanpa cache-buster).
        return response($view->render(), 200, [
            'Cache-Control' => 'no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    public function update(InvitationDataRequest $request, Invitation $invitation): RedirectResponse
    {
        $template = $invitation->template;

        if ($template === null) {
            return back()->withErrors('Undangan tidak punya template — tidak ada schema editor.');
        }

        $groups = InvitationSchema::groups($template);

        // Key yang diizinkan hanya dari schema template (whitelist — keamanan).
        $allowedKeys = collect($groups)
            ->flatMap(fn (array $group): array => array_column($group['fields'], 'key'))
            ->all();

        $fields = collect((array) $request->input('fields', []))
            ->only($allowedKeys)
            ->map(fn ($value): ?string => $value === null ? null : (string) $value)
            ->all();

        app(InvitationDataWriter::class)->write(
            $invitation,
            $fields,
            $request->has('features') ? (array) $request->input('features', []) : null,
            $request->has('agenda') ? (array) $request->input('agenda', []) : null,
        );

        return redirect()
            ->route('admin.invitations.show', $invitation)
            ->with('status', 'Data undangan berhasil disimpan.');
    }
}
