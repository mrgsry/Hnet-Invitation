<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreInvitationMessageRequest;
use App\Models\Invitation;
use App\Services\InvitationRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Buku tamu undangan publik (ucapan/doa + reservasi kehadiran) — dipakai tema
 * dengan fitur `komentar`/`reservasi`. Hanya undangan berstatus published
 * (draft/expired → 404 agar keberadaan undangan tidak bocor, docs/02 §11).
 */
class InvitationMessageController extends Controller
{
    public function __construct(private InvitationRenderer $renderer) {}

    public function store(StoreInvitationMessageRequest $request, string $slug): JsonResponse|RedirectResponse
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $validated = $request->validated();

        $message = $invitation->messages()->create([
            'guest_name' => $validated['guest_name'],
            'attendance' => $validated['attendance'] ?? null,
            'message' => filled($validated['message'] ?? null) ? $validated['message'] : null,
            'is_approved' => true,
            // IP tamu tidak disimpan mentah — cukup hash untuk audit penyalahgunaan.
            'ip_hash' => hash('sha256', ($request->ip() ?? '').'|'.(string) config('app.key')),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message->toGuestArray(),
                'summary' => $this->renderer->messageSummary($invitation),
            ], 201);
        }

        return redirect()
            ->to(route('invitation.show', ['slug' => $invitation->slug]).'#ucapan')
            ->with('message_status', 'Terima kasih! Ucapan & doa Anda sudah terkirim.');
    }
}
