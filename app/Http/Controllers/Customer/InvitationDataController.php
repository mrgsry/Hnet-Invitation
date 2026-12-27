<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\InvitationDataRequest;
use App\Models\Invitation;
use App\Services\InvitationDataWriter;
use App\Services\InvitationSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Editor undangan customer (docs/07 §3) — struktur form dari settings_schema
 * tema; simpan per grup (merge JSON via writer yang sama dengan admin).
 */
class InvitationDataController extends Controller
{
    public function edit(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $invitation->load(['template']);

        return view('customer.invitations.edit', [
            'invitation' => $invitation,
            'groups' => $invitation->template ? InvitationSchema::groups($invitation->template) : [],
        ]);
    }

    public function update(InvitationDataRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $template = $invitation->template;

        if ($template === null) {
            return back()->withErrors('Undangan tidak punya template — tidak ada schema editor.');
        }

        // Key yang diizinkan hanya dari schema template (whitelist — keamanan).
        $allowedKeys = collect(InvitationSchema::groups($template))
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
            ->route('customer.invitation.edit', $invitation)
            ->with('status', 'Perubahan tersimpan.');
    }

    private function authorizeOwner(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->user_id === $request->user()?->getKey(), 404);
    }
}
