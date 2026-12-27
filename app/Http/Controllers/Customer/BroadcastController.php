<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\BroadcastMessageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Broadcast WA (docs/07 §5): editor pesan + preset + chip placeholder,
 * preview per tamu, dan generator link wa.me siap buka (server-side).
 */
class BroadcastController extends Controller
{
    public function __construct(private BroadcastMessageService $broadcast) {}

    public function index(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $invitation->load(['template']);

        return view('customer.invitations.broadcast', [
            'invitation' => $invitation,
            'guests' => $invitation->guests()->orderBy('name')->orderBy('id')->get(),
            'templateMessage' => (string) data_get($invitation->data, 'broadcast_template', BroadcastMessageService::PRESETS['formal']),
            'presets' => BroadcastMessageService::PRESETS,
            'placeholders' => BroadcastMessageService::PLACEHOLDERS,
        ]);
    }

    /**
     * Daftar link wa.me siap kirim (JSON). Pesan tersimpan per undangan
     * di data.broadcast_template; placeholder diganti server-side.
     */
    public function links(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorizeOwner($request, $invitation);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'filter' => ['nullable', 'in:all,unsent,sent'],
        ]);

        // Template pesan tersimpan untuk kunjungan berikutnya.
        $invitation->forceFill([
            'data' => array_merge((array) ($invitation->data ?? []), ['broadcast_template' => $validated['message']]),
        ])->save();

        $filter = $validated['filter'] ?? 'all';

        $guests = $invitation->guests()
            ->orderBy('name')
            ->orderBy('id')
            ->when($filter === 'unsent', fn ($query) => $query->where('is_sent', false))
            ->when($filter === 'sent', fn ($query) => $query->where('is_sent', true))
            ->get();

        $links = $guests->map(fn ($guest): array => [
            'id' => $guest->getKey(),
            'name' => $guest->name,
            'url' => $this->broadcast->waLink($invitation, $validated['message'], $guest),
            'sent' => (bool) $guest->is_sent,
        ])->values();

        return response()->json([
            'count' => $links->count(),
            'links' => $links,
        ]);
    }

    private function authorizeOwner(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->user_id === $request->user()?->getKey(), 404);
    }
}
