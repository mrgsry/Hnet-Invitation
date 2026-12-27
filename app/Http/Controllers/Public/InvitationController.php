<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Services\InvitationRenderer;

class InvitationController extends Controller
{
    public function __construct(private InvitationRenderer $renderer) {}

    /**
     * Undangan publik umum: /{slug} — hanya status published (draft/expired → 404
     * agar keberadaan undangan tidak bocor, docs/02 §11).
     */
    public function show(string $slug)
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return $this->renderer->render($invitation);
    }

    /**
     * Link personal tamu: /{slug}/t/{token} — cover menyapa nama tamu.
     * Token tidak dikenal → fallback ke link umum (bukan error), docs/06 §4.
     */
    public function guest(string $slug, string $token)
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $guest = InvitationGuest::query()
            ->where('invitation_id', $invitation->getKey())
            ->where('token', $token)
            ->first();

        if (! $guest) {
            return redirect()->route('invitation.show', ['slug' => $invitation->slug]);
        }

        return $this->renderer->render($invitation, $guest);
    }
}
