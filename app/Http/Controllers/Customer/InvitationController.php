<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\BroadcastMessageService;
use App\Services\InvitationCompleteness;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ringkasan undangan, pratinjau draft (signed URL keluarga), publish/unpublish.
 * Pemilik divalidasi 404; customer tidak bisa menghapus undangan published (docs/07 §7).
 */
class InvitationController extends Controller
{
    public function __construct(
        private InvitationCompleteness $completeness,
        private BroadcastMessageService $broadcast,
    ) {}

    public function show(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $invitation->load(['template', 'order']);

        $guestStats = [
            'total' => $invitation->guests()->count(),
            'sent' => $invitation->guests()->where('is_sent', true)->count(),
        ];

        return view('customer.invitations.show', [
            'invitation' => $invitation,
            'checklist' => $this->completeness->checklist($invitation),
            'percent' => $this->completeness->percent($invitation),
            'guestStats' => $guestStats,
        ]);
    }

    /**
     * Pratinjau draft: pemilik, ATAU link keluarga dengan signature 7 hari
     * (docs/07 §6) — tanpa auth, tetap noindex via renderer isPreview.
     */
    public function preview(Request $request, Invitation $invitation)
    {
        // Link keluarga: signature 7 hari; tanpa signature → wajib pemilik.
        $isSigned = \Illuminate\Support\Facades\URL::hasValidSignature($request, false, ['signature', 'expires']);

        if (! $isSigned) {
            $this->authorizeOwner($request, $invitation);
        }

        $template = $invitation->template;

        if ($template === null) {
            abort(404);
        }

        $view = app(\App\Services\InvitationRenderer::class)->render($invitation, null, true);

        // Pratinjau tidak boleh di-cache HTTP: perubahan galeri/latar/musik
        // harus tampil begitu editor dibuka kembali (iframe src tanpa cache-buster).
        return response($view->render(), 200, [
            'Cache-Control' => 'no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Halaman publish: checklist otomatis + URL publik bila sudah tayang.
     */
    public function publishShow(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $invitation->load(['template', 'order']);

        return view('customer.invitations.publish', [
            'invitation' => $invitation,
            'checklist' => $this->completeness->checklist($invitation),
            'percent' => $this->completeness->percent($invitation),
            'isComplete' => $this->completeness->isComplete($invitation),
            'bank' => [
                'name' => SettingService::get('payment.bank_name', '—'),
                'account' => SettingService::get('payment.account', '—'),
                'holder' => SettingService::get('payment.holder', '—'),
                'instruction' => SettingService::get('payment.instruction', ''),
            ],
        ]);
    }

    /**
     * Publish: pembayaran harus tuntas (docs/07 §4) + validasi ulang server
     * → published + published_at + expires_at (tanggal acara +30 hari,
     * minimal H+7 bila tanggal lewat — docs/07 §4).
     */
    public function publish(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $order = $invitation->order;

        if ($order !== null && ! $order->isPaymentSettled()) {
            return redirect()
                ->route('customer.invitation.publish.show', $invitation)
                ->withErrors('Pembayaran belum selesai — selesaikan transfer dan tunggu verifikasi admin sebelum mempublikasikan.');
        }

        if (! $this->completeness->isComplete($invitation)) {
            return redirect()
                ->route('customer.invitation.publish.show', $invitation)
                ->withErrors('Undangan belum lengkap — lengkapi daftar di bawah sebelum mempublikasikan.');
        }

        $invitation->forceFill([
            'status' => 'published',
            'published_at' => now(),
            'expires_at' => $this->expiresAt($invitation),
        ])->save();

        // Order assisted yang masih menunggu review → aktif (undangan tayang).
        Order::query()
            ->whereKey($invitation->order_id)
            ->where('setup_mode', 'assisted')
            ->where('status', 'review')
            ->update(['status' => 'active']);

        return redirect()
            ->route('customer.invitation.publish.show', $invitation)
            ->with('status', 'Undangan tayang! Bagikan linknya ke keluarga dan tamu Anda.');
    }

    /**
     * Unpublish → kembali draft (tautan tamu mati sampai dipublish lagi).
     */
    public function unpublish(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        if ($invitation->status !== 'published') {
            return back()->withErrors('Hanya undangan yang sedang tayang yang bisa diturunkan.');
        }

        $invitation->forceFill(['status' => 'draft'])->save();

        return redirect()
            ->route('customer.invitation.publish.show', $invitation)
            ->with('status', 'Undangan diturunkan ke draft — tamu tidak bisa mengaksesnya sementara.');
    }

    private function authorizeOwner(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->user_id === $request->user()?->getKey(), 404);
    }

    /**
     * expires_at = tanggal acara +30 hari; minimal 7 hari dari sekarang
     * bila acaranya sudah lewat (docs/07 §4).
     */
    private function expiresAt(Invitation $invitation): \DateTimeInterface
    {
        $fromEvent = $invitation->event_date?->copy()->addDays(30);

        $minimum = now()->addDays(7);

        return $fromEvent && $fromEvent->gt($minimum) ? $fromEvent : $minimum;
    }
}
