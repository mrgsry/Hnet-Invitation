<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    /**
     * Index undangan dengan filter status (tab) + pencarian slug/judul/pemilik
     * (docs/04 §4). Paginasi 15; filter disimpan di query string.
     */
    public function index(Request $request): View
    {
        $statuses = ['draft', 'published', 'expired'];
        $status = (string) $request->input('status', '');
        $search = (string) $request->input('q', '');

        $invitations = Invitation::query()
            ->with(['user', 'template'])
            ->when(in_array($status, $statuses, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $term = str_replace('%', '\%', $search);
                $query->where(function ($inner) use ($term): void {
                    $inner->where('slug', 'like', "%{$term}%")
                        ->orWhere('title', 'like', "%{$term}%")
                        ->orWhere('child_name', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.invitations.index', [
            'invitations' => $invitations,
            'statuses' => $statuses,
            'activeStatus' => $status,
            'search' => $search,
        ]);
    }

    public function show(Invitation $invitation): View
    {
        $invitation->load(['user', 'template']);

        return view('admin.invitations.show', [
            'invitation' => $invitation,
            'groups' => $invitation->template
                ? \App\Services\InvitationSchema::groups($invitation->template)
                : [],
            'order' => $invitation->order,
        ]);
    }

    /**
     * Force publish (docs/04 §4): langsung tampil ke publik + set expires_at
     * H+30 bila belum ada, dan tandai order assisted selesai dipakai.
     */
    public function forcePublish(Request $request, Invitation $invitation): RedirectResponse
    {
        $invitation->fill([
            'status' => 'published',
            'expires_at' => $invitation->expires_at ?? now()->addDays(30),
        ])->save();

        $this->syncOrderCompletion($invitation);

        return back()->with('status', "Undangan \"{$invitation->title}\" dipaksa tayang (published).");
    }

    public function unpublish(Invitation $invitation): RedirectResponse
    {
        $invitation->fill(['status' => 'draft'])->save();

        return back()->with('status', "Undangan \"{$invitation->title}\" ditarik kembali (draft).");
    }

    /**
     * Set kadaluarsa manual — null berarti tanpa batas (docs/04 §4).
     */
    public function setExpiry(Request $request, Invitation $invitation): RedirectResponse
    {
        $validated = $request->validate([
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $invitation->fill(['expires_at' => $validated['expires_at'] ?? null])->save();

        return back()->with('status', 'Batas tayang undangan diperbarui.');
    }

    /**
     * Hapus permanen — ditolak bila masih terikat order yang sudah dibayar
     * (docs/04 §4: hanya bila tak ada order paid aktif).
     */
    public function destroy(Invitation $invitation): RedirectResponse
    {
        $paidOrder = $invitation->order()->whereNotNull('paid_at')->whereNotIn('status', ['cancelled', 'expired'])->first();

        if ($paidOrder !== null) {
            return back()->withErrors('Undangan masih terikat order dibayar — batalkan/refund dulu sebelum menghapus.');
        }

        $title = $invitation->title;
        $invitation->delete();

        return redirect()
            ->route('admin.invitations.index')
            ->with('status', "Undangan \"{$title}\" dihapus.");
    }

    /**
     * Undangan published menuntaskan pengerjaan assisted (docs/04 §5b alur 3).
     */
    private function syncOrderCompletion(Invitation $invitation): void
    {
        $order = $invitation->order;

        if ($order === null || $order->setup_mode !== 'assisted' || ! $order->isPaid()) {
            return;
        }

        $order->forceFill([
            'work_status' => 'done',
            'status' => 'active',
        ])->save();
    }
}
